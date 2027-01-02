<?php

namespace App\Http\Controllers;

use App\Support\DokumentasiLaporan;
use App\Support\PesanHasilSimpan;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Support\LogKeamanan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * B-053: isi laporan kegiatan (T-154).
 * B-054: laporan bidang lain (T-081).
 * B-055: riwayat laporan kegiatan per tahun sesuai hak lihat (T-124).
 * B-056: laporan seluruh bidang untuk Penasihat dan Admin (T-086).
 * B-059: kirim laporan kegiatan (T-031).
 * B-083: kirim ulang laporan kegiatan berstatus Dikembalikan (T-161).
 * B-058: foto dokumentasi ikut tampil pada detail laporan (T-017).
 */
class LaporanKegiatanController extends Controller
{
    private const STATUS = ['Draf', 'Terkirim', 'Dikembalikan', 'Diperiksa'];

    private const MAKS_PENJELASAN = 2000;

    private const STATUS_TERLIHAT = ['Terkirim', 'Diperiksa'];

    private const STATUS_NON_DRAF = ['Terkirim', 'Dikembalikan', 'Diperiksa'];

    /**
     * Bentuk formulir dari templat tunggal + pilihan kegiatan bidang sendiri.
     */
    public function formulir()
    {
        $idBidang = $this->idBidangAkun();

        if (! $idBidang) {
            return response()->json(['pesan' => 'Akun Anda belum terhubung dengan bidang.'], 403);
        }

        try {
            $templat = DB::table('template_laporan')
                ->orderBy('id_template_laporan')
                ->first();

            if (! $templat) {
                return response()->json(['pesan' => 'Template laporan kegiatan belum tersedia.'], 404);
            }

            // Judul, Tanggal, dan Penjelasan selalu wajib; slot dokumentasi disiapkan
            // dan belum bisa diisi (B-058).
            $kolom = [
                ['kunci' => 'judul_kegiatan', 'label' => $templat->label_judul_kegiatan, 'wajib' => true, 'urutan' => 1, 'tersedia' => true],
                ['kunci' => 'tanggal_kegiatan', 'label' => $templat->label_tanggal_kegiatan, 'wajib' => true, 'urutan' => 2, 'tersedia' => true],
                ['kunci' => 'penjelasan_singkat', 'label' => $templat->label_penjelasan_singkat, 'wajib' => true, 'urutan' => 3, 'tersedia' => true],
                ['kunci' => 'dokumentasi', 'label' => $templat->label_dokumentasi, 'wajib' => false, 'urutan' => 4, 'tersedia' => false],
            ];

            $kegiatan = DB::table('kegiatan')
                ->join('program_kerja', 'program_kerja.id_program_kerja', '=', 'kegiatan.id_program_kerja')
                ->where('program_kerja.id_bidang', $idBidang)
                ->where('program_kerja.status', 'Disetujui')
                ->whereNull('kegiatan.dihapus_pada')
                ->orderByDesc('kegiatan.tanggal_mulai')
                ->orderByDesc('kegiatan.id_kegiatan')
                ->get([
                    'kegiatan.id_kegiatan',
                    'kegiatan.nama_kegiatan',
                    'kegiatan.tanggal_mulai as tanggal_acuan_batas',
                    'kegiatan.tanggal_mulai',
                    'kegiatan.tanggal_selesai',
                    'program_kerja.nama_program',
                ]);
        } catch (QueryException $e) {
            Log::error('Gagal memuat formulir laporan kegiatan', [
                'pengguna_id'  => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => 'Formulir belum bisa dimuat. Silakan coba lagi.'], 500);
        }

        return response()->json([
            'id_template_laporan' => $templat->id_template_laporan,
            'kolom'               => $kolom,
            'kegiatan'            => $kegiatan,
            'batas_penjelasan'    => self::MAKS_PENJELASAN,
            'tanggal_maks'        => now('Asia/Jakarta')->toDateString(),
        ]);
    }

    /**
     * Daftar laporan bidang saya. Filter opsional: ?status=Draf
     */
    public function index(Request $request)
    {
        $idBidang = $this->idBidangAkun();

        if (! $idBidang) {
            return response()->json(['pesan' => 'Akun Anda belum terhubung dengan bidang.'], 403);
        }

        $validator = Validator::make($request->query(), [
            'status' => ['nullable', 'string', Rule::in(self::STATUS)],
        ], [
            'status.in'     => 'Status tidak valid',
            'status.string' => 'Status tidak valid',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'pesan' => 'Filter tidak valid.',
                'galat' => $validator->errors(),
            ], 422);
        }

        $status = $validator->validated()['status'] ?? null;

