<?php

namespace App\Support;

/**
 * B-118 (T-167): teks standar hasil simpan formulir tambah dan ubah.
 * Kunci flash standar: 'sukses' dan 'galat'. Kunci JSON standar: 'pesan'.
 */
final class PesanHasilSimpan
{
    public const SUKSES = 'Data berhasil disimpan.';

    public const GAGAL = 'Data gagal disimpan. Silakan coba lagi.';

    public const VALIDASI = 'Data belum valid. Periksa kembali isian yang ditandai.';

    public const KESALAHAN_SISTEM = 'Terjadi kesalahan pada sistem. Silakan coba kembali.';

    public const KUNCI_SUKSES = 'sukses';

    public const KUNCI_GALAT = 'galat';
}