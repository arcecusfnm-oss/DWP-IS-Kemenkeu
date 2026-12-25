<?php

namespace App\Http\Controllers;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;
use ZipArchive;

/**
 * T-025 (B-107, US-064): unggah, daftar, dan buka dokumen organisasi.
 *
 * Akses   : unggah hanya Admin; daftar dan buka untuk semua pengguna yang masuk
 *           (middleware di routes/web.php).
 * Jenis   : dari URL ({jenis}), bukan dari isi request.
 * Simpan  : disk 'local' (storage/app/private), di luar folder publik, nama acak.
 * Validasi: ekstensi, tipe, ukuran, dan isi berkas.
 *
 * T-030 (B-108, US-015): cari dokumen berdasarkan kata kunci pada judul (?cari=).
 * T-040 (B-110, US-066): jenis kebijakan, menerima PDF dan DOCX.
 *
 * Dipakai ulang B-109 sampai B-112: tambahkan jenis di JENIS, dan bila formatnya
 * baru tambahkan di MIME serta isiSah().
 */
class DokumenController extends Controller
{
    /** Jenis dokumen yang dapat diunggah beserta format yang diterima. */
    private const JENIS = [
        'ad_art' => ['label' => 'AD/ART', 'format' => ['pdf']],
        'notulen' => ['label' => 'Notulen Rapat', 'format' => ['pdf', 'docx']],
        'kebijakan' => ['label' => 'Kebijakan', 'format' => ['pdf', 'docx']],
        'dokumentasi_lama' => ['label' => 'Dokumentasi Lama', 'format' => ['jpg', 'png']],
    ];

    /** Jenis yang tampil pada formulir unggah di halaman Dokumen. */
    private const FORMULIR = ['ad_art', 'notulen', 'kebijakan', 'dokumentasi_lama'];

    /** Tipe yang disimpan dan dikirim ke browser; tidak pernah dari klien. */
    private const MIME = [
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
    ];

    private const BATAS_KB = 5120; // 5 MB (asumsi tim, belum dikonfirmasi klien)

    /**
     * Halaman Dokumen (T-026); datanya diambil dari index().
     * FORMULIR menentukan jenis yang sudah punya formulir unggah di halaman.
     */
    public function halaman(): View
    {
        return view('dokumen.index', [
            'bolehUnggah' => Auth::user()->peran?->nama_peran === 'Admin',
            'jenisUnggah' => array_intersect_key(self::JENIS, array_flip(self::FORMULIR)),
        ]);
    }

