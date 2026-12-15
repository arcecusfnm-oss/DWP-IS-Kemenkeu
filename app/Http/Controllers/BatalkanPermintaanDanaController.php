<?php

namespace App\Http\Controllers;

use App\Support\LogKeamanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BatalkanPermintaanDanaController extends Controller
{
    public function store(Request $request, int $idPermintaan)
    {
        $idPengguna = (int) Auth::id();

        $idBidang = DB::table('pengguna')
            ->where('id_pengguna', $idPengguna)
            ->value('id_bidang');

        if ($idBidang === null) {
            LogKeamanan::catat(
                'batalkan_permintaan_dana',
                'ditolak',
                $request,
                $idPengguna,
                [
                    'id_permintaan_dana' => $idPermintaan,
                    'alasan' => 'pengguna_tanpa_bidang',
                ]
            );

            abort(403, 'Akun tidak memiliki bidang.');
        }

        $hasil = DB::transaction(function () use (
            $idPermintaan,
            $idBidang,
            $idPengguna
        ) {
            $permintaan = DB::table('permintaan_dana')
                ->where('id_permintaan_dana', $idPermintaan)
                ->lockForUpdate()
                ->first();

            if (! $permintaan) {
                return ['hasil' => 'tidak_ditemukan'];
            }

            if ((int) $permintaan->id_bidang !== (int) $idBidang) {
                return ['hasil' => 'bidang_lain'];
            }

            if ($permintaan->status !== 'diajukan') {
                return [
                    'hasil' => 'status_tidak_sesuai',
                    'status' => $permintaan->status,
                ];
            }

            $waktu = now();

            $berubah = DB::table('permintaan_dana')
                ->where('id_permintaan_dana', $idPermintaan)
                ->where('id_bidang', $idBidang)
                ->where('status', 'diajukan')
                ->update([
                    'status' => 'dibatalkan',
                    'updated_at' => $waktu,
                ]);

            if ($berubah !== 1) {
                return ['hasil' => 'status_tidak_sesuai'];
            }

            DB::table('riwayat_status_permintaan_dana')->insert([
                'id_permintaan_dana' => $idPermintaan,
                'status_sebelumnya' => 'diajukan',
                'status_baru' => 'dibatalkan',
                'keterangan' => 'Dibatalkan oleh pengaju.',
                'diubah_oleh' => $idPengguna,
                'waktu_perubahan' => $waktu,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);

            return ['hasil' => 'berhasil'];
        });

        if ($hasil['hasil'] !== 'berhasil') {
            $alasan = $hasil['hasil'];

            LogKeamanan::catat(
                'batalkan_permintaan_dana',
                'ditolak',
                $request,
                $idPengguna,
                [
                    'id_permintaan_dana' => $idPermintaan,
                    'id_bidang' => (int) $idBidang,
                    'alasan' => $alasan,
                    'status' => $hasil['status'] ?? null,
                ]
            );

            if ($alasan === 'tidak_ditemukan' || $alasan === 'bidang_lain') {
                abort(404, 'Permintaan dana tidak ditemukan.');
            }

            abort(409, 'Hanya permintaan berstatus diajukan yang dapat dibatalkan.');
        }

        LogKeamanan::catat(
            'batalkan_permintaan_dana',
            'berhasil',
            $request,
            $idPengguna,
            [
                'id_permintaan_dana' => $idPermintaan,
                'id_bidang' => (int) $idBidang,
                'status_sebelumnya' => 'diajukan',
                'status_baru' => 'dibatalkan',
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'pesan' => 'Permintaan dana berhasil dibatalkan.',
                'id_permintaan_dana' => $idPermintaan,
                'status' => 'dibatalkan',
            ]);
        }

        return back()->with('sukses', 'Permintaan dana berhasil dibatalkan.');
    }
}
