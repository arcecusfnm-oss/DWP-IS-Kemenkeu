<?php

namespace App\Http\Controllers;

use App\Support\PeranPemantau;
use App\Support\PeranProgramKerja;
use App\Support\PersetujuanProker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Riwayat persetujuan satu program kerja, dan tanggapan Ketua Bidang atas catatan revisi.
 * Dibaca oleh bidang pemilik, Admin, Penasihat, Ketua DWP, dan Wakil Ketua.
 */
class PersetujuanProgramKerjaController extends Controller
{
    public function show(int $id)
    {
        $program = $this->program($id);
        $pengguna = Auth::user();
        $peran = $pengguna->peran?->nama_peran;

        $pemilik = in_array($peran, PeranProgramKerja::LIHAT_BIDANG_SENDIRI, true)
            && (int) $pengguna->id_bidang === (int) $program->id_bidang;

        if (! $pemilik && ! PeranPemantau::lihatSemua($peran)) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        $tahap = DB::table(PersetujuanProker::TABEL . ' as t')
            ->join('pengguna as p', 'p.id_pengguna', '=', 't.dicatat_oleh')
            ->where('t.id_program_kerja', $id)
            ->get(['t.tahap', 't.disetujui_pada', 'p.nama_lengkap'])
            ->keyBy('tahap');

        $riwayat = DB::table(PersetujuanProker::RIWAYAT . ' as r')
            ->join('pengguna as p', 'p.id_pengguna', '=', 'r.dibuat_oleh')
            ->where('r.id_program_kerja', $id)
            ->orderByDesc('r.id_riwayat')
            ->get(['r.jenis', 'r.tahap', 'r.catatan', 'r.dibuat_pada', 'p.nama_lengkap']);

        return view('program-kerja.persetujuan', [
            'program'       => $program,
            'tahap'         => $tahap,
            'riwayat'       => $riwayat,
            'bolehTanggapi' => $this->bolehTanggapi($pengguna, $program),
            'layout'        => PeranProgramKerja::layoutHalaman($pengguna),
            'kembali'       => route(match (true) {
                $peran === 'Admin'               => 'admin.program-kerja.index',
                PeranPemantau::adalah($peran)    => 'penasihat.program-kerja.index',
                default                          => 'program-kerja.bidang-saya',
            }),
        ]);
    }

    /** Ketua Bidang menanggapi catatan revisi; bila status Perlu Revisi, program diajukan lagi. */
    public function tanggapan(Request $request, int $id)
    {
        $program = $this->program($id);

        if (! $this->bolehTanggapi(Auth::user(), $program)) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        $data = $request->validate([
            'tanggapan' => ['required', 'string', 'max:1000'],
        ], [
            'tanggapan.required' => 'Tanggapan wajib diisi.',
            'tanggapan.string'   => 'Tanggapan tidak valid.',
            'tanggapan.max'      => 'Tanggapan maksimal 1000 karakter.',
        ]);

        $diajukanLagi = DB::transaction(function () use ($id, $data) {
            $status = DB::table('program_kerja')->where('id_program_kerja', $id)->lockForUpdate()->value('status');

            $tahapRevisi = DB::table(PersetujuanProker::RIWAYAT)
                ->where('id_program_kerja', $id)
                ->where('jenis', 'revisi')
                ->orderByDesc('id_riwayat')
                ->value('tahap');

            PersetujuanProker::catat($id, 'tanggapan', $tahapRevisi, trim($data['tanggapan']), (int) Auth::id());

            if ($status !== 'Perlu Revisi') {
                return false;
            }

            DB::table('program_kerja')->where('id_program_kerja', $id)
                ->update(['status' => 'Diajukan', 'updated_at' => now()]);

            return true;
        });

        Log::info('Tanggapan program kerja dikirim', [
            'pelaku_id'        => Auth::id(),
            'id_program_kerja' => $id,
            'diajukan_lagi'    => $diajukanLagi,
            'dicatat_pada'     => now()->toDateTimeString(),
        ]);

        return redirect()
            ->route('program-kerja.persetujuan', $id)
            ->with('sukses', $diajukanLagi
                ? 'Tanggapan dikirim dan program diajukan kembali.'
                : 'Tanggapan dikirim.');
    }

    private function program(int $id): object
    {
        $program = DB::table('program_kerja')
            ->join('bidang', 'bidang.id_bidang', '=', 'program_kerja.id_bidang')
            ->where('program_kerja.id_program_kerja', $id)
            ->whereNull('program_kerja.dihapus_pada')
            ->first([
                'program_kerja.id_program_kerja',
                'program_kerja.id_bidang',
                'program_kerja.nama_program',
                'program_kerja.status',
                'bidang.nama_bidang',
            ]);

        if (! $program) {
            abort(404, 'Program kerja tidak ditemukan.');
        }

        return $program;
    }

    /** Pimpinan Bidang pemilik, saat perlu revisi atau setelah pernah direvisi dan masih diajukan. */
    private function bolehTanggapi($pengguna, object $program): bool
    {
        if ($pengguna->peran?->nama_peran !== 'Pimpinan Bidang'
            || (int) $pengguna->id_bidang !== (int) $program->id_bidang) {
            return false;
        }

        if ($program->status === 'Perlu Revisi') {
            return true;
        }

        return $program->status === 'Diajukan'
            && DB::table(PersetujuanProker::RIWAYAT)
                ->where('id_program_kerja', $program->id_program_kerja)
                ->where('jenis', 'revisi')
                ->exists();
    }
}