    /** Daftar dan pencarian dokumen yang belum dihapus, terbaru lebih dulu. */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cari' => ['bail', 'nullable', 'string', 'max:100'],
        ], [
            'cari.string' => 'Kata kunci tidak valid.',
            'cari.max' => 'Kata kunci maksimal 100 karakter.',
        ]);

        $cari = trim($data['cari'] ?? '');

        $dokumen = DB::table('dokumen as d')
            ->join('pengguna as p', 'p.id_pengguna', '=', 'd.diunggah_oleh')
            ->whereNull('d.dihapus_pada')
            ->when($cari !== '', function ($q) use ($cari) {
                // Karakter khusus LIKE diperlakukan sebagai teks biasa (AC 4 B-108).
                $aman = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $cari);
                $q->where('d.judul', 'like', '%'.$aman.'%');
            })
            ->orderByDesc('d.diunggah_pada')
            ->orderByDesc('d.id_dokumen')
            ->get([
                'd.id_dokumen',
                'd.jenis',
                'd.judul',
                'd.nama_file_asli',
                'd.ukuran_file',
                'd.diunggah_pada',
                'p.nama_lengkap as nama_pengunggah',
            ])
            ->map(fn ($baris) => [
                'id_dokumen' => (int) $baris->id_dokumen,
                'jenis' => $baris->jenis,
                'label_jenis' => self::JENIS[$baris->jenis]['label'] ?? $baris->jenis,
                'judul' => $baris->judul,
                'nama_file_asli' => $baris->nama_file_asli,
                'ukuran_file' => (int) $baris->ukuran_file,
                'nama_pengunggah' => $baris->nama_pengunggah,
                'diunggah_pada' => $baris->diunggah_pada,
                'url_berkas' => route('dokumen.berkas', ['id' => $baris->id_dokumen]),
            ]);

        $pesan = null;

        if ($dokumen->isEmpty()) {
            $pesan = $cari !== '' ? 'Data tidak ditemukan' : 'Belum ada dokumen';
        }

        // Kata kunci tidak dicatat karena dapat memuat data pribadi.
        if ($cari !== '') {
            Log::info('dokumen.dicari', [
                'pengguna_id' => Auth::id(),
                'panjang_kata_kunci' => mb_strlen($cari),
                'jumlah_hasil' => $dokumen->count(),
            ]);
        }

        return response()->json([
            'cari' => $cari !== '' ? $cari : null,
            'total' => $dokumen->count(),
            'pesan' => $pesan,
            'data' => $dokumen,
        ]);
    }

    /** Unggah dokumen baru (Admin). */
    public function store(Request $request, string $jenis)
    {
        if (! isset(self::JENIS[$jenis])) {
            abort(404, 'Jenis dokumen tidak ditemukan.');
        }

        $format = self::JENIS[$jenis]['format'];
        $daftarFormat = implode(',', $format);
        $namaFormat = implode(' atau ', array_map('strtoupper', $format));

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'berkas' => [
                'bail', 'required', 'file',
                'extensions:'.$daftarFormat,
                'max:'.self::BATAS_KB,
                function (string $atribut, mixed $nilai, Closure $gagal) use ($namaFormat) {
                    if (! $nilai instanceof UploadedFile || ! $this->isiSah($nilai)) {
                        $gagal("Isi berkas bukan {$namaFormat} yang valid.");
                    }
                },
            ],
        ], [
            'judul.required' => 'Judul dokumen wajib diisi.',
            'judul.string' => 'Judul dokumen tidak valid.',
            'judul.max' => 'Judul dokumen maksimal 255 karakter.',
            'berkas.required' => 'Berkas wajib dipilih.',
            'berkas.file' => 'Berkas tidak valid.',
            'berkas.extensions' => "Berkas harus berformat {$namaFormat}.",
            'berkas.max' => 'Ukuran berkas maksimal 5 MB.',
            'berkas.uploaded' => 'Berkas gagal diunggah. Silakan coba lagi.',
        ]);

        /** @var UploadedFile $berkas */
        $berkas = $request->file('berkas');
        $ekstensi = strtolower($berkas->getClientOriginalExtension());
        $ukuran = (int) $berkas->getSize();

        // Nama asli hanya untuk tampilan: buang karakter kontrol, batasi panjang.
        $namaAsli = mb_substr(
            (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $berkas->getClientOriginalName()),
            0,
            255
        );
        $namaAsli = $namaAsli !== '' ? $namaAsli : 'dokumen.'.$ekstensi;

        // Nama berkas di disk acak, nama asli tidak dipakai sebagai path.
        $path = $berkas->storeAs('dokumen/'.$jenis, Str::random(40).'.'.$ekstensi, 'local');

        if (! $path) {
            return $this->gagal($request);
        }

        $waktu = now();

        try {
            $idDokumen = DB::table('dokumen')->insertGetId([
                'jenis' => $jenis,
                'judul' => $data['judul'],
                'nama_file_asli' => $namaAsli,
                'path_file' => $path,
                'mime_type' => self::MIME[$ekstensi],
                'ukuran_file' => $ukuran,
                'diunggah_oleh' => Auth::id(),
                'diunggah_pada' => $waktu,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ], 'id_dokumen');
        } catch (Throwable $e) {
            // Gagal di tengah jalan: tidak boleh ada berkas yatim di disk.
            Storage::disk('local')->delete($path);

            Log::error('Gagal menyimpan dokumen', [
                'pengguna_id' => Auth::id(),
                'jenis' => $jenis,
                'kelas_galat' => get_class($e),
                'kode_galat' => $e->getCode(),
            ]);

            return $this->gagal($request);
        }

        // Log tanpa isi, judul, dan nama berkas.
        Log::info('dokumen.diunggah', [
            'id_dokumen' => $idDokumen,
            'jenis' => $jenis,
            'ukuran_byte' => $ukuran,
            'diunggah_oleh' => Auth::id(),
        ]);

        $pesan = 'Dokumen '.self::JENIS[$jenis]['label'].' berhasil diunggah.';

        if ($request->expectsJson()) {
            return response()->json([
                'pesan' => $pesan,
                'data' => [
                    'id_dokumen' => $idDokumen,
                    'jenis' => $jenis,
                    'judul' => $data['judul'],
                    'nama_file_asli' => $namaAsli,
                    'ukuran_file' => $ukuran,
                    'nama_pengunggah' => Auth::user()->nama_lengkap,
                    'diunggah_pada' => $waktu->toDateTimeString(),
                    'url_berkas' => route('dokumen.berkas', ['id' => $idDokumen]),
                ],
            ], 201);
        }

        return redirect()->back()->with('sukses', $pesan);
    }

    /** Soft-delete dokumen organisasi (Admin); berkas fisik tetap disimpan. */
    public function hapus(int $id): JsonResponse
    {
        $dokumen = DB::table('dokumen')
            ->where('id_dokumen', $id)
            ->whereNull('dihapus_pada')
            ->first(['id_dokumen', 'jenis']);

        if (! $dokumen) {
            return response()->json([
                'pesan' => 'Dokumen tidak ditemukan atau sudah dihapus.',
            ], 404);
        }

        $waktu = now();

        $jumlah = DB::table('dokumen')
            ->where('id_dokumen', $id)
            ->whereNull('dihapus_pada')
            ->update([
                'dihapus_pada' => $waktu,
                'updated_at' => $waktu,
            ]);

        if ($jumlah !== 1) {
            return response()->json([
                'pesan' => 'Dokumen gagal dihapus. Silakan coba lagi.',
            ], 500);
        }

        Log::info('dokumen.dihapus', [
            'id_dokumen' => $id,
            'jenis' => $dokumen->jenis,
            'dihapus_oleh' => Auth::id(),
        ]);

        return response()->json([
            'pesan' => 'Dokumen berhasil dihapus.',
        ]);
    }

    /** Buka berkas dokumen. Berkas dicari lewat ID, path tidak pernah dikirim ke klien. */
    public function berkas(int $id)
    {
        $dokumen = DB::table('dokumen')
            ->where('id_dokumen', $id)
            ->whereNull('dihapus_pada')
            ->first(['jenis', 'path_file', 'nama_file_asli', 'mime_type']);

        if (! $dokumen) {
            abort(404, 'Dokumen tidak ditemukan.');
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        if (! $disk->exists($dokumen->path_file)) {
            Log::warning('Dokumen tercatat tetapi berkasnya tidak ada di disk', [
                'id_dokumen' => $id,
            ]);

            abort(404, 'Berkas tidak ditemukan.');
        }

        Log::info('dokumen.dibuka', [
            'id_dokumen' => $id,
            'jenis' => $dokumen->jenis,
            'dibuka_oleh' => Auth::id(),
        ]);

        return $disk->response($dokumen->path_file, $dokumen->nama_file_asli, [
            'Content-Type' => $dokumen->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    /** Periksa isi berkas sesuai ekstensinya, bukan hanya nama berkasnya. */
    private function isiSah(UploadedFile $berkas): bool
    {
        $jalur = $berkas->getRealPath();

        if (! $jalur) {
            return false;
        }

        return match (strtolower($berkas->getClientOriginalExtension())) {
            'pdf' => $berkas->getMimeType() === self::MIME['pdf'] && $this->isiPdf($jalur),
            'docx' => $this->isiDocx($jalur),
            'jpg' => $berkas->getMimeType() === self::MIME['jpg'] && $this->isiGambar($jalur, IMAGETYPE_JPEG),
            'png' => $berkas->getMimeType() === self::MIME['png'] && $this->isiGambar($jalur, IMAGETYPE_PNG),
            default => false,
        };
    }

    /** Pastikan berkas benar-benar gambar dengan tipe JPEG atau PNG yang sesuai. */
    private function isiGambar(string $jalur, int $tipe): bool
    {
        $info = @getimagesize($jalur);

        return $info !== false
            && ($info[2] ?? null) === $tipe
            && ($info['mime'] ?? null) === ($tipe === IMAGETYPE_JPEG ? self::MIME['jpg'] : self::MIME['png']);
    }

    private function isiPdf(string $jalur): bool
    {
        return file_get_contents($jalur, false, null, 0, 5) === '%PDF-';
    }

    /**
     * DOCX adalah arsip ZIP berisi dokumen Word. Isinya diperiksa langsung karena
     * sebagian DOCX sah hanya terbaca server sebagai ZIP biasa. ZIP lain, XLSX,
     * dan dokumen ber-macro (DOCM) yang diganti ekstensinya ikut ditolak.
     */
    private function isiDocx(string $jalur): bool
    {
        $zip = new ZipArchive;

        if ($zip->open($jalur, ZipArchive::RDONLY) !== true) {
            return false;
        }

        $daftarTipe = (string) $zip->getFromName('[Content_Types].xml', 1024 * 1024);
        $adaDokumen = $zip->locateName('word/document.xml') !== false;
        $adaMacro = $zip->locateName('word/vbaProject.bin') !== false;
        $zip->close();

        return $adaDokumen
            && ! $adaMacro
            && str_contains($daftarTipe, 'wordprocessingml.document.main+xml');
    }

    private function gagal(Request $request)
    {
        $pesan = 'Dokumen belum bisa disimpan. Silakan coba lagi.';

        return $request->expectsJson()
            ? response()->json(['pesan' => $pesan], 500)
            : redirect()->back()->withInput($request->only('judul'))->with('galat', $pesan);
    }
}