<?php

use Illuminate\Support\Facades\DB;

// Data demo permintaan dana. Aman dijalankan ulang (data DEMO direset).
if (! app()->environment(['local', 'testing'])) {
    echo "BATAL: hanya untuk lingkungan local/testing.\n";
    return;
}

$anggota   = DB::table('pengguna')->where('nama_pengguna', 'anggota')->whereNull('dihapus_pada')->first();
$bendahara = DB::table('pengguna')->where('nama_pengguna', 'bendahara')->whereNull('dihapus_pada')->first();

if (! $anggota || ! $bendahara || ! $anggota->id_bidang) {
    echo "BATAL: akun 'anggota' (punya bidang) / 'bendahara' belum ada. Jalankan: php artisan db:seed\n";
    return;
}

DB::transaction(function () use ($anggota, $bendahara) {
    $now = now();
    $cap = ['created_at' => $now, 'updated_at' => $now];

    // Program kerja Disetujui + kegiatan di bidang anggota
    $kunciProker = ['id_bidang' => $anggota->id_bidang, 'nama_program' => '[DEMO] Pelatihan Keterampilan'];
    DB::table('program_kerja')->updateOrInsert($kunciProker, [
        'tujuan' => 'Data demo', 'sasaran_peserta' => 'Anggota DWP', 'metode' => 'Luring',
        'tanggal_mulai' => $now->toDateString(), 'tanggal_selesai' => $now->copy()->addMonth()->toDateString(),
        'tempat' => 'Aula DWP', 'anggaran' => 5000000, 'status' => 'Disetujui',
        'tanggal_persetujuan' => $now, 'dihapus_pada' => null, 'dibuat_oleh' => $anggota->id_pengguna,
    ] + $cap);
    $idProker = DB::table('program_kerja')->where($kunciProker)->value('id_program_kerja');

    $kunciKegiatan = ['id_program_kerja' => $idProker, 'nama_kegiatan' => '[DEMO] Kelas Memasak'];
    DB::table('kegiatan')->updateOrInsert($kunciKegiatan, [
        'tanggal_mulai' => $now->toDateString(), 'tanggal_selesai' => $now->toDateString(),
        'deskripsi' => 'Data demo', 'dibuat_oleh' => $anggota->id_pengguna, 'dihapus_pada' => null,
    ] + $cap);
    $idKegiatan = DB::table('kegiatan')->where($kunciKegiatan)->value('id_kegiatan');

    DB::table('kategori_keuangan')->updateOrInsert(
        ['nama_kategori' => 'Biaya Operasional'], ['jenis' => 'keluar', 'aktif' => true] + $cap);
    $idKategori = DB::table('kategori_keuangan')->where('nama_kategori', 'Biaya Operasional')->value('id_kategori_keuangan');

    DB::table('rekening')->updateOrInsert(['nama_rekening' => 'BRI'], ['jenis' => 'bank', 'aktif' => true] + $cap);
    $idRekening = DB::table('rekening')->where('nama_rekening', 'BRI')->value('id_rekening');

    // Reset data demo (DEMO-100 = nomor yang diajukan saat rekaman)
    $nota = ['DEMO-001', 'DEMO-002', 'DEMO-003', 'DEMO-004', 'DEMO-005', 'DEMO-100'];
    $lama = DB::table('permintaan_dana')->whereIn('nomor_nota', $nota)->pluck('id_permintaan_dana');
    DB::table('riwayat_status_permintaan_dana')->whereIn('id_permintaan_dana', $lama)->delete();
    DB::table('permintaan_dana')->whereIn('id_permintaan_dana', $lama)->delete();

    $diajukan = $now->copy()->subDays(2);
    $diproses = $now->copy()->subDay();
    $b = $bendahara->id_pengguna;
    $verifikasi = ['diverifikasi_oleh' => $b, 'diverifikasi_pada' => $diproses];

    $data = [
        ['DEMO-001', 250000, 'Konsumsi peserta', 'diajukan', []],
        ['DEMO-002', 500000, 'Bahan praktik memasak', 'disetujui', $verifikasi],
        ['DEMO-003', 750000, 'Honor narasumber', 'dicairkan', $verifikasi + [
            'id_rekening_asal' => $idRekening, 'jumlah_dicairkan' => 750000,
            'tanggal_pencairan' => $now->toDateString(), 'dicairkan_oleh' => $b]],
        ['DEMO-004', 900000, 'Dekorasi ruangan', 'ditolak', [
            'ditolak_oleh' => $b, 'ditolak_pada' => $diproses,
            'alasan_penolakan' => 'Dekorasi tidak masuk anggaran kegiatan.']],
        ['DEMO-005', 300000, 'Cetak modul', 'dikembalikan', [
            'dikembalikan_oleh' => $b, 'dikembalikan_pada' => $diproses,
            'catatan_pengembalian' => 'Mohon sesuaikan nominal dengan jumlah peserta.']],
    ];

    foreach ($data as [$no, $nominal, $untuk, $status, $tambahan]) {
        $id = DB::table('permintaan_dana')->insertGetId([
            'id_bidang' => $anggota->id_bidang, 'id_kegiatan' => $idKegiatan,
            'diajukan_oleh' => $anggota->id_pengguna, 'tanggal' => $diajukan->toDateString(),
            'nomor_nota' => $no, 'nominal' => $nominal, 'peruntukan' => $untuk,
            'id_kategori_keuangan' => $idKategori, 'status' => $status,
            'created_at' => $diajukan, 'updated_at' => $diproses,
        ] + $tambahan, 'id_permintaan_dana');

        if ($status === 'ditolak') {
            DB::table('riwayat_status_permintaan_dana')->insert([
                'id_permintaan_dana' => $id, 'status_sebelumnya' => 'diajukan', 'status_baru' => 'ditolak',
                'keterangan' => 'Permintaan ditolak oleh Bendahara.', 'diubah_oleh' => $b,
                'waktu_perubahan' => $diproses,
            ] + $cap);
        }

        echo "OK {$no} -> {$status}\n";
    }
});
