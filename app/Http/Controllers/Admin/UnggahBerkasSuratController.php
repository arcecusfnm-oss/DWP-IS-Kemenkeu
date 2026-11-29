<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * T-062 (B-037): unggah satu berkas PDF pada catatan surat masuk atau keluar.
 *
 * Akses  : Admin (middleware role:Admin di routes/web.php).
 * Jenis  : dari URL ({jenis}), bukan dari isi request.
 * Simpan : disk 'local' (storage/app/private), di luar folder publik, nama acak.
 * Validasi: harus PDF (ekstensi, tipe, dan tanda %PDF- di awal berkas), maksimal 5 MB.
 * Satu berkas aktif per surat: unggah ulang menggantikan berkas lama.
 */
class UnggahBerkasSuratController extends Controller
{
    private const TABEL = ['masuk' => 'surat_masuk', 'keluar' => 'surat_keluar'];

    private const KUNCI = ['masuk' => 'id_surat_masuk', 'keluar' => 'id_surat_keluar'];

    private const BATAS_KB = 5120; // 5 MB (asumsi tim, belum dikonfirmasi klien)

    public function simpan(Request $request, string $jenis, int $id)
    {
        if (! isset(self::TABEL[$jenis])
            || ! DB::table(self::TABEL[$jenis])->where(self::KUNCI[$jenis], $id)->exists()) {
            abort(404, 'Surat tidak ditemukan.');
        }

        $request->validate([
            'berkas' => [
                'bail', 'required', 'file', 'mimes:pdf', 'max:'.self::BATAS_KB,
                function (string $atribut, mixed $nilai, Closure $gagal) {
                    if (! $nilai instanceof UploadedFile || ! $this->isiPdf($nilai)) {
                        $gagal('Isi berkas bukan PDF yang valid.');
                    }
                },
            ],
        ], [
            'berkas.required' => 'Berkas wajib dipilih.',
            'berkas.file' => 'Berkas tidak valid.',
            'berkas.mimes' => 'Berkas harus berformat PDF.',
            'berkas.max' => 'Ukuran berkas maksimal 5 MB.',
            'berkas.uploaded' => 'Berkas gagal diunggah. Silakan coba lagi.',
        ]);

        $berkas = $request->file('berkas');
        $ukuran = (int) $berkas->getSize();

        // Nama asli hanya untuk tampilan: buang karakter kontrol, batasi panjang.
        $namaAsli = mb_substr((string) preg_replace('/[\x00-\x1F\x7F]/u', '', $berkas->getClientOriginalName()), 0, 255);
        $namaAsli = $namaAsli !== '' ? $namaAsli : 'berkas-surat.pdf';

        $tabel = self::TABEL[$jenis];
        $kunci = self::KUNCI[$jenis];

        // Nama berkas di disk acak (hashName), nama asli tidak dipakai sebagai path.
        $pathBaru = $berkas->store('berkas-surat/'.$jenis, 'local');

        if (! $pathBaru) {
            return $this->gagal($request);
        }

        try {
            $pathLama = DB::transaction(function () use ($tabel, $kunci, $id, $pathBaru, $namaAsli, $ukuran) {
                $lama = DB::table($tabel)->where($kunci, $id)->lockForUpdate()->value('berkas_path');

                $terubah = DB::table($tabel)->where($kunci, $id)->update([
                    'berkas_nama_asli' => $namaAsli,
                    'berkas_path' => $pathBaru,
                    'berkas_ukuran' => $ukuran,
                    'berkas_mime' => 'application/pdf', // tetap, tidak dari klien
                    'berkas_diunggah_oleh' => Auth::id(),
                    'berkas_diunggah_pada' => now(),
                    'updated_at' => now(),
                ]);

                if ($terubah === 0) {
                    throw new RuntimeException('Surat tidak ditemukan saat menyimpan berkas.');
                }

                return $lama;
            });
        } catch (Throwable $e) {
            // Gagal di tengah jalan: tidak boleh ada berkas yatim di disk.
            Storage::disk('local')->delete($pathBaru);

            Log::error('Gagal menyimpan berkas surat', [
                'pengguna_id' => Auth::id(),
                'jenis' => $jenis,
                'id_surat' => $id,
                'kelas_galat' => get_class($e),
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return $this->gagal($request);
        }

        // Berkas lama dihapus setelah penyimpanan baru berhasil.
        if ($pathLama) {
            Storage::disk('local')->delete($pathLama);
        }

        // Log: waktu, pelaku, ID surat. Tanpa isi dan tanpa nama berkas.
        Log::info('Berkas surat diunggah', [
            'pengguna_id' => Auth::id(),
            'pengguna_username' => Auth::user()->nama_pengguna,
            'peran' => Auth::user()->peran?->nama_peran,
            'jenis' => $jenis,
            'id_surat' => $id,
            'ukuran_byte' => $ukuran,
            'mengganti' => $pathLama !== null,
            'dicatat_pada' => now()->toDateTimeString(),
        ]);

        $pesan = 'Berkas surat berhasil diunggah.';

        if ($request->expectsJson()) {
            return response()->json([
                'pesan' => $pesan,
                'jenis' => $jenis,
                'id_surat' => $id,
                'berkas' => ['nama_asli' => $namaAsli, 'ukuran' => $ukuran],
            ]);
        }

        return redirect()->route('surat.index', ['jenis' => $jenis])->with('sukses', $pesan);
    }

    // Berkas PDF sah diawali "%PDF-". Menolak .exe/.docx yang hanya diganti ekstensi.
    private function isiPdf(UploadedFile $berkas): bool
    {
        $jalur = $berkas->getRealPath();

        if (! $jalur || ! ($h = @fopen($jalur, 'rb'))) {
            return false;
        }

        $kepala = fread($h, 5);
        fclose($h);

        return $kepala === '%PDF-';
    }

    private function gagal(Request $request)
    {
        $pesan = 'Berkas surat belum bisa disimpan. Silakan coba lagi.';

        return $request->expectsJson()
            ? response()->json(['pesan' => $pesan], 500)
            : redirect()->back()->with('galat', $pesan);
    }
}
