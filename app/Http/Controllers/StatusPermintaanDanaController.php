<?php

namespace App\Http\Controllers;

use App\Support\LogKeamanan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * T-108 (B-063 / US-132): status dan riwayat status permintaan dana untuk Anggota Bidang.
 *
 * Akses  : Pimpinan Bidang dan Anggota Bidang untuk daftar; Anggota Bidang untuk riwayat & ubah.
 * Aturan :
 * - Daftar hanya memuat permintaan dana milik bidang akun yang login (dicek di server dari akun login);
 *   id_bidang dari request tidak pernah dibaca.
 * - Riwayat permintaan bidang lain ditolak 403 (dan dicatat di log); tidak ada -> 404.
 * - Riwayat disusun dari kolom waktu pada tabel permintaan_dana (belum ada tabel riwayat khusus).
 *   'selesai' dan 'dibatalkan' memakai updated_at karena tidak punya kolom waktu sendiri.
 * - Hanya nama lengkap yang ditampilkan; username dan data akun tidak ikut.
 */
class StatusPermintaanDanaController extends Controller
{
    private const AKSI_LOG = 'lihat_status_permintaan_dana';

    /** Daftar permintaan dana bidang sendiri, dengan filter status opsional. */
    public function index(Request $request)
    {
        $idBidang = $this->idBidangAkun();

        if (! $idBidang) {
            LogKeamanan::catat(self::AKSI_LOG, 'ditolak', $request, Auth::id(), [
                'alasan' => 'akun_tanpa_bidang',
            ]);

            abort(403, 'Akun Anda belum terhubung dengan bidang.');
        }

        $data = $request->validate([
            'status' => ['nullable', 'string', Rule::in(DaftarPermintaanDanaController::DAFTAR_STATUS)],
        ], [
            'status.string' => 'Status tidak dikenal.',
            'status.in'     => 'Status tidak dikenal.',
        ]);

        $status = $data['status'] ?? null;

        try {
            $permintaan = DB::table('permintaan_dana as p')
                ->join('kegiatan as k', 'k.id_kegiatan', '=', 'p.id_kegiatan')
                ->join('kategori_keuangan as kk', 'kk.id_kategori_keuangan', '=', 'p.id_kategori_keuangan')
                ->join('pengguna as u', 'u.id_pengguna', '=', 'p.diajukan_oleh')
                ->where('p.id_bidang', $idBidang)
                ->when($status, fn ($q) => $q->where('p.status', $status))
                ->select([
                    'p.id_permintaan_dana', 'p.tanggal', 'p.nomor_nota', 'p.nominal',
                    'p.peruntukan', 'p.status', 'p.created_at',
                    'p.alasan_penolakan', 'p.catatan_pengembalian',
                    'k.id_kegiatan', 'k.nama_kegiatan',
                    'kk.id_kategori_keuangan', 'kk.nama_kategori',
                    'u.nama_lengkap as nama_pengaju',
                ])
                ->orderByDesc('p.tanggal')
                ->orderByDesc('p.id_permintaan_dana')
                ->paginate(15)
                ->withQueryString();

            $ringkasanStatus = DB::table('permintaan_dana')
                ->where('id_bidang', $idBidang)
                ->select('status', DB::raw('count(*) as jumlah'))
                ->groupBy('status')
                ->pluck('jumlah', 'status');

            $namaBidang = DB::table('bidang')->where('id_bidang', $idBidang)->value('nama_bidang');

            $namaPeran = DB::table('pengguna as u')
                ->join('peran as r', 'r.id_peran', '=', 'u.id_peran')
                ->where('u.id_pengguna', Auth::id())
                ->value('r.nama_peran');
        } catch (QueryException $e) {
            Log::error('Gagal memuat status permintaan dana', [
                'pelaku_id'    => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            abort(500, 'Status permintaan dana belum bisa dimuat. Silakan coba lagi.');
        }

        $pesan = $permintaan->total() === 0 ? 'Belum ada permintaan dana' : null;

        // Selama view-nya belum ada, balas JSON.
        if ($request->expectsJson() || ! view()->exists('permintaan-dana.saya')) {
            return response()->json([
                'data'            => $permintaan->items(),
                'total'           => $permintaan->total(),
                'halaman'         => $permintaan->currentPage(),
                'status'          => $status,
                'daftarStatus'    => DaftarPermintaanDanaController::DAFTAR_STATUS,
                'ringkasanStatus' => $ringkasanStatus,
                'namaBidang'      => $namaBidang,
                'pesan'           => $pesan,
            ]);
        }

        return view('permintaan-dana.saya', [
            'permintaan'      => $permintaan,
            'status'          => $status,
            'daftarStatus'    => DaftarPermintaanDanaController::DAFTAR_STATUS,
            'ringkasanStatus' => $ringkasanStatus,
            'namaBidang'      => $namaBidang,
            'pesan'           => $pesan,
            'bisaUbah'        => $namaPeran === 'Anggota Bidang',
        ]);
    }

    /** Halaman formulir ubah permintaan dana (T-119 / B-086). */
    public function edit(Request $request, int $idPermintaan)
    {
        $idBidang = $this->idBidangAkun();

        if (! $idBidang) {
            LogKeamanan::catat('ubah_permintaan_dana', 'ditolak', $request, Auth::id(), [
                'alasan' => 'akun_tanpa_bidang',
            ]);

            abort(403, 'Akun Anda belum terhubung dengan bidang.');
        }

        try {
            $permintaan = DB::table('permintaan_dana as p')
                ->join('pengguna as u', 'u.id_pengguna', '=', 'p.diajukan_oleh')
                ->where('p.id_permintaan_dana', $idPermintaan)
                ->first([
                    'p.*',
                    'u.nama_lengkap as nama_pengaju',
                ]);

            if (! $permintaan || (int) $permintaan->id_bidang !== (int) $idBidang) {
                abort(404, 'Permintaan dana tidak ditemukan.');
            }

            if (! in_array(strtolower((string) $permintaan->status), ['diajukan', 'dikembalikan'], true)) {
                return redirect()
                    ->route('permintaan-dana.saya')
                    ->with('galat', 'Permintaan dana tidak dapat diubah karena statusnya bukan diajukan atau dikembalikan.');
            }

            $namaBidang = DB::table('bidang')->where('id_bidang', $idBidang)->value('nama_bidang');

            $daftarKegiatan = DB::table('kegiatan as k')
                ->join('program_kerja as pk', 'pk.id_program_kerja', '=', 'k.id_program_kerja')
                ->where('pk.id_bidang', $idBidang)
                ->whereNull('k.dihapus_pada')
                ->whereNull('pk.dihapus_pada')
                ->orderBy('k.nama_kegiatan')
                ->get(['k.id_kegiatan', 'k.nama_kegiatan', 'pk.nama_program', 'pk.status as status_program']);

            $daftarKategori = DB::table('kategori_keuangan')
                ->where('aktif', true)
                ->whereIn('jenis', ['keluar', 'keduanya'])
                ->orderBy('nama_kategori')
                ->get(['id_kategori_keuangan', 'nama_kategori']);
        } catch (QueryException $e) {
            Log::error('Gagal memuat halaman ubah permintaan dana', [
                'pelaku_id'          => Auth::id(),
                'id_permintaan_dana' => $idPermintaan,
                'kode_galat'         => $e->getCode(),
                'dicatat_pada'       => now()->toDateTimeString(),
            ]);

            abort(500, 'Halaman ubah permintaan dana belum bisa dimuat. Silakan coba lagi.');
        }

        return view('permintaan-dana.ubah', [
            'permintaan'     => $permintaan,
            'namaBidang'     => $namaBidang,
            'daftarKegiatan' => $daftarKegiatan,
            'daftarKategori' => $daftarKategori,
        ]);
    }

    /** Status saat ini dan riwayat status satu permintaan dana milik bidang sendiri. */
    public function riwayat(Request $request, int $idPermintaan)
    {
        $idBidang = $this->idBidangAkun();

        if (! $idBidang) {
            LogKeamanan::catat('lihat_riwayat_permintaan_dana', 'ditolak', $request, Auth::id(), [
                'alasan' => 'akun_tanpa_bidang',
            ]);

            abort(403, 'Akun Anda belum terhubung dengan bidang.');
        }

        try {
            $p = DB::table('permintaan_dana as p')
                ->join('kegiatan as k', 'k.id_kegiatan', '=', 'p.id_kegiatan')
                ->join('kategori_keuangan as kk', 'kk.id_kategori_keuangan', '=', 'p.id_kategori_keuangan')
                ->where('p.id_permintaan_dana', $idPermintaan)
                ->first([
                    'p.*', 'k.nama_kegiatan', 'kk.nama_kategori',
                ]);

            if ($p && (int) $p->id_bidang === (int) $idBidang) {
                $idPelaku = array_values(array_unique(array_filter([
                    $p->diajukan_oleh, $p->diverifikasi_oleh, $p->ditolak_oleh,
                    $p->dikembalikan_oleh, $p->dicairkan_oleh,
                ])));

                $nama = DB::table('pengguna')
                    ->whereIn('id_pengguna', $idPelaku)
                    ->pluck('nama_lengkap', 'id_pengguna');
            }
        } catch (QueryException $e) {
            Log::error('Gagal memuat riwayat status permintaan dana', [
                'pelaku_id'    => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            abort(500, 'Riwayat status belum bisa dimuat. Silakan coba lagi.');
        }

        if (! $p) {
            abort(404, 'Permintaan dana tidak ditemukan.');
        }

        if ((int) $p->id_bidang !== (int) $idBidang) {
            LogKeamanan::catat('lihat_riwayat_permintaan_dana', 'ditolak', $request, Auth::id(), [
                'alasan'             => 'permintaan_bidang_lain',
                'id_permintaan_dana' => (int) $p->id_permintaan_dana,
                'id_bidang_akun'     => (int) $idBidang,
            ]);

            abort(403, 'Anda tidak memiliki hak akses.');
        }

        return response()->json([
            'permintaan' => [
                'id_permintaan_dana' => (int) $p->id_permintaan_dana,
                'tanggal'            => $p->tanggal,
                'nomor_nota'         => $p->nomor_nota,
                'nominal'            => $p->nominal,
                'peruntukan'         => $p->peruntukan,
                'nama_kegiatan'      => $p->nama_kegiatan,
                'nama_kategori'      => $p->nama_kategori,
            ],
            'statusSaatIni' => $p->status,
            'riwayat'       => $this->susunRiwayat($p, $nama),
        ]);
    }

    /** Urutan logis: diajukan, keputusan Bendahara, pencairan, penutupan. */
    private function susunRiwayat(object $p, $nama): array
    {
        $riwayat = [[
            'status'     => 'diajukan',
            'waktu'      => $p->created_at,
            'oleh'       => $nama[$p->diajukan_oleh] ?? null,
            'keterangan' => null,
        ]];

        if ($p->diverifikasi_pada) {
            $riwayat[] = [
                'status'     => 'disetujui',
                'waktu'      => $p->diverifikasi_pada,
                'oleh'       => $nama[$p->diverifikasi_oleh] ?? null,
                'keterangan' => null,
            ];
        }

        if ($p->ditolak_pada) {
            $riwayat[] = [
                'status'     => 'ditolak',
                'waktu'      => $p->ditolak_pada,
                'oleh'       => $nama[$p->ditolak_oleh] ?? null,
                'keterangan' => $p->alasan_penolakan,
            ];
        }

        if ($p->dikembalikan_pada) {
            $riwayat[] = [
                'status'     => 'dikembalikan',
                'waktu'      => $p->dikembalikan_pada,
                'oleh'       => $nama[$p->dikembalikan_oleh] ?? null,
                'keterangan' => $p->catatan_pengembalian,
            ];
        }

        if ($p->dicairkan_oleh !== null || $p->tanggal_pencairan !== null) {
            $riwayat[] = [
                'status'           => 'dicairkan',
                'waktu'            => $p->tanggal_pencairan,
                'oleh'             => $nama[$p->dicairkan_oleh] ?? null,
                'keterangan'       => null,
                'jumlah_dicairkan' => $p->jumlah_dicairkan,
            ];
        }

        if (in_array($p->status, ['selesai', 'dibatalkan'], true)) {
            $riwayat[] = [
                'status'     => $p->status,
                'waktu'      => $p->updated_at,
                'oleh'       => null,
                'keterangan' => null,
            ];
        }

        return $riwayat;
    }

    private function idBidangAkun(): ?int
    {
        $id = DB::table('pengguna')
            ->where('id_pengguna', Auth::id())
            ->whereNull('dihapus_pada')
            ->value('id_bidang');

        return $id ? (int) $id : null;
    }
}