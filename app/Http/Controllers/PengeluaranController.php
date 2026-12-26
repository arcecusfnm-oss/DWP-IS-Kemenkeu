<?php

namespace App\Http\Controllers;

use App\Support\PesanHasilSimpan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * T-024 (B-068): Pencatatan dan daftar pengeluaran organisasi.
 *
 * Akses  : hanya Bendahara (middleware ['auth', 'role:Bendahara'] di routes/web.php).
 * Aturan :
 * - Wajib: tanggal, id_rekening, nominal (> 0), keterangan.
 * - Opsional: id_bidang, id_kategori_keuangan (awal: Biaya Operasional), nomor_nota, id_vendor (B-097).
 * - Tersimpan dengan jenis 'keluar', status_posting 'belum_diposting', status_pembayaran kosong.
 */
class PengeluaranController extends Controller
{
    private const KATEGORI_AWAL = 'Biaya Operasional';

    public function index(Request $request)
    {
        if (! is_string($request->query("cari"))) {
            $request->query->remove("cari");
        }

        try {
            $pengeluaran = DB::table('transaksi_keuangan as t')
                ->join('rekening as r', 'r.id_rekening', '=', 't.id_rekening')
                ->leftJoin('bidang as b', 'b.id_bidang', '=', 't.id_bidang')
                ->leftJoin('kategori_keuangan as k', 'k.id_kategori_keuangan', '=', 't.id_kategori_keuangan')
                ->leftJoin('vendor as v', 'v.id_vendor', '=', 't.id_vendor')
                ->leftJoin('pengguna as pemosting', 'pemosting.id_pengguna', '=', 't.diposting_oleh')
                ->where('t.jenis', 'keluar')
                ->whereNull('t.dihapus_pada')
                ->when(! $request->boolean('tampilkan_batal'), function ($query) {
                    $query->where('t.status_posting', '!=', 'batal');
                })
                ->when($request->filled('cari'), function ($query) use ($request) {
                    $aman = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], trim((string) $request->input('cari')));
                    $query->where('t.keterangan', 'like', '%' . $aman . '%');
                })
                ->select([
                    't.id_transaksi_keuangan', 't.tanggal', 't.jenis', 't.keterangan',
                    't.nominal', 't.nomor_nota', 't.status_posting',
                    'r.id_rekening', 'r.nama_rekening',
                    'b.id_bidang', 'b.nama_bidang',
                    'k.id_kategori_keuangan', 'k.nama_kategori',
                    'v.id_vendor', 'v.nama_vendor',
                    't.diposting_pada', 'pemosting.nama_lengkap as nama_pemosting',
                ])
                ->orderByDesc('t.tanggal')
                ->orderByDesc('t.id_transaksi_keuangan')
                ->paginate(15)
                ->withQueryString();

