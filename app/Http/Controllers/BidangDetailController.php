<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class BidangDetailController extends Controller
{
    /**
     * T-168 (B-023): data halaman khusus suatu bidang.
     * Hanya dapat diakses pengguna yang sudah login.
     */
    public function show(int $idBidang)
    {
        try {
            $bidang = DB::table('bidang')
                ->where('id_bidang', $idBidang)
                ->first(['id_bidang', 'nama_bidang', 'id_penanggung_jawab_sistem']);

            if (! $bidang) {
                return response()->json([
                    'pesan' => 'Bidang tidak ditemukan.',
                ], 404);
            }

            $penanggungJawab = null;

            if ($bidang->id_penanggung_jawab_sistem) {
                $penanggungJawab = DB::table('anggota')
                    ->where('id_anggota', $bidang->id_penanggung_jawab_sistem)
                    ->where('id_bidang', $idBidang)
                    ->where('status', 'aktif')
                    ->whereNull('dihapus_pada')
                    ->value('nama_lengkap');
            }

            $programKerja = DB::table('program_kerja')
                ->where('id_bidang', $idBidang)
                ->whereNull('dihapus_pada')
                ->whereNull('diarsipkan_pada')
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id_program_kerja')
                ->get([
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
                ]);

            $queryLaporan = DB::table('laporan_kegiatan')
                ->join('kegiatan', 'kegiatan.id_kegiatan', '=', 'laporan_kegiatan.id_kegiatan')
                ->join('program_kerja', 'program_kerja.id_program_kerja', '=', 'kegiatan.id_program_kerja')
                ->where('laporan_kegiatan.id_bidang', $idBidang)
                ->where('program_kerja.id_bidang', $idBidang)
                ->whereNull('kegiatan.dihapus_pada')
                ->whereNull('program_kerja.dihapus_pada')
                ->whereNull('laporan_kegiatan.diarsipkan_pada');

            // Draf hanya boleh terlihat pada halaman bidang milik pengguna sendiri.
            $idBidangPengguna = Auth::user()->id_bidang;

            if ((int) $idBidangPengguna !== $idBidang) {
                $queryLaporan->where('laporan_kegiatan.status', '!=', 'Draf');
            }

            $laporanKegiatan = $queryLaporan
                ->orderByDesc('laporan_kegiatan.tanggal_kegiatan')
                ->orderByDesc('laporan_kegiatan.id_laporan_kegiatan')
                ->get([
                    'laporan_kegiatan.id_laporan_kegiatan',
                    'laporan_kegiatan.judul_kegiatan',
                    'laporan_kegiatan.tanggal_kegiatan',
                    'laporan_kegiatan.penjelasan_singkat',
                    'laporan_kegiatan.status',
                    'kegiatan.nama_kegiatan',
                    'program_kerja.nama_program',
                ]);

            // Hanya data nama yang diperlukan untuk daftar anggota.
            // Kolom alamat, tanggal lahir, telepon, email, dan data pribadi lain tidak diambil.
            $anggota = DB::table('anggota')
                ->where('id_bidang', $idBidang)
                ->where('status', 'aktif')
                ->whereNull('dihapus_pada')
                ->orderBy('nama_lengkap')
                ->get([
                    'id_anggota',
                    'nama_lengkap',
                    'nama_panggilan',
                ]);
        } catch (QueryException $e) {
            Log::error('Gagal memuat halaman khusus bidang', [
                'pengguna_id' => Auth::id(),
                'id_bidang' => $idBidang,
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json([
                'pesan' => 'Halaman bidang belum bisa dimuat. Silakan coba lagi.',
            ], 500);
        }

        return response()->json([
            'bidang' => [
                'id_bidang' => $bidang->id_bidang,
                'nama_bidang' => $bidang->nama_bidang,
            ],
            'penanggung_jawab_sistem' => $penanggungJawab ?: 'Belum ditetapkan',
            'program_kerja' => [
                'data' => $programKerja,
                'pesan' => $programKerja->isEmpty()
                    ? 'Belum ada program kerja untuk bidang ini.'
                    : null,
            ],
            'laporan_kegiatan' => [
                'data' => $laporanKegiatan,
                'pesan' => $laporanKegiatan->isEmpty()
                    ? 'Belum ada laporan kegiatan untuk bidang ini.'
                    : null,
            ],
            'anggota' => [
                'data' => $anggota,
                'pesan' => $anggota->isEmpty()
                    ? 'Belum ada anggota aktif untuk bidang ini.'
                    : null,
            ],
        ]);
    }
}
