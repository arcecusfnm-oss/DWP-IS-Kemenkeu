<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * T-063 (B-037, US-206): buka berkas surat langsung dari sistem.
 *
 * Akses : Admin saja (role:Admin di routes/web.php). Tidak ada tautan Google Drive
 *         dan tidak ada path berkas yang dikirim ke klien: berkas dicari lewat ID surat.
 * Header: Content-Type tetap application/pdf, nosniff, tampil inline.
 */
class BukaBerkasSuratController extends Controller
{
    private const TABEL = ['masuk' => 'surat_masuk', 'keluar' => 'surat_keluar'];

    private const KUNCI = ['masuk' => 'id_surat_masuk', 'keluar' => 'id_surat_keluar'];

    public function __invoke(string $jenis, int $id)
    {
        if (! isset(self::TABEL[$jenis])) {
            abort(404, 'Surat tidak ditemukan.');
        }

        $surat = DB::table(self::TABEL[$jenis])
            ->where(self::KUNCI[$jenis], $id)
            ->first(['berkas_path', 'berkas_nama_asli']);

        if (! $surat) {
            abort(404, 'Surat tidak ditemukan.');
        }

        if (! $surat->berkas_path) {
            abort(404, 'Belum ada berkas.');
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        if (! $disk->exists($surat->berkas_path)) {
            Log::warning('Berkas surat tercatat tetapi tidak ada di disk', [
                'jenis' => $jenis,
                'id_surat' => $id,
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            abort(404, 'Berkas tidak ditemukan.');
        }

        // Log: waktu, pelaku, ID surat. Tanpa isi dan tanpa nama berkas.
        Log::info('Berkas surat dibuka', [
            'pengguna_id' => Auth::id(),
            'pengguna_username' => Auth::user()->nama_pengguna,
            'peran' => Auth::user()->peran?->nama_peran,
            'jenis' => $jenis,
            'id_surat' => $id,
            'dicatat_pada' => now()->toDateTimeString(),
        ]);

        // Nama unduhan di-header-kan oleh Laravel (ada fallback ASCII), jadi aman dari injeksi header.
        return $disk->response(
            $surat->berkas_path,
            $surat->berkas_nama_asli ?: 'berkas-surat.pdf',
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline'
        );
    }
}