            $totalPengeluaran = (float) DB::table('transaksi_keuangan')
                ->where('jenis', 'keluar')
                ->whereNull('dihapus_pada')
                ->where('status_posting', '!=', 'batal')
                ->sum('nominal');
        } catch (QueryException $e) {
            Log::error('Gagal memuat daftar pengeluaran organisasi', [
                'pelaku_id'    => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            abort(500, 'Daftar pengeluaran belum bisa dimuat. Silakan coba lagi.');
        }

        $pesan = $pengeluaran->total() === 0 ? 'Belum ada catatan pengeluaran.' : null;

        // Selama view T-025 belum ada, balas JSON.
        if ($request->expectsJson() || ! view()->exists('keuangan.pengeluaran.index')) {
            return response()->json([
                'data'             => $pengeluaran->items(),
                'total'            => $pengeluaran->total(),
                'halaman'          => $pengeluaran->currentPage(),
                'totalPengeluaran' => $totalPengeluaran,
                'pesan'            => $pesan,
            ]);
        }

        return view('keuangan.pengeluaran.index', compact('pengeluaran', 'totalPengeluaran', 'pesan'));
    }

    /** Data pilihan untuk formulir pengeluaran (dipakai T-025). */
    public function create()
    {
        $data = [
            'daftarRekening' => DB::table('rekening')->where('aktif', true)
                ->orderBy('id_rekening')->get(['id_rekening', 'nama_rekening', 'jenis']),
            'daftarBidang'   => DB::table('bidang')
                ->orderBy('nama_bidang')->get(['id_bidang', 'nama_bidang']),
            'daftarKategori' => DB::table('kategori_keuangan')->where('aktif', true)
                ->whereIn('jenis', ['keluar', 'keduanya'])
                ->orderBy('id_kategori_keuangan')->get(['id_kategori_keuangan', 'nama_kategori']),
            'daftarVendor'   => DB::table('vendor')
                ->orderBy('nama_vendor')->get(['id_vendor', 'nama_vendor']),
            'daftarProgramKerja' => DB::table('program_kerja')
                ->join('bidang', 'bidang.id_bidang', '=', 'program_kerja.id_bidang')
                ->whereNull('program_kerja.dihapus_pada')
                ->whereNull('program_kerja.diarsipkan_pada')
                ->orderBy('program_kerja.nama_program')
                ->get([
                    'program_kerja.id_program_kerja',
                    'program_kerja.id_bidang',
                    'program_kerja.nama_program',
                    'bidang.nama_bidang',
                ]),
            'idKategoriAwal' => $this->idKategoriAwal(),
        ];

        return view()->exists('keuangan.pengeluaran.tambah')
            ? view('keuangan.pengeluaran.tambah', $data)
            : response()->json($data);
    }

    public function store(Request $request)
    {
        if (! $request->filled('id_kategori_keuangan')) {
            $request->merge(['id_kategori_keuangan' => $this->idKategoriAwal()]);
        }

        $data = $request->validate([
            'tanggal'     => ['bail', 'required', 'date_format:Y-m-d'],
            'id_rekening' => ['bail', 'required', 'integer',
                Rule::exists('rekening', 'id_rekening')->where('aktif', true)],
            'nominal'     => ['bail', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999999999.99'],
            'keterangan'  => ['required', 'string', 'max:2000'],
            'id_bidang'   => ['bail', 'nullable', 'integer', Rule::exists('bidang', 'id_bidang')],
            'id_kategori_keuangan' => ['bail', 'nullable', 'integer',
                Rule::exists('kategori_keuangan', 'id_kategori_keuangan')
                    ->where('aktif', true)
                    ->whereIn('jenis', ['keluar', 'keduanya'])],
            'nomor_nota'  => ['nullable', 'string', 'max:100'],
            'id_vendor'   => ['bail', 'nullable', 'integer', Rule::exists('vendor', 'id_vendor')],
            'id_program_kerja' => [
                'bail',
                'nullable',
                'integer',
                Rule::exists('program_kerja', 'id_program_kerja')
                    ->whereNull('dihapus_pada')
                    ->whereNull('diarsipkan_pada'),
            ],
        ], [
            'tanggal.required'             => 'Tanggal wajib diisi.',
            'tanggal.date_format'          => 'Format tanggal tidak sah.',
            'id_rekening.required'         => 'Rekening wajib dipilih.',
            'id_rekening.integer'          => 'Rekening tidak tersedia.',
            'id_rekening.exists'           => 'Rekening tidak tersedia.',
            'nominal.required'             => 'Nominal wajib diisi.',
            'nominal.numeric'              => 'Nominal harus berupa angka.',
            'nominal.decimal'              => 'Nominal maksimal 2 angka di belakang koma.',
            'nominal.gt'                   => 'Nominal harus lebih dari 0.',
            'nominal.max'                  => 'Nominal terlalu besar.',
            'keterangan.required'          => 'Keterangan wajib diisi.',
            'keterangan.max'               => 'Keterangan maksimal 2000 karakter.',
            'id_bidang.integer'            => 'Bidang tidak tersedia.',
            'id_bidang.exists'             => 'Bidang tidak tersedia.',
            'id_kategori_keuangan.integer' => 'Kategori tidak tersedia.',
            'id_kategori_keuangan.exists'  => 'Kategori tidak tersedia.',
            'nomor_nota.max'               => 'Nomor nota maksimal 100 karakter.',
            'id_vendor.integer'            => 'Vendor tidak tersedia.',
            'id_vendor.exists'             => 'Vendor tidak tersedia.',
            'id_program_kerja.integer'      => 'Program Kerja tidak tersedia.',
            'id_program_kerja.exists'       => 'Program Kerja tidak tersedia atau sudah tidak aktif.',
        ]);

        $idProgramKerja = $data['id_program_kerja'] ?? null;

        if ($idProgramKerja !== null) {
            $programKerja = DB::table('program_kerja')
                ->where('id_program_kerja', $idProgramKerja)
                ->whereNull('dihapus_pada')
                ->whereNull('diarsipkan_pada')
                ->first(['id_bidang']);

            if (! $programKerja) {
                return $request->expectsJson()
                    ? response()->json(['pesan' => 'Program Kerja tidak tersedia.'], 422)
                    : redirect()->back()->withInput()->withErrors([
                        'id_program_kerja' => 'Program Kerja tidak tersedia.',
                    ]);
            }

            if (
                isset($data['id_bidang'])
                && (int) $data['id_bidang'] !== (int) $programKerja->id_bidang
            ) {
                return $request->expectsJson()
                    ? response()->json(['pesan' => 'Bidang harus sesuai dengan Program Kerja.'], 422)
                    : redirect()->back()->withInput()->withErrors([
                        'id_program_kerja' => 'Bidang yang dipilih tidak sesuai dengan Program Kerja.',
                    ]);
            }

            $data['id_bidang'] = (int) $programKerja->id_bidang;
        }

        try {
            $idTransaksi = DB::table('transaksi_keuangan')->insertGetId([
                'tanggal'              => $data['tanggal'],
                'id_rekening'          => (int) $data['id_rekening'],
                'jenis'                => 'keluar',
                'keterangan'           => trim($data['keterangan']),
                'nominal'              => $data['nominal'],
                'status_pembayaran'    => null,
                'id_bidang'            => isset($data['id_bidang']) ? (int) $data['id_bidang'] : null,
                'id_program_kerja'     => $idProgramKerja,
                'id_kategori_keuangan' => isset($data['id_kategori_keuangan']) ? (int) $data['id_kategori_keuangan'] : null,
                'nomor_nota'           => trim((string) ($data['nomor_nota'] ?? '')) ?: null,
                'id_vendor'            => isset($data['id_vendor']) ? (int) $data['id_vendor'] : null,
                'status_posting'       => 'belum_diposting',
                'dicatat_oleh'         => Auth::id(),
                'created_at'           => now(),
                'updated_at'           => now(),
            ], 'id_transaksi_keuangan');
        } catch (QueryException $e) {
            Log::error('Gagal menyimpan transaksi pengeluaran', [
                'pelaku_id'    => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return $request->expectsJson()
                ? response()->json(['pesan' => PesanHasilSimpan::GAGAL], 500)
                : redirect()->back()->withInput()->with('galat', PesanHasilSimpan::GAGAL);
        }

        Log::info('Pengeluaran organisasi dicatat', [
            'pelaku_id'             => Auth::id(),
            'pelaku_username'       => Auth::user()?->nama_pengguna,
            'peran'                 => Auth::user()?->peran?->nama_peran,
            'id_transaksi_keuangan' => $idTransaksi,
            'dicatat_pada'          => now()->toDateTimeString(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan'                 => PesanHasilSimpan::SUKSES,
                'id_transaksi_keuangan' => $idTransaksi,
                'jenis'                 => 'keluar',
                'status_posting'        => 'belum_diposting',
            ], 201);
        }

        return redirect()->route('keuangan.pengeluaran.index')->with('sukses', PesanHasilSimpan::SUKSES);
    }

    private function idKategoriAwal(): ?int
    {
        $id = DB::table('kategori_keuangan')
            ->where('nama_kategori', self::KATEGORI_AWAL)
            ->where('aktif', true)
            ->whereIn('jenis', ['keluar', 'keduanya'])
            ->value('id_kategori_keuangan');

        return $id ? (int) $id : null;
    }
}