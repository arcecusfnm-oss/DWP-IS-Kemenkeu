<?php

namespace App\Http\Controllers;

use Closure;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * T-025 (B-107, US-064): unggah, daftar, dan buka dokumen organisasi.
 *
 * Akses   : unggah hanya Admin; daftar dan buka untuk semua pengguna yang masuk
 *           (middleware di routes/web.php).
 * Jenis   : dari URL ({jenis}), bukan dari isi request.
 * Simpan  : disk 'local' (storage/app/private), di luar folder publik, nama acak.
 * Validasi: ekstensi, tipe, ukuran, dan isi berkas.
 *
 * Dipakai ulang B-109 sampai B-112: tambahkan jenis di JENIS, dan bila formatnya
 * baru tambahkan di MIME serta isiSah().
 */
class DokumenController extends Controller
{
    /** Jenis dokumen yang dapat diunggah beserta format yang diterima. */
    private const JENIS = [
        'ad_art' => ['label' => 'AD/ART', 'format' => ['pdf']],
    ];

    /** Tipe yang disimpan dan dikirim ke browser; tidak pernah dari klien. */
    private const MIME = [
        'pdf' => 'application/pdf',
    ];

    private const BATAS_KB = 5120; // 5 MB (asumsi tim, belum dikonfirmasi klien)

    /** Daftar dokumen yang belum dihapus, terbaru lebih dulu. */
    public function index(Request $request): JsonResponse
    {
        $dokumen = DB::table('dokumen as d')
            ->join('pengguna as p', 'p.id_pengguna', '=', 'd.diunggah_oleh')
            ->whereNull('d.dihapus_pada')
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

        return response()->json([
            'total' => $dokumen->count(),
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
        $namaFormat = strtoupper(implode(' atau ', $format));

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'berkas' => [
                'bail', 'required', 'file',
                'extensions:'.$daftarFormat,
                'mimes:'.$daftarFormat,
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
            'berkas.mimes' => "Berkas harus berformat {$namaFormat}.",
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

        // Nama berkas di disk acak (hashName), nama asli tidak dipakai sebagai path.
        $path = $berkas->store('dokumen/'.$jenis, 'local');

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

    /** Periksa isi berkas, bukan hanya ekstensinya. */
    private function isiSah(UploadedFile $berkas): bool
    {
        $jalur = $berkas->getRealPath();

        if (! $jalur || ! ($h = @fopen($jalur, 'rb'))) {
            return false;
        }

        $kepala = (string) fread($h, 8);
        fclose($h);

        return match (strtolower($berkas->getClientOriginalExtension())) {
            'pdf' => str_starts_with($kepala, '%PDF-'),
            default => false,
        };
    }

    private function gagal(Request $request)
    {
        $pesan = 'Dokumen belum bisa disimpan. Silakan coba lagi.';

        return $request->expectsJson()
            ? response()->json(['pesan' => $pesan], 500)
            : redirect()->back()->withInput($request->only('judul'))->with('galat', $pesan);
    }
}
