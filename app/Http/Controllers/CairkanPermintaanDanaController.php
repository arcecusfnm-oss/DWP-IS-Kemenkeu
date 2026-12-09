<?php

namespace App\Http\Controllers;

use App\Support\LogKeamanan;
use App\Support\PesanHasilSimpan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * T-113 (B-066 / US-166): endpoint tandai permintaan dana Paid (status 'dicairkan') oleh Bendahara.
 *
 * Akses  : hanya Bendahara (middleware 'role:Bendahara' di routes/web.php).
 * Aturan :
 * - 404 bila permintaan tidak ditemukan; 403 bila bukan Bendahara (middleware).
 * - 409 bila status bukan 'disetujui' (belum diverifikasi, ditolak, sudah dicairkan, dst.).
 * - 422 bila rekening asal tidak aktif/tidak ada, jumlah dibayar <= 0 atau > nominal permintaan,
 *   atau tanggal bayar sebelum tanggal pengajuan.
 * - Berhasil: status menjadi 'dicairkan', id_rekening_asal, jumlah_dicairkan, tanggal_pencairan,
 *   dan dicairkan_oleh tersimpan; tidak dicatat sebagai pengeluaran di transaksi_keuangan (AC 4).
 * - UPDATE bersyarat (status masih 'disetujui') mencegah pencairan ganda bersamaan.
 */
class CairkanPermintaanDanaController extends Controller
{
    private const AKSI_LOG = 'cairkan_permintaan_dana';

    public const PESAN_SUKSES = 'Permintaan dana berhasil ditandai Paid (dicairkan).';

    public const PESAN_STATUS = 'Permintaan dana ini tidak dapat dicairkan karena statusnya belum diverifikasi.';

    public function store(Request $request, int $idPermintaan)
    {
        try {
            $permintaan = DB::table('permintaan_dana')
                ->where('id_permintaan_dana', $idPermintaan)
                ->first(['id_permintaan_dana', 'id_bidang', 'tanggal', 'nominal', 'status']);
        } catch (QueryException $e) {
            return $this->galatSistem($request, $e);
        }

        if (! $permintaan) {
            abort(404, 'Permintaan dana tidak ditemukan.');
        }

        // AC 1: hanya permintaan berstatus Diverifikasi ('disetujui') yang dapat ditandai Paid.
        if ($permintaan->status !== 'disetujui') {
            return $this->tolakStatus($request, $permintaan);
        }

        $this->normalisasiInput($request);

        $tanggalPengajuan = substr((string) $permintaan->tanggal, 0, 10);

        // AC 2 & AC 3: validasi rekening asal, jumlah dibayar (> 0 dan <= nominal), dan tanggal bayar (>= tanggal pengajuan).
        $data = $request->validate([
            'id_rekening_asal' => [
                'bail',
                'required',
                'integer',
                Rule::exists('rekening', 'id_rekening')->where('aktif', true),
            ],
            'jumlah_dicairkan' => [
                'bail',
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
                'lte:' . $permintaan->nominal,
            ],
            'tanggal_pencairan' => [
                'bail',
                'required',
                'date_format:Y-m-d',
                'after_or_equal:' . $tanggalPengajuan,
            ],
        ], [
            'id_rekening_asal.required'        => 'Rekening asal wajib dipilih.',
            'id_rekening_asal.integer'         => 'Rekening asal tidak tersedia.',
            'id_rekening_asal.exists'          => 'Rekening asal tidak tersedia.',
            'jumlah_dicairkan.required'        => 'Jumlah dibayar wajib diisi.',
            'jumlah_dicairkan.numeric'         => 'Jumlah dibayar harus berupa angka.',
            'jumlah_dicairkan.decimal'         => 'Jumlah dibayar maksimal 2 angka di belakang koma.',
            'jumlah_dicairkan.gt'              => 'Jumlah dibayar harus lebih dari 0.',
            'jumlah_dicairkan.lte'             => 'Jumlah dibayar tidak boleh melebihi nominal permintaan.',
            'tanggal_pencairan.required'       => 'Tanggal bayar wajib diisi.',
            'tanggal_pencairan.date_format'    => 'Format tanggal bayar tidak sah.',
            'tanggal_pencairan.after_or_equal' => 'Tanggal bayar tidak boleh sebelum tanggal pengajuan.',
        ]);

        $waktu = now();

        try {
            $diperbarui = DB::table('permintaan_dana')
                ->where('id_permintaan_dana', $idPermintaan)
                ->where('status', 'disetujui')
                ->update([
                    'status'            => 'dicairkan',
                    'id_rekening_asal'  => (int) $data['id_rekening_asal'],
                    'jumlah_dicairkan'  => (string) $data['jumlah_dicairkan'],
                    'tanggal_pencairan' => $data['tanggal_pencairan'],
                    'dicairkan_oleh'    => Auth::id(),
                    'updated_at'        => $waktu,
                ]);
        } catch (QueryException $e) {
            return $this->galatSistem($request, $e);
        }

        if ($diperbarui === 0) {
            $terbaru = DB::table('permintaan_dana')
                ->where('id_permintaan_dana', $idPermintaan)
                ->first(['id_permintaan_dana', 'id_bidang', 'status']);

            return $this->tolakStatus($request, $terbaru ?? $permintaan);
        }

        // AC 5: tindakan tercatat di log.
        LogKeamanan::catat(self::AKSI_LOG, 'berhasil', $request, Auth::id(), [
            'id_permintaan_dana' => (int) $permintaan->id_permintaan_dana,
            'id_bidang'          => (int) $permintaan->id_bidang,
            'id_rekening_asal'   => (int) $data['id_rekening_asal'],
            'jumlah_dicairkan'   => (string) $data['jumlah_dicairkan'],
            'tanggal_pencairan'  => $data['tanggal_pencairan'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan'              => self::PESAN_SUKSES,
                'id_permintaan_dana' => (int) $permintaan->id_permintaan_dana,
                'status'             => 'dicairkan',
                'id_rekening_asal'   => (int) $data['id_rekening_asal'],
                'jumlah_dicairkan'   => (string) $data['jumlah_dicairkan'],
                'tanggal_pencairan'  => $data['tanggal_pencairan'],
            ]);
        }

        return redirect()->back()->with(PesanHasilSimpan::KUNCI_SUKSES, self::PESAN_SUKSES);
    }

