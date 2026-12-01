<?php

namespace App\Http\Controllers;

use App\Support\PeranProgramKerja;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * B-125 (T-118): Pengelolaan program kerja khusus bidang Sekretariat.
 *
 * Akses  : Admin atau Pimpinan/Anggota Bidang yang terhubung ke bidang Sekretariat.
 * Bidang : selalu dikunci ke bidang 'Sekretariat' di server.
 */
class ProgramKerjaSekretariatController extends Controller
{
    private const BIDANG_SEKRETARIAT = 'Sekretariat';

    /**
     * Daftar program kerja Sekretariat beserta total anggaran otomatis per tahun (AC B-125 #3).
     */
    public function index(Request $request)
    {
        $akses = $this->otorisasiSekretariat();
        $idSekretariat = $akses['id_bidang'];

        $request->validate([
            'tahun' => ['nullable', 'integer', 'digits:4', 'min:2000', 'max:2100'],
        ], [
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.digits'  => 'Tahun harus terdiri dari 4 digit angka.',
            'tahun.min'     => 'Tahun di luar rentang yang diperbolehkan.',
            'tahun.max'     => 'Tahun di luar rentang yang diperbolehkan.',
        ]);

        $tahunAnggaran = $request->filled('tahun') ? $request->integer('tahun') : now()->year;

        try {
            $program = DB::table('program_kerja')
                ->where('id_bidang', $idSekretariat)
                ->whereNull('dihapus_pada')
                ->when($request->filled('cari'), function ($query) use ($request) {
                    $aman = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], trim((string) $request->input('cari')));
                    $query->where('nama_program', 'like', '%' . $aman . '%');
                })
                ->select([
                    'id_program_kerja',
                    'nama_program',
                    'tujuan',
                    'sasaran_peserta',
                    'metode',
                    'tanggal_mulai',
                    'tanggal_selesai',
                    'tempat',
                    'anggaran',
                    'keterangan',
                    'status',
                ])
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id_program_kerja')
                ->paginate(10)
                ->withQueryString();

