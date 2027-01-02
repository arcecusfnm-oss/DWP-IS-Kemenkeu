<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PersetujuanProker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Admin mencatat penolakan program kerja pada tahap yang sedang berjalan.
 * Penolakan bersifat akhir: program tidak bisa diubah atau diajukan lagi.
 */
class TolakProgramKerjaController extends Controller
{
    public function tolak(Request $request, int $id)
    {
        $program = DB::table('program_kerja')
            ->where('id_program_kerja', $id)
            ->whereNull('dihapus_pada')
            ->first(['id_program_kerja', 'status']);

        if (! $program) {
            abort(404, 'Program kerja tidak ditemukan.');
        }

        if (strcasecmp((string) $program->status, 'Diajukan') !== 0) {
            return $this->gagal($request, 'Hanya program kerja berstatus Diajukan yang dapat ditolak.');
        }

        $data = $request->validate([
            'catatan_revisi' => ['required', 'string', 'max:1000'],
        ], [
            'catatan_revisi.required' => 'Alasan penolakan wajib diisi.',
            'catatan_revisi.string'   => 'Alasan penolakan tidak valid.',
            'catatan_revisi.max'      => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        $catatan = trim($data['catatan_revisi']);

        $tersimpan = DB::transaction(function () use ($id, $catatan) {
            $status = DB::table('program_kerja')->where('id_program_kerja', $id)->lockForUpdate()->value('status');

            if (strcasecmp((string) $status, 'Diajukan') !== 0) {
                return false;
            }

            $tahap = PersetujuanProker::tahapBerikut(PersetujuanProker::jumlah($id));

            DB::table('program_kerja')->where('id_program_kerja', $id)->update([
                'status'              => 'Ditolak',
                'catatan_revisi'      => $catatan,
                'tanggal_persetujuan' => null,
                'disetujui_oleh'      => null,
                'updated_at'          => now(),
            ]);

            PersetujuanProker::catat($id, 'tolak', $tahap, $catatan, (int) Auth::id());
            PersetujuanProker::ulang($id);

            return true;
        });

        if (! $tersimpan) {
            return $this->gagal($request, 'Hanya program kerja berstatus Diajukan yang dapat ditolak.');
        }

        Log::info('Program kerja ditolak', [
            'pelaku_id'        => Auth::id(),
            'id_program_kerja' => $id,
            'dicatat_pada'     => now()->toDateTimeString(),
        ]);

        $pesan = 'Program kerja ditolak.';

        return $request->expectsJson()
            ? response()->json(['pesan' => $pesan, 'id_program_kerja' => $id, 'status' => 'Ditolak'])
            : redirect()->route('admin.program-kerja.diajukan')->with('sukses', $pesan);
    }

    private function gagal(Request $request, string $pesan)
    {
        return $request->expectsJson()
            ? response()->json(['pesan' => $pesan], 422)
            : redirect()->back()->with('galat', $pesan);
    }
}