        try {
            $laporan = DB::table('laporan_kegiatan')
                ->join('kegiatan', 'kegiatan.id_kegiatan', '=', 'laporan_kegiatan.id_kegiatan')
                ->where('laporan_kegiatan.id_bidang', $idBidang)
                ->when($status, fn ($q) => $q->where('laporan_kegiatan.status', $status))
                ->orderByDesc('laporan_kegiatan.tanggal_kegiatan')
                ->orderByDesc('laporan_kegiatan.id_laporan_kegiatan')
                ->select([
                    'laporan_kegiatan.id_laporan_kegiatan',
                    'laporan_kegiatan.judul_kegiatan',
                    'laporan_kegiatan.tanggal_kegiatan',
                    'laporan_kegiatan.penjelasan_singkat',
                    'laporan_kegiatan.status',
                    'laporan_kegiatan.created_at',
                    'kegiatan.nama_kegiatan',
                    'kegiatan.tanggal_mulai as tanggal_acuan_batas',
                ])
                ->selectRaw(
                    'EXISTS (
                        SELECT 1
                        FROM catatan_laporan
                        WHERE catatan_laporan.id_laporan_kegiatan = laporan_kegiatan.id_laporan_kegiatan
                        AND catatan_laporan.dibaca_pada IS NULL
                    ) AS ada_catatan_baru'
                )
                ->whereNull('laporan_kegiatan.diarsipkan_pada')
                ->paginate(10)
                ->withQueryString();
        } catch (QueryException $e) {
            Log::error('Gagal memuat daftar laporan kegiatan', [
                'pengguna_id'  => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => 'Daftar laporan belum bisa dimuat. Silakan coba lagi.'], 500);
        }

        // B-115 AC 2: batas kirim = 14 hari setelah tanggal kegiatan, hanya untuk laporan yang belum terkirim.
        $hariIni = Carbon::parse(now('Asia/Jakarta')->toDateString());
        $laporan->getCollection()->transform(function ($l) use ($hariIni) {
            $l->sisa_hari = null;
            if (in_array($l->status, ['Draf', 'Dikembalikan'], true)) {
                $batas = Carbon::parse(Carbon::parse($l->tanggal_acuan_batas)->toDateString())->addDays(14);
                $l->sisa_hari = (int) $hariIni->diffInDays($batas, false);
            }
            unset($l->tanggal_acuan_batas);

            return $l;
        });

        return response()->json($laporan);
    }

    /**
     * Detail laporan hanya dapat dibaca oleh akun dari bidang pemilik laporan.
     */
    public function show(int $id)
    {
        $idBidang = $this->idBidangAkun();

        if (! $idBidang) {
            return response()->json(['pesan' => 'Akun Anda belum terhubung dengan bidang.'], 403);
        }

        try {
            $laporan = DB::table('laporan_kegiatan')
                ->join('kegiatan', 'kegiatan.id_kegiatan', '=', 'laporan_kegiatan.id_kegiatan')
                ->where('laporan_kegiatan.id_laporan_kegiatan', $id)
                ->where('laporan_kegiatan.id_bidang', $idBidang)
                ->first([
                    'laporan_kegiatan.id_laporan_kegiatan',
                    'laporan_kegiatan.id_kegiatan',
                    'laporan_kegiatan.judul_kegiatan',
                    'laporan_kegiatan.tanggal_kegiatan',
                    'laporan_kegiatan.penjelasan_singkat',
                    'laporan_kegiatan.status',
                    'laporan_kegiatan.dikirim_pada',
                    'laporan_kegiatan.dikirim_oleh',
                    'laporan_kegiatan.diperiksa_pada',
                    'laporan_kegiatan.diperiksa_oleh',
                    'laporan_kegiatan.dikembalikan_pada',
                    'laporan_kegiatan.dikembalikan_oleh',
                    'laporan_kegiatan.catatan as catatan_terakhir',
                    'laporan_kegiatan.created_at',
                    'laporan_kegiatan.updated_at',
                    'kegiatan.nama_kegiatan',
                ]);

            if (! $laporan) {
                return response()->json(['pesan' => 'Laporan tidak ditemukan.'], 404);
            }

            // T-156: tandai catatan sebagai dibaca saat pemilik bidang membuka detail.
            DB::table('catatan_laporan')
                ->where('id_laporan_kegiatan', $id)
                ->whereNull('dibaca_pada')
                ->update(['dibaca_pada' => now()]);

            $catatan = DB::table('catatan_laporan')
                ->leftJoin('pengguna', 'pengguna.id_pengguna', '=', 'catatan_laporan.dibuat_oleh')
                ->where('catatan_laporan.id_laporan_kegiatan', $id)
                ->orderBy('catatan_laporan.created_at')
                ->orderBy('catatan_laporan.id_catatan_laporan')
                ->get([
                    'catatan_laporan.id_catatan_laporan',
                    'catatan_laporan.isi',
                    'catatan_laporan.dibuat_oleh',
                    'pengguna.nama_lengkap as nama_pembuat',
                    'catatan_laporan.created_at',
                    'catatan_laporan.dibaca_pada',
                ]);

            // Timestamp database tetap UTC; kirim dengan penanda timezone eksplisit.
            $catatan->transform(function ($item) {
                foreach (['created_at', 'dibaca_pada'] as $kolomWaktu) {
                    if ($item->$kolomWaktu !== null) {
                        $item->$kolomWaktu = \Carbon\Carbon::parse(
                            $item->$kolomWaktu,
                            'UTC'
                        )->utc()->toIso8601String();
                    }
                }

                return $item;
            });

            $foto = DokumentasiLaporan::daftar($id);
        } catch (QueryException $e) {
            Log::error('Gagal memuat detail laporan kegiatan', [
                'pengguna_id'         => Auth::id(),
                'id_laporan_kegiatan' => $id,
                'kode_galat'          => $e->getCode(),
                'dicatat_pada'        => now()->toDateTimeString(),
            ]);

            return response()->json([
                'pesan' => 'Detail laporan belum bisa dimuat. Silakan coba lagi.',
            ], 500);
        }

        return response()->json([
            'pesan'   => 'Detail laporan berhasil dimuat.',
            'laporan' => $laporan,
            'catatan' => $catatan,
            'foto'    => $foto,
        ]);
    }

    /**
     * Unduh PDF laporan kegiatan bidang pemilik, termasuk catatan dan foto.
     */
    public function unduhPdf(Request $request, int $id)
    {
        $idBidang = $this->idBidangAkun();

        if (! $idBidang) {
            return response()->json([
                'pesan' => 'Akun Anda belum terhubung dengan bidang.',
            ], 403);
        }

        try {
            $laporan = DB::table('laporan_kegiatan')
                ->join('kegiatan', 'kegiatan.id_kegiatan', '=', 'laporan_kegiatan.id_kegiatan')
                ->where('laporan_kegiatan.id_laporan_kegiatan', $id)
                ->where('laporan_kegiatan.id_bidang', $idBidang)
                ->first([
                    'laporan_kegiatan.id_laporan_kegiatan',
                    'laporan_kegiatan.judul_kegiatan',
                    'laporan_kegiatan.tanggal_kegiatan',
                    'laporan_kegiatan.penjelasan_singkat',
                    'laporan_kegiatan.status',
                    'laporan_kegiatan.dikirim_pada',
                    'laporan_kegiatan.diperiksa_pada',
                    'laporan_kegiatan.catatan as catatan_terakhir',
                    'kegiatan.nama_kegiatan',
                ]);

            if (! $laporan) {
                LogKeamanan::catat(
                    'laporan_kegiatan.pdf',
                    'ditolak',
                    $request,
                    Auth::id(),
                    [
                        'alasan' => 'laporan_tidak_ditemukan_atau_bukan_bidang_pemilik',
                        'id_laporan_kegiatan' => $id,
                    ]
                );

                return response()->json([
                    'pesan' => 'Laporan tidak ditemukan.',
                ], 404);
            }

            $catatan = DB::table('catatan_laporan')
                ->leftJoin('pengguna', 'pengguna.id_pengguna', '=', 'catatan_laporan.dibuat_oleh')
                ->where('catatan_laporan.id_laporan_kegiatan', $id)
                ->orderBy('catatan_laporan.created_at')
                ->orderBy('catatan_laporan.id_catatan_laporan')
                ->get([
                    'catatan_laporan.isi',
                    'catatan_laporan.created_at',
                    'pengguna.nama_lengkap as nama_pembuat',
                ]);

            $fotoRows = DB::table('dokumentasi_laporan')
                ->where('id_laporan_kegiatan', $id)
                ->orderBy('created_at')
                ->orderBy('id_dokumentasi_laporan')
                ->get([
                    'nama_file_asli',
                    'path_file',
                    'mime_type',
                ]);

            $disk = Storage::disk('local');
            $foto = [];

            foreach ($fotoRows as $item) {
                if (! in_array($item->mime_type, ['image/jpeg', 'image/png'], true)) {
                    continue;
                }

                if (! $disk->exists($item->path_file)) {
                    Log::warning('Foto dokumentasi laporan tidak ditemukan saat PDF dibuat', [
                        'id_laporan_kegiatan' => $id,
                        'dicatat_pada' => now()->toDateTimeString(),
                    ]);

                    continue;
                }

                $isiBerkas = $disk->get($item->path_file);

                $foto[] = [
                    'nama_file_asli' => $item->nama_file_asli ?: 'Dokumentasi foto',
                    'data_uri' => 'data:' . $item->mime_type . ';base64,' . base64_encode($isiBerkas),
                ];
            }
        } catch (QueryException $e) {
            Log::error('Gagal menyiapkan PDF laporan kegiatan', [
                'pengguna_id' => Auth::id(),
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json([
                'pesan' => 'PDF laporan belum bisa dibuat. Silakan coba lagi.',
            ], 500);
        } catch (\Throwable $e) {
            Log::error('Gagal membaca dokumentasi untuk PDF laporan kegiatan', [
                'pengguna_id' => Auth::id(),
                'kelas_galat' => get_class($e),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json([
                'pesan' => 'PDF laporan belum bisa dibuat. Silakan coba lagi.',
            ], 500);
        }

        $pdf = Pdf::loadView('laporan-kegiatan.pdf', [
            'laporan' => $laporan,
            'catatan' => $catatan,
            'foto' => $foto,
        ])->setPaper('a4', 'portrait');

        LogKeamanan::catat(
            'laporan_kegiatan.pdf',
            'berhasil',
            $request,
            Auth::id(),
            [
                'id_laporan_kegiatan' => $id,
                'id_bidang' => $idBidang,
                'jumlah_foto' => count($foto),
            ]
        );

        return $pdf->download("laporan-kegiatan-{$id}.pdf");
    }

    /**
     * Simpan laporan baru sebagai Draf.
     */
    public function store(Request $request)
    {
        $idBidang = $this->idBidangAkun();

        if (! $idBidang) {
            return $this->gagal($request, 'Akun Anda belum terhubung dengan bidang.', 403);
        }

        $data = Validator::make($request->all(), [
            'id_kegiatan'        => ['required', 'integer'],
            'judul_kegiatan'     => ['nullable', 'string', 'max:255'],
            'tanggal_kegiatan'   => ['nullable', 'bail', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'penjelasan_singkat' => ['nullable', 'string', 'max:' . self::MAKS_PENJELASAN],
        ], [
            'id_kegiatan.required'              => 'Pilih kegiatan terlebih dahulu',
            'id_kegiatan.integer'               => 'Kegiatan tidak valid',
            'judul_kegiatan.string'             => 'Judul kegiatan tidak valid',
            'judul_kegiatan.max'                => 'Judul kegiatan maksimal 255 karakter',
            'tanggal_kegiatan.date_format'      => 'Format tanggal kegiatan tidak valid',
            'tanggal_kegiatan.before_or_equal'  => 'Tanggal kegiatan tidak boleh lebih dari hari ini',
            'penjelasan_singkat.required'       => 'Penjelasan singkat wajib diisi',
            'penjelasan_singkat.string'         => 'Penjelasan singkat tidak valid',
            'penjelasan_singkat.max'            => 'Penjelasan singkat maksimal ' . self::MAKS_PENJELASAN . ' karakter',
        ])->validate();

        try {
            $kegiatan = DB::table('kegiatan')
                ->join('program_kerja', 'program_kerja.id_program_kerja', '=', 'kegiatan.id_program_kerja')
                ->where('kegiatan.id_kegiatan', $data['id_kegiatan'])
                ->whereNull('kegiatan.dihapus_pada')
                ->first(['kegiatan.id_kegiatan', 'program_kerja.id_bidang', 'program_kerja.status']);

            if (! $kegiatan || (int) $kegiatan->id_bidang !== (int) $idBidang) {
                if ($kegiatan) {
                    Log::warning('Isi laporan pada kegiatan bidang lain ditolak', [
                        'pengguna_id'    => Auth::id(),
                        'id_bidang_akun' => $idBidang,
                        'id_kegiatan'    => $data['id_kegiatan'],
                        'dicatat_pada'   => now()->toDateTimeString(),
                    ]);
                }

                // Pesan sama untuk "tidak ada" dan "bidang lain" agar tidak membocorkan data.
                throw ValidationException::withMessages([
                    'id_kegiatan' => 'Kegiatan tidak valid',
                ]);
            }

            // AC 10: hanya kegiatan dari program kerja yang sudah Disetujui.
            if (strcasecmp((string) $kegiatan->status, 'Disetujui') !== 0) {
                throw ValidationException::withMessages([
                    'id_kegiatan' => 'Laporan hanya dapat diisi untuk kegiatan pada program kerja yang sudah Disetujui',
                ]);
            }

            $idBaru = DB::table('laporan_kegiatan')->insertGetId([
                'id_kegiatan'        => $kegiatan->id_kegiatan,
                'id_bidang'          => $idBidang,
                'judul_kegiatan'     => $data['judul_kegiatan'] ?? null,
                'tanggal_kegiatan'   => $data['tanggal_kegiatan'] ?? null,
                'penjelasan_singkat' => $data['penjelasan_singkat'] ?? null,
                'status'             => 'Draf',
                'dibuat_oleh'        => Auth::id(),
                'created_at'         => now(),
                'updated_at'         => now(),
            ], 'id_laporan_kegiatan');
        } catch (QueryException $e) {
            Log::error('Gagal menyimpan laporan kegiatan', [
                'pengisi_id'   => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, PesanHasilSimpan::GAGAL, 500);
        }

        Log::info('Laporan kegiatan diisi', [
            'pengisi_id'          => Auth::id(),
            'pengisi_username'    => Auth::user()->nama_pengguna,
            'peran'               => Auth::user()->peran?->nama_peran,
            'id_laporan_kegiatan' => $idBaru,
            'id_bidang'           => $idBidang,
            'dicatat_pada'        => now()->toDateTimeString(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan'               => PesanHasilSimpan::SUKSES,
                'id_laporan_kegiatan' => $idBaru,
                'status'              => 'Draf',
            ], 201);
        }

        return redirect()->back()->with('sukses', PesanHasilSimpan::SUKSES);
    }

    /**
     * T-064 (B-081): ubah laporan Draf.
     */
    public function update(Request $request, int $id)
    {
        $idBidang = $this->idBidangAkun();

        if (! $idBidang) {
            return $this->gagal($request, 'Akun Anda belum terhubung dengan bidang.', 403);
        }

        $validator = Validator::make($request->all(), [
            'id_kegiatan'        => ['required', 'integer'],
            'judul_kegiatan'     => ['nullable', 'string', 'max:255'],
            'tanggal_kegiatan'   => ['nullable', 'bail', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'penjelasan_singkat' => ['nullable', 'string', 'max:' . self::MAKS_PENJELASAN],
        ], [
            'id_kegiatan.required'             => 'Pilih kegiatan terlebih dahulu',
            'id_kegiatan.integer'              => 'Kegiatan tidak valid',
            'judul_kegiatan.string'            => 'Judul kegiatan tidak valid',
            'judul_kegiatan.max'               => 'Judul kegiatan maksimal 255 karakter',
            'tanggal_kegiatan.date_format'     => 'Format tanggal kegiatan tidak valid',
            'tanggal_kegiatan.before_or_equal' => 'Tanggal kegiatan tidak boleh lebih dari hari ini',
            'penjelasan_singkat.string'        => 'Penjelasan singkat tidak valid',
            'penjelasan_singkat.max'           => 'Penjelasan singkat maksimal ' . self::MAKS_PENJELASAN . ' karakter',
        ]);

        // Form biasa: kembali ke form dengan pesan error di bawah kolom.
        // Permintaan JSON (API): tetap dibalas error 422 seperti sebelumnya.
        if ($validator->fails() && ! $request->expectsJson()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $validator->validate();

        try {
            $hasil = DB::transaction(function () use ($id, $idBidang, $data) {
                $laporan = DB::table('laporan_kegiatan')
                    ->where('id_laporan_kegiatan', $id)
                    ->lockForUpdate()
                    ->first();

                if (! $laporan || (int) $laporan->id_bidang !== (int) $idBidang) {
                    return ['status' => 404, 'pesan' => 'Laporan tidak ditemukan.'];
                }

                if (! in_array($laporan->status, ['Draf', 'Dikembalikan'], true)) {
                    return ['status' => 422, 'pesan' => 'Hanya laporan berstatus Draf atau Dikembalikan yang dapat diubah.'];
                }

                $kegiatan = DB::table('kegiatan')
                    ->join('program_kerja', 'program_kerja.id_program_kerja', '=', 'kegiatan.id_program_kerja')
                    ->where('kegiatan.id_kegiatan', $data['id_kegiatan'])
                    ->whereNull('kegiatan.dihapus_pada')
                    ->first(['kegiatan.id_kegiatan', 'program_kerja.id_bidang', 'program_kerja.status']);

                if (
                    ! $kegiatan ||
                    (int) $kegiatan->id_bidang !== (int) $idBidang ||
                    strcasecmp((string) $kegiatan->status, 'Disetujui') !== 0
                ) {
                    return ['status' => 422, 'pesan' => 'Kegiatan tidak valid atau program kerja belum Disetujui.'];
                }

                DB::table('laporan_kegiatan')
                    ->where('id_laporan_kegiatan', $id)
                    ->update([
                        'id_kegiatan'        => $data['id_kegiatan'],
                        'judul_kegiatan'     => $data['judul_kegiatan'] ?? null,
                        'tanggal_kegiatan'   => $data['tanggal_kegiatan'] ?? null,
                        'penjelasan_singkat' => $data['penjelasan_singkat'] ?? null,
                        'updated_at'         => now(),
                    ]);

                return ['status' => 200, 'pesan' => 'Laporan berhasil diperbarui.'];
            });
        } catch (QueryException $e) {
            Log::error('Gagal mengubah laporan kegiatan', [
                'pengguna_id' => Auth::id(),
                'id_laporan_kegiatan' => $id,
                'kode_galat' => $e->getCode(),
            ]);

            return $this->gagal($request, PesanHasilSimpan::GAGAL, 500);
        }

        if ($hasil['status'] !== 200) {
            Log::warning('Perubahan laporan kegiatan ditolak', [
                'pengguna_id' => Auth::id(),
                'id_laporan_kegiatan' => $id,
                'alasan' => $hasil['pesan'],
            ]);

            return $this->gagal($request, $hasil['pesan'], $hasil['status']);
        }

        Log::info('Laporan kegiatan Draf diubah', [
            'pengguna_id' => Auth::id(),
            'id_laporan_kegiatan' => $id,
            'id_bidang' => $idBidang,
            'dicatat_pada' => now()->toDateTimeString(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['pesan' => $hasil['pesan']]);
        }

        return redirect()->route('laporan-kegiatan.index')->with('sukses', $hasil['pesan']);
    }

    public function kirim(int $id)
    {
        $idBidang = $this->idBidangAkun();

        if (! $idBidang) {
            return response()->json(['pesan' => 'Akun Anda belum terhubung dengan bidang.'], 403);
        }

        try {
            $laporan = DB::table('laporan_kegiatan')
                ->where('id_laporan_kegiatan', $id)
                ->where('id_bidang', $idBidang)
                ->first();

            // Pesan sama untuk "tidak ada" dan "bidang lain".
            if (! $laporan) {
                Log::warning('Kirim laporan ditolak', [
                    'pengguna_id'         => Auth::id(),
                    'id_laporan_kegiatan' => $id,
                    'dicatat_pada'        => now()->toDateTimeString(),
                ]);

                return response()->json(['pesan' => 'Laporan tidak ditemukan.'], 404);
            }

            if ($laporan->status !== 'Draf') {
                return response()->json(['pesan' => 'Hanya laporan berstatus Draf yang dapat dikirim.'], 422);
            }

            $wajib = [
                'judul_kegiatan'     => 'Judul kegiatan',
                'tanggal_kegiatan'   => 'Tanggal kegiatan',
                'penjelasan_singkat' => 'Penjelasan singkat',
            ];

            $kurang = array_filter(
                $wajib,
                fn ($kolom) => trim((string) $laporan->$kolom) === '',
                ARRAY_FILTER_USE_KEY
            );

            if ($kurang) {
                return response()->json([
                    'pesan' => 'Lengkapi dulu: ' . implode(', ', $kurang) . '.',
                    'galat' => array_map(fn ($label) => [$label . ' wajib diisi'], $kurang),
                ], 422);
            }

            // Syarat status Draf diulang agar klik ganda tidak mengirim dua kali.
            $berubah = DB::table('laporan_kegiatan')
                ->where('id_laporan_kegiatan', $id)
                ->where('status', 'Draf')
                ->update([
                    'status'       => 'Terkirim',
                    'dikirim_pada' => now(),
                    'dikirim_oleh' => Auth::id(),
                    'updated_at'   => now(),
                ]);

            if ($berubah === 0) {
                return response()->json(['pesan' => 'Hanya laporan berstatus Draf yang dapat dikirim.'], 422);
            }
        } catch (QueryException $e) {
            Log::error('Gagal mengirim laporan kegiatan', [
                'pengguna_id'  => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => PesanHasilSimpan::GAGAL], 500);
        }

        Log::info('Laporan kegiatan dikirim', [
            'pengirim_id'         => Auth::id(),
            'id_laporan_kegiatan' => $id,
            'id_bidang'           => $idBidang,
            'dicatat_pada'        => now()->toDateTimeString(),
        ]);

        return response()->json([
            'pesan'               => PesanHasilSimpan::SUKSES,
            'id_laporan_kegiatan' => $id,
            'status'              => 'Terkirim',
        ]);
    }

    /**
     * T-161 (B-083): kirim ulang laporan Dikembalikan setelah revisi (AC 1-5).
     */
    public function kirimUlang(int $id)
    {
        $idBidang = $this->idBidangAkun();

        if (! $idBidang) {
            return response()->json(['pesan' => 'Akun Anda belum terhubung dengan bidang.'], 403);
        }

        try {
            $laporan = DB::table('laporan_kegiatan')
                ->where('id_laporan_kegiatan', $id)
                ->where('id_bidang', $idBidang)
                ->first();

            // AC 4: hanya bidang pemilik; pesan sama untuk "tidak ada" dan "bidang lain".
            if (! $laporan) {
                Log::warning('Kirim ulang laporan ditolak', [
                    'pengguna_id'         => Auth::id(),
                    'id_laporan_kegiatan' => $id,
                    'dicatat_pada'        => now()->toDateTimeString(),
                ]);

                return response()->json(['pesan' => 'Laporan tidak ditemukan.'], 404);
            }

            // AC 2: selain berstatus Dikembalikan ditolak.
            if ($laporan->status !== 'Dikembalikan') {
                return response()->json(['pesan' => 'Hanya laporan berstatus Dikembalikan yang dapat dikirim ulang.'], 422);
            }

            // AC 3: kolom wajib kosong menahan pengiriman ulang.
            $wajib = [
                'judul_kegiatan'     => 'Judul kegiatan',
                'tanggal_kegiatan'   => 'Tanggal kegiatan',
                'penjelasan_singkat' => 'Penjelasan singkat',
            ];

            $kurang = array_filter(
                $wajib,
                fn ($kolom) => trim((string) $laporan->$kolom) === '',
                ARRAY_FILTER_USE_KEY
            );

            if ($kurang) {
                return response()->json([
                    'pesan' => 'Lengkapi dulu: ' . implode(', ', $kurang) . '.',
                    'galat' => array_map(fn ($label) => [$label . ' wajib diisi'], $kurang),
                ], 422);
            }

            // Syarat status Dikembalikan diulang agar klik ganda tidak mengirim dua kali.
            $berubah = DB::table('laporan_kegiatan')
                ->where('id_laporan_kegiatan', $id)
                ->where('status', 'Dikembalikan')
                ->update([
                    'status'       => 'Terkirim',
                    'dikirim_pada' => now(),
                    'dikirim_oleh' => Auth::id(),
                    'updated_at'   => now(),
                ]);

            if ($berubah === 0) {
                return response()->json(['pesan' => 'Hanya laporan berstatus Dikembalikan yang dapat dikirim ulang.'], 422);
            }
        } catch (QueryException $e) {
            Log::error('Gagal mengirim ulang laporan kegiatan', [
                'pengguna_id'  => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => PesanHasilSimpan::GAGAL], 500);
        }

        // AC 4: tercatat di log tanpa membocorkan isi laporan.
        Log::info('Laporan kegiatan dikirim ulang', [
            'pengirim_id'         => Auth::id(),
            'pengirim_username'   => Auth::user()?->nama_pengguna,
            'id_laporan_kegiatan' => $id,
            'id_bidang'           => $idBidang,
            'dicatat_pada'        => now()->toDateTimeString(),
        ]);

        // AC 1: status menjadi Terkirim.
        return response()->json([
            'pesan'               => PesanHasilSimpan::SUKSES,
            'id_laporan_kegiatan' => $id,
            'status'              => 'Terkirim',
        ]);
    }

    /**
     * T-081 (B-054): laporan bidang lain, hanya baca.
     */
    public function bidangLain(Request $request)
    {
        $idBidang = $this->idBidangAkun();

        $validator = Validator::make($request->query(), [
            'id_bidang' => ['bail', 'nullable', 'integer', Rule::exists('bidang', 'id_bidang'), Rule::notIn(array_filter([$idBidang]))],
            'status'    => ['nullable', 'string', Rule::in(self::STATUS_TERLIHAT)],
        ], [
            'id_bidang.integer' => 'Bidang tidak valid',
            'id_bidang.exists'  => 'Bidang tidak valid',
            'id_bidang.not_in'  => 'Bidang tidak valid',
            'status.string'     => 'Status tidak valid',
            'status.in'         => 'Status tidak valid',
        ]);

        if ($validator->fails()) {
            return response()->json(['pesan' => 'Filter tidak valid.', 'galat' => $validator->errors()], 422);
        }

        $filter = $validator->validated();

        try {
            $laporan = DB::table('laporan_kegiatan as l')
                ->join('bidang as b', 'b.id_bidang', '=', 'l.id_bidang')
                ->leftJoin('kegiatan as k', 'k.id_kegiatan', '=', 'l.id_kegiatan')
                ->whereIn('l.status', self::STATUS_TERLIHAT)
                ->when($idBidang, fn ($q) => $q->where('l.id_bidang', '!=', $idBidang))
                ->when($filter['id_bidang'] ?? null, fn ($q, $id) => $q->where('l.id_bidang', $id))
                ->when($filter['status'] ?? null, fn ($q, $status) => $q->where('l.status', $status))
                ->orderByDesc('l.tanggal_kegiatan')
                ->orderByDesc('l.id_laporan_kegiatan')
                ->select([
                    'l.id_laporan_kegiatan', 'l.judul_kegiatan', 'l.tanggal_kegiatan',
                    'l.penjelasan_singkat', 'l.status', 'b.id_bidang', 'b.nama_bidang',
                    'k.nama_kegiatan',
                ])
                ->whereNull('l.diarsipkan_pada')
                ->paginate(10)
                ->withQueryString();

            $daftarBidang = DB::table('bidang')
                ->when($idBidang, fn ($q) => $q->where('id_bidang', '!=', $idBidang))
                ->orderBy('nama_bidang')
                ->get(['id_bidang', 'nama_bidang']);
        } catch (QueryException $e) {
            Log::error('Gagal memuat laporan bidang lain', [
                'pengguna_id'  => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => 'Daftar laporan belum bisa dimuat. Silakan coba lagi.'], 500);
        }

        return response()->json($laporan->toArray() + [
            'pesan'         => $laporan->total() === 0 ? 'Belum ada laporan' : null,
            'daftar_bidang' => $daftarBidang,
        ]);
    }

    /**
     * T-124 (B-055): riwayat laporan kegiatan dengan filter tahun sesuai hak lihat (AC 1-5).
     */
    public function riwayat(Request $request)
    {
        $validator = Validator::make($request->query(), [
            'tahun' => ['nullable', 'integer', 'digits:4', 'min:2000', 'max:2100'],
            'id_bidang' => ['nullable', 'integer'],
            'cari' => ['nullable', 'string', 'max:100'],
        ], [
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.digits'  => 'Tahun harus terdiri dari 4 digit angka.',
            'tahun.min'     => 'Tahun di luar rentang yang diperbolehkan.',
            'tahun.max'     => 'Tahun di luar rentang yang diperbolehkan.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'pesan' => 'Filter tidak valid.',
                'galat' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $tahunDipilih = isset($validated['tahun'])
            ? (int) $validated['tahun']
            : (now()->year - 1);

        $idBidang = $this->idBidangAkun();
        $namaPeran = Auth::user()?->peran?->nama_peran;
        $lihatSemuaNonDraf = \App\Support\PeranPemantau::lihatSemua($namaPeran);

        $batasiHakLihat = function ($query) use ($idBidang, $lihatSemuaNonDraf) {
            if ($lihatSemuaNonDraf) {
                $query->whereIn('l.status', self::STATUS_NON_DRAF);
                return;
            }

            if ($idBidang) {
                // Bidang sendiri: semua status (termasuk Draf); bidang lain: tanpa Draf (AC 4).
                $query->where(function ($q) use ($idBidang) {
                    $q->where('l.id_bidang', $idBidang)
                        ->orWhere(function ($sub) use ($idBidang) {
                            $sub->where('l.id_bidang', '!=', $idBidang)
                                ->whereIn('l.status', self::STATUS_TERLIHAT);
                        });
                });
                return;
            }

            $query->whereIn('l.status', self::STATUS_TERLIHAT);
        };

        try {
            $laporan = DB::table('laporan_kegiatan as l')
                ->join('bidang as b', 'b.id_bidang', '=', 'l.id_bidang')
                ->leftJoin('kegiatan as k', 'k.id_kegiatan', '=', 'l.id_kegiatan')
                ->whereYear('l.tanggal_kegiatan', $tahunDipilih)
                // T-125: filter tambahan dari halaman riwayat
                ->when($validated['id_bidang'] ?? null, fn ($q, $id) => $q->where('l.id_bidang', $id))
                ->when($validated['cari'] ?? null, fn ($q, $cari) => $q->where('l.judul_kegiatan', 'like', "%{$cari}%"))
                ->tap($batasiHakLihat)
                ->orderByDesc('l.tanggal_kegiatan')
                ->orderByDesc('l.id_laporan_kegiatan')
                ->select([
                    'l.id_laporan_kegiatan',
                    'l.judul_kegiatan',
                    'l.tanggal_kegiatan',
                    'l.penjelasan_singkat',
                    'l.status',
                    'b.id_bidang',
                    'b.nama_bidang',
                    'k.nama_kegiatan',
                ])
                ->paginate(10)
                ->withQueryString();

            $tahunTersedia = DB::table('laporan_kegiatan as l')
                ->whereNotNull('l.tanggal_kegiatan')
                ->tap($batasiHakLihat)
                ->selectRaw('DISTINCT YEAR(l.tanggal_kegiatan) AS tahun')
                ->pluck('tahun')
                ->map(fn ($t) => (int) $t)
                ->all();

            $daftarTahun = collect(array_merge($tahunTersedia, [now()->year, now()->year - 1, $tahunDipilih]))
                ->unique()
                ->sortDesc()
                ->values()
                ->all();
        } catch (QueryException $e) {
            Log::error('Gagal memuat riwayat laporan kegiatan', [
                'pengguna_id'  => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => 'Riwayat laporan belum bisa dimuat. Silakan coba lagi.'], 500);
        }

        return response()->json($laporan->toArray() + [
            'tahun'        => $tahunDipilih,
            'daftar_tahun' => $daftarTahun,
            'pesan'        => $laporan->total() === 0 ? 'Data tidak ditemukan' : null,
        ]);
    }

    /**
     * T-125 (B-055): halaman Riwayat Laporan Kegiatan.
     * Datanya memakai riwayat() di atas, jadi aturan hak lihatnya sama.
     */
    public function halamanRiwayat(Request $request)
    {
        \App\Support\PeranPemantau::isiFilterAwal($request, 'id_bidang');

        $hasil = $this->riwayat($request);

        return view('laporan-kegiatan.riwayat', [
            'data'         => $hasil->getData(true),
            'gagal'        => $hasil->getStatusCode() !== 200,
            'daftarBidang' => DB::table('bidang')->orderBy('nama_bidang')->get(),
        ]);
    }

    /**
     * T-086 (B-056): daftar laporan seluruh bidang untuk Penasihat dan Admin (AC 1, 3, 4, 5).
     */
    public function seluruhBidang(Request $request)
    {
        $validator = Validator::make($request->query(), [
            'id_bidang' => ['bail', 'nullable', 'integer', Rule::exists('bidang', 'id_bidang')],
            'status'    => ['nullable', 'string', Rule::in(self::STATUS_NON_DRAF)],
        ], [
            'id_bidang.integer' => 'Bidang tidak valid',
            'id_bidang.exists'  => 'Bidang tidak valid',
            'status.string'     => 'Status tidak valid',
            'status.in'         => 'Status tidak valid',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'pesan' => 'Filter tidak valid.',
                'galat' => $validator->errors(),
            ], 422);
        }

        $filter = $validator->validated();

        try {
            $laporan = DB::table('laporan_kegiatan as l')
                ->join('bidang as b', 'b.id_bidang', '=', 'l.id_bidang')
                ->leftJoin('kegiatan as k', 'k.id_kegiatan', '=', 'l.id_kegiatan')
                ->whereIn('l.status', self::STATUS_NON_DRAF)
                ->when($filter['id_bidang'] ?? null, fn ($q, $id) => $q->where('l.id_bidang', $id))
                ->when($filter['status'] ?? null, fn ($q, $status) => $q->where('l.status', $status))
                ->orderByDesc('l.tanggal_kegiatan')
                ->orderByDesc('l.id_laporan_kegiatan')
                ->select([
                    'l.id_laporan_kegiatan',
                    'l.judul_kegiatan',
                    'l.tanggal_kegiatan',
                    'l.penjelasan_singkat',
                    'l.status',
                    'l.dikirim_pada',
                    'l.diperiksa_pada',
                    'b.id_bidang',
                    'b.nama_bidang',
                    'k.nama_kegiatan',
                ])
                ->whereNull('l.diarsipkan_pada')
                ->paginate(10)
                ->withQueryString();

            $daftarBidang = DB::table('bidang')
                ->orderBy('nama_bidang')
                ->get(['id_bidang', 'nama_bidang']);
        } catch (QueryException $e) {
            Log::error('Gagal memuat daftar laporan seluruh bidang', [
                'pengguna_id'  => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => 'Daftar laporan belum bisa dimuat. Silakan coba lagi.'], 500);
        }

        return response()->json($laporan->toArray() + [
            'pesan'         => $laporan->total() === 0 ? 'Belum ada laporan' : null,
            'daftar_bidang' => $daftarBidang,
            'daftar_status' => self::STATUS_NON_DRAF,
        ]);
    }

    /**
     * T-086 (B-056): detail laporan seluruh bidang mode baca untuk Penasihat dan Admin (AC 2, 3, 5).
     */
    public function detailSeluruhBidang(int $id)
    {
        try {
            $laporan = DB::table('laporan_kegiatan as l')
                ->join('bidang as b', 'b.id_bidang', '=', 'l.id_bidang')
                ->leftJoin('kegiatan as k', 'k.id_kegiatan', '=', 'l.id_kegiatan')
                ->leftJoin('pengguna as pengirim', 'pengirim.id_pengguna', '=', 'l.dikirim_oleh')
                ->leftJoin('pengguna as pemeriksa', 'pemeriksa.id_pengguna', '=', 'l.diperiksa_oleh')
                ->where('l.id_laporan_kegiatan', $id)
                ->whereIn('l.status', self::STATUS_NON_DRAF)
                ->first([
                    'l.id_laporan_kegiatan',
                    'l.id_kegiatan',
                    'l.judul_kegiatan',
                    'l.tanggal_kegiatan',
                    'l.penjelasan_singkat',
                    'l.status',
                    'l.dikirim_pada',
                    'l.diperiksa_pada',
                    'l.dikembalikan_pada',
                    'l.catatan as catatan_terakhir',
                    'l.created_at',
                    'l.updated_at',
                    'b.id_bidang',
                    'b.nama_bidang',
                    'k.nama_kegiatan',
                    'pengirim.nama_lengkap as nama_pengirim',
                    'pemeriksa.nama_lengkap as nama_pemeriksa',
                ]);

            if (! $laporan) {
                return response()->json(['pesan' => 'Laporan tidak ditemukan.'], 404);
            }

            $namaPeran = DB::table('pengguna')
                ->join('peran', 'peran.id_peran', '=', 'pengguna.id_peran')
                ->where('pengguna.id_pengguna', Auth::id())
                ->value('peran.nama_peran');
            $adalahAdmin = strtolower(trim((string) $namaPeran)) === 'admin';

            if (! $adalahAdmin) {
                $laporan->catatan_terakhir = null;
            }

            $catatan = $adalahAdmin
                ? DB::table('catatan_laporan')
                    ->leftJoin('pengguna', 'pengguna.id_pengguna', '=', 'catatan_laporan.dibuat_oleh')
                    ->where('catatan_laporan.id_laporan_kegiatan', $id)
                    ->orderBy('catatan_laporan.created_at')
                    ->orderBy('catatan_laporan.id_catatan_laporan')
                    ->get([
                        'catatan_laporan.id_catatan_laporan',
                        'catatan_laporan.isi',
                        'catatan_laporan.dibuat_oleh',
                        'pengguna.nama_lengkap as nama_pembuat',
                        'catatan_laporan.created_at',
                        'catatan_laporan.dibaca_pada',
                    ])
                : collect();

            // Timestamp catatan dikirim sebagai ISO 8601 UTC.
            $catatan->transform(function ($item) {
                foreach (['created_at', 'dibaca_pada'] as $kolomWaktu) {
                    if ($item->$kolomWaktu !== null) {
                        $item->$kolomWaktu = \Carbon\Carbon::parse(
                            $item->$kolomWaktu,
                            'UTC'
                        )->utc()->toIso8601String();
                    }
                }

                return $item;
            });

            $foto = DokumentasiLaporan::daftar($id);
        } catch (QueryException $e) {
            Log::error('Gagal memuat detail laporan seluruh bidang', [
                'pengguna_id'         => Auth::id(),
                'id_laporan_kegiatan' => $id,
                'kode_galat'          => $e->getCode(),
                'dicatat_pada'        => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => 'Detail laporan belum bisa dimuat. Silakan coba lagi.'], 500);
        }

        return response()->json([
            'pesan'   => 'Detail laporan berhasil dimuat.',
            'laporan' => $laporan,
            'catatan' => $catatan,
            'foto'    => $foto,
        ]);
    }

/**
 * T-065 (B-081): halaman ubah laporan Draf dan Dikembalikan.
 */
public function halamanUbah(int $id)
{
    $idBidang = $this->idBidangAkun();

    if (! $idBidang) {
        abort(403, 'Akun Anda belum terhubung dengan bidang.');
    }

    $laporan = DB::table('laporan_kegiatan')
        ->where('id_laporan_kegiatan', $id)
        ->where('id_bidang', $idBidang)
        ->first();

    // Bukan milik bidang lu atau tidak ada: sama-sama 404
    if (! $laporan) {
        abort(404);
    }

    // Laporan Draf dan Dikembalikan dapat direvisi oleh pemilik bidang.
    if (! in_array($laporan->status, ['Draf', 'Dikembalikan'], true)) {
        abort(403, 'Hanya laporan berstatus Draf atau Dikembalikan yang dapat diubah.');
    }

    $kegiatan = DB::table('kegiatan')
        ->join('program_kerja', 'program_kerja.id_program_kerja', '=', 'kegiatan.id_program_kerja')
        ->where('program_kerja.id_bidang', $idBidang)
        ->where('program_kerja.status', 'Disetujui')
        ->whereNull('kegiatan.dihapus_pada')
        ->orderByDesc('kegiatan.tanggal_mulai')
        ->get(['kegiatan.id_kegiatan', 'kegiatan.nama_kegiatan', 'program_kerja.nama_program']);

       return view('laporan-kegiatan.ubah', [
        'laporan'  => $laporan,
        'kegiatan' => $kegiatan,
        'foto'     => DokumentasiLaporan::daftar($id),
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

    private function gagal(Request $request, string $pesan, int $status)
    {
        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan], $status);
        }

        return redirect()->back()->withInput()->with('galat', $pesan);
    }
}