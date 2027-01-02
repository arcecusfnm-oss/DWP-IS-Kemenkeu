<?php

namespace App\Http\Controllers;

use App\Support\PeranProgramKerja;
use App\Support\PesanHasilSimpan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * B-125 (T-118) & B-126 (T-123): Pengelolaan program kerja khusus bidang Sekretariat.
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
        $akses = $this->otorisasiLihatSekretariat();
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
                ->whereNull('diarsipkan_pada')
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
                    DB::raw("CASE WHEN program_kerja.status IN ('Perlu Revisi', 'Ditolak') THEN program_kerja.catatan_revisi ELSE NULL END AS catatan_revisi"),
                ])
                ->selectSub(\App\Support\PersetujuanProker::hitung(), 'tahap_disetujui')
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id_program_kerja')
                ->paginate(10)
                ->withQueryString();

            $totalAnggaran = (float) DB::table('program_kerja')
                ->where('id_bidang', $idSekretariat)
                ->where('status', '!=', 'Ditolak')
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
            'bacaSaja'      => PeranProgramKerja::hanyaBacaSekretariat(Auth::user()),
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
                ->where('status', '!=', 'Ditolak')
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

            return $this->gagal($request, PesanHasilSimpan::GAGAL, 500);
        }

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
                'pesan'            => PesanHasilSimpan::SUKSES,
                'id_program_kerja' => $idBaru,
                'bidang'           => self::BIDANG_SEKRETARIAT,
                'peran'            => $akses['peran_dipakai'],
                'totalAnggaran'    => $totalAnggaran,
                'tahunAnggaran'    => $tahunAnggaran,
            ], 201);
        }

        return redirect()
            ->route('program-kerja.sekretariat.index')
            ->with('sukses', PesanHasilSimpan::SUKSES);
    }

    /**
     * T-123 (B-126): tampilkan form ubah program kerja Sekretariat.
     */
    public function edit(int $id)
    {
        $akses = $this->otorisasiSekretariat();
        $idSekretariat = $akses['id_bidang'];

        try {
            $program = DB::table('program_kerja')
                ->where('id_program_kerja', $id)
                ->whereNull('dihapus_pada')
                ->first();
        } catch (QueryException $e) {
            Log::error('Gagal memuat form ubah program kerja Sekretariat', [
                'pelaku_id'        => Auth::id(),
                'id_program_kerja' => $id,
                'kode_galat'       => $e->getCode(),
                'dicatat_pada'     => now()->toDateTimeString(),
            ]);

            abort(500, 'Terjadi kesalahan. Silakan coba lagi.');
        }

        if (! $program) {
            abort(404, 'Program kerja tidak ditemukan.');
        }

        if ((int) $program->id_bidang !== $idSekretariat) {
            Log::warning('Buka form ubah program kerja bukan Sekretariat ditolak', [
                'pelaku_id'        => Auth::id(),
                'id_program_kerja' => $id,
                'id_bidang_target' => $program->id_bidang,
                'dicatat_pada'     => now()->toDateTimeString(),
            ]);

            abort(403, 'Anda tidak memiliki hak akses.');
        }

        if (($program->status ?? '') === 'Ditolak') {
            abort(403, 'Program kerja yang ditolak tidak dapat diubah.');
        }

        return view('program-kerja.sekretariat.edit', [
            'program'    => $program,
            'namaBidang' => self::BIDANG_SEKRETARIAT,
        ]);
    }

    /**
     * T-123 (B-126): simpan perubahan program kerja Sekretariat.
     */
    public function update(Request $request, int $id)
    {
        $akses = $this->otorisasiSekretariat();
        $idSekretariat = $akses['id_bidang'];

        try {
            $lama = DB::table('program_kerja')
                ->where('id_program_kerja', $id)
                ->whereNull('dihapus_pada')
                ->first();
        } catch (QueryException $e) {
            Log::error('Gagal memuat program kerja Sekretariat untuk diubah', [
                'pelaku_id'        => Auth::id(),
                'id_program_kerja' => $id,
                'kode_galat'       => $e->getCode(),
                'dicatat_pada'     => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, PesanHasilSimpan::GAGAL, 500);
        }

        if (! $lama) {
            abort(404, 'Program kerja tidak ditemukan.');
        }

        if ((int) $lama->id_bidang !== $idSekretariat) {
            Log::warning('Ubah program kerja bukan Sekretariat ditolak', [
                'pelaku_id'        => Auth::id(),
                'id_program_kerja' => $id,
                'id_bidang_target' => $lama->id_bidang,
                'dicatat_pada'     => now()->toDateTimeString(),
            ]);

            abort(403, 'Anda tidak memiliki hak akses.');
        }

        if (($lama->status ?? '') === 'Ditolak') {
            return $this->gagal($request, 'Program kerja yang ditolak tidak dapat diubah.', 422);
        }

        // AC B-126 #1 & #2: validasi seluruh 8 kolom wajib + keterangan opsional
        $data = $request->validate(self::aturan(), self::pesan());

        $berubah = [];
        foreach ($data as $kolom => $baru) {
            $lamaNilai = $lama->{$kolom};

            if ($kolom === 'anggaran') {
                $sama = ($lamaNilai === null || $baru === null)
                    ? $lamaNilai === $baru
                    : (float) $lamaNilai === (float) $baru;
            } elseif (in_array($kolom, ['tanggal_mulai', 'tanggal_selesai'], true)) {
                $sama = substr((string) $lamaNilai, 0, 10) === (string) $baru;
            } else {
                $sama = (string) ($lamaNilai ?? '') === (string) ($baru ?? '');
            }

            if (! $sama) {
                $berubah[] = $kolom;
            }
        }

        // AC B-126 #3: program berstatus Perlu Revisi diajukan kembali menjadi Diajukan
        $statusLama  = property_exists($lama, 'status') ? (string) ($lama->status ?? '') : '';
        $ajukanUlang = strcasecmp($statusLama, 'Perlu Revisi') === 0;

        if ($ajukanUlang) {
            $berubah[] = 'status';
        }

        if ($berubah === []) {
            if ($request->expectsJson()) {
                return response()->json([
                    'pesan'            => 'Tidak ada perubahan pada program kerja Sekretariat.',
                    'id_program_kerja' => $id,
                ]);
            }

            return redirect()
                ->route('program-kerja.sekretariat.index')
                ->with('sukses', 'Tidak ada perubahan pada program kerja Sekretariat.');
        }

        $payloadUpdate = [
            'nama_program'    => $data['nama_program'],
            'tujuan'          => $data['tujuan'],
            'sasaran_peserta' => $data['sasaran_peserta'],
            'metode'          => $data['metode'],
            'tanggal_mulai'   => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'tempat'          => $data['tempat'],
            'anggaran'        => $data['anggaran'],
            'keterangan'      => $data['keterangan'] ?? null,
            'updated_at'      => now(),
        ];

        if ($ajukanUlang && property_exists($lama, 'status')) {
            $payloadUpdate['status'] = 'Diajukan';
        }

        try {
            DB::table('program_kerja')
                ->where('id_program_kerja', $id)
                ->where('id_bidang', $idSekretariat)
                ->whereNull('dihapus_pada')
                ->update($payloadUpdate);

            // Isi program berubah sebelum disetujui: persetujuan diulang dari tahap pertama.
            if (strcasecmp($statusLama, 'Disetujui') !== 0) {
                \App\Support\PersetujuanProker::ulang($id);
            }
        } catch (QueryException $e) {
            // AC B-126 #5: jika gagal server, pesan kesalahan tampil dan isian form tetap dipertahankan
            Log::error('Gagal mengubah program kerja Sekretariat', [
                'pelaku_id'        => Auth::id(),
                'peran'            => $akses['peran_dipakai'],
                'id_program_kerja' => $id,
                'kode_galat'       => $e->getCode(),
                'dicatat_pada'     => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, PesanHasilSimpan::GAGAL, 500);
        }

        // AC B-126 #4: log mencatat pelaku dan peran yang dipakai (Admin / Anggota Bidang Sekretariat)
        Log::info('Program kerja Sekretariat diubah', [
            'pelaku_id'        => Auth::id(),
            'pelaku_username'  => Auth::user()?->nama_pengguna,
            'peran'            => $akses['peran_dipakai'],
            'bidang'           => self::BIDANG_SEKRETARIAT,
            'id_bidang'        => $idSekretariat,
            'id_program_kerja' => $id,
            'kolom_berubah'    => $berubah,
            'dicatat_pada'     => now()->toDateTimeString(),
        ]);

        $pesanSukses = $ajukanUlang
            ? 'Program kerja Sekretariat berhasil diperbaiki dan diajukan kembali.'
            : PesanHasilSimpan::SUKSES;

        if ($request->expectsJson()) {
            return response()->json([
                'pesan'            => $pesanSukses,
                'id_program_kerja' => $id,
                'bidang'           => self::BIDANG_SEKRETARIAT,
                'peran'            => $akses['peran_dipakai'],
                'status'           => $payloadUpdate['status'] ?? $statusLama,
            ]);
        }

        return redirect()
            ->route('program-kerja.sekretariat.index')
            ->with('sukses', $pesanSukses);
    }

    /**
     * T-128 (B-127): hapus lunak program kerja Sekretariat.
     * Aturan sementara sama dengan B-047 (asumsi tim, menunggu konfirmasi Bu Sri):
     * program Disetujui tidak dapat dihapus; kegiatan ikut disembunyikan.
     */
    public function destroy(Request $request, int $id)
    {
        $akses = $this->otorisasiSekretariat();
        $idSekretariat = $akses['id_bidang'];

        try {
            $program = DB::table('program_kerja')
                ->where('id_program_kerja', $id)
                ->whereNull('dihapus_pada')
                ->first(['id_program_kerja', 'id_bidang', 'nama_program', 'status']);
        } catch (QueryException $e) {
            Log::error('Gagal memuat program kerja Sekretariat untuk dihapus', [
                'pelaku_id'        => Auth::id(),
                'peran'            => $akses['peran_dipakai'],
                'id_program_kerja' => $id,
                'kode_galat'       => $e->getCode(),
                'dicatat_pada'     => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, 'Program kerja Sekretariat belum bisa dihapus. Silakan coba lagi.', 500);
        }

        // AC #2: ID tidak ada / sudah terhapus -> pesan umum
        if (! $program) {
            abort(404, 'Program kerja tidak ditemukan.');
        }

        // AC #3: hanya program Sekretariat yang bisa dihapus lewat endpoint ini
        if ((int) $program->id_bidang !== $idSekretariat) {
            Log::warning('Hapus program kerja bukan Sekretariat ditolak', [
                'pelaku_id'        => Auth::id(),
                'peran'            => $akses['peran_dipakai'],
                'id_program_kerja' => $id,
                'id_bidang_target' => $program->id_bidang,
                'dicatat_pada'     => now()->toDateTimeString(),
            ]);

            abort(403, 'Anda tidak memiliki hak akses.');
        }

        // AC #2: status Disetujui tidak dapat dihapus
        if (strcasecmp((string) ($program->status ?? ''), 'Disetujui') === 0) {
            Log::warning('Hapus program kerja Sekretariat berstatus Disetujui ditolak', [
                'pelaku_id'        => Auth::id(),
                'peran'            => $akses['peran_dipakai'],
                'id_program_kerja' => $id,
                'dicatat_pada'     => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, 'Program kerja yang sudah disetujui tidak dapat dihapus.', 422);
        }

        // AC #1: konfirmasi diperiksa di server
        $dikonfirmasi = filter_var(
            $request->input('konfirmasi', $request->input('confirm', false)),
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE
        );

        if ($dikonfirmasi !== true) {
            return $this->gagal($request, 'Konfirmasi penghapusan program kerja diperlukan.', 422);
        }

        // AC #4 & #5: hapus lunak (program + kegiatan) dalam satu transaksi
        try {
            $waktu = now();

            DB::transaction(function () use ($id, $idSekretariat, $waktu) {
                DB::table('program_kerja')
                    ->where('id_program_kerja', $id)
                    ->where('id_bidang', $idSekretariat)
                    ->whereNull('dihapus_pada')
                    ->update([
                        'dihapus_pada' => $waktu,
                        'updated_at'   => $waktu,
                    ]);

                DB::table('kegiatan')
                    ->where('id_program_kerja', $id)
                    ->whereNull('dihapus_pada')
                    ->update([
                        'dihapus_pada' => $waktu,
                        'updated_at'   => $waktu,
                    ]);
            });
        } catch (QueryException $e) {
            Log::error('Gagal menghapus program kerja Sekretariat secara lunak', [
                'pelaku_id'        => Auth::id(),
                'peran'            => $akses['peran_dipakai'],
                'id_program_kerja' => $id,
                'kode_galat'       => $e->getCode(),
                'dicatat_pada'     => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, 'Program kerja Sekretariat belum bisa dihapus. Silakan coba lagi.', 500);
        }

        // AC #3: log mencatat peran yang dipakai (Admin / Anggota Bidang Sekretariat)
        Log::info('Program kerja Sekretariat dihapus (hapus lunak)', [
            'pelaku_id'        => Auth::id(),
            'pelaku_username'  => Auth::user()?->nama_pengguna,
            'peran'            => $akses['peran_dipakai'],
            'bidang'           => self::BIDANG_SEKRETARIAT,
            'id_bidang'        => $idSekretariat,
            'id_program_kerja' => $id,
            'dicatat_pada'     => now()->toDateTimeString(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan'            => 'Program kerja Sekretariat berhasil dihapus.',
                'id_program_kerja' => $id,
                'bidang'           => self::BIDANG_SEKRETARIAT,
                'peran'            => $akses['peran_dipakai'],
            ]);
        }

        return redirect()
            ->route('program-kerja.sekretariat.index')
            ->with('sukses', 'Program kerja Sekretariat berhasil dihapus.');
    }

    /**
     * Akses LIHAT daftar Sekretariat: Penasihat boleh (baca saja),
     * selain itu mengikuti aturan tulis (Admin atau pengisi proker Sekretariat).
     */
    private function otorisasiLihatSekretariat(): array
    {
        if (PeranProgramKerja::hanyaBacaSekretariat(Auth::user())) {
            $idSekretariat = DB::table('bidang')
                ->where('nama_bidang', self::BIDANG_SEKRETARIAT)
                ->value('id_bidang');

            if (! $idSekretariat) {
                abort(500, 'Konfigurasi bidang Sekretariat belum tersedia.');
            }

            return [
                'id_bidang'     => (int) $idSekretariat,
                'peran_dipakai' => 'Penasihat (baca saja)',
            ];
        }

        return $this->otorisasiSekretariat();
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

    /** Aturan validasi 8 kolom wajib + keterangan opsional. */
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