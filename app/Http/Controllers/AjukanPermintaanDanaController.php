<?php

namespace App\Http\Controllers;

use App\Support\LogKeamanan;
use App\Support\PesanHasilSimpan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * T-010 (B-061 / US-131): endpoint ajukan permintaan dana.
 *
 * Akses  : hanya Anggota Bidang (middleware 'role:Anggota Bidang' di routes/web.php).
 * Aturan :
 * - Wajib: id_kegiatan, tanggal, nomor_nota (unik), nominal (> 0), peruntukan, id_kategori_keuangan.
 * - Kegiatan harus milik bidang akun yang login (kegiatan -> program kerja -> bidang), dicek di server.
 * - id_bidang, diajukan_oleh, dan status tidak pernah dibaca dari request:
 *   bidang dari akun login, pengaju dari sesi, status selalu 'diajukan'.
 * - Pengajuan dan penolakan akses dicatat lewat LogKeamanan tanpa isi peruntukan.
 */
class AjukanPermintaanDanaController extends Controller
{
    private const AKSI_LOG = 'ajukan_permintaan_dana';

    /** T-011 (B-061): halaman formulir pengajuan permintaan dana. */
    public function create(Request $request)
    {
        $idBidang = DB::table('pengguna')
            ->where('id_pengguna', Auth::id())
            ->whereNull('dihapus_pada')
            ->value('id_bidang');

        if (! $idBidang) {
            abort(403, 'Akun Anda belum terhubung dengan bidang.');
        }

        $daftarKegiatan = DB::table('kegiatan as k')
            ->join('program_kerja as pk', 'pk.id_program_kerja', '=', 'k.id_program_kerja')
            ->where('pk.id_bidang', $idBidang)
            ->where('pk.status', 'Disetujui')
            ->whereNull('k.dihapus_pada')
            ->whereNull('pk.dihapus_pada')
            ->orderBy('pk.nama_program')
            ->orderBy('k.nama_kegiatan')
            ->get([
                'k.id_kegiatan',
                'k.nama_kegiatan',
                'pk.nama_program',
            ]);

        $daftarKategori = DB::table('kategori_keuangan')
            ->where('aktif', true)
            ->whereIn('jenis', ['keluar', 'keduanya'])
            ->orderBy('nama_kategori')
            ->get(['id_kategori_keuangan', 'nama_kategori']);

        $namaBidang = DB::table('bidang')
            ->where('id_bidang', $idBidang)
            ->value('nama_bidang');

        return view('permintaan-dana.tambah', [
            'daftarKegiatan' => $daftarKegiatan,
            'daftarKategori' => $daftarKategori,
            'namaBidang' => $namaBidang,
        ]);
    }

