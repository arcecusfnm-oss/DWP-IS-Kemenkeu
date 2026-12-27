<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DokumentasiLaporan;
use App\Support\LogKeamanan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * B-060 (T-070): pemeriksaan laporan kegiatan oleh Admin.
 *
 * Akses  : hanya Admin (middleware role di routes/web.php).
 * Antrean: laporan berstatus Terkirim.
 * Tandai : Terkirim menjadi Diperiksa; pemeriksa dan waktu disimpan dan dicatat di log.
 * Foto   : dari tabel dokumentasi_laporan (B-058, T-017).
 */
class PemeriksaanLaporanController extends Controller
{
    private const STATUS_ANTREAN = 'Terkirim';
    private const STATUS_SELESAI = 'Diperiksa';

    // Antrean: yang paling lama menunggu di atas.
    public function index()
    {
        try {
            $laporan = DB::table('laporan_kegiatan as l')
                ->join('bidang as b', 'b.id_bidang', '=', 'l.id_bidang')
                ->leftJoin('kegiatan as k', 'k.id_kegiatan', '=', 'l.id_kegiatan')
                ->where('l.status', self::STATUS_ANTREAN)
                ->orderBy('l.dikirim_pada')
                ->orderBy('l.id_laporan_kegiatan')
                ->select([
                    'l.id_laporan_kegiatan',
                    'l.judul_kegiatan',
                    'l.tanggal_kegiatan',
                    'l.status',
                    'l.dikirim_pada',
                    'b.id_bidang',
                    'b.nama_bidang',
                    'k.nama_kegiatan',
                ])
                ->whereNull('l.diarsipkan_pada')
                ->paginate(10)
                ->withQueryString();
        } catch (QueryException $e) {
            Log::error('Gagal memuat antrean pemeriksaan laporan', [
                'admin_id'     => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => 'Antrean laporan belum bisa dimuat. Silakan coba lagi.'], 500);
        }

        return response()->json($laporan);
    }


    /**
     * B-075 (T-161): Daftar kegiatan yang sudah selesai,
     * tetapi belum memiliki laporan aktif berstatus Terkirim.
     * Akses dibatasi untuk Admin melalui middleware route.
     */
    public function kegiatanBelumLaporanTerkirim(Request $request)
    {
        try {
            $data = DB::table('kegiatan as k')
                ->join('program_kerja as pk', 'pk.id_program_kerja', '=', 'k.id_program_kerja')
                ->join('bidang as b', 'b.id_bidang', '=', 'pk.id_bidang')
                ->whereDate('k.tanggal_selesai', '<', now('Asia/Jakarta')->toDateString())
                ->whereNull('k.dihapus_pada')
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('laporan_kegiatan as l')
                        ->whereColumn('l.id_kegiatan', 'k.id_kegiatan')
                        ->whereIn('l.status', ['Terkirim', 'Diperiksa']);
                })
                ->orderBy('k.tanggal_selesai')
                ->orderBy('k.id_kegiatan')
                ->addSelect([
                    'status_laporan' => DB::table('laporan_kegiatan as l')
                        ->select('l.status')
                        ->whereColumn('l.id_kegiatan', 'k.id_kegiatan')
                        ->whereNull('l.diarsipkan_pada')
                        ->orderByDesc('l.updated_at')
                        ->orderByDesc('l.id_laporan_kegiatan')
                        ->limit(1),
                ])
                ->select([
                    'k.id_kegiatan',
                    'k.nama_kegiatan',
                    'k.tanggal_mulai',
                    'k.tanggal_selesai',
                    'pk.id_program_kerja',
                    'pk.nama_program',
                    'b.id_bidang',
                    'b.nama_bidang',
                ])
                ->get();

