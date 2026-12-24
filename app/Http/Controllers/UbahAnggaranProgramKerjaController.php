<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * T-108 (B-100, US-180): ubah nilai anggaran program kerja dan lihat riwayatnya.
 *
 * Akses  : hanya Bendahara (middleware role:Bendahara di routes/web.php).
 * Aturan :
 * - Nilai baru dan baris riwayat disimpan dalam satu transaksi basis data,
 *   jadi tidak mungkin nilai berubah tanpa riwayat atau sebaliknya.
 * - Baris anggaran dikunci (lockForUpdate) agar nilai lama tidak keliru
 *   ketika dua perubahan masuk bersamaan.
 * - Pengubah dan waktu diisi server, tidak pernah dari request.
 * - Riwayat hanya ditambah; tidak ada endpoint untuk mengubah atau menghapusnya.
 */
class UbahAnggaranProgramKerjaController extends Controller
{
    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'nominal' => ['bail', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999999.99'],
        ], [
            'nominal.required' => 'Nominal anggaran wajib diisi.',
            'nominal.numeric' => 'Nominal anggaran harus berupa angka.',
            'nominal.decimal' => 'Nominal anggaran maksimal dua angka di belakang koma.',
            'nominal.gt' => 'Nominal anggaran harus lebih dari 0.',
            'nominal.max' => 'Nominal anggaran terlalu besar.',
        ]);

        $nilaiBaru = $this->nominal($data['nominal']);
        $waktu = now();

        $hasil = DB::transaction(function () use ($id, $nilaiBaru, $waktu) {
            $anggaran = DB::table('anggaran_program_kerja')
                ->where('id_anggaran_program_kerja', $id)
                ->lockForUpdate()
                ->first(['nominal']);

            if (! $anggaran) {
                return ['status' => 404, 'pesan' => 'Anggaran program kerja tidak ditemukan.'];
            }

            $nilaiLama = $this->nominal($anggaran->nominal);

            if ($nilaiLama === $nilaiBaru) {
                return ['status' => 422, 'pesan' => 'Nominal baru sama dengan nominal saat ini.'];
            }

            DB::table('anggaran_program_kerja')
                ->where('id_anggaran_program_kerja', $id)
                ->update(['nominal' => $nilaiBaru, 'updated_at' => $waktu]);

            $idRiwayat = DB::table('riwayat_anggaran')->insertGetId([
                'id_anggaran_program_kerja' => $id,
                'nilai_lama' => $nilaiLama,
                'nilai_baru' => $nilaiBaru,
                'diubah_oleh' => Auth::id(),
                'diubah_pada' => $waktu,
            ], 'id_riwayat_anggaran');

            return ['status' => 200, 'id_riwayat' => $idRiwayat, 'nilai_lama' => $nilaiLama];
        });

        if ($hasil['status'] !== 200) {
            return response()->json(['pesan' => $hasil['pesan']], $hasil['status']);
        }

        // Nilai tidak ditulis di log; sudah tersimpan di riwayat_anggaran.
        Log::info('keuangan.anggaran_program_kerja_diubah', [
            'id_anggaran_program_kerja' => $id,
            'id_riwayat_anggaran' => $hasil['id_riwayat'],
            'diubah_oleh' => Auth::id(),
        ]);

        return response()->json([
            'pesan' => 'Anggaran program kerja berhasil diubah.',
            'data' => [
                'id_anggaran_program_kerja' => $id,
                'nilai_lama' => $hasil['nilai_lama'],
                'nilai_baru' => $nilaiBaru,
                'diubah_oleh' => Auth::user()->nama_lengkap,
                'diubah_pada' => $waktu->toDateTimeString(),
            ],
        ]);
    }

    /** Riwayat perubahan satu anggaran, terbaru lebih dulu. */
    public function riwayat(int $id): JsonResponse
    {
        $ada = DB::table('anggaran_program_kerja')
            ->where('id_anggaran_program_kerja', $id)
            ->exists();

        if (! $ada) {
            return response()->json(['pesan' => 'Anggaran program kerja tidak ditemukan.'], 404);
        }

        $riwayat = DB::table('riwayat_anggaran as r')
            ->join('pengguna as p', 'p.id_pengguna', '=', 'r.diubah_oleh')
            ->where('r.id_anggaran_program_kerja', $id)
            ->orderByDesc('r.diubah_pada')
            ->orderByDesc('r.id_riwayat_anggaran')
            ->get([
                'r.id_riwayat_anggaran',
                'r.nilai_lama',
                'r.nilai_baru',
                'r.diubah_pada',
                'p.nama_lengkap',
            ])
            ->map(fn ($baris) => [
                'id_riwayat_anggaran' => (int) $baris->id_riwayat_anggaran,
                'nilai_lama' => $this->nominal($baris->nilai_lama),
                'nilai_baru' => $this->nominal($baris->nilai_baru),
                'diubah_oleh' => $baris->nama_lengkap,
                'diubah_pada' => $baris->diubah_pada,
            ]);

        return response()->json([
            'id_anggaran_program_kerja' => $id,
            'total' => $riwayat->count(),
            'pesan' => $riwayat->isEmpty() ? 'Belum ada perubahan anggaran' : null,
            'data' => $riwayat,
        ]);
    }

    private function nominal(mixed $nilai): string
    {
        return number_format((float) $nilai, 2, '.', '');
    }
}
