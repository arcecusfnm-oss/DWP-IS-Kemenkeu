<?php

namespace App\Http\Controllers;

use App\Support\LogKeamanan;
use App\Support\PesanHasilSimpan;
use Closure;
use Illuminate\Database\QueryException;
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

class BuktiTransaksiController extends Controller
{
    private const AKSI_UNGGAH = 'unggah_bukti_transaksi';
    private const AKSI_BUKA = 'buka_bukti_transaksi';
    private const BATAS_KB = 5120;

    /** Halaman daftar bukti satu transaksi (T-152, US-186 AC 2). */
    public function halaman(int $idTransaksi)
    {
        $transaksi = DB::table('transaksi_keuangan')
            ->where('id_transaksi_keuangan', $idTransaksi)
            ->whereNull('dihapus_pada')
            ->first(['id_transaksi_keuangan', 'tanggal', 'jenis', 'nominal', 'keterangan', 'status_posting']);

        abort_if(! $transaksi, 404);

        return view('keuangan.transaksi.bukti', [
            'transaksi' => $transaksi,
            'daftarBukti' => DB::table('bukti_transaksi')
                ->where('id_transaksi_keuangan', $idTransaksi)
                ->orderBy('id_bukti_transaksi')
                ->get(['id_bukti_transaksi', 'nama_asli', 'ukuran_byte', 'created_at']),
        ]);
    }

