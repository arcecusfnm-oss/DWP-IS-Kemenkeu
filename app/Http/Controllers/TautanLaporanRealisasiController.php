<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * T-096 (B-085, US-152): tautkan laporan kegiatan ke laporan realisasi.
 *
 * Akses  : menautkan hanya Anggota Bidang pemilik laporan. Melihat tautan: bidang
 *          pemilik, serta Admin dan Penasihat untuk laporan yang bukan Draf
 *          (middleware role di routes/web.php, kepemilikan diperiksa di sini).
 * Aturan :
 * - Pilihan hanya laporan realisasi milik bidang sendiri; milik bidang lain 403.
 * - Tautan opsional dan boleh dikosongkan kembali (null).
 * - Status dan isi laporan kegiatan tidak berubah.
 */
class TautanLaporanRealisasiController extends Controller
{
    /** Tautan saat ini, beserta pilihannya bila pengguna boleh menautkan. */
    public function show(int $id): JsonResponse
    {
        $peran = Auth::user()->peran?->nama_peran;
        $idBidang = $this->idBidangAkun();

        $laporan = DB::table('laporan_kegiatan')
            ->where('id_laporan_kegiatan', $id)
            ->when(
                in_array($peran, ['Admin', 'Penasihat'], true),
                fn ($q) => $q->where('status', '!=', 'Draf'),
                fn ($q) => $q->where('id_bidang', $idBidang ?? 0)
            )
            ->first(['id_bidang', 'laporan_realisasi_id']);

        if (! $laporan) {
            return response()->json(['pesan' => 'Laporan tidak ditemukan.'], 404);
        }

        $bolehMenautkan = $peran === 'Anggota Bidang';

        return response()->json([
            'id_laporan_kegiatan' => $id,
            'laporan_realisasi' => $this->realisasi($laporan->laporan_realisasi_id),
            'boleh_menautkan' => $bolehMenautkan,
            'pilihan' => $bolehMenautkan ? $this->pilihan((int) $laporan->id_bidang) : [],
        ]);
    }

    /** Tautkan, ganti, atau kosongkan tautan. */
    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'laporan_realisasi_id' => ['present', 'nullable', 'integer', 'min:1'],
        ], [
            'laporan_realisasi_id.present' => 'Pilihan laporan realisasi wajib dikirim.',
            'laporan_realisasi_id.integer' => 'Laporan realisasi tidak valid.',
            'laporan_realisasi_id.min' => 'Laporan realisasi tidak valid.',
        ]);

        $idBaru = $data['laporan_realisasi_id'] !== null ? (int) $data['laporan_realisasi_id'] : null;
        $idBidang = $this->idBidangAkun();

        if (! $idBidang) {
            return response()->json(['pesan' => 'Akun Anda belum terhubung dengan bidang.'], 403);
        }

        // Pesan sama untuk "tidak ada" dan "milik bidang lain".
        $laporan = DB::table('laporan_kegiatan')
            ->where('id_laporan_kegiatan', $id)
            ->where('id_bidang', $idBidang)
            ->first(['laporan_realisasi_id']);

        if (! $laporan) {
            return response()->json(['pesan' => 'Laporan tidak ditemukan.'], 404);
        }

        if ($idBaru !== null) {
            $idBidangRealisasi = DB::table('laporan_realisasi')
                ->where('id_laporan_realisasi', $idBaru)
                ->value('id_bidang');

            if ($idBidangRealisasi === null) {
                return response()->json(['pesan' => 'Laporan realisasi tidak ditemukan.'], 422);
            }

            if ((int) $idBidangRealisasi !== $idBidang) {
                Log::warning('laporan_kegiatan.tautan_realisasi_ditolak', [
                    'id_laporan_kegiatan' => $id,
                    'id_laporan_realisasi' => $idBaru,
                    'pengguna_id' => Auth::id(),
                ]);

                return response()->json([
                    'pesan' => 'Laporan realisasi milik bidang lain tidak dapat ditautkan.',
                ], 403);
            }
        }

        DB::table('laporan_kegiatan')
            ->where('id_laporan_kegiatan', $id)
            ->where('id_bidang', $idBidang)
            ->update(['laporan_realisasi_id' => $idBaru, 'updated_at' => now()]);

        Log::info('laporan_kegiatan.tautan_realisasi_diubah', [
            'id_laporan_kegiatan' => $id,
            'id_realisasi_lama' => $laporan->laporan_realisasi_id,
            'id_realisasi_baru' => $idBaru,
            'diubah_oleh' => Auth::id(),
        ]);

        return response()->json([
            'pesan' => $idBaru !== null
                ? 'Laporan realisasi berhasil ditautkan.'
                : 'Tautan laporan realisasi berhasil dikosongkan.',
            'id_laporan_kegiatan' => $id,
            'laporan_realisasi' => $this->realisasi($idBaru),
        ]);
    }

    private function pilihan(int $idBidang): Collection
    {
        return DB::table('laporan_realisasi')
            ->where('id_bidang', $idBidang)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_laporan_realisasi')
            ->get(['id_laporan_realisasi', 'judul_kegiatan', 'tanggal', 'penjelasan_singkat', 'status']);
    }

    private function realisasi(?int $id): ?object
    {
        return $id === null ? null : DB::table('laporan_realisasi')
            ->where('id_laporan_realisasi', $id)
            ->select('id_laporan_realisasi', 'judul_kegiatan', 'tanggal', 'penjelasan_singkat', 'status')
            ->selectSub(DB::table('dokumentasi_realisasi')->selectRaw('count(*)')
                ->whereColumn('dokumentasi_realisasi.id_laporan_realisasi', 'laporan_realisasi.id_laporan_realisasi'), 'jumlah_foto')
            ->first();
    }

    private function idBidangAkun(): ?int
    {
        $id = DB::table('pengguna')
            ->where('id_pengguna', Auth::id())
            ->whereNull('dihapus_pada')
            ->value('id_bidang');

        return $id ? (int) $id : null;
    }
}