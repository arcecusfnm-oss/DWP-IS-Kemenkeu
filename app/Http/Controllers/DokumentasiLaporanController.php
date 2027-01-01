<?php

namespace App\Http\Controllers;

use App\Support\DokumentasiLaporan;
use App\Support\LogKeamanan;
use App\Support\PesanHasilSimpan;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * T-017 (B-058 / US-129): unggah dan tampil foto dokumentasi laporan kegiatan.
 *
 * Unggah : hanya Anggota Bidang pemilik laporan (role:Anggota Bidang di routes/web.php),
 *          laporan harus berstatus Draf. Bidang diambil dari akun login, bukan dari request.
 * Berkas : JPG atau PNG (dicek dari isi berkas, bukan ekstensi), maksimal 5 MB (asumsi tim).
 *          Disimpan di disk 'local' (storage/app/private), di luar folder publik, nama acak.
 * Buka   : hanya pengguna yang berhak melihat laporan (aturan sama dengan riwayat laporan).
 * Log    : unggahan berhasil dan ditolak dicatat lewat LogKeamanan, tanpa nama berkas.
 * CSRF   : POST ada di grup middleware 'web' bawaan Laravel, jadi tanpa token dijawab 419.
 */
class DokumentasiLaporanController extends Controller
{
    private const AKSI_UNGGAH = 'unggah_dokumentasi_laporan';

    private const AKSI_HAPUS = 'hapus_dokumentasi_laporan';

    private const AKSI_BUKA = 'buka_dokumentasi_laporan';

    private const BATAS_KB = 5120; // 5 MB (asumsi tim, belum dikonfirmasi klien)

    private const PESAN_UKURAN = 'Ukuran foto maksimal 5 MB.';

    private const STATUS_TERLIHAT = ['Terkirim', 'Diperiksa'];

    private const STATUS_NON_DRAF = ['Terkirim', 'Dikembalikan', 'Diperiksa'];

