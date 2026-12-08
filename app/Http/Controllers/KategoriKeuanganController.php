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
use Illuminate\Validation\ValidationException;

/**
 * T-003 (B-092): Tambah dan daftar kategori transaksi (mata anggaran).
 *
 * Akses  : hanya Bendahara (dijaga middleware ['auth', 'role:Bendahara'] di routes/web.php).
 * Aturan :
 * - Kolom wajib: nama_kategori (unik, maksimal 100 karakter) dan jenis (masuk, keluar, keduanya).
 * - Kategori baru selalu tersimpan aktif, jadi langsung muncul pada pilihan
 *   mata anggaran formulir transaksi sesuai jenisnya (AC B-092 #2).
 */
class KategoriKeuanganController extends Controller
{
    public const DAFTAR_JENIS = ['masuk', 'keluar', 'keduanya'];

    private const PESAN_NAMA_SUDAH_ADA = 'Nama kategori sudah ada.';

    /**
     * Daftar kategori transaksi beserta formulir tambah (AC B-092 #1, #7).
     */
    public function index(Request $request)
    {
        try {
            $kategori = DB::table('kategori_keuangan')
                ->select(['id_kategori_keuangan', 'nama_kategori', 'jenis', 'aktif'])
                ->orderBy('nama_kategori')
                ->orderBy('id_kategori_keuangan')
                ->paginate(15)
                ->withQueryString();
        } catch (QueryException $e) {
            Log::error('Gagal memuat daftar kategori keuangan', [
                'pelaku_id'    => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            abort(500, 'Daftar kategori belum bisa dimuat. Silakan coba lagi.');
        }

        $pesan = $kategori->total() === 0
            ? 'Belum ada kategori transaksi.'
            : null;

        if ($request->expectsJson()) {
            return response()->json([
                'data'    => collect($kategori->items())->map(fn ($item) => [
                    'id_kategori_keuangan' => (int) $item->id_kategori_keuangan,
                    'nama_kategori'        => $item->nama_kategori,
                    'jenis'                => $item->jenis,
                    'aktif'                => (bool) $item->aktif,
                ])->all(),
                'total'   => $kategori->total(),
                'halaman' => $kategori->currentPage(),
                'pesan'   => $pesan,
            ]);
        }

        return view('keuangan.kategori.index', [
            'kategori'    => $kategori,
            'daftarJenis' => self::DAFTAR_JENIS,
            'pesan'       => $pesan,
        ]);
    }

    /**
     * T-003 (B-092): Simpan kategori transaksi baru.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_kategori' => [
                'bail',
                'required',
                'string',
                'max:100',
                Rule::unique('kategori_keuangan', 'nama_kategori'),
            ],
            'jenis' => ['bail', 'required', 'string', Rule::in(self::DAFTAR_JENIS)],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.string'   => 'Nama kategori tidak sah.',
            'nama_kategori.max'      => 'Nama kategori maksimal 100 karakter.',
            'nama_kategori.unique'   => self::PESAN_NAMA_SUDAH_ADA,
            'jenis.required'         => 'Jenis kategori wajib dipilih.',
            'jenis.string'           => 'Jenis kategori tidak tersedia.',
            'jenis.in'               => 'Jenis kategori tidak tersedia.',
        ]);

        $nama = trim($data['nama_kategori']);

        try {
            $idKategori = DB::table('kategori_keuangan')->insertGetId([
                'nama_kategori' => $nama,
                'jenis'         => $data['jenis'],
                'aktif'         => true,
                'created_at'    => now(),
                'updated_at'    => now(),
            ], 'id_kategori_keuangan');
        } catch (QueryException $e) {
            // Dua permintaan bersamaan dengan nama sama: indeks unik menolak yang kedua.
            if ((string) $e->getCode() === '23000') {
                throw ValidationException::withMessages([
                    'nama_kategori' => self::PESAN_NAMA_SUDAH_ADA,
                ]);
            }

            Log::error('Gagal menyimpan kategori keuangan', [
                'pelaku_id'    => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, PesanHasilSimpan::GAGAL, 500);
        }

        // AC B-092 #5: catat waktu, pelaku (ID acak), dan ID kategori.
        LogKeamanan::catat('tambah_kategori_keuangan', 'berhasil', $request, Auth::id(), [
            'peran'                => Auth::user()?->peran?->nama_peran,
            'id_kategori_keuangan' => $idKategori,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan'                => PesanHasilSimpan::SUKSES,
                'id_kategori_keuangan' => $idKategori,
                'nama_kategori'        => $nama,
                'jenis'                => $data['jenis'],
                'aktif'                => true,
            ], 201);
        }

        return redirect()
            ->route('keuangan.kategori.index')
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
