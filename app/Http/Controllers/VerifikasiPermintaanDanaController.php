<?php

namespace App\Http\Controllers;

use App\Support\LogKeamanan;
use App\Support\PesanHasilSimpan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * T-076 (B-065 / US-165): endpoint verifikasi permintaan dana oleh Bendahara.
 *
 * Akses  : hanya Bendahara (middleware 'role:Bendahara' di routes/web.php).
 * Aturan :
 * - 404 bila permintaan tidak ada; 403 bila bukan Bendahara (middleware).
 * - 409 bila status bukan 'diajukan' (sudah diverifikasi, ditolak, dicairkan, dst.).
 * - Berhasil: status menjadi 'disetujui', diverifikasi_oleh dari sesi, diverifikasi_pada = sekarang.
 * - Status, pelaku, dan waktu dari request tidak pernah dibaca.
 * - Perubahan memakai UPDATE bersyarat (status masih 'diajukan') agar dua verifikasi
 *   serentak tidak saling menimpa.
 */
class VerifikasiPermintaanDanaController extends Controller
{
    private const AKSI_LOG = 'verifikasi_permintaan_dana';

    public const PESAN_SUKSES = 'Permintaan dana berhasil diverifikasi.';

    public const PESAN_STATUS = 'Permintaan dana ini tidak dapat diverifikasi karena statusnya bukan diajukan.';

    public function store(Request $request, int $idPermintaan)
    {
        try {
            $permintaan = DB::table('permintaan_dana')
                ->where('id_permintaan_dana', $idPermintaan)
                ->first(['id_permintaan_dana', 'id_bidang', 'status']);
        } catch (QueryException $e) {
            return $this->galatSistem($request, $e);
        }

        if (! $permintaan) {
            abort(404, 'Permintaan dana tidak ditemukan.');
        }

        if ($permintaan->status !== 'diajukan') {
            return $this->tolakStatus($request, $permintaan);
        }

        $waktu = now();

        try {
            $diperbarui = DB::table('permintaan_dana')
                ->where('id_permintaan_dana', $idPermintaan)
                ->where('status', 'diajukan')
                ->update([
                    'status'            => 'disetujui',
                    'diverifikasi_oleh' => Auth::id(),
                    'diverifikasi_pada' => $waktu,
                    'updated_at'        => $waktu,
                ]);
        } catch (QueryException $e) {
            return $this->galatSistem($request, $e);
        }

        if ($diperbarui === 0) {
            // Status berubah di antara pengecekan dan update (verifikasi serentak).
            $terbaru = DB::table('permintaan_dana')
                ->where('id_permintaan_dana', $idPermintaan)
                ->first(['id_permintaan_dana', 'id_bidang', 'status']);

            return $this->tolakStatus($request, $terbaru ?? $permintaan);
        }

        LogKeamanan::catat(self::AKSI_LOG, 'berhasil', $request, Auth::id(), [
            'id_permintaan_dana' => (int) $permintaan->id_permintaan_dana,
            'id_bidang'          => (int) $permintaan->id_bidang,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan'              => self::PESAN_SUKSES,
                'id_permintaan_dana' => (int) $permintaan->id_permintaan_dana,
                'status'             => 'disetujui',
                'diverifikasi_pada'  => $waktu->toDateTimeString(),
            ]);
        }

        return redirect()->back()->with(PesanHasilSimpan::KUNCI_SUKSES, self::PESAN_SUKSES);
    }

    private function tolakStatus(Request $request, object $permintaan)
    {
        LogKeamanan::catat(self::AKSI_LOG, 'ditolak', $request, Auth::id(), [
            'alasan'             => 'status_bukan_diajukan',
            'id_permintaan_dana' => (int) $permintaan->id_permintaan_dana,
            'status_saat_ini'    => (string) $permintaan->status,
        ]);

        return $this->gagal($request, self::PESAN_STATUS, 409);
    }

    private function galatSistem(Request $request, QueryException $e)
    {
        Log::error('Gagal memverifikasi permintaan dana', [
            'pelaku_id'    => Auth::id(),
            'kode_galat'   => $e->getCode(),
            'dicatat_pada' => now()->toDateTimeString(),
        ]);

        return $this->gagal($request, PesanHasilSimpan::KESALAHAN_SISTEM, 500);
    }

    private function gagal(Request $request, string $pesan, int $status)
    {
        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan], $status);
        }

        return redirect()->back()->with(PesanHasilSimpan::KUNCI_GALAT, $pesan);
    }
}