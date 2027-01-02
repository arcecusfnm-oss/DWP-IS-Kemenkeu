<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PersetujuanProker;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * T-108 (B-123): mengembalikan program kerja ke bidang pengusul untuk direvisi.
 *
 * Akses  : hanya Admin (dijaga middleware ['auth', 'role:Admin'] di routes/web.php).
 * Aturan :
 * - Hanya program berstatus 'Diajukan' yang dapat dikembalikan.
 * - Catatan revisi wajib diisi dan maksimal 1000 karakter.
 * - Status berubah menjadi 'Perlu Revisi' dan catatan tersimpan untuk bidang pemilik.
 */
class RevisiProgramKerjaController extends Controller
{
    public function revisi(Request $request, int $id)
    {
        try {
            $program = DB::table('program_kerja')
                ->where('id_program_kerja', $id)
                ->whereNull('dihapus_pada')
                ->first([
                    'id_program_kerja',
                    'id_bidang',
                    'nama_program',
                    'status',
                ]);
        } catch (QueryException $e) {
            Log::error('Gagal memuat program kerja untuk revisi', [
                'pelaku_id'        => Auth::id(),
                'id_program_kerja' => $id,
                'kode_galat'       => $e->getCode(),
                'dicatat_pada'     => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, 'Program kerja belum bisa dikembalikan. Silakan coba lagi.', 500);
        }

        if (! $program) {
            abort(404, 'Program kerja tidak ditemukan.');
        }

        // AC B-123 #1: hanya program berstatus Diajukan yang dapat dikembalikan untuk revisi.
        if (strcasecmp((string) ($program->status ?? ''), 'Diajukan') !== 0) {
            Log::warning('Kembalikan program kerja bukan status Diajukan ditolak', [
                'pelaku_id'        => Auth::id(),
                'id_program_kerja' => $id,
                'status_saat_ini'  => $program->status,
                'dicatat_pada'     => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, 'Hanya program kerja berstatus Diajukan yang dapat dikembalikan untuk revisi.', 422);
        }

        // AC B-123 #2 & #6: catatan revisi wajib diisi, maksimal 1000 karakter.
        $data = $request->validate([
            'catatan_revisi' => ['required', 'string', 'max:1000'],
        ], [
            'catatan_revisi.required' => 'Catatan revisi wajib diisi.',
            'catatan_revisi.string'   => 'Catatan revisi tidak valid.',
            'catatan_revisi.max'      => 'Catatan revisi maksimal 1000 karakter.',
        ]);

        $catatan = trim($data['catatan_revisi']);

        try {
            DB::transaction(function () use ($id, $catatan) {
                DB::table('program_kerja')
                    ->where('id_program_kerja', $id)
                    ->whereNull('dihapus_pada')
                    ->update([
                        'status'              => 'Perlu Revisi',
                        'catatan_revisi'      => $catatan,
                        'tanggal_persetujuan' => null,
                        'disetujui_oleh'      => null,
                        'updated_at'          => now(),
                    ]);

                $tahap = PersetujuanProker::tahapBerikut(PersetujuanProker::jumlah($id));
                PersetujuanProker::catat($id, 'revisi', $tahap, $catatan, (int) Auth::id());
                PersetujuanProker::ulang($id);
            });
        } catch (QueryException $e) {
            Log::error('Gagal menyimpan catatan revisi program kerja', [
                'pelaku_id'        => Auth::id(),
                'id_program_kerja' => $id,
                'kode_galat'       => $e->getCode(),
                'dicatat_pada'     => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, 'Program kerja belum bisa dikembalikan. Silakan coba lagi.', 500);
        }

        Log::info('Program kerja dikembalikan untuk revisi', [
            'pelaku_id'        => Auth::id(),
            'pelaku_username'  => Auth::user()?->nama_pengguna,
            'peran'            => Auth::user()?->peran?->nama_peran,
            'id_program_kerja' => $id,
            'id_bidang'        => $program->id_bidang,
            'dicatat_pada'     => now()->toDateTimeString(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan'            => 'Program kerja berhasil dikembalikan ke bidang untuk direvisi.',
                'id_program_kerja' => $id,
                'status'           => 'Perlu Revisi',
            ]);
        }

        return redirect()
            ->route('admin.program-kerja.index')
            ->with('sukses', 'Program kerja berhasil dikembalikan ke bidang untuk direvisi.');
    }

    private function gagal(Request $request, string $pesan, int $status)
    {
        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan], $status);
        }

        return redirect()->back()->withInput()->with('galat', $pesan);
    }
}