            LogKeamanan::catat(
                'daftar_kegiatan_belum_laporan_terkirim',
                'berhasil',
                $request,
                (int) Auth::id(),
                ['total' => $data->count()]
            );
        } catch (QueryException $e) {
            Log::error('Gagal memuat daftar kegiatan belum memiliki laporan terkirim', [
                'admin_id'     => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            LogKeamanan::catat(
                'daftar_kegiatan_belum_laporan_terkirim',
                'gagal',
                $request,
                (int) Auth::id(),
                ['kode_galat' => $e->getCode()]
            );

            return response()->json([
                'pesan' => 'Daftar kegiatan belum bisa dimuat. Silakan coba lagi.',
            ], 500);
        }

        return response()->json([
            'data'  => $data,
            'total' => $data->count(),
        ]);
    }

    // Detail laporan Terkirim untuk diperiksa (AC 1).
    public function show(int $id)
    {
        try {
            $laporan = DB::table('laporan_kegiatan as l')
                ->join('bidang as b', 'b.id_bidang', '=', 'l.id_bidang')
                ->leftJoin('kegiatan as k', 'k.id_kegiatan', '=', 'l.id_kegiatan')
                ->leftJoin('pengguna as p', 'p.id_pengguna', '=', 'l.dikirim_oleh')
                ->where('l.id_laporan_kegiatan', $id)
                ->where('l.status', self::STATUS_ANTREAN)
                ->first([
                    'l.id_laporan_kegiatan',
                    'l.judul_kegiatan',
                    'l.tanggal_kegiatan',
                    'l.penjelasan_singkat',
                    'l.status',
                    'l.dikirim_pada',
                    'b.id_bidang',
                    'b.nama_bidang',
                    'k.nama_kegiatan',
                    'p.nama_lengkap as nama_pengirim',
                ]);

            $foto = $laporan ? DokumentasiLaporan::daftar($id) : [];
        } catch (QueryException $e) {
            Log::error('Gagal memuat detail pemeriksaan laporan', [
                'admin_id'            => Auth::id(),
                'id_laporan_kegiatan' => $id,
                'kode_galat'          => $e->getCode(),
                'dicatat_pada'        => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => 'Detail laporan belum bisa dimuat. Silakan coba lagi.'], 500);
        }

        if (! $laporan) {
            return response()->json(['pesan' => 'Laporan tidak ditemukan.'], 404);
        }

        return response()->json([
            'laporan' => $laporan,
            'foto'    => $foto,
        ]);
    }

    /**
     * T-102 (B-074): Admin mengembalikan laporan untuk diperbaiki.
     */
    public function kembalikan(Request $request, int $id)
    {
        $catatanInput = $request->input('catatan');

        if (! is_string($catatanInput)) {
            return response()->json([
                'pesan' => 'Alasan pengembalian laporan wajib diisi.',
            ], 422);
        }

        $catatan = trim($catatanInput);

        if ($catatan === '') {
            return response()->json([
                'pesan' => 'Alasan pengembalian laporan wajib diisi.',
            ], 422);
        }

        $adminId = Auth::id();

        try {
            $hasil = DB::transaction(function () use ($id, $adminId, $catatan) {
                $laporan = DB::table('laporan_kegiatan')
                    ->where('id_laporan_kegiatan', $id)
                    ->lockForUpdate()
                    ->first();

                if (! $laporan) {
                    return ['status' => 'tidak_ditemukan'];
                }

                if ($laporan->status !== self::STATUS_ANTREAN) {
                    return ['status' => 'status_salah'];
                }

                $waktu = now();

                DB::table('laporan_kegiatan')
                    ->where('id_laporan_kegiatan', $id)
                    ->update([
                        'status'           => 'Dikembalikan',
                        'dikembalikan_oleh' => $adminId,
                        'dikembalikan_pada' => $waktu,
                        'catatan'           => $catatan,
                        'updated_at'        => $waktu,
                    ]);

                return [
                    'status'  => 'berhasil',
                    'id_bidang' => $laporan->id_bidang,
                    'waktu'   => $waktu,
                ];
            });
        } catch (QueryException $e) {
            Log::error('Gagal mengembalikan laporan kegiatan', [
                'admin_id'            => $adminId,
                'id_laporan_kegiatan' => $id,
                'kode_galat'          => $e->getCode(),
                'dicatat_pada'        => now()->toDateTimeString(),
            ]);

            return response()->json([
                'pesan' => 'Laporan gagal dikembalikan. Silakan coba lagi.',
            ], 500);
        }

        if ($hasil['status'] === 'tidak_ditemukan') {
            return response()->json([
                'pesan' => 'Laporan tidak ditemukan.',
            ], 404);
        }

        if ($hasil['status'] === 'status_salah') {
            return response()->json([
                'pesan' => 'Hanya laporan berstatus Terkirim yang dapat dikembalikan.',
            ], 422);
        }

        Log::info('Laporan kegiatan dikembalikan', [
            'admin_id'            => $adminId,
            'id_laporan_kegiatan' => $id,
            'id_bidang'           => $hasil['id_bidang'],
            'dicatat_pada'        => $hasil['waktu']->toDateTimeString(),
        ]);

        return response()->json([
            'pesan'               => 'Laporan berhasil dikembalikan.',
            'id_laporan_kegiatan' => $id,
            'status'              => 'Dikembalikan',
        ]);
    }

    // Tandai Diperiksa (AC 2, 3, 4).
    public function periksa(int $id)
    {
        $adminId = Auth::id();

        try {
            $hasil = DB::transaction(function () use ($id, $adminId) {
                $laporan = DB::table('laporan_kegiatan')
                    ->where('id_laporan_kegiatan', $id)
                    ->lockForUpdate()
                    ->first();

                if (! $laporan) {
                    return ['status' => 'tidak_ditemukan'];
                }

                // AC 3: selain Terkirim tidak boleh ditandai Diperiksa.
                if ($laporan->status !== self::STATUS_ANTREAN) {
                    return ['status' => 'status_salah'];
                }

                $waktu = now();

                DB::table('laporan_kegiatan')
                    ->where('id_laporan_kegiatan', $id)
                    ->update([
                        'status'         => self::STATUS_SELESAI,
                        'diperiksa_oleh' => $adminId,
                        'diperiksa_pada' => $waktu,
                        'updated_at'     => $waktu,
                    ]);

                return [
                    'status'    => 'berhasil',
                    'id_bidang' => $laporan->id_bidang,
                    'waktu'     => $waktu,
                ];
            });
        } catch (QueryException $e) {
            Log::error('Gagal menandai laporan kegiatan Diperiksa', [
                'admin_id'            => $adminId,
                'id_laporan_kegiatan' => $id,
                'kode_galat'          => $e->getCode(),
                'dicatat_pada'        => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => 'Laporan gagal ditandai Diperiksa. Silakan coba lagi.'], 500);
        }

        if ($hasil['status'] === 'tidak_ditemukan') {
            return response()->json(['pesan' => 'Laporan tidak ditemukan.'], 404);
        }

        if ($hasil['status'] === 'status_salah') {
            return response()->json(['pesan' => 'Hanya laporan berstatus Terkirim yang dapat ditandai Diperiksa.'], 422);
        }

        // AC 4: pemeriksa dan waktu tercatat, isi laporan tidak dicatat.
        Log::info('Laporan kegiatan diperiksa', [
            'pemeriksa_id'        => $adminId,
            'pemeriksa_username'  => Auth::user()->nama_pengguna,
            'id_laporan_kegiatan' => $id,
            'id_bidang'           => $hasil['id_bidang'],
            'dicatat_pada'        => $hasil['waktu']->toDateTimeString(),
        ]);

        return response()->json([
            'pesan'               => 'Laporan ditandai Diperiksa.',
            'id_laporan_kegiatan' => $id,
            'status'              => self::STATUS_SELESAI,
        ]);
    }
}