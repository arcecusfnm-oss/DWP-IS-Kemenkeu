<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Support\LogKeamanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LaporanRealisasiController extends Controller
{
    private function pengguna()
    {
        return Pengguna::where('id_pengguna', Auth::id())
            ->whereNull('dihapus_pada')
            ->first();
    }

    private function peran($user): ?string
    {
        if (!$user) return null;
        if (is_string($user->peran)) return $user->peran;

        return $user->peran->nama_peran
            ?? $user->peran->nama
            ?? null;
    }

    private function akses($user, $laporan): bool
    {
        if (!$user) {
            return false;
        }

        if (in_array($this->peran($user), ['Admin', 'Penasihat'], true)) {
            return true;
        }

        return $this->peran($user) === 'Anggota Bidang'
            && $user->id_bidang
            && (int) $user->id_bidang === (int) $laporan->id_bidang;
    }

    // T-091: halaman formulir dan daftar (Anggota Bidang)
    public function halaman()
    {
        $user = $this->pengguna();
        abort_unless($user && $user->id_bidang, 403, 'Akses ditolak');

        $daftar = DB::table('laporan_realisasi as lr')
            ->leftJoin('pengguna as p', 'p.id_pengguna', '=', 'lr.dibuat_oleh')
            ->where('lr.id_bidang', $user->id_bidang)
            ->select('lr.*', 'p.nama_lengkap as pengisi')
            ->selectSub(DB::table('dokumentasi_realisasi as d')
                ->selectRaw('count(*)')
                ->whereColumn('d.id_laporan_realisasi', 'lr.id_laporan_realisasi'), 'jumlah_foto')
            ->orderByDesc('lr.tanggal')
            ->get();

        return view('laporan-kegiatan.realisasi', [
            'daftar' => $daftar,
            'namaBidang' => DB::table('bidang')->where('id_bidang', $user->id_bidang)->value('nama_bidang'),
            'templat' => DB::table('template_laporan')->orderBy('id_template_laporan')->first(),
        ]);
    }

    public function index(Request $request)
    {
        $user = $this->pengguna();
        if (!$user) return response()->json(['message' => 'Pengguna tidak ditemukan.'], 404);

        $query = DB::table('laporan_realisasi');

        if (in_array($this->peran($user), ['Admin', 'Penasihat'], true)) {
            // Admin dan Penasihat dapat membaca seluruh laporan, termasuk Draf.
        } elseif ($this->peran($user) === 'Anggota Bidang' && $user->id_bidang) {
            $query->where('id_bidang', $user->id_bidang);
        } else {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $templat = DB::table('template_laporan')->orderBy('id_template_laporan')->first();

        return response()->json([
            'template' => $templat ? [
                'label_judul_kegiatan' => $templat->label_judul_kegiatan,
                'label_tanggal_kegiatan' => $templat->label_tanggal_kegiatan,
                'label_penjelasan_singkat' => $templat->label_penjelasan_singkat,
                'label_dokumentasi' => $templat->label_dokumentasi,
            ] : null,
            'data' => $query->orderByDesc('tanggal')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $this->pengguna();

        if (!$user || $this->peran($user) !== 'Anggota Bidang') {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if (!$user->id_bidang) {
            return response()->json(['message' => 'Bidang tidak ditemukan.'], 403);
        }

        $data = $request->validate([
            'judul_kegiatan' => ['required', 'string', 'max:255'],
            'penjelasan_singkat' => ['required', 'string'],
            'tanggal' => ['required', 'date'],
        ]);

        $id = DB::table('laporan_realisasi')->insertGetId([
            'id_bidang' => $user->id_bidang,
            'dibuat_oleh' => $user->id_pengguna,
            'judul_kegiatan' => $data['judul_kegiatan'],
            'penjelasan_singkat' => $data['penjelasan_singkat'],
            'tanggal' => $data['tanggal'],
            'status' => 'Draf',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_laporan_realisasi');

        LogKeamanan::catat('Simpan laporan realisasi', 'berhasil', $request,
            $user->id_pengguna, ['id_laporan_realisasi' => $id]);

        $templat = DB::table('template_laporan')->orderBy('id_template_laporan')->first();

        return response()->json([
            'message' => 'Laporan realisasi berhasil disimpan.',
            'template' => $templat ? [
                'label_judul_kegiatan' => $templat->label_judul_kegiatan,
                'label_tanggal_kegiatan' => $templat->label_tanggal_kegiatan,
                'label_penjelasan_singkat' => $templat->label_penjelasan_singkat,
                'label_dokumentasi' => $templat->label_dokumentasi,
            ] : null,
            'data' => DB::table('laporan_realisasi')
                ->where('id_laporan_realisasi', $id)->first(),
        ], 201);
    }

    public function show(Request $request, int $id)
    {
        $user = $this->pengguna();
        $laporan = DB::table('laporan_realisasi')
            ->where('id_laporan_realisasi', $id)->first();

        if (!$user || !$laporan) {
            return response()->json(['message' => 'Laporan tidak ditemukan.'], 404);
        }

        if (!$this->akses($user, $laporan)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $foto = DB::table('dokumentasi_realisasi')
            ->where('id_laporan_realisasi', $id)
            ->select('id_dokumentasi_realisasi', 'id_laporan_realisasi',
                'nama_file_asli', 'ukuran_file', 'mime_type', 'created_at')
            ->get();

        $templat = DB::table('template_laporan')->orderBy('id_template_laporan')->first();

        return response()->json([
            'template' => $templat ? [
                'label_judul_kegiatan' => $templat->label_judul_kegiatan,
                'label_tanggal_kegiatan' => $templat->label_tanggal_kegiatan,
                'label_penjelasan_singkat' => $templat->label_penjelasan_singkat,
                'label_dokumentasi' => $templat->label_dokumentasi,
            ] : null,
            'data' => $laporan,
            'dokumentasi' => $foto,
        ]);
    }

    public function unggahDokumentasi(Request $request, int $id)
    {
        $user = $this->pengguna();

        if (!$user || $this->peran($user) !== 'Anggota Bidang') {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $laporan = DB::table('laporan_realisasi')
            ->where('id_laporan_realisasi', $id)
            ->where('id_bidang', $user->id_bidang)
            ->where('status', 'Draf')->first();

        if (!$laporan) {
            return response()->json(['message' => 'Laporan tidak ditemukan atau tidak dapat diubah.'], 404);
        }

        $data = $request->validate([
            'foto' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        $file = $data['foto'];
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getPathname());

        if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
            return response()->json(['message' => 'File harus JPG atau PNG.'], 422);
        }

        $ext = $mime === 'image/png' ? 'png' : 'jpg';
        $name = Str::random(40) . '.' . $ext;
        $dir = 'laporan-realisasi/' . $id;
        $path = $dir . '/' . $name;

        $file->storeAs($dir, $name, 'local');

        try {
            $idFoto = DB::table('dokumentasi_realisasi')->insertGetId([
                'id_laporan_realisasi' => $id,
                'nama_file_asli' => $file->getClientOriginalName(),
                'path_file' => $path,
                'ukuran_file' => $file->getSize(),
                'mime_type' => $mime,
                'diunggah_oleh' => $user->id_pengguna,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_dokumentasi_realisasi');
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        LogKeamanan::catat('Unggah dokumentasi laporan realisasi', 'berhasil',
            $request, $user->id_pengguna,
            ['id_dokumentasi_realisasi' => $idFoto]);

        return response()->json([
            'message' => 'Dokumentasi berhasil diunggah.',
            'data' => [
                'id_dokumentasi_realisasi' => $idFoto,
                'id_laporan_realisasi' => $id,
                'nama_file_asli' => $file->getClientOriginalName(),
                'ukuran_file' => $file->getSize(),
                'mime_type' => $mime,
            ],
        ], 201);
    }

    public function bukaDokumentasi(Request $request, int $id, int $idFoto)
    {
        $user = $this->pengguna();

        $laporan = DB::table('laporan_realisasi')
            ->where('id_laporan_realisasi', $id)->first();

        $foto = DB::table('dokumentasi_realisasi')
            ->where('id_dokumentasi_realisasi', $idFoto)
            ->where('id_laporan_realisasi', $id)->first();

        if (!$user || !$laporan || !$foto) {
            return response()->json(['message' => 'Dokumentasi tidak ditemukan.'], 404);
        }

        if (!$this->akses($user, $laporan)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if (!Storage::disk('local')->exists($foto->path_file)) {
            return response()->json(['message' => 'File tidak tersedia.'], 404);
        }

        return response()->file(Storage::disk('local')->path($foto->path_file), [
            'Content-Type' => $foto->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}