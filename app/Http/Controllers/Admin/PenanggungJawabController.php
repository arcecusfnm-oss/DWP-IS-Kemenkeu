<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PesanHasilSimpan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * T-009 (B-024): Admin menetapkan penanggung jawab sistem pada bidang.
 *
 * Disimpan di bidang.id_penanggung_jawab_sistem (FK ke anggota.id_anggota),
 * satu kolom = satu penanggung jawab per bidang. Penetapan baru menimpa
 * yang lama.
 *
 * Kandidat = anggota aktif, belum dihapus, yang bidang aktifnya adalah bidang
 * ini. Tidak ada syarat peran akun. Ini berbeda dari jabatan wakil ketua
 * (B-019).
 *
 * Pelepasan otomatis (AC 5) ada di kode pindah bidang (B-015) dan hapus
 * anggota (B-027).
 *
 * Akses: hanya Admin (middleware role di routes/web.php).
 * CSRF: otomatis dari grup middleware 'web' (AC 7).
 */
class PenanggungJawabController extends Controller
{
    private const PESAN_UMUM = 'Penanggung jawab sistem tidak dapat ditetapkan.';

    public function update(Request $request, $id)
    {
        // AC 3: bidang tidak ada
        abort_if(! DB::table('bidang')->where('id_bidang', $id)->exists(), 404);

        $request->validate([
            'id_anggota' => ['required', 'integer'],
        ], [
            'id_anggota.required' => 'Penanggung jawab wajib dipilih.',
            'id_anggota.integer'  => self::PESAN_UMUM,
        ]);

        $idAnggota = (int) $request->input('id_anggota');

        $hasil = DB::transaction(function () use ($id, $idAnggota) {
            $bidang = DB::table('bidang')
                ->where('id_bidang', $id)
                ->lockForUpdate()
                ->first(['id_bidang', 'nama_bidang', 'id_penanggung_jawab_sistem']);

            if (! $bidang) {
                abort(404);
            }

            // AC 3: anggota harus ada, aktif, belum dihapus, dan berada di bidang ini.
            $anggota = DB::table('anggota')
                ->where('id_anggota', $idAnggota)
                ->where('id_bidang', $bidang->id_bidang)
                ->where('status', 'aktif')
                ->whereNull('dihapus_pada')
                ->first(['id_anggota', 'nama_lengkap']);

            if (! $anggota) {
                return ['status' => 'ditolak'];
            }

            if ((int) $bidang->id_penanggung_jawab_sistem === (int) $anggota->id_anggota) {
                return ['status' => 'sudah'];
            }

            // AC 2: timpa nilai lama
            DB::table('bidang')
                ->where('id_bidang', $bidang->id_bidang)
                ->update([
                    'id_penanggung_jawab_sistem' => $anggota->id_anggota,
                    'updated_at'                 => now(),
                ]);

            return ['status' => 'ok', 'bidang' => $bidang, 'anggota' => $anggota];
        });

        if ($hasil['status'] === 'ditolak') {
            return back()->withErrors(['id_anggota' => self::PESAN_UMUM])->withInput();
        }

        if ($hasil['status'] === 'sudah') {
            return back()->withErrors([
                'id_anggota' => 'Anggota tersebut sudah menjadi penanggung jawab sistem bidang ini.',
            ])->withInput();
        }

        // AC 4: tanpa data sensitif
        Log::info('Admin menetapkan penanggung jawab sistem bidang', [
            'admin_id'          => Auth::id(),
            'admin_username'    => Auth::user()->nama_pengguna,
            'bidang_id'         => $hasil['bidang']->id_bidang,
            'nama_bidang'       => $hasil['bidang']->nama_bidang,
            'pj_baru_id_anggota'=> $hasil['anggota']->id_anggota,
            'pj_baru_nama'      => $hasil['anggota']->nama_lengkap,
            'pj_lama_id_anggota'=> $hasil['bidang']->id_penanggung_jawab_sistem,
            'dicatat_pada'      => now()->toDateTimeString(),
        ]);

        return redirect()
            ->route('admin.bidang.index')
            ->with('sukses', PesanHasilSimpan::SUKSES);
    }
}