    /** Terima nama kolom tabel maupun alias umum dari form/klien. */
    private function normalisasiInput(Request $request): void
    {
        $tambahan = [];

        if ($request->missing('id_rekening_asal') && $request->has('id_rekening')) {
            $tambahan['id_rekening_asal'] = $request->input('id_rekening');
        }

        if ($request->missing('jumlah_dicairkan') && $request->has('jumlah_dibayar')) {
            $tambahan['jumlah_dicairkan'] = $request->input('jumlah_dibayar');
        }

        if ($request->missing('tanggal_pencairan') && $request->has('tanggal_bayar')) {
            $tambahan['tanggal_pencairan'] = $request->input('tanggal_bayar');
        }

        if ($tambahan !== []) {
            $request->merge($tambahan);
        }
    }

    private function tolakStatus(Request $request, object $permintaan)
    {
        LogKeamanan::catat(self::AKSI_LOG, 'ditolak', $request, Auth::id(), [
            'alasan'             => 'status_bukan_disetujui',
            'id_permintaan_dana' => (int) $permintaan->id_permintaan_dana,
            'status_saat_ini'    => (string) $permintaan->status,
        ]);

        return $this->gagal($request, self::PESAN_STATUS, 409);
    }

    private function galatSistem(Request $request, QueryException $e)
    {
        Log::error('Gagal menandai permintaan dana Paid (dicairkan)', [
            'pelaku_id'    => Auth::id(),
            'kode_galat'   => $e->getCode(),
            'dicatat_pada' => now()->toDateTimeString(),
        ]);

        return $this->gagal($request, PesanHasilSimpan::KESALAHAN_SISTEM, 500);
    }

    private function gagal(Request $request, string $pesan, int $status)
    {
        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan], $status);
        }

        return redirect()->back()->with(PesanHasilSimpan::KUNCI_GALAT, $pesan);
    }
}