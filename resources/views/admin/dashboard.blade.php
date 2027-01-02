@extends('layouts.admin')

@section('title', 'Dasbor')

@section('content')
@php
    $namaUser = $namaUser ?? 'Ny. Xxxxx';
    $masaBakti = $masaBakti ?? '2026/2027';

    $stats = [
        [
            'label' => 'Total Anggota',
            'angka' => number_format($totalAnggota ?? 0, 0, ',', '.'),
            'href' => route('admin.anggota.index'),
            'satuan' => 'Orang',
            'icon' => 'users',
            'badge' => 'Aktif Terverifikasi',
            'badgeIcon' => 'check',
            'badgeClass' => 'badge-green'
        ],
        [
            'label' => 'Program Kerja',
            'angka' => number_format($totalProgramKerja ?? 0, 0, ',', '.'),
            'satuan' => 'Program',
            'icon' => 'calendar',
            'badge' => 'Diperiksa Berkala',
            'badgeIcon' => 'trend',
            'badgeClass' => 'badge-blue',
            'href' => route('admin.program-kerja.index'),
        ],
        [
            'label' => 'Surat Masuk',
            'angka' => number_format($totalSuratMasuk ?? 0, 0, ',', '.'),
            'satuan' => 'Surat',
            'icon' => 'mail',
            'badge' => 'Diajukan',
            'badgeIcon' => 'send',
            'badgeClass' => 'badge-yellow',
            'href' => route('surat.index', ['jenis' => 'masuk']),
        ],
        [
            'label' => 'Laporan Kegiatan',
            'angka' => number_format($totalLaporanMenunggu ?? 0, 0, ',', '.'),
            'satuan' => 'Berkas',
            'icon' => 'checklist',
            'badge' => 'Perlu Verifikasi',
            'badgeIcon' => 'checklist',
            'badgeClass' => 'badge-red',
            'href' => route('admin.pemeriksaan-laporan.index'),
        ],
    ];

    $tahunStruktur = $tahunStruktur ?? '2026';

    $ketuaDwp = $ketuaDwp ?? ['jabatan' => 'Ketua DWP', 'nama' => null];
    $ketuaTerisi = !empty($ketuaDwp['nama']);
@endphp

<div class="content admin-dashboard">

    <section class="welcome">
        <h1 class="serif">
            Selamat Datang, {{ $namaUser }}
        </h1>

        <p>Anda masuk sebagai {{ $peranUser ?? 'Admin' }}</p>

        <p class="masa">
            Masa Bakti: {{ $masaBakti }}
        </p>
    </section>

    <section class="stats">
        @foreach ($stats as $s)
            @php $tag = !empty($s['href']) ? 'a' : 'div'; @endphp
            <{{ $tag }} class="stat"
                @if (!empty($s['href'])) href="{{ $s['href'] }}" style="text-decoration:none; color:inherit; display:block;" @endif>

                <div class="stat-label">
                    {{ $s['label'] }}
                </div>

                <div class="stat-row">
                    <div class="stat-num serif">
                        <b>{{ $s['angka'] }}</b>

                        @if (!empty($s['satuan']))
                            <span>{{ $s['satuan'] }}</span>
                        @endif
                    </div>

                    <span class="stat-icon">
                        <x-icon
                            :name="$s['icon']"
                            :size="28"
                        />
                    </span>
                </div>

                <div class="stat-badge">
                    <span class="badge {{ $s['badgeClass'] }}">
                        <span class="ikon">
                            <x-icon
                                :name="$s['badgeIcon']"
                                :size="16"
                            />
                        </span>

                        <span>{{ $s['badge'] }}</span>
                    </span>
                </div>

            </{{ $tag }}>
        @endforeach
    </section>

    <link rel="stylesheet" href="{{ asset('css/struktur-organisasi.css') }}?v={{ filemtime(public_path('css/struktur-organisasi.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/struktur-pohon.css') }}?v={{ filemtime(public_path('css/struktur-pohon.css')) }}">
    <style>
        /* Kartu struktur di dashboard saja (laman struktur tidak ikut berubah) */
        .admin-dashboard .struktur .sp-card {
            zoom: 1.7;
            min-width: 0;
            background: #fdd5c4;
            border-color: #f3b9a0;
        }
    </style>

    <section class="struktur">

        <h2 class="serif">Struktur Organisasi</h2>

        <p class="tahun serif">DWP Kemenkeu {{ $tahunStruktur }}</p>

        <div class="struktur-scroll">
            <div class="sp-row-top">
                <a href="{{ route('struktur-organisasi') }}" class="sp-card" style="text-decoration:none; color:inherit;">

                    <span class="sp-pill-wrap">
                        <span class="sp-pill sp-pill--rose">
                            {{ $ketuaDwp['jabatan'] }}
                            <small>DWP Kemenkeu</small>
                        </span>
                    </span>

                    <span class="sp-person">
                        <span class="sp-avatar sp-avatar--rose">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9zm0 2c-4 0-8 2-8 5v2h16v-2c0-3-4-5-8-5z"/></svg>
                        </span>
                        <strong class="sp-name {{ $ketuaTerisi ? '' : 'is-vacant' }}">
                            {{ $ketuaDwp['nama'] ?? 'Belum ditetapkan' }}
                        </strong>
                    </span>

                    <span class="sp-foot">
                        @if ($ketuaTerisi)
                            <span>Masa Bakti: 2026-2027</span>
                        @endif
                        <span class="sp-lihat">Lihat</span>
                    </span>

                </a>
            </div>
        </div>

    </section>

    @include('dasbor._ringkasan')

</div>
@endsection
