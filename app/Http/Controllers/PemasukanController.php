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
 * T-162 (B-067): Pencatatan dan daftar pemasukan organisasi.
 * T-024 (B-068): Status pembayaran (lunas / belum_lunas).
 *
 * Akses  : hanya Bendahara (dijaga middleware ['auth', 'role:Bendahara'] di routes/web.php).
 * Aturan :
 * - Kolom wajib: tanggal, id_rekening, nominal (> 0), keterangan, status_pembayaran.
 * - Kolom opsional: id_bidang, id_kategori_keuangan, nomor_nota.
 * - Tersimpan dengan jenis = 'masuk' dan status_posting = 'belum_diposting'.
 */
class PemasukanController extends Controller
{
    /**
     * Daftar pemasukan organisasi (AC B-067 #2, #4, #6).
     */
    public function index(Request $request)
    {
        if (! is_string($request->query("cari"))) {
            $request->query->remove("cari");
        }

        try {
            $pemasukan = DB::table('transaksi_keuangan')
                ->join('rekening', 'rekening.id_rekening', '=', 'transaksi_keuangan.id_rekening')
                ->leftJoin('bidang', 'bidang.id_bidang', '=', 'transaksi_keuangan.id_bidang')
                ->leftJoin('kategori_keuangan', 'kategori_keuangan.id_kategori_keuangan', '=', 'transaksi_keuangan.id_kategori_keuangan')
                ->leftJoin('pengguna as pemosting', 'pemosting.id_pengguna', '=', 'transaksi_keuangan.diposting_oleh')
                ->where('transaksi_keuangan.jenis', 'masuk')
                ->whereNull('transaksi_keuangan.dihapus_pada')
                ->when(! $request->boolean('tampilkan_batal'), function ($query) {
                    $query->where('transaksi_keuangan.status_posting', '!=', 'batal');
                })
                ->when($request->filled('cari'), function ($query) use ($request) {
                    $aman = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], trim((string) $request->input('cari')));
                    $query->where('transaksi_keuangan.keterangan', 'like', '%' . $aman . '%');
                })
                ->select([
                    'transaksi_keuangan.id_transaksi_keuangan',
                    'transaksi_keuangan.tanggal',
                    'transaksi_keuangan.jenis',
                    'transaksi_keuangan.keterangan',
                    'transaksi_keuangan.nominal',
                    'transaksi_keuangan.nomor_nota',
                    'transaksi_keuangan.status_posting',
                    'rekening.id_rekening',
                    'rekening.nama_rekening',
                    'bidang.id_bidang',
                    'bidang.nama_bidang',
                    'kategori_keuangan.id_kategori_keuangan',
                    'kategori_keuangan.nama_kategori',
                    'transaksi_keuangan.status_pembayaran',
                    'transaksi_keuangan.diposting_pada',
                    'pemosting.nama_lengkap as nama_pemosting',
                ])
                ->orderByDesc('transaksi_keuangan.tanggal')
                ->orderByDesc('transaksi_keuangan.id_transaksi_keuangan')
                ->paginate(15)
                ->withQueryString();

