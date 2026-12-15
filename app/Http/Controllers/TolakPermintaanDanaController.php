<?php

namespace App\Http\Controllers;

use App\Support\LogKeamanan;
use App\Support\PesanHasilSimpan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TolakPermintaanDanaController extends Controller
{
    private const AKSI_LOG = 'tolak_permintaan_dana';

    public const PESAN_SUKSES = 'Permintaan dana berhasil ditolak.';

    public const PESAN_STATUS = 'Permintaan dana ini tidak dapat ditolak karena statusnya bukan diajukan.';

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

        $data = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:2000'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.string'   => 'Alasan penolakan tidak sah.',
            'alasan_penolakan.max'      => 'Alasan penolakan maksimal 2000 karakter.',
        ]);

        $alasan = trim($data['alasan_penolakan']);

        if ($alasan === '') {
            return $this->gagal(
                $request,
                'Alasan penolakan wajib diisi.',
                422
            );
        }

        $waktu = now();

        try {
            $berhasil = DB::transaction(function () use (
                $idPermintaan,
                $permintaan,
                $alasan,
                $waktu
            ) {
                $terkunci = DB::table('permintaan_dana')
                    ->where('id_permintaan_dana', $idPermintaan)
                    ->lockForUpdate()
                    ->first(['id_permintaan_dana', 'id_bidang', 'status']);

                if (! $terkunci || $terkunci->status !== 'diajukan') {
                    return false;
                }

                DB::table('permintaan_dana')
                    ->where('id_permintaan_dana', $idPermintaan)
                    ->where('status', 'diajukan')
                    ->update([
                        'status'            => 'ditolak',
                        'alasan_penolakan' => $alasan,
                        'ditolak_oleh'     => Auth::id(),
                        'ditolak_pada'     => $waktu,
                        'updated_at'       => $waktu,
                    ]);

                DB::table('riwayat_status_permintaan_dana')->insert([
                    'id_permintaan_dana' => $idPermintaan,
                    'status_sebelumnya'  => 'diajukan',
                    'status_baru'        => 'ditolak',
                    'keterangan'         => 'Permintaan ditolak oleh Bendahara.',
                    'diubah_oleh'        => Auth::id(),
                    'waktu_perubahan'    => $waktu,
                    'created_at'         => $waktu,
                    'updated_at'         => $waktu,
                ]);

                return true;
            });
        } catch (QueryException $e) {
            return $this->galatSistem($request, $e);
        }

        if (! $berhasil) {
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
                'status'             => 'ditolak',
                'ditolak_pada'       => $waktu->toDateTimeString(),
            ]);
        }

        return redirect()->back()->with(
            PesanHasilSimpan::KUNCI_SUKSES,
            self::PESAN_SUKSES
        );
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
        Log::error('Gagal menolak permintaan dana', [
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
