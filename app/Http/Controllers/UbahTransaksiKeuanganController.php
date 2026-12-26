<?php

namespace App\Http\Controllers;

use App\Support\LogKeamanan;
use App\Support\PesanHasilSimpan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * T-059 (B-069): Ubah transaksi keuangan yang belum diposting.
 *
 * Akses  : hanya Bendahara (dijaga middleware ['auth', 'role:Bendahara'] di routes/web.php).
 * Aturan :
 * - Hanya transaksi berstatus 'belum_diposting' yang belum dihapus yang boleh diubah (AC #1, #2).
 * - Validasi sama dengan saat mencatat (PemasukanController::store); kategori harus
 *   sesuai jenis transaksi (masuk/keluar) atau 'keduanya' (AC #3).
 * - Kolom jenis, status_posting, dicatat_oleh, dan kolom posting tidak bisa diubah lewat endpoint ini.
 * - Log mencatat pelaku, waktu, serta nilai sebelum dan sesudah kolom yang berubah (AC #4).
 */
class UbahTransaksiKeuanganController extends Controller
{
    public const PESAN_TIDAK_DAPAT_DIUBAH = 'Transaksi yang sudah diposting atau dibatalkan tidak dapat diubah.';

    /** Kolom yang boleh diubah, sama dengan kolom isian saat mencatat. */
    private const KOLOM_UBAH = [
        'tanggal',
        'id_rekening',
        'nominal',
        'keterangan',
        'id_bidang',
        'id_vendor',
        'id_program_kerja',
        'id_kategori_keuangan',
        'nomor_nota',
        'status_pembayaran',
    ];

    /**
     * T-060 (B-069): Menampilkan formulir edit transaksi yang belum diposting.
     */
    public function edit(Request $request, int $idTransaksi)
    {
        $transaksi = DB::table('transaksi_keuangan')
            ->where('id_transaksi_keuangan', $idTransaksi)
            ->whereNull('dihapus_pada')
            ->first([
                'id_transaksi_keuangan',
                'tanggal',
                'id_rekening',
                'jenis',
                'nominal',
                'keterangan',
                'id_bidang',
                'id_vendor',
                'id_program_kerja',
                'id_kategori_keuangan',
                'nomor_nota',
                'status_pembayaran',
                'status_posting',
            ]);

        if (! $transaksi) {
            abort(404);
        }

        if ($transaksi->status_posting !== 'belum_diposting') {
            LogKeamanan::catat('ubah_transaksi_keuangan', 'ditolak', $request, Auth::id(), [
                'id_transaksi_keuangan' => $idTransaksi,
                'status_posting'        => $transaksi->status_posting,
                'aksi'                  => 'akses_form_edit',
            ]);

            abort(409, self::PESAN_TIDAK_DAPAT_DIUBAH);
        }

        try {
            $daftarRekening = DB::table('rekening')
                ->where('aktif', true)
                ->orderBy('id_rekening')
                ->get(['id_rekening', 'nama_rekening', 'jenis']);

            $daftarBidang = DB::table('bidang')
                ->orderBy('nama_bidang')
                ->get(['id_bidang', 'nama_bidang']);

            $daftarVendor = $transaksi->jenis === 'keluar'
                ? DB::table('vendor')
                    ->orderBy('nama_vendor')
                    ->get(['id_vendor', 'nama_vendor'])
                : collect();

            $daftarKategori = DB::table('kategori_keuangan')
                ->where('aktif', true)
                ->whereIn('jenis', [$transaksi->jenis, 'keduanya'])
                ->orderBy('id_kategori_keuangan')
                ->get(['id_kategori_keuangan', 'nama_kategori']);

            $daftarProgramKerja = $transaksi->jenis === 'keluar'
                ? DB::table('program_kerja')
                    ->join('bidang', 'bidang.id_bidang', '=', 'program_kerja.id_bidang')
                    ->whereNull('program_kerja.dihapus_pada')
                    ->whereNull('program_kerja.diarsipkan_pada')
                    ->orderBy('program_kerja.nama_program')
                    ->get([
                        'program_kerja.id_program_kerja',
                        'program_kerja.id_bidang',
                        'program_kerja.nama_program',
                        'bidang.nama_bidang',
                    ])
                : collect();
        } catch (QueryException $e) {
            Log::error('Gagal memuat pilihan formulir edit transaksi', [
                'pelaku_id'             => Auth::id(),
                'id_transaksi_keuangan' => $idTransaksi,
                'kode_galat'            => $e->getCode(),
                'dicatat_pada'          => now()->toDateTimeString(),
            ]);

            abort(500, 'Formulir edit transaksi belum bisa dimuat. Silakan coba lagi.');
        }

        return view('keuangan.transaksi.edit', [
            'transaksi'      => $transaksi,
            'daftarRekening' => $daftarRekening,
            'daftarBidang'   => $daftarBidang,
            'daftarKategori' => $daftarKategori,
            'daftarProgramKerja' => $daftarProgramKerja,
            'daftarVendor' => $daftarVendor,
        ]);
    }

    public function update(Request $request, int $idTransaksi)
    {
        $transaksi = DB::table('transaksi_keuangan')
            ->where('id_transaksi_keuangan', $idTransaksi)
            ->whereNull('dihapus_pada')
            ->first(['id_transaksi_keuangan', 'jenis', 'status_posting']);

        if (! $transaksi) {
            abort(404);
        }

        // AC #2: ditolak sebelum validasi, jadi isian apa pun tidak mengubah transaksi terkunci.
        if ($transaksi->status_posting !== 'belum_diposting') {
            return $this->tolakTerkunci($request, $idTransaksi, $transaksi->status_posting);
        }

        $data = $request->validate($this->aturan($transaksi->jenis), $this->pesan());

        $idProgramKerja = null;

        if ($transaksi->jenis === 'keluar') {
            $idProgramKerja = $data['id_program_kerja'] ?? null;

            if ($idProgramKerja !== null) {
                $programKerja = DB::table('program_kerja')
                    ->where('id_program_kerja', $idProgramKerja)
                    ->whereNull('dihapus_pada')
                    ->whereNull('diarsipkan_pada')
                    ->first(['id_bidang']);

                if (! $programKerja) {
                    return redirect()->back()->withInput()->withErrors([
                        'id_program_kerja' => 'Program Kerja tidak tersedia.',
                    ]);
                }

                if (
                    isset($data['id_bidang'])
                    && (int) $data['id_bidang'] !== (int) $programKerja->id_bidang
                ) {
                    return redirect()->back()->withInput()->withErrors([
                        'id_program_kerja' => 'Bidang yang dipilih tidak sesuai dengan Program Kerja.',
                    ]);
                }

                $data['id_bidang'] = (int) $programKerja->id_bidang;
            }
        }

        $baru = [
            'tanggal'              => $data['tanggal'],
            'id_rekening'          => (int) $data['id_rekening'],
            // Nominal disimpan dari string asli agar tidak ada pembulatan floating-point.
            'nominal'              => (string) $data['nominal'],
            'keterangan'           => trim($data['keterangan']),
            'id_bidang'            => isset($data['id_bidang']) ? (int) $data['id_bidang'] : null,
            'id_vendor'             => $transaksi->jenis === 'keluar' && isset($data['id_vendor']) ? (int) $data['id_vendor'] : null,
            'id_program_kerja'     => $idProgramKerja,
            'id_kategori_keuangan' => isset($data['id_kategori_keuangan']) ? (int) $data['id_kategori_keuangan'] : null,
            'nomor_nota'           => isset($data['nomor_nota']) && trim($data['nomor_nota']) !== ''
                ? trim($data['nomor_nota'])
                : null,
            // Hanya pemasukan yang punya status pembayaran; pengeluaran selalu kosong.
            'status_pembayaran'    => $transaksi->jenis === 'masuk' ? $data['status_pembayaran'] : null,
        ];
        try {
            $hasil = DB::transaction(function () use ($idTransaksi, $baru) {
                $lama = DB::table('transaksi_keuangan')
                    ->where('id_transaksi_keuangan', $idTransaksi)
                    ->whereNull('dihapus_pada')
                    ->lockForUpdate()
                    ->first(array_merge(['status_posting'], self::KOLOM_UBAH));

                if (! $lama) {
                    return ['status' => 'hilang'];
                }

                // Status bisa berubah di antara pengecekan awal dan penyimpanan (misal diposting bersamaan).
                if ($lama->status_posting !== 'belum_diposting') {
                    return ['status' => 'terkunci', 'status_posting' => $lama->status_posting];
                }

                [$sebelum, $sesudah] = $this->selisih($lama, $baru);

                if ($sesudah !== []) {
                    DB::table('transaksi_keuangan')
                        ->where('id_transaksi_keuangan', $idTransaksi)
                        ->where('status_posting', 'belum_diposting')
                        ->update($baru + ['updated_at' => now()]);
                }

                return ['status' => 'ok', 'sebelum' => $sebelum, 'sesudah' => $sesudah];
            });
        } catch (QueryException $e) {
            Log::error('Gagal mengubah transaksi keuangan', [
                'pelaku_id'             => Auth::id(),
                'id_transaksi_keuangan' => $idTransaksi,
                'kode_galat'            => $e->getCode(),
                'dicatat_pada'          => now()->toDateTimeString(),
            ]);

            return $this->balas($request, PesanHasilSimpan::GAGAL, 500);
        }

        if ($hasil['status'] === 'hilang') {
            abort(404);
        }

        if ($hasil['status'] === 'terkunci') {
            return $this->tolakTerkunci($request, $idTransaksi, $hasil['status_posting']);
        }

        // AC #4: siapa (ID acak + peran), kapan (waktu), nilai sebelum dan sesudah.
        LogKeamanan::catat('ubah_transaksi_keuangan', 'berhasil', $request, Auth::id(), [
            'peran'                 => Auth::user()?->peran?->nama_peran,
            'id_transaksi_keuangan' => $idTransaksi,
            'sebelum'               => $hasil['sebelum'],
            'sesudah'               => $hasil['sesudah'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan'                 => PesanHasilSimpan::SUKSES,
                'id_transaksi_keuangan' => $idTransaksi,
                'status_posting'        => 'belum_diposting',
                'kolom_berubah'         => array_keys($hasil['sesudah']),
            ]);
        }

        return $this->arahkanSetelahSimpan($transaksi->jenis)
            ->with('sukses', PesanHasilSimpan::SUKSES);
    }

    /** Aturan sama dengan PemasukanController::store, kategori menyesuaikan jenis transaksi. */
    private function aturan(string $jenis): array
    {
        return [
            'tanggal' => ['bail', 'required', 'date_format:Y-m-d'],
            'id_rekening' => [
                'bail',
                'required',
                'integer',
                Rule::exists('rekening', 'id_rekening')->where('aktif', true),
            ],
            'nominal' => ['bail', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999999999.99'],
            'keterangan' => ['required', 'string', 'max:2000'],
            'id_bidang' => [
                'bail',
                'nullable',
                'integer',
                Rule::exists('bidang', 'id_bidang'),
            ],
            'id_kategori_keuangan' => [
                'bail',
                'nullable',
                'integer',
                Rule::exists('kategori_keuangan', 'id_kategori_keuangan')
                    ->where('aktif', true)
                    ->whereIn('jenis', [$jenis, 'keduanya']),
            ],
            'nomor_nota' => ['nullable', 'string', 'max:100'],
        ] + ($jenis === 'masuk'
            ? ['status_pembayaran' => ['bail', 'required', 'in:lunas,belum_lunas']]
            : [
                'id_vendor' => [
                    'bail',
                    'nullable',
                    'integer',
                    Rule::exists('vendor', 'id_vendor'),
                ],
                'id_program_kerja' => [
                    'bail',
                    'nullable',
                    'integer',
                    Rule::exists('program_kerja', 'id_program_kerja')
                        ->whereNull('dihapus_pada')
                        ->whereNull('diarsipkan_pada'),
                ],
            ]);
    }

    private function pesan(): array
    {
        return [
            'tanggal.required'              => 'Tanggal wajib diisi.',
            'tanggal.date_format'           => 'Format tanggal tidak sah.',
            'id_rekening.required'          => 'Rekening wajib dipilih.',
            'id_rekening.integer'           => 'Rekening tidak tersedia.',
            'id_rekening.exists'            => 'Rekening tidak tersedia.',
            'nominal.required'              => 'Nominal wajib diisi.',
            'nominal.numeric'               => 'Nominal harus berupa angka.',
            'nominal.decimal'               => 'Nominal maksimal 2 angka di belakang koma.',
            'nominal.gt'                    => 'Nominal harus lebih dari 0.',
            'nominal.max'                   => 'Nominal terlalu besar.',
            'keterangan.required'           => 'Keterangan wajib diisi.',
            'keterangan.max'                => 'Keterangan maksimal 2000 karakter.',
            'id_bidang.integer'             => 'Bidang tidak tersedia.',
            'id_bidang.exists'              => 'Bidang tidak tersedia.',
            'id_vendor.integer'              => 'Vendor tidak tersedia.',
            'id_vendor.exists'               => 'Vendor tidak tersedia.',
            'id_program_kerja.integer'       => 'Program Kerja tidak tersedia.',
            'id_program_kerja.exists'        => 'Program Kerja tidak tersedia atau sudah tidak aktif.',
            'id_kategori_keuangan.integer'  => 'Kategori tidak tersedia.',
            'id_kategori_keuangan.exists'   => 'Kategori tidak tersedia.',
            'nomor_nota.max'                => 'Nomor nota maksimal 100 karakter.',
            'status_pembayaran.required'    => 'Status pembayaran wajib dipilih.',
            'status_pembayaran.in'          => 'Status pembayaran tidak tersedia.',
        ];
    }

    /**
     * Bandingkan nilai lama dan baru; hanya kolom yang berubah yang dikembalikan.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function selisih(object $lama, array $baru): array
    {
        $sebelum = [];
        $sesudah = [];

        foreach (self::KOLOM_UBAH as $kolom) {
            $nilaiLama = $lama->{$kolom};
            $nilaiBaru = $baru[$kolom];

            $sama = match ($kolom) {
                'nominal' => $this->normalNominal($nilaiLama) === $this->normalNominal($nilaiBaru),
                'tanggal' => substr((string) $nilaiLama, 0, 10) === (string) $nilaiBaru,
                'id_rekening', 'id_bidang', 'id_vendor', 'id_program_kerja', 'id_kategori_keuangan'
                          => ($nilaiLama === null ? null : (int) $nilaiLama) === $nilaiBaru,
                default   => $nilaiLama === $nilaiBaru,
            };

            if (! $sama) {
                $sebelum[$kolom] = $nilaiLama;
                $sesudah[$kolom] = $nilaiBaru;
            }
        }

        return [$sebelum, $sesudah];
    }

    /** Bentuk baku nominal (tanpa nol di depan, 2 angka desimal) untuk dibandingkan tanpa float. */
    private function normalNominal(mixed $nilai): string
    {
        [$bulat, $desimal] = array_pad(explode('.', ltrim((string) $nilai, '+'), 2), 2, '');
        $bulat = ltrim($bulat, '0');

        return ($bulat === '' ? '0' : $bulat) . '.' . str_pad(substr($desimal, 0, 2), 2, '0');
    }

    private function tolakTerkunci(Request $request, int $idTransaksi, string $statusPosting)
    {
        LogKeamanan::catat('ubah_transaksi_keuangan', 'ditolak', $request, Auth::id(), [
            'id_transaksi_keuangan' => $idTransaksi,
            'status_posting'        => $statusPosting,
        ]);

        return $this->balas($request, self::PESAN_TIDAK_DAPAT_DIUBAH, 409);
    }

    private function arahkanSetelahSimpan(string $jenis)
    {
        return $jenis === 'masuk'
            ? redirect()->route('keuangan.pemasukan.index')
            : redirect()->route('keuangan.pengeluaran.index');
    }

    private function balas(Request $request, string $pesan, int $status)
    {
        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan], $status);
        }

        return redirect()->back()->withInput()->with('galat', $pesan);
    }
}