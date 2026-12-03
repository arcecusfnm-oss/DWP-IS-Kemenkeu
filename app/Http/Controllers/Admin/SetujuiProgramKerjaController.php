<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;

class SetujuiProgramKerjaController extends Controller
{
    public function setujui(Request $request, int $id)
    {
        try {
            $hasil = DB::transaction(function () use ($id) {
                $program = DB::table('program_kerja')
                    ->where('id_program_kerja', $id)
                    ->whereNull('dihapus_pada')
                    ->lockForUpdate()
                    ->first();

                if (! $program) {
                    return ['status' => 'tidak_ditemukan'];
                }

                if (strcasecmp((string) $program->status, 'Diajukan') !== 0) {
                    return [
                        'status' => 'status_tidak_valid',
                        'status_lama' => $program->status,
                        'id_bidang' => $program->id_bidang,
                    ];
                }

                $tanggalPersetujuan = now();

                DB::table('program_kerja')
                    ->where('id_program_kerja', $id)
                    ->update([
                        'status' => 'Disetujui',
                        'tanggal_persetujuan' => $tanggalPersetujuan,
                        'disetujui_oleh' => Auth::id(),
                        'updated_at' => $tanggalPersetujuan,
                    ]);

                return [
                    'status' => 'berhasil',
                    'id_bidang' => $program->id_bidang,
                    'tanggal_persetujuan' => $tanggalPersetujuan->toDateTimeString(),
                ];
            });
        } catch (QueryException $e) {
            Log::error('Gagal menyetujui program kerja', [
                'pengguna_id' => Auth::id(),
                'id_program_kerja' => $id,
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'pesan' => 'Program kerja belum bisa disetujui. Silakan coba lagi.',
                ], 500);
            }

            return back()->withErrors([
                'persetujuan' => 'Program kerja belum bisa disetujui. Silakan coba lagi.',
            ]);
        }

        if ($hasil['status'] === 'tidak_ditemukan') {
            abort(404);
        }

        if ($hasil['status'] === 'status_tidak_valid') {
            Log::warning('Persetujuan program kerja ditolak karena status tidak sesuai', [
                'pengguna_id' => Auth::id(),
                'id_program_kerja' => $id,
                'status_saat_ini' => $hasil['status_lama'],
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'pesan' => 'Hanya program kerja berstatus Diajukan yang dapat disetujui.',
                    'status' => $hasil['status_lama'],
                ], 422);
            }

            return back()->withErrors([
                'persetujuan' => 'Program kerja ini tidak lagi berstatus Diajukan.',
            ]);
        }

        Log::info('Program kerja berhasil disetujui', [
            'pelaku_id' => Auth::id(),
            'nama_pengguna' => Auth::user()?->nama_pengguna,
            'peran' => Auth::user()?->peran?->nama_peran,
            'id_program_kerja' => $id,
            'id_bidang' => $hasil['id_bidang'],
            'dicatat_pada' => now()->toDateTimeString(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan' => 'Program kerja berhasil disetujui.',
                'id_program_kerja' => $id,
                'status' => 'Disetujui',
                'tanggal_persetujuan' => $hasil['tanggal_persetujuan'],
                'disetujui_oleh' => Auth::id(),
            ]);
        }

        return redirect()
            ->route('admin.program-kerja.diajukan')
            ->with('sukses', 'Program kerja berhasil disetujui.');
    }
}
