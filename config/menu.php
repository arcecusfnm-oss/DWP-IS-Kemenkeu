<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Menu Sidebar DWP
    |--------------------------------------------------------------------------
    | Daftar menu sidebar dipusatkan di file konfigurasi ini.
    | Urutan item mengikuti layout sebelum refactor.
    */

    'penanggung_jawab' => [
        ['label' => 'Kalender Acara', 'icon' => 'calendar', 'href' => 'kalender-acara.index', 'route' => 'kalender-acara.index'],
        ['label' => 'Struktur Organisasi', 'icon' => 'org', 'href' => 'struktur-organisasi', 'route' => 'struktur-organisasi'],
        ['label' => 'Dokumen', 'icon' => 'file-check', 'href' => 'dokumen.index', 'route' => 'dokumen.index'],
        ['label' => 'Surat Keputusan', 'icon' => 'mail', 'href' => 'admin.surat-keputusan.index', 'route' => 'admin.surat-keputusan.index'],
    ],

    'admin' => [
        ['label' => 'Dasbor', 'icon' => 'dashboard', 'href' => 'admin.dashboard', 'route' => 'admin.dashboard'],
        ['label' => 'Kalender Acara', 'icon' => 'calendar', 'href' => 'kalender-acara.index', 'route' => 'kalender-acara.index'],
        ['label' => 'Struktur Organisasi', 'icon' => 'org', 'href' => 'struktur-organisasi', 'route' => 'struktur-organisasi'],
        ['label' => 'Kelola Akun', 'icon' => 'user-cog', 'href' => 'admin.akun.index', 'route' => 'admin.akun.*'],
        ['label' => 'Kelola Anggota', 'icon' => 'users', 'href' => 'admin.anggota.index', 'route' => 'admin.anggota.*'],
        ['label' => 'Cari Keahlian', 'icon' => 'search', 'href' => 'anggota.cari-keahlian', 'route' => 'anggota.cari-keahlian'],
        ['label' => 'Kelola Bidang', 'icon' => 'shapes', 'href' => 'admin.bidang.index', 'route' => 'admin.bidang.*'],
        ['label' => 'Kelola Program Kerja', 'icon' => 'clipboard', 'href' => 'admin.program-kerja.index', 'route' => 'admin.program-kerja.*'],
        ['label' => 'Riwayat Program Kerja', 'icon' => 'clipboard', 'href' => 'program-kerja.riwayat', 'route' => 'program-kerja.riwayat'],
        [
            'label' => 'Laporan Kegiatan',
            'icon' => 'file',
            'href' => 'admin.laporan.templat',
            'route' => [
                'admin.laporan.*',
                'admin.template-laporan.*',
                'admin.pemeriksaan-laporan.*',
                'admin.kegiatan-belum-dilaporkan.*',
                'laporan-kegiatan.riwayat',
                'laporan-kegiatan.rekap-semester',
            ],
        ],
        ['label' => 'Dokumen', 'icon' => 'file-check', 'href' => 'dokumen.index', 'route' => 'dokumen.index'],
        ['label' => 'Persuratan', 'icon' => 'mail', 'href' => 'surat.index', 'route' => ['surat.*', 'admin.surat-keputusan.*']],
        ['label' => 'Arsip Data Lama', 'icon' => 'archive', 'href' => 'admin.arsip-data-lama.index', 'route' => 'admin.arsip-data-lama.*'],
        ['label' => 'Daftar Arsip Data', 'icon' => 'archive', 'href' => 'admin.arsip-data.index', 'route' => 'admin.arsip-data.*'],

    ],

    'admin_penasihat' => [
        ['label' => 'Dasbor', 'icon' => 'dashboard', 'href' => 'penasihat.dashboard', 'route' => 'penasihat.dashboard'],
        ['label' => 'Struktur Organisasi', 'icon' => 'org', 'href' => 'struktur-organisasi', 'route' => 'struktur-organisasi'],
        ['label' => 'Cari Keahlian', 'icon' => 'search', 'href' => 'anggota.cari-keahlian', 'route' => 'anggota.cari-keahlian'],
        ['label' => 'Riwayat Program Kerja', 'icon' => 'clipboard', 'href' => 'program-kerja.riwayat', 'route' => 'program-kerja.riwayat'],
        ['label' => 'Surat Keputusan', 'icon' => 'mail', 'href' => 'admin.surat-keputusan.index', 'route' => 'admin.surat-keputusan.index'],

    ],

    'bendahara' => [
        ['label' => 'Dasbor', 'icon' => 'dashboard', 'href' => 'dasbor.index', 'route' => 'dasbor.index'],
        ['label' => 'Kalender Acara', 'icon' => 'calendar', 'href' => 'kalender-acara.index', 'route' => 'kalender-acara.index'],
        ['label' => 'Struktur Organisasi', 'icon' => 'org', 'href' => 'struktur-organisasi', 'route' => 'struktur-organisasi'],
        ['label' => 'Mata Anggaran', 'icon' => 'shapes', 'href' => 'keuangan.kategori.index', 'route' => 'keuangan.kategori.*'],
        ['label' => 'Anggaran', 'icon' => 'clipboard', 'href' => 'keuangan.anggaran.index', 'route' => 'keuangan.anggaran.index'],
        ['label' => 'Pemasukan', 'icon' => 'file', 'href' => 'keuangan.pemasukan.index', 'route' => 'keuangan.pemasukan.*'],
        ['label' => 'Pengeluaran', 'icon' => 'file', 'href' => 'keuangan.pengeluaran.index', 'route' => 'keuangan.pengeluaran.*'],
        ['label' => 'Data Vendor', 'icon' => 'building', 'href' => 'keuangan.vendor.index', 'route' => 'keuangan.vendor.index'],
        ['label' => 'Alokasi Dana', 'icon' => 'hand-coins', 'href' => 'keuangan.alokasi-dana.index', 'route' => 'keuangan.alokasi-dana.*'],
        ['label' => 'Laporan Keuangan', 'icon' => 'clipboard', 'href' => 'keuangan.laporan.index', 'route' => 'keuangan.laporan.*'],
        ['label' => 'Permintaan Dana', 'icon' => 'hand-coins', 'href' => 'permintaan-dana.index', 'route' => ['permintaan-dana.*', 'keuangan.permintaan-dana.*']],
        ['label' => 'Dokumen', 'icon' => 'file-check', 'href' => 'dokumen.index', 'route' => 'dokumen.index'],
        ['label' => 'Surat Keputusan', 'icon' => 'mail', 'href' => 'admin.surat-keputusan.index', 'route' => 'admin.surat-keputusan.index'],

    ],

    'bidang' => [
        ['label' => 'Dasbor', 'icon' => 'dashboard', 'href' => 'dasbor.bidang', 'route' => ['dasbor.bidang', 'bidang.halaman']],
        ['label' => 'Kalender Acara', 'icon' => 'calendar', 'href' => 'kalender-acara.index', 'route' => 'kalender-acara.index'],
        ['label' => 'Struktur Organisasi', 'icon' => 'org', 'href' => 'struktur-organisasi', 'route' => 'struktur-organisasi'],
        ['label' => 'Anggota Bidang', 'icon' => 'users', 'href' => 'anggota.bidang-saya', 'route' => 'anggota.bidang-saya'],
        ['label' => 'Cari Keahlian', 'icon' => 'search', 'href' => 'anggota.cari-keahlian', 'route' => 'anggota.cari-keahlian'],
        ['label' => 'Program Kerja', 'icon' => 'clipboard', 'href' => 'program-kerja.bidang-saya', 'route' => ['program-kerja.bidang-saya', 'program-kerja.create', 'program-kerja.edit']],
        ['label' => 'Anggaran', 'icon' => 'landmark', 'href' => 'keuangan.anggaran.index', 'route' => 'keuangan.anggaran.index'],
        ['label' => 'Program Bidang Lain', 'icon' => 'list', 'href' => 'program-kerja.bidang-lain', 'route' => 'program-kerja.bidang-lain'],
        ['label' => 'Kegiatan', 'icon' => 'calendar', 'href' => 'kegiatan.index', 'route' => ['kegiatan.index', 'kegiatan.create', 'program-kerja.kegiatan.create']],
        ['label' => 'Laporan Kegiatan', 'icon' => 'file', 'href' => 'laporan-kegiatan.index', 'route' => ['laporan-kegiatan.index', 'laporan-kegiatan.ubah']],
        ['label' => 'Laporan Realisasi', 'icon' => 'file-check', 'href' => 'laporan-realisasi.index', 'route' => 'laporan-realisasi.index'],
        ['label' => 'Laporan Bidang Lain', 'icon' => 'list', 'href' => 'laporan-kegiatan.bidang-lain', 'route' => 'laporan-kegiatan.bidang-lain'],
        ['label' => 'Dokumen', 'icon' => 'file-check', 'href' => 'dokumen.index', 'route' => 'dokumen.index'],
        ['label' => 'Persuratan', 'icon' => 'mail', 'href' => 'surat.index', 'route' => ['surat.*', 'admin.surat-keputusan.*']],
        ['label' => 'Surat Keputusan', 'icon' => 'mail', 'href' => 'admin.surat-keputusan.index', 'route' => 'admin.surat-keputusan.index'],
        ['label' => 'Permintaan Dana', 'icon' => 'hand-coins', 'href' => 'permintaan-dana.saya', 'route' => 'permintaan-dana.saya'],
        ['label' => 'Dhawa Fest', 'icon' => 'calendar', 'href' => 'dhawa-fest.index', 'route' => 'dhawa-fest.index'],
    ],

    'penasihat' => [
        ['label' => 'Dasbor', 'icon' => 'dashboard', 'href' => 'dasbor.index', 'route' => 'dasbor.index'],
        ['label' => 'Kalender Acara', 'icon' => 'calendar', 'href' => 'kalender-acara.index', 'route' => 'kalender-acara.index'],
        ['label' => 'Struktur Organisasi', 'icon' => 'org', 'href' => 'struktur-organisasi', 'route' => 'struktur-organisasi'],
        ['label' => 'Anggota Bidang', 'icon' => 'users', 'href' => 'penasihat.anggota-bidang.index', 'route' => 'penasihat.anggota-bidang.*'],
        ['label' => 'Cari Keahlian', 'icon' => 'search', 'href' => 'anggota.cari-keahlian', 'route' => 'anggota.cari-keahlian'],
        ['label' => 'Program Kerja', 'icon' => 'clipboard', 'href' => 'penasihat.program-kerja.index', 'route' => 'penasihat.program-kerja.*'],
        ['label' => 'Anggaran', 'icon' => 'landmark', 'href' => 'keuangan.anggaran.index', 'route' => 'keuangan.anggaran.index'],
        ['label' => 'Riwayat Program Kerja', 'icon' => 'clipboard', 'href' => 'program-kerja.riwayat', 'route' => 'program-kerja.riwayat'],
        ['label' => 'Laporan Kegiatan', 'icon' => 'file', 'href' => 'laporan-kegiatan.seluruh-bidang', 'route' => ['laporan-kegiatan.seluruh-bidang', 'laporan-kegiatan.riwayat']],
        ['label' => 'Alokasi Dana', 'icon' => 'hand-coins', 'href' => 'keuangan.alokasi-dana.index', 'route' => 'keuangan.alokasi-dana.index'],
        ['label' => 'Dokumen', 'icon' => 'file-check', 'href' => 'dokumen.index', 'route' => 'dokumen.index'],
        ['label' => 'Persuratan', 'icon' => 'mail', 'href' => 'surat.index', 'route' => ['surat.*', 'admin.surat-keputusan.*']],
        ['label' => 'Surat Keputusan', 'icon' => 'mail', 'href' => 'admin.surat-keputusan.index', 'route' => 'admin.surat-keputusan.index'],

    ],

];