    public function store(Request $request, int $id)
    {
        $idBidang = $this->idBidangAkun();

        if (! $idBidang) {
            LogKeamanan::catat(self::AKSI_UNGGAH, 'ditolak', $request, Auth::id(), [
                'alasan' => 'akun_tanpa_bidang',
            ]);

            return response()->json(['pesan' => 'Akun Anda belum terhubung dengan bidang.'], 403);
        }

        try {
            $laporan = DB::table('laporan_kegiatan')
                ->where('id_laporan_kegiatan', $id)
                ->first(['id_laporan_kegiatan', 'id_bidang', 'status']);
        } catch (QueryException $e) {
            Log::error('Gagal memuat laporan untuk unggah dokumentasi', [
                'pengguna_id'         => Auth::id(),
                'id_laporan_kegiatan' => $id,
                'kode_galat'          => $e->getCode(),
                'dicatat_pada'        => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => PesanHasilSimpan::GAGAL], 500);
        }

        // Pesan sama untuk "tidak ada" dan "bidang lain" agar tidak membocorkan data.
        if (! $laporan || (int) $laporan->id_bidang !== $idBidang) {
            LogKeamanan::catat(self::AKSI_UNGGAH, 'ditolak', $request, Auth::id(), [
                'alasan'              => 'laporan_tidak_valid',
                'id_laporan_kegiatan' => $id,
                'id_bidang_akun'      => $idBidang,
            ]);

            return response()->json(['pesan' => 'Laporan tidak ditemukan.'], 404);
        }

        if ($laporan->status !== 'Draf') {
            return $this->tolakBukanDraf($request, $id);
        }

        // Berkas lebih besar dari batas PHP (upload_max_filesize) tidak sampai ke aturan 'max'.
        $unggahan = $request->file('foto');

        if ($unggahan instanceof UploadedFile
            && in_array($unggahan->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            $this->catatTolakValidasi($request, $id, 'ukuran');

            throw ValidationException::withMessages(['foto' => self::PESAN_UKURAN]);
        }

        try {
            Validator::make($request->all(), [
                'foto' => [
                    'bail', 'required', 'file', 'mimes:jpg,jpeg,png', 'max:'.self::BATAS_KB,
                    function (string $atribut, mixed $nilai, Closure $gagal) {
                        if (! $nilai instanceof UploadedFile || $this->jenisDariIsi($nilai) === null) {
                            $gagal('Isi berkas bukan foto JPG atau PNG yang valid.');
                        }
                    },
                ],
            ], [
                'foto.required' => 'Foto wajib dipilih.',
                'foto.file'     => 'Berkas tidak valid.',
                'foto.mimes'    => 'Foto harus berformat JPG atau PNG.',
                'foto.max'      => self::PESAN_UKURAN,
                'foto.uploaded' => 'Foto gagal diunggah. Silakan coba lagi.',
            ])->validate();
        } catch (ValidationException $e) {
            $this->catatTolakValidasi($request, $id, 'validasi_berkas');

            throw $e;
        }

        $berkas = $request->file('foto');
        $jenis  = $this->jenisDariIsi($berkas);
        $ukuran = (int) $berkas->getSize();

        // Nama asli hanya untuk tampilan: buang karakter kontrol, batasi panjang.
        $namaAsli = mb_substr((string) preg_replace('/[\x00-\x1F\x7F]/u', '', $berkas->getClientOriginalName()), 0, 255);
        $namaAsli = $namaAsli !== '' ? $namaAsli : 'foto-dokumentasi.'.$jenis['ekstensi'];

        // Nama di disk acak, ekstensi dari isi berkas; nama asli tidak dipakai sebagai path.
        $pathBaru = $berkas->storeAs(
            'dokumentasi-laporan/'.$id,
            Str::random(40).'.'.$jenis['ekstensi'],
            'local'
        );

        if (! $pathBaru) {
            return response()->json(['pesan' => PesanHasilSimpan::GAGAL], 500);
        }

        try {
            $idFoto = DB::transaction(function () use ($id, $pathBaru, $namaAsli, $ukuran, $jenis) {
                // Status dicek ulang dengan kunci baris agar laporan yang baru dikirim tidak ketambahan foto.
                $status = DB::table('laporan_kegiatan')
                    ->where('id_laporan_kegiatan', $id)
                    ->lockForUpdate()
                    ->value('status');

                if ($status !== 'Draf') {
                    return null;
                }

                return DB::table('dokumentasi_laporan')->insertGetId([
                    'id_laporan_kegiatan' => $id,
                    'nama_file_asli'      => $namaAsli,
                    'path_file'           => $pathBaru,
                    'ukuran_file'         => $ukuran,
                    'mime_type'           => $jenis['mime'], // dari isi berkas, bukan dari klien
                    'diunggah_oleh'       => Auth::id(),
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ], 'id_dokumentasi_laporan');
            });
        } catch (Throwable $e) {
            // Gagal di tengah jalan: tidak boleh ada berkas yatim di disk.
            Storage::disk('local')->delete($pathBaru);

            Log::error('Gagal menyimpan foto dokumentasi laporan', [
                'pengguna_id'         => Auth::id(),
                'id_laporan_kegiatan' => $id,
                'kelas_galat'         => get_class($e),
                'kode_galat'          => $e->getCode(),
                'dicatat_pada'        => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => PesanHasilSimpan::GAGAL], 500);
        }

        if ($idFoto === null) {
            Storage::disk('local')->delete($pathBaru);

            return $this->tolakBukanDraf($request, $id);
        }

        LogKeamanan::catat(self::AKSI_UNGGAH, 'berhasil', $request, Auth::id(), [
            'id_laporan_kegiatan'    => $id,
            'id_dokumentasi_laporan' => (int) $idFoto,
            'id_bidang'              => $idBidang,
            'ukuran_byte'            => $ukuran,
        ]);

        return response()->json([
            'pesan' => PesanHasilSimpan::SUKSES,
            'foto'  => DokumentasiLaporan::bentuk((object) [
                'id_dokumentasi_laporan' => $idFoto,
                'id_laporan_kegiatan'    => $id,
                'nama_file_asli'         => $namaAsli,
                'ukuran_file'            => $ukuran,
                'mime_type'              => $jenis['mime'],
                'created_at'             => now()->toDateTimeString(),
            ]),
        ], 201);
    }

    public function hapus(Request $request, int $id, int $idFoto)
    {
        $idBidang = $this->idBidangAkun();

        if (! $idBidang) {
            return response()->json(['pesan' => 'Akun Anda belum terhubung dengan bidang.'], 403);
        }

        try {
            $hasil = DB::transaction(function () use ($id, $idFoto, $idBidang) {
                // Kunci laporan agar penghapusan foto tidak berlomba dengan proses pengiriman.
                $laporan = DB::table('laporan_kegiatan')
                    ->where('id_laporan_kegiatan', $id)
                    ->lockForUpdate()
                    ->first(['id_laporan_kegiatan', 'id_bidang', 'status']);

                if (! $laporan || (int) $laporan->id_bidang !== $idBidang) {
                    return ['status' => 404];
                }

                if ($laporan->status !== 'Draf') {
                    return ['status' => 422];
                }

                $foto = DB::table('dokumentasi_laporan')
                    ->where('id_dokumentasi_laporan', $idFoto)
                    ->where('id_laporan_kegiatan', $id)
                    ->first(['path_file']);

                if (! $foto) {
                    return ['status' => 404];
                }

                DB::table('dokumentasi_laporan')
                    ->where('id_dokumentasi_laporan', $idFoto)
                    ->where('id_laporan_kegiatan', $id)
                    ->delete();

                return ['status' => 200, 'path' => $foto->path_file];
            });
        } catch (QueryException $e) {
            Log::error('Gagal menghapus foto dokumentasi laporan', [
                'pengguna_id'         => Auth::id(),
                'id_laporan_kegiatan' => $id,
                'kode_galat'          => $e->getCode(),
                'dicatat_pada'        => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => PesanHasilSimpan::GAGAL], 500);
        }

        if ($hasil['status'] === 404) {
            LogKeamanan::catat(self::AKSI_HAPUS, 'ditolak', $request, Auth::id(), [
                'alasan'              => 'foto_atau_laporan_tidak_valid',
                'id_laporan_kegiatan' => $id,
                'id_dokumentasi_laporan' => $idFoto,
            ]);

            return response()->json(['pesan' => 'Foto atau laporan tidak ditemukan.'], 404);
        }

        if ($hasil['status'] === 422) {
            return response()->json([
                'pesan' => 'Foto hanya dapat dihapus pada laporan berstatus Draf.',
            ], 422);
        }

        // Hapus file setelah transaksi database berhasil.
        Storage::disk('local')->delete($hasil['path']);

        LogKeamanan::catat(self::AKSI_HAPUS, 'berhasil', $request, Auth::id(), [
            'id_laporan_kegiatan'    => $id,
            'id_dokumentasi_laporan' => $idFoto,
            'id_bidang'              => $idBidang,
        ]);

        return response()->json(['pesan' => 'Foto berhasil dihapus.']);
    }

    /**
     * Buka foto: hanya pengguna yang berhak melihat laporannya.
     * Tidak ada path berkas dari klien; foto dicari lewat ID laporan dan ID foto.
     */
    public function buka(Request $request, int $id, int $idFoto)
    {
        try {
            $laporan = DB::table('laporan_kegiatan')
                ->where('id_laporan_kegiatan', $id)
                ->first(['id_laporan_kegiatan', 'id_bidang', 'status']);

            $foto = $laporan
                ? DB::table('dokumentasi_laporan')
                    ->where('id_dokumentasi_laporan', $idFoto)
                    ->where('id_laporan_kegiatan', $id)
                    ->first(['path_file', 'nama_file_asli', 'mime_type'])
                : null;
        } catch (QueryException $e) {
            Log::error('Gagal memuat foto dokumentasi laporan', [
                'pengguna_id'         => Auth::id(),
                'id_laporan_kegiatan' => $id,
                'kode_galat'          => $e->getCode(),
                'dicatat_pada'        => now()->toDateTimeString(),
            ]);

            abort(500, 'Foto belum bisa dimuat. Silakan coba lagi.');
        }

        if (! $laporan || ! $foto) {
            abort(404, 'Foto tidak ditemukan.');
        }

        // Pesan sama untuk "tidak berhak" dan "tidak ada" agar tidak membocorkan data.
        if (! $this->bolehLihat($laporan)) {
            LogKeamanan::catat(self::AKSI_BUKA, 'ditolak', $request, Auth::id(), [
                'id_laporan_kegiatan'    => $id,
                'id_dokumentasi_laporan' => $idFoto,
            ]);

            abort(404, 'Foto tidak ditemukan.');
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        if (! $disk->exists($foto->path_file)) {
            Log::warning('Foto dokumentasi tercatat tetapi tidak ada di disk', [
                'id_laporan_kegiatan'    => $id,
                'id_dokumentasi_laporan' => $idFoto,
                'dicatat_pada'           => now()->toDateTimeString(),
            ]);

            abort(404, 'Foto tidak ditemukan.');
        }

        $mime = in_array($foto->mime_type, ['image/jpeg', 'image/png'], true)
            ? $foto->mime_type
            : 'application/octet-stream';

        return $disk->response(
            $foto->path_file,
            $foto->nama_file_asli ?: 'foto-dokumentasi',
            [
                'Content-Type'           => $mime,
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline'
        );
    }

    /**
     * Hak lihat sama dengan riwayat laporan (LaporanKegiatanController::riwayat):
     * Admin dan Penasihat melihat semua laporan non-Draf; bidang pemilik melihat semua status;
     * peran lain hanya laporan Terkirim dan Diperiksa.
     */
    private function bolehLihat(object $laporan): bool
    {
        $namaPeran = Auth::user()?->peran?->nama_peran;

        if (in_array($namaPeran, ['Admin', 'Penasihat'], true)) {
            return in_array($laporan->status, self::STATUS_NON_DRAF, true);
        }

        $idBidang = $this->idBidangAkun();

        if ($idBidang && (int) $laporan->id_bidang === $idBidang) {
            return true;
        }

        return in_array($laporan->status, self::STATUS_TERLIHAT, true);
    }

    // Berkas JPG diawali FF D8 FF, PNG diawali 89 "PNG" 0D 0A 1A 0A. Menolak berkas yang hanya diganti ekstensinya.
    private function jenisDariIsi(UploadedFile $berkas): ?array
    {
        $jalur = $berkas->getRealPath();

        if (! $jalur || ! ($h = @fopen($jalur, 'rb'))) {
            return null;
        }

        $kepala = (string) fread($h, 8);
        fclose($h);

        if (str_starts_with($kepala, "\xFF\xD8\xFF")) {
            return ['ekstensi' => 'jpg', 'mime' => 'image/jpeg'];
        }

        if ($kepala === "\x89PNG\r\n\x1A\n") {
            return ['ekstensi' => 'png', 'mime' => 'image/png'];
        }

        return null;
    }

    private function tolakBukanDraf(Request $request, int $id)
    {
        LogKeamanan::catat(self::AKSI_UNGGAH, 'ditolak', $request, Auth::id(), [
            'alasan'              => 'laporan_bukan_draf',
            'id_laporan_kegiatan' => $id,
        ]);

        return response()->json([
            'pesan' => 'Foto hanya dapat diunggah pada laporan berstatus Draf.',
        ], 422);
    }

    private function catatTolakValidasi(Request $request, int $id, string $alasan): void
    {
        LogKeamanan::catat(self::AKSI_UNGGAH, 'ditolak', $request, Auth::id(), [
            'alasan'              => $alasan,
            'id_laporan_kegiatan' => $id,
        ]);
    }

    private function idBidangAkun(): ?int
    {
        $id = DB::table('pengguna')
            ->where('id_pengguna', Auth::id())
            ->whereNull('dihapus_pada')
            ->value('id_bidang');

        return $id ? (int) $id : null;
    }
}