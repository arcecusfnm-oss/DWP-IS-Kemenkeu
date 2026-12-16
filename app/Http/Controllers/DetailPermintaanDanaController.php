<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

/** Halaman detail permintaan dana untuk Bendahara (hanya baca; aksi ditangani controller masing-masing). */
class DetailPermintaanDanaController extends Controller
{
    public function show(int $idPermintaan)
    {
        $permintaan = DB::table('permintaan_dana as p')
            ->join('bidang as b', 'b.id_bidang', '=', 'p.id_bidang')
            ->join('kegiatan as k', 'k.id_kegiatan', '=', 'p.id_kegiatan')
            ->join('kategori_keuangan as kk', 'kk.id_kategori_keuangan', '=', 'p.id_kategori_keuangan')
            ->leftJoin('pengguna as verif', 'verif.id_pengguna', '=', 'p.diverifikasi_oleh')
            ->where('p.id_permintaan_dana', $idPermintaan)
            ->first([
                'p.*',
                'b.nama_bidang',
                'k.nama_kegiatan',
                'kk.nama_kategori',
                'verif.nama_lengkap as nama_pemverifikasi',
            ]);

        abort_if(! $permintaan, 404, 'Permintaan dana tidak ditemukan.');

        $daftarRekening = DB::table('rekening')
            ->where('aktif', true)
            ->orderBy('nama_rekening')
            ->get(['id_rekening', 'nama_rekening']);

        return view('keuangan.permintaan-dana.show', compact('permintaan', 'daftarRekening'));
    }
}