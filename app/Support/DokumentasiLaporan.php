<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * T-017 (B-058): bentuk data foto dokumentasi laporan kegiatan untuk respons JSON.
 * Path berkas di disk tidak pernah dikirim ke klien; foto dibuka lewat URL
 * route 'api.laporan-kegiatan.dokumentasi.buka' yang mengecek hak lihat.
 */
final class DokumentasiLaporan
{
    public static function daftar(int $idLaporan): array
    {
        return DB::table('dokumentasi_laporan')
            ->where('id_laporan_kegiatan', $idLaporan)
            ->orderBy('created_at')
            ->orderBy('id_dokumentasi_laporan')
            ->get([
                'id_dokumentasi_laporan',
                'id_laporan_kegiatan',
                'nama_file_asli',
                'ukuran_file',
                'mime_type',
                'created_at',
            ])
            ->map(fn ($baris) => self::bentuk($baris))
            ->all();
    }

    public static function bentuk(object $baris): array
    {
        return [
            'id_dokumentasi_laporan' => (int) $baris->id_dokumentasi_laporan,
            'nama_file_asli'         => $baris->nama_file_asli,
            'ukuran_file'            => (int) $baris->ukuran_file,
            'mime_type'              => $baris->mime_type,
            'diunggah_pada'          => $baris->created_at,
            'url'                    => route('api.laporan-kegiatan.dokumentasi.buka', [
                'id'     => (int) $baris->id_laporan_kegiatan,
                'idFoto' => (int) $baris->id_dokumentasi_laporan,
            ], false),
        ];
    }
}