    public function store(Request $request)
    {
        $idBidang = DB::table('pengguna')
            ->where('id_pengguna', Auth::id())
            ->whereNull('dihapus_pada')
            ->value('id_bidang');

        if (! $idBidang) {
            LogKeamanan::catat(self::AKSI_LOG, 'ditolak', $request, Auth::id(), [
                'alasan' => 'akun_tanpa_bidang',
            ]);

            return $this->gagal($request, 'Akun Anda belum terhubung dengan bidang.', 403);
        }

        foreach (['nomor_nota', 'peruntukan'] as $kolom) {
            if (is_string($request->input($kolom))) {
                $request->merge([$kolom => trim($request->input($kolom))]);
            }
        }

        $data = Validator::make($request->all(), [
            'id_kegiatan' => ['bail', 'required', 'integer', 'min:1'],
            'tanggal'     => ['bail', 'required', 'date_format:Y-m-d'],
            'nomor_nota'  => ['bail', 'required', 'string', 'max:100',
                Rule::unique('permintaan_dana', 'nomor_nota')],
            'nominal'     => ['bail', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999999.99'],
            'peruntukan'  => ['required', 'string', 'max:2000'],
            'id_kategori_keuangan' => ['bail', 'required', 'integer',
                Rule::exists('kategori_keuangan', 'id_kategori_keuangan')
                    ->where('aktif', true)
                    ->whereIn('jenis', ['keluar', 'keduanya'])],
        ], [
            'id_kegiatan.required'         => 'Kegiatan wajib dipilih.',
            'id_kegiatan.integer'          => 'Kegiatan tidak tersedia.',
            'id_kegiatan.min'              => 'Kegiatan tidak tersedia.',
            'tanggal.required'             => 'Tanggal wajib diisi.',
            'tanggal.date_format'          => 'Format tanggal tidak sah.',
            'nomor_nota.required'          => 'Nomor nota wajib diisi.',
            'nomor_nota.string'            => 'Nomor nota tidak sah.',
            'nomor_nota.max'               => 'Nomor nota maksimal 100 karakter.',
            'nomor_nota.unique'            => 'Nomor nota sudah digunakan.',
            'nominal.required'             => 'Nominal wajib diisi.',
            'nominal.numeric'              => 'Nominal harus berupa angka.',
            'nominal.decimal'              => 'Nominal maksimal 2 angka di belakang koma.',
            'nominal.gt'                   => 'Nominal harus lebih dari 0.',
            'nominal.max'                  => 'Nominal terlalu besar.',
            'peruntukan.required'          => 'Peruntukan wajib diisi.',
            'peruntukan.string'            => 'Peruntukan tidak sah.',
            'peruntukan.max'               => 'Peruntukan maksimal 2000 karakter.',
            'id_kategori_keuangan.required' => 'Kategori wajib dipilih.',
            'id_kategori_keuangan.integer'  => 'Kategori tidak tersedia.',
            'id_kategori_keuangan.exists'   => 'Kategori tidak tersedia.',
        ])->validate();

        try {
            $kegiatan = DB::table('kegiatan')
                ->join('program_kerja', 'program_kerja.id_program_kerja', '=', 'kegiatan.id_program_kerja')
                ->where('kegiatan.id_kegiatan', (int) $data['id_kegiatan'])
                ->whereNull('kegiatan.dihapus_pada')
                ->whereNull('program_kerja.dihapus_pada')
                ->first([
                    'kegiatan.id_kegiatan',
                    'program_kerja.id_bidang',
                    'program_kerja.status as status_program',
                ]);
        } catch (QueryException $e) {
            Log::error('Gagal memuat kegiatan untuk permintaan dana', [
                'pelaku_id'    => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, PesanHasilSimpan::GAGAL, 500);
        }

        if (! $kegiatan) {
            throw ValidationException::withMessages([
                'id_kegiatan' => 'Kegiatan tidak tersedia.',
            ]);
        }

        if ((int) $kegiatan->id_bidang !== (int) $idBidang) {
            LogKeamanan::catat(self::AKSI_LOG, 'ditolak', $request, Auth::id(), [
                'alasan'         => 'kegiatan_bidang_lain',
                'id_kegiatan'    => (int) $kegiatan->id_kegiatan,
                'id_bidang_akun' => (int) $idBidang,
            ]);

            abort(403, 'Anda tidak memiliki hak akses.');
        }

        if ($kegiatan->status_program !== 'Disetujui') {
            throw ValidationException::withMessages([
                'id_kegiatan' => 'Kegiatan tidak tersedia.',
            ]);
        }

        try {
            $idPermintaan = DB::table('permintaan_dana')->insertGetId([
                'id_bidang'            => (int) $idBidang,
                'id_kegiatan'          => (int) $kegiatan->id_kegiatan,
                'diajukan_oleh'        => Auth::id(),
                'tanggal'              => $data['tanggal'],
                'nomor_nota'           => $data['nomor_nota'],
                'nominal'              => $data['nominal'],
                'peruntukan'           => $data['peruntukan'],
                'id_kategori_keuangan' => (int) $data['id_kategori_keuangan'],
                'status'               => 'diajukan',
                'created_at'           => now(),
                'updated_at'           => now(),
            ], 'id_permintaan_dana');
        } catch (QueryException $e) {
            // Dua pengajuan dengan nomor nota sama yang masuk bersamaan: yang kedua kalah di constraint unik.
            if (DB::table('permintaan_dana')->where('nomor_nota', $data['nomor_nota'])->exists()) {
                throw ValidationException::withMessages([
                    'nomor_nota' => 'Nomor nota sudah digunakan.',
                ]);
            }

            Log::error('Gagal menyimpan permintaan dana', [
                'pelaku_id'    => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, PesanHasilSimpan::GAGAL, 500);
        }

        LogKeamanan::catat(self::AKSI_LOG, 'berhasil', $request, Auth::id(), [
            'id_permintaan_dana' => $idPermintaan,
            'id_kegiatan'        => (int) $kegiatan->id_kegiatan,
            'id_bidang'          => (int) $idBidang,
            'nomor_nota'         => $data['nomor_nota'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan'              => PesanHasilSimpan::SUKSES,
                'id_permintaan_dana' => $idPermintaan,
                'status'             => 'diajukan',
            ], 201);
        }

        return redirect()->route('permintaan-dana.saya')
            ->with(PesanHasilSimpan::KUNCI_SUKSES, PesanHasilSimpan::SUKSES);
    }

    /**
     * T-118 (B-086): ubah permintaan dana milik bidang sendiri.
     * Hanya status diajukan/dikembalikan yang dapat diubah.
     */
    public function update(Request $request, int $idPermintaan)
    {
        $idBidang = DB::table('pengguna')
            ->where('id_pengguna', Auth::id())
            ->whereNull('dihapus_pada')
            ->value('id_bidang');

        if (! $idBidang) {
            LogKeamanan::catat('ubah_permintaan_dana', 'ditolak', $request, Auth::id(), [
                'alasan' => 'akun_tanpa_bidang',
            ]);

            return $this->gagal($request, 'Akun Anda belum terhubung dengan bidang.', 403);
        }

        foreach (['nomor_nota', 'peruntukan'] as $kolom) {
            if (is_string($request->input($kolom))) {
                $request->merge([$kolom => trim($request->input($kolom))]);
            }
        }

        try {
            $hasil = DB::transaction(function () use ($request, $idPermintaan, $idBidang) {
                $permintaan = DB::table('permintaan_dana')
                    ->where('id_permintaan_dana', $idPermintaan)
                    ->lockForUpdate()
                    ->first();

                if (! $permintaan) {
                    abort(404, 'Permintaan dana tidak ditemukan.');
                }

                if ((int) $permintaan->id_bidang !== (int) $idBidang) {
                    Log::warning('Penolakan ubah permintaan dana lintas bidang', [
                        'pelaku_id' => Auth::id(),
                        'id_permintaan_dana' => $idPermintaan,
                        'id_bidang_pelaku' => (int) $idBidang,
                        'id_bidang_permintaan' => (int) $permintaan->id_bidang,
                        'status_http' => 404,
                        'dicatat_pada' => now()->toDateTimeString(),
                    ]);

                    abort(404, 'Permintaan dana tidak ditemukan.');
                }

                if (! in_array($permintaan->status, ['diajukan', 'dikembalikan'], true)) {
                    Log::warning('Penolakan ubah permintaan dana karena status terkunci', [
                        'pelaku_id' => Auth::id(),
                        'id_permintaan_dana' => $idPermintaan,
                        'status_permintaan' => $permintaan->status,
                        'status_http' => 409,
                        'dicatat_pada' => now()->toDateTimeString(),
                    ]);

                    abort(409, 'Permintaan dana tidak dapat diubah karena statusnya bukan diajukan atau dikembalikan.');
                }

                $data = Validator::make($request->all(), [
                    'id_kegiatan' => ['bail', 'required', 'integer', 'min:1'],
                    'tanggal'     => ['bail', 'required', 'date_format:Y-m-d'],
                    'nomor_nota'  => ['bail', 'required', 'string', 'max:100',
                        Rule::unique('permintaan_dana', 'nomor_nota')
                            ->ignore($idPermintaan, 'id_permintaan_dana')],
                    'nominal'     => ['bail', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999999.99'],
                    'peruntukan'  => ['required', 'string', 'max:2000'],
                    'id_kategori_keuangan' => ['bail', 'required', 'integer',
                        Rule::exists('kategori_keuangan', 'id_kategori_keuangan')
                            ->where('aktif', true)
                            ->whereIn('jenis', ['keluar', 'keduanya'])],
                ], [
                    'id_kegiatan.required'          => 'Kegiatan wajib dipilih.',
                    'id_kegiatan.integer'           => 'Kegiatan tidak tersedia.',
                    'id_kegiatan.min'               => 'Kegiatan tidak tersedia.',
                    'tanggal.required'              => 'Tanggal wajib diisi.',
                    'tanggal.date_format'            => 'Format tanggal tidak sah.',
                    'nomor_nota.required'            => 'Nomor nota wajib diisi.',
                    'nomor_nota.string'              => 'Nomor nota tidak sah.',
                    'nomor_nota.max'                 => 'Nomor nota maksimal 100 karakter.',
                    'nomor_nota.unique'              => 'Nomor nota sudah digunakan.',
                    'nominal.required'               => 'Nominal wajib diisi.',
                    'nominal.numeric'                => 'Nominal harus berupa angka.',
                    'nominal.decimal'                => 'Nominal maksimal 2 angka di belakang koma.',
                    'nominal.gt'                     => 'Nominal harus lebih dari 0.',
                    'nominal.max'                    => 'Nominal terlalu besar.',
                    'peruntukan.required'            => 'Peruntukan wajib diisi.',
                    'peruntukan.string'              => 'Peruntukan tidak sah.',
                    'peruntukan.max'                 => 'Peruntukan maksimal 2000 karakter.',
                    'id_kategori_keuangan.required'  => 'Kategori wajib dipilih.',
                    'id_kategori_keuangan.integer'   => 'Kategori tidak tersedia.',
                    'id_kategori_keuangan.exists'    => 'Kategori tidak tersedia.',
                ])->validate();

                $kegiatan = DB::table('kegiatan')
                    ->join('program_kerja', 'program_kerja.id_program_kerja', '=', 'kegiatan.id_program_kerja')
                    ->where('kegiatan.id_kegiatan', (int) $data['id_kegiatan'])
                    ->whereNull('kegiatan.dihapus_pada')
                    ->whereNull('program_kerja.dihapus_pada')
                    ->where('program_kerja.status', 'Disetujui')
                    ->first(['kegiatan.id_kegiatan', 'program_kerja.id_bidang']);

                if (! $kegiatan) {
                    throw ValidationException::withMessages([
                        'id_kegiatan' => 'Kegiatan tidak tersedia.',
                    ]);
                }

                if ((int) $kegiatan->id_bidang !== (int) $idBidang) {
                    LogKeamanan::catat('ubah_permintaan_dana', 'ditolak', $request, Auth::id(), [
                        'alasan' => 'kegiatan_bidang_lain',
                        'id_permintaan_dana' => $idPermintaan,
                        'id_kegiatan' => (int) $kegiatan->id_kegiatan,
                    ]);

                    abort(403, 'Anda tidak memiliki hak akses.');
                }

                $statusSebelumnya = $permintaan->status;
                $statusBaru = $statusSebelumnya === 'dikembalikan'
                    ? 'diajukan'
                    : $statusSebelumnya;
                $waktu = now();

                DB::table('permintaan_dana')
                    ->where('id_permintaan_dana', $idPermintaan)
                    ->update([
                        'id_kegiatan'          => (int) $kegiatan->id_kegiatan,
                        'tanggal'              => $data['tanggal'],
                        'nomor_nota'           => $data['nomor_nota'],
                        'nominal'              => $data['nominal'],
                        'peruntukan'           => $data['peruntukan'],
                        'id_kategori_keuangan' => (int) $data['id_kategori_keuangan'],
                        'status'                => $statusBaru,
                        'updated_at'            => $waktu,
                    ]);

                if ($statusSebelumnya !== $statusBaru) {
                    DB::table('riwayat_status_permintaan_dana')->insert([
                        'id_permintaan_dana' => $idPermintaan,
                        'status_sebelumnya'  => $statusSebelumnya,
                        'status_baru'        => $statusBaru,
                        'keterangan'         => 'Diajukan kembali oleh pengaju setelah permintaan dana dikembalikan.',
                        'diubah_oleh'        => Auth::id(),
                        'waktu_perubahan'    => $waktu,
                        'created_at'         => $waktu,
                        'updated_at'         => $waktu,
                    ]);
                }

                return $data;
            });
        } catch (QueryException $e) {
            if (DB::table('permintaan_dana')
                ->where('nomor_nota', $request->input('nomor_nota'))
                ->where('id_permintaan_dana', '!=', $idPermintaan)
                ->exists()) {
                throw ValidationException::withMessages([
                    'nomor_nota' => 'Nomor nota sudah digunakan.',
                ]);
            }

            Log::error('Gagal mengubah permintaan dana', [
                'pelaku_id' => Auth::id(),
                'id_permintaan_dana' => $idPermintaan,
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, PesanHasilSimpan::GAGAL, 500);
        }

        LogKeamanan::catat('ubah_permintaan_dana', 'berhasil', $request, Auth::id(), [
            'id_permintaan_dana' => $idPermintaan,
            'id_bidang' => (int) $idBidang,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan' => 'Permintaan dana berhasil diubah.',
                'id_permintaan_dana' => $idPermintaan,
            ]);
        }

        return redirect()->back()->with('sukses', 'Permintaan dana berhasil diubah.');
    }

    private function gagal(Request $request, string $pesan, int $status)
    {
        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan], $status);
        }

        return redirect()->back()->withInput()->with(PesanHasilSimpan::KUNCI_GALAT, $pesan);
    }
}