            $totalPemasukan = (float) DB::table('transaksi_keuangan')
                ->where('jenis', 'masuk')
                ->whereNull('dihapus_pada')
                ->where('status_posting', '!=', 'batal')
                ->sum('nominal');
        } catch (QueryException $e) {
            Log::error('Gagal memuat daftar pemasukan organisasi', [
                'pelaku_id'    => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            abort(500, 'Daftar pemasukan belum bisa dimuat. Silakan coba lagi.');
        }

        $pesan = $pemasukan->total() === 0
            ? 'Belum ada catatan pemasukan.'
            : null;

        if ($request->expectsJson()) {
            return response()->json([
                'data'           => $pemasukan->items(),
                'total'          => $pemasukan->total(),
                'halaman'        => $pemasukan->currentPage(),
                'totalPemasukan' => $totalPemasukan,
                'pesan'          => $pesan,
            ]);
        }

        return view('keuangan.pemasukan.index', [
            'pemasukan'      => $pemasukan,
            'totalPemasukan' => $totalPemasukan,
            'pesan'          => $pesan,
        ]);
    }

    /**
     * Tampilkan formulir pencatatan pemasukan organisasi (AC B-067 #1).
     */
    public function create()
    {
        try {
            $daftarRekening = DB::table('rekening')
                ->where('aktif', true)
                ->orderBy('id_rekening')
                ->get(['id_rekening', 'nama_rekening', 'jenis']);

            $daftarBidang = DB::table('bidang')
                ->orderBy('nama_bidang')
                ->get(['id_bidang', 'nama_bidang']);

            $daftarKategori = DB::table('kategori_keuangan')
                ->where('aktif', true)
                ->whereIn('jenis', ['masuk', 'keduanya'])
                ->orderBy('id_kategori_keuangan')
                ->get(['id_kategori_keuangan', 'nama_kategori']);
        } catch (QueryException $e) {
            Log::error('Gagal memuat pilihan formulir pemasukan', [
                'pelaku_id'    => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            abort(500, 'Formulir pemasukan belum bisa dimuat. Silakan coba lagi.');
        }

        return view('keuangan.pemasukan.tambah', [
            'daftarRekening' => $daftarRekening,
            'daftarBidang'   => $daftarBidang,
            'daftarKategori' => $daftarKategori,
        ]);
    }

    /**
     * T-162 (B-067): Simpan catatan pemasukan organisasi baru.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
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
                    ->whereIn('jenis', ['masuk', 'keduanya']),
            ],
            'nomor_nota' => ['nullable', 'string', 'max:100'],
            'status_pembayaran' => ['bail', 'required', 'in:lunas,belum_lunas'],
        ], [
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
            'id_kategori_keuangan.integer'  => 'Kategori tidak tersedia.',
            'id_kategori_keuangan.exists'   => 'Kategori tidak tersedia.',
            'nomor_nota.max'                => 'Nomor nota maksimal 100 karakter.',
            'status_pembayaran.required'    => 'Status pembayaran wajib dipilih.',
            'status_pembayaran.in'          => 'Status pembayaran tidak tersedia.',
        ]);

        try {
            $idTransaksi = DB::table('transaksi_keuangan')->insertGetId([
                'tanggal'              => $data['tanggal'],
                'id_rekening'          => (int) $data['id_rekening'],
                'jenis'                => 'masuk',
                'keterangan'           => trim($data['keterangan']),
                'nominal'              => $data['nominal'],
                'id_bidang'            => isset($data['id_bidang']) ? (int) $data['id_bidang'] : null,
                'id_kategori_keuangan' => isset($data['id_kategori_keuangan']) ? (int) $data['id_kategori_keuangan'] : null,
                'nomor_nota'           => isset($data['nomor_nota']) && trim($data['nomor_nota']) !== ''
                    ? trim($data['nomor_nota'])
                    : null,
                'status_posting'       => 'belum_diposting',
                'status_pembayaran'    => $data['status_pembayaran'],
                'dicatat_oleh'         => Auth::id(),
                'created_at'           => now(),
                'updated_at'           => now(),
            ], 'id_transaksi_keuangan');
        } catch (QueryException $e) {
            Log::error('Gagal menyimpan transaksi pemasukan', [
                'pelaku_id'    => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, PesanHasilSimpan::GAGAL, 500);
        }

        // AC B-067 #5: catat waktu, pelaku, dan ID transaksi tanpa data sensitif.
        Log::info('Pemasukan organisasi dicatat', [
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
                'jenis'                 => 'masuk',
                'status_posting'        => 'belum_diposting',
                'status_pembayaran'     => $data['status_pembayaran'],
            ], 201);
        }

        return redirect()
            ->route('keuangan.pemasukan.index')
            ->with('sukses', PesanHasilSimpan::SUKSES);
    }

    private function gagal(Request $request, string $pesan, int $status)
    {
        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan], $status);
        }

        return redirect()->back()->withInput()->with('galat', $pesan);
    }
}