    public function store(Request $request, int $idTransaksi)
    {
        $unggahan = $request->file('bukti');

        if ($unggahan instanceof UploadedFile
            && in_array($unggahan->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            $this->catatTolak($request, $idTransaksi, 'ukuran');

            throw ValidationException::withMessages([
                'bukti' => 'Ukuran bukti transaksi maksimal 5 MB.',
            ]);
        }

        try {
            Validator::make($request->all(), [
                'bukti' => [
                    'bail',
                    'required',
                    'file',
                    'mimes:pdf,jpg,jpeg,png',
                    'max:'.self::BATAS_KB,
                    function (string $atribut, mixed $nilai, Closure $gagal) {
                        if (! $nilai instanceof UploadedFile || $this->jenisDariIsi($nilai) === null) {
                            $gagal('Isi berkas bukan PDF, JPG, atau PNG yang valid.');
                        }
                    },
                ],
            ], [
                'bukti.required' => 'Bukti transaksi wajib dipilih.',
                'bukti.file' => 'Berkas tidak valid.',
                'bukti.mimes' => 'Bukti harus berformat PDF, JPG, atau PNG.',
                'bukti.max' => 'Ukuran bukti transaksi maksimal 5 MB.',
                'bukti.uploaded' => 'Berkas gagal diunggah. Silakan coba lagi.',
            ])->validate();
        } catch (ValidationException $e) {
            $this->catatTolak($request, $idTransaksi, 'validasi_berkas');

            throw $e;
        }

        $berkas = $request->file('bukti');
        $jenis = $this->jenisDariIsi($berkas);
        $ukuran = (int) $berkas->getSize();

        $namaAsli = mb_substr(
            (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $berkas->getClientOriginalName()),
            0,
            255
        );

        $namaAsli = $namaAsli !== ''
            ? $namaAsli
            : 'bukti-transaksi.'.$jenis['ekstensi'];

        // Path privat dan nama acak; nama asli tidak dipakai sebagai path.
        $pathBaru = $berkas->storeAs(
            'bukti-transaksi/'.$idTransaksi,
            Str::random(40).'.'.$jenis['ekstensi'],
            'local'
        );

        if (! $pathBaru) {
            return response()->json(['pesan' => PesanHasilSimpan::GAGAL], 500);
        }

        try {
            $idBukti = DB::transaction(function () use (
                $idTransaksi, $pathBaru, $namaAsli, $ukuran, $jenis
            ) {
                $transaksi = DB::table('transaksi_keuangan')
                    ->where('id_transaksi_keuangan', $idTransaksi)
                    ->whereNull('dihapus_pada')
                    ->lockForUpdate()
                    ->first(['id_transaksi_keuangan', 'status_posting']);

                if (! $transaksi) {
                    return ['status' => 'tidak_ditemukan'];
                }

                if ($transaksi->status_posting !== 'belum_diposting') {
                    return ['status' => 'bukan_belum_diposting'];
                }

                $id = DB::table('bukti_transaksi')->insertGetId([
                    'id_transaksi_keuangan' => $idTransaksi,
                    'nama_asli' => $namaAsli,
                    'path_penyimpanan' => $pathBaru,
                    'mime_type' => $jenis['mime'],
                    'ukuran_byte' => $ukuran,
                    'diunggah_oleh' => Auth::id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ], 'id_bukti_transaksi');

                return ['status' => 'berhasil', 'id' => (int) $id];
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($pathBaru);

            Log::error('Gagal menyimpan bukti transaksi', [
                'id_transaksi_keuangan' => $idTransaksi,
                'kelas_galat' => get_class($e),
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json(['pesan' => PesanHasilSimpan::GAGAL], 500);
        }

        if ($idBukti['status'] !== 'berhasil') {
            Storage::disk('local')->delete($pathBaru);

            $hasil = $idBukti['status'] === 'tidak_ditemukan'
                ? 'tidak_ditemukan'
                : 'bukan_belum_diposting';

            LogKeamanan::catat(self::AKSI_UNGGAH, 'ditolak', $request, Auth::id(), [
                'id_transaksi_keuangan' => $idTransaksi,
                'alasan' => $hasil,
            ]);

            return response()->json([
                'pesan' => $hasil === 'tidak_ditemukan'
                    ? 'Transaksi tidak ditemukan.'
                    : 'Bukti hanya dapat ditambahkan pada transaksi yang belum diposting.',
            ], $hasil === 'tidak_ditemukan' ? 404 : 409);
        }

        LogKeamanan::catat(self::AKSI_UNGGAH, 'berhasil', $request, Auth::id(), [
            'id_transaksi_keuangan' => $idTransaksi,
            'id_bukti_transaksi' => $idBukti['id'],
            'ukuran_byte' => $ukuran,
            'mime_type' => $jenis['mime'],
        ]);

        return response()->json([
            'pesan' => PesanHasilSimpan::SUKSES,
            'bukti' => [
                'id_bukti_transaksi' => $idBukti['id'],
                'id_transaksi_keuangan' => $idTransaksi,
                'nama_asli' => $namaAsli,
                'mime_type' => $jenis['mime'],
                'ukuran_byte' => $ukuran,
            ],
        ], 201);
    }

    public function buka(Request $request, int $idTransaksi, int $idBukti)
    {
        try {
            $bukti = DB::table('bukti_transaksi')
                ->join(
                    'transaksi_keuangan',
                    'transaksi_keuangan.id_transaksi_keuangan',
                    '=',
                    'bukti_transaksi.id_transaksi_keuangan'
                )
                ->where('bukti_transaksi.id_bukti_transaksi', $idBukti)
                ->where('bukti_transaksi.id_transaksi_keuangan', $idTransaksi)
                ->whereNull('transaksi_keuangan.dihapus_pada')
                ->first([
                    'bukti_transaksi.path_penyimpanan',
                    'bukti_transaksi.nama_asli',
                    'bukti_transaksi.mime_type',
                ]);
        } catch (QueryException $e) {
            Log::error('Gagal memuat bukti transaksi', [
                'id_transaksi_keuangan' => $idTransaksi,
                'id_bukti_transaksi' => $idBukti,
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            abort(500, 'Bukti transaksi belum bisa dimuat.');
        }

        if (! $bukti) {
            abort(404, 'Bukti transaksi tidak ditemukan.');
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($bukti->path_penyimpanan)) {
            Log::warning('Bukti transaksi tercatat tetapi tidak ada di disk', [
                'id_transaksi_keuangan' => $idTransaksi,
                'id_bukti_transaksi' => $idBukti,
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            abort(404, 'Bukti transaksi tidak ditemukan.');
        }

        $mime = in_array($bukti->mime_type, [
            'application/pdf', 'image/jpeg', 'image/png',
        ], true) ? $bukti->mime_type : 'application/octet-stream';

        LogKeamanan::catat(self::AKSI_BUKA, 'berhasil', $request, Auth::id(), [
            'id_transaksi_keuangan' => $idTransaksi,
            'id_bukti_transaksi' => $idBukti,
            'mime_type' => $mime,
        ]);

        return $disk->response(
            $bukti->path_penyimpanan,
            $bukti->nama_asli ?: 'bukti-transaksi',
            [
                'Content-Type' => $mime,
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline'
        );
    }

    private function catatTolak(Request $request, int $idTransaksi, string $alasan): void
    {
        LogKeamanan::catat(self::AKSI_UNGGAH, 'ditolak', $request, Auth::id(), [
            'id_transaksi_keuangan' => $idTransaksi,
            'alasan' => $alasan,
        ]);
    }

    /**
     * MIME dan ekstensi ditentukan dari signature isi berkas.
     */
    private function jenisDariIsi(UploadedFile $berkas): ?array
    {
        $jalur = $berkas->getRealPath();

        if (! $jalur || ! ($h = @fopen($jalur, 'rb'))) {
            return null;
        }

        $signature = fread($h, 8);
        fclose($h);

        if (str_starts_with($signature, '%PDF-')) {
            return ['mime' => 'application/pdf', 'ekstensi' => 'pdf'];
        }

        if (str_starts_with($signature, "\xFF\xD8\xFF")) {
            return ['mime' => 'image/jpeg', 'ekstensi' => 'jpg'];
        }

        if ($signature === "\x89PNG\r\n\x1A\n") {
            return ['mime' => 'image/png', 'ekstensi' => 'png'];
        }

        return null;
    }
}
