<?php

namespace App\Http\Controllers;

use App\Support\LogKeamanan;
use App\Support\PesanHasilSimpan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * T-092 (B-070): Posting transaksi keuangan.
 *
 * Akses  : hanya Bendahara (middleware ['auth', 'role:Bendahara'] di routes/web.php).
 * Aturan :
 * - Hanya transaksi 'belum_diposting' yang belum dihapus yang dapat diposting.
 * - Pemasukan harus berstatus pembayaran 'lunas'.
 * - Baris dikunci (lockForUpdate) agar tidak diposting atau diubah bersamaan.
 * - Pemosting dan waktu diisi server, tidak pernah dari request.
 */
class PostingTransaksiKeuanganController extends Controller
{
    public const PESAN_SUDAH_DIPOSTING = 'Transaksi sudah diposting.';

    public const PESAN_BATAL = 'Transaksi yang dibatalkan tidak dapat diposting.';

    public const PESAN_BELUM_LUNAS = 'Pemasukan yang belum lunas tidak dapat diposting.';

    public function store(Request $request, int $idTransaksi)
    {
        try {
            $hasil = DB::transaction(function () use ($idTransaksi) {
                $transaksi = DB::table('transaksi_keuangan')
                    ->where('id_transaksi_keuangan', $idTransaksi)
                    ->whereNull('dihapus_pada')
                    ->lockForUpdate()
                    ->first(['jenis', 'status_posting', 'status_pembayaran']);

                if (! $transaksi) {
                    return null;
                }

                $penolakan = match (true) {
                    $transaksi->status_posting === 'diposting' => self::PESAN_SUDAH_DIPOSTING,
                    $transaksi->status_posting === 'batal'     => self::PESAN_BATAL,
                    $transaksi->jenis === 'masuk'
                        && $transaksi->status_pembayaran !== 'lunas' => self::PESAN_BELUM_LUNAS,
                    default => null,
                };

                if ($penolakan !== null) {
                    return ['penolakan' => $penolakan, 'status_posting' => $transaksi->status_posting];
                }

                $waktu = now();

                DB::table('transaksi_keuangan')
                    ->where('id_transaksi_keuangan', $idTransaksi)
                    ->update([
                        'status_posting' => 'diposting',
                        'diposting_oleh' => Auth::id(),
                        'diposting_pada' => $waktu,
                        'updated_at'     => $waktu,
                    ]);

                return ['penolakan' => null, 'diposting_pada' => $waktu->toDateTimeString()];
            });
        } catch (QueryException $e) {
            Log::error('Gagal memposting transaksi keuangan', [
                'pelaku_id'             => Auth::id(),
                'id_transaksi_keuangan' => $idTransaksi,
                'kode_galat'            => $e->getCode(),
                'dicatat_pada'          => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, PesanHasilSimpan::GAGAL, 500);
        }

        if ($hasil === null) {
            abort(404);
        }

        if ($hasil['penolakan'] !== null) {
            LogKeamanan::catat('posting_transaksi_keuangan', 'ditolak', $request, Auth::id(), [
                'id_transaksi_keuangan' => $idTransaksi,
                'status_posting'        => $hasil['status_posting'],
                'alasan'                => $hasil['penolakan'],
            ]);

            return $this->gagal($request, $hasil['penolakan'], 409);
        }

        LogKeamanan::catat('posting_transaksi_keuangan', 'berhasil', $request, Auth::id(), [
            'peran'                 => Auth::user()?->peran?->nama_peran,
            'id_transaksi_keuangan' => $idTransaksi,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan'                 => PesanHasilSimpan::SUKSES,
                'id_transaksi_keuangan' => $idTransaksi,
                'status_posting'        => 'diposting',
                'diposting_oleh'        => Auth::user()?->nama_lengkap,
                'diposting_pada'        => $hasil['diposting_pada'],
            ]);
        }

        return redirect()->back()->with('sukses', PesanHasilSimpan::SUKSES);
    }

    private function gagal(Request $request, string $pesan, int $status)
    {
        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan], $status);
        }

        return redirect()->back()->with('galat', $pesan);
    }
}