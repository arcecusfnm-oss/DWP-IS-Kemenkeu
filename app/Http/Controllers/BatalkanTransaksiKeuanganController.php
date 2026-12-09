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
 * T-150 (B-091 / US-176): Batalkan (hapus) transaksi keuangan yang belum diposting.
 *
 * Akses  : hanya Bendahara (middleware ['auth', 'role:Bendahara'] di routes/web.php).
 * Aturan :
 * - Hanya transaksi berstatus 'belum_diposting' yang belum dihapus yang dapat dibatalkan.
 * - Transaksi tidak dihapus permanen; status_posting diubah menjadi 'batal' (AC 2).
 * - Transaksi berstatus 'diposting' atau sudah 'batal' ditolak dengan HTTP 409 (AC 3).
 * - Baris dikunci (lockForUpdate) agar tidak diposting atau diubah bersamaan.
 * - Pelaku, waktu, dan ID transaksi dicatat di log keamanan (AC 4).
 */
class BatalkanTransaksiKeuanganController extends Controller
{
    public const PESAN_SUDAH_DIPOSTING = 'Transaksi yang sudah diposting tidak dapat dibatalkan.';

    public const PESAN_SUDAH_BATAL = 'Transaksi sudah dibatalkan.';

    public function destroy(Request $request, int $idTransaksi)
    {
        try {
            $hasil = DB::transaction(function () use ($idTransaksi) {
                $transaksi = DB::table('transaksi_keuangan')
                    ->where('id_transaksi_keuangan', $idTransaksi)
                    ->whereNull('dihapus_pada')
                    ->lockForUpdate()
                    ->first(['jenis', 'nominal', 'status_posting']);

                if (! $transaksi) {
                    return null;
                }

                $penolakan = match ($transaksi->status_posting) {
                    'diposting' => self::PESAN_SUDAH_DIPOSTING,
                    'batal'     => self::PESAN_SUDAH_BATAL,
                    default     => null,
                };

                if ($penolakan !== null) {
                    return [
                        'penolakan'      => $penolakan,
                        'status_posting' => $transaksi->status_posting,
                    ];
                }

                DB::table('transaksi_keuangan')
                    ->where('id_transaksi_keuangan', $idTransaksi)
                    ->where('status_posting', 'belum_diposting')
                    ->update([
                        'status_posting' => 'batal',
                        'updated_at'     => now(),
                    ]);

                return [
                    'penolakan' => null,
                    'jenis'     => $transaksi->jenis,
                    'nominal'   => $transaksi->nominal,
                ];
            });
        } catch (QueryException $e) {
            Log::error('Gagal membatalkan transaksi keuangan', [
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
            LogKeamanan::catat('batalkan_transaksi_keuangan', 'ditolak', $request, Auth::id(), [
                'id_transaksi_keuangan' => $idTransaksi,
                'status_posting'        => $hasil['status_posting'],
                'alasan'                => $hasil['penolakan'],
            ]);

            return $this->gagal($request, $hasil['penolakan'], 409);
        }

        // AC 4: pembatalan tercatat di log (siapa, kapan, transaksi).
        LogKeamanan::catat('batalkan_transaksi_keuangan', 'berhasil', $request, Auth::id(), [
            'peran'                 => Auth::user()?->peran?->nama_peran,
            'id_transaksi_keuangan' => $idTransaksi,
            'jenis'                 => $hasil['jenis'],
            'nominal'               => (string) $hasil['nominal'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan'                 => PesanHasilSimpan::SUKSES,
                'id_transaksi_keuangan' => $idTransaksi,
                'status_posting'        => 'batal',
            ]);
        }

        $ruteTujuan = $hasil['jenis'] === 'masuk'
            ? 'keuangan.pemasukan.index'
            : 'keuangan.pengeluaran.index';

        return redirect()
            ->route($ruteTujuan)
            ->with('sukses', PesanHasilSimpan::SUKSES);
    }

    private function gagal(Request $request, string $pesan, int $status)
    {
        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan], $status);
        }

        return redirect()->back()->with('galat', $pesan);
    }
}