            $totalAnggaran = (float) DB::table('program_kerja')
                ->where('id_bidang', $idSekretariat)
                ->whereNull('dihapus_pada')
                ->whereYear('tanggal_mulai', $tahunAnggaran)
                ->sum('anggaran');
        } catch (QueryException $e) {
            Log::error('Gagal memuat daftar program kerja Sekretariat', [
                'pelaku_id'    => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            abort(500, 'Daftar program kerja Sekretariat belum bisa dimuat. Silakan coba lagi.');
        }

        $pesan = $program->total() === 0
            ? 'Belum ada program kerja untuk bidang Sekretariat.'
            : null;

        if ($request->expectsJson()) {
            return response()->json([
                'bidang'        => self::BIDANG_SEKRETARIAT,
                'peran'         => $akses['peran_dipakai'],
                'data'          => $program->items(),
                'total'         => $program->total(),
                'halaman'       => $program->currentPage(),
                'totalAnggaran' => $totalAnggaran,
                'tahunAnggaran' => $tahunAnggaran,
                'pesan'         => $pesan,
            ]);
        }

        return view('program-kerja.sekretariat.index', [
            'programKerja'  => $program,
            'namaBidang'    => self::BIDANG_SEKRETARIAT,
            'totalAnggaran' => $totalAnggaran,
            'tahunAnggaran' => $tahunAnggaran,
            'pesan'         => $pesan,
        ]);
    }

    /**
     * Tampilkan form tambah program kerja Sekretariat.
     */
    public function create()
    {
        $this->otorisasiSekretariat();

        return view('program-kerja.sekretariat.tambah', [
            'namaBidang' => self::BIDANG_SEKRETARIAT,
        ]);
    }

    /**
     * T-118 (B-125): simpan program kerja baru untuk bidang Sekretariat.
     */
    public function store(Request $request)
    {
        $akses = $this->otorisasiSekretariat();
        $idSekretariat = $akses['id_bidang'];

        $data = $request->validate(self::aturan(), self::pesan());

        try {
            $idBaru = DB::table('program_kerja')->insertGetId([
                'id_bidang'       => $idSekretariat,
                'nama_program'    => $data['nama_program'],
                'tujuan'          => $data['tujuan'],
                'sasaran_peserta' => $data['sasaran_peserta'],
                'metode'          => $data['metode'],
                'tanggal_mulai'   => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'tempat'          => $data['tempat'],
                'anggaran'        => $data['anggaran'],
                'keterangan'      => $data['keterangan'] ?? null,
                'status'          => 'Diajukan',
                'dibuat_oleh'     => Auth::id(),
                'created_at'      => now(),
                'updated_at'      => now(),
            ], 'id_program_kerja');

            $tahunAnggaran = (int) substr($data['tanggal_mulai'], 0, 4);
            $totalAnggaran = (float) DB::table('program_kerja')
                ->where('id_bidang', $idSekretariat)
                ->whereNull('dihapus_pada')
                ->whereYear('tanggal_mulai', $tahunAnggaran)
                ->sum('anggaran');
        } catch (QueryException $e) {
            Log::error('Gagal menyimpan program kerja Sekretariat', [
                'pelaku_id'    => Auth::id(),
                'peran'        => $akses['peran_dipakai'],
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, 'Program kerja Sekretariat belum bisa disimpan. Silakan coba lagi.', 500);
        }

        // AC B-125 #4 & #5: catat peran yang dipakai (Admin / Anggota Bidang Sekretariat), waktu, pelaku, bidang, dan ID program.
        Log::info('Program kerja Sekretariat ditambahkan', [
            'pelaku_id'        => Auth::id(),
            'pelaku_username'  => Auth::user()?->nama_pengguna,
            'peran'            => $akses['peran_dipakai'],
            'bidang'           => self::BIDANG_SEKRETARIAT,
            'id_bidang'        => $idSekretariat,
            'id_program_kerja' => $idBaru,
            'dicatat_pada'     => now()->toDateTimeString(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan'            => 'Program kerja Sekretariat berhasil ditambahkan.',
                'id_program_kerja' => $idBaru,
                'bidang'           => self::BIDANG_SEKRETARIAT,
                'peran'            => $akses['peran_dipakai'],
                'totalAnggaran'    => $totalAnggaran,
                'tahunAnggaran'    => $tahunAnggaran,
            ], 201);
        }

        return redirect()
            ->route('program-kerja.sekretariat.index')
            ->with('sukses', 'Program kerja Sekretariat berhasil ditambahkan.');
    }

    /**
     * Pastikan pelaku adalah Admin atau pengisi proker (Pimpinan/Anggota Bidang) pada bidang Sekretariat.
     *
     * @return array{id_bidang: int, peran_dipakai: string}
     */
    private function otorisasiSekretariat(): array
    {
        $pengguna = Auth::user();

        if (! $pengguna) {
            abort(401, 'Silakan masuk terlebih dahulu.');
        }

        $idSekretariat = DB::table('bidang')
            ->where('nama_bidang', self::BIDANG_SEKRETARIAT)
            ->value('id_bidang');

        if (! $idSekretariat) {
            Log::error('Bidang Sekretariat belum terdaftar di database', [
                'pelaku_id'    => Auth::id(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            abort(500, 'Konfigurasi bidang Sekretariat belum tersedia.');
        }

        $namaPeran = $pengguna->peran?->nama_peran;

        // Jalur 1: Admin
        if ($namaPeran === 'Admin') {
            return [
                'id_bidang'     => (int) $idSekretariat,
                'peran_dipakai' => 'Admin',
            ];
        }

        // Jalur 2: Pengisi proker bidang Sekretariat (Anggota Bidang / Pimpinan Bidang Sekretariat)
        $idPengguna = (int) $pengguna->getAuthIdentifier();
        $bolehKelola = in_array($namaPeran, PeranProgramKerja::KELOLA_PROGRAM, true);

        if ($bolehKelola) {
            $terhubungLangsung = DB::table('pengguna')
                ->where('id_pengguna', $idPengguna)
                ->whereNull('dihapus_pada')
                ->where('id_bidang', $idSekretariat)
                ->exists();

            $terhubungPivot = ! $terhubungLangsung && DB::table('pengguna_bidang')
                ->where('id_pengguna', $idPengguna)
                ->where('id_bidang', $idSekretariat)
                ->exists();

            if ($terhubungLangsung || $terhubungPivot) {
                $peranDipakai = $namaPeran === 'Anggota Bidang'
                    ? 'Anggota Bidang Sekretariat'
                    : 'Pimpinan Bidang Sekretariat';

                return [
                    'id_bidang'     => (int) $idSekretariat,
                    'peran_dipakai' => $peranDipakai,
                ];
            }
        }

        Log::warning('Akses program kerja Sekretariat ditolak', [
            'pelaku_id'      => $idPengguna,
            'peran_akun'     => $namaPeran,
            'id_bidang_akun' => $pengguna->id_bidang,
            'dicatat_pada'   => now()->toDateTimeString(),
        ]);

        abort(403, 'Anda tidak memiliki hak akses.');
    }

    private function gagal(Request $request, string $pesan, int $status)
    {
        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan], $status);
        }

        return redirect()->back()->withInput()->with('galat', $pesan);
    }

    /** Aturan validasi 8 kolom wajib + keterangan opsional (AC B-125 #1, #2, #6). */
    public static function aturan(): array
    {
        return [
            'nama_program'    => ['required', 'string', 'max:255'],
            'tujuan'          => ['required', 'string', 'max:5000'],
            'sasaran_peserta' => ['required', 'string', 'max:255'],
            'metode'          => ['required', 'string', 'max:255'],
            'tanggal_mulai'   => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'tempat'          => ['required', 'string', 'max:255'],
            'anggaran'        => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'keterangan'      => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** Pesan validasi per kolom. */
    public static function pesan(): array
    {
        return [
            'nama_program.required'          => 'Nama program wajib diisi',
            'nama_program.max'               => 'Nama program maksimal 255 karakter',
            'tujuan.required'                => 'Tujuan wajib diisi',
            'tujuan.max'                     => 'Tujuan maksimal 5000 karakter',
            'tanggal_mulai.required'         => 'Tanggal mulai wajib diisi',
            'tanggal_mulai.date_format'      => 'Format tanggal mulai tidak valid',
            'tanggal_selesai.required'       => 'Tanggal selesai wajib diisi',
            'tanggal_selesai.date_format'    => 'Format tanggal selesai tidak valid',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai',
            'sasaran_peserta.required'       => 'Sasaran peserta wajib diisi',
            'sasaran_peserta.max'            => 'Sasaran peserta maksimal 255 karakter',
            'metode.required'                => 'Metode wajib diisi',
            'metode.max'                     => 'Metode maksimal 255 karakter',
            'tempat.required'                => 'Tempat wajib diisi',
            'tempat.max'                     => 'Tempat maksimal 255 karakter',
            'anggaran.required'              => 'Anggaran wajib diisi',
            'anggaran.numeric'               => 'Anggaran harus berupa angka',
            'anggaran.min'                   => 'Anggaran tidak boleh negatif',
            'anggaran.max'                   => 'Anggaran terlalu besar',
            'keterangan.max'                 => 'Keterangan maksimal 2000 karakter',
        ];
    }
}