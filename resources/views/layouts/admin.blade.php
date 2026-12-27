<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dasbor') - {{ config('app.nama_sistem') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Gelasio:wght@500;600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}"
        onerror="document.documentElement.classList.add('css-fallback')">
    @include('components.css-fallback')
    @stack('styles')
    {{-- T-151: tema warna peach, harus paling akhir --}}
    <link rel="stylesheet" href="{{ asset('css/tema.css') }}?v={{ filemtime(public_path('css/tema.css')) }}"
        onerror="document.documentElement.classList.add('css-fallback')">
</head>
@php
    $adminNama = $adminNama ?? auth()->user()->nama_lengkap;
    $adminUnit =
        $adminUnit ??
        \Illuminate\Support\Facades\DB::table('peran')
            ->where('id_peran', auth()->user()->id_peran)
            ->value('nama_peran');

    $penasihat = $adminUnit === 'Penasihat';

    if ($penasihat) {
        // Penasihat: view only, cuma dasbor pantau
        $menu = [
            [
                'label' => 'Dasbor',
                'icon' => 'dashboard',
                'href' => 'penasihat.dashboard',
                'route' => 'penasihat.dashboard',
            ],
            [
                'label' => 'Struktur Organisasi',
                'icon' => 'org',
                'href' => 'struktur-organisasi',
                'route' => 'struktur-organisasi',
            ],
            [
                'label' => 'Cari Keahlian',
                'icon' => 'search',
                'href' => 'anggota.cari-keahlian',
                'route' => 'anggota.cari-keahlian',
            ],
            [
                'label' => 'Riwayat Program Kerja',
                'icon' => 'clipboard',
                'href' => 'program-kerja.riwayat',
                'route' => 'program-kerja.riwayat',
            ],
        ];
        // Halaman profil admin dikunci role:Admin, jadi Penasihat tidak diarahkan ke sana
        $profilUrl = '#';
    } else {
        $menu = [
            ['label' => 'Dasbor', 'icon' => 'dashboard', 'href' => 'admin.dashboard', 'route' => 'admin.dashboard'],
            ['label' => 'Kalender Acara', 'icon' => 'calendar', 'href' => 'kalender-acara.index', 'route' => 'kalender-acara.index'],
            ['label' => 'Struktur Organisasi', 'icon' => 'org', 'href' => 'struktur-organisasi', 'route' => 'struktur-organisasi'],
            ['label' => 'Kelola Akun', 'icon' => 'user-cog', 'href' => 'admin.akun.index', 'route' => 'admin.akun.*'],
            [
                'label' => 'Kelola Anggota',
                'icon' => 'users',
                'href' => 'admin.anggota.index',
                'route' => 'admin.anggota.*',
            ],
            ['label' => 'Cari Keahlian', 'icon' => 'search', 'href' => 'anggota.cari-keahlian', 'route' => 'anggota.cari-keahlian'],
            [
                'label' => 'Kelola Bidang',
                'icon' => 'shapes',
                'href' => 'admin.bidang.index',
                'route' => 'admin.bidang.*',
            ],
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
        ];
        $profilUrl = route('admin.profil');
    }
@endphp

<body class="{{ $adminUnit === 'Admin' ? 'tema-admin' : '' }}">

    <header class="topbar">
        <div class="topbar-left">
            <button id="menuBtn" class="menu-btn" type="button" aria-label="Buka menu">
                <x-icon name="menu" :size="24" />
            </button>
            <img class="logo" src="{{ asset('images/logo-dwp.png') }}" alt="Logo DWP">
            <div>
                <div class="brand serif">{{ config('app.nama_sistem') }}</div>
                <div class="brand-sub">Kementerian Keuangan Republik Indonesia</div>
            </div>
        </div>

        <div class="topbar-right">
            <x-lonceng-notifikasi />
            <a href="{{ $profilUrl }}" class="profile">
                <span class="avatar">
                    <x-icon name="user" :size="24" />
                </span>
                <div class="profile-text">
                    <strong>{{ $adminNama }}</strong>
                    <span>{{ $adminUnit }}</span>
                </div>
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="logout-top" aria-label="Keluar">
                    <x-icon name="logout" :size="20" />
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </header>

    <aside id="sidebar" class="sidebar">
        <div class="side-brand">
            <span class="side-brand-icon"><x-icon name="landmark" :size="16" /></span>
            <div>
                <strong class="serif">DWP Kemenkeu</strong>
                <small>Sistem Informasi</small>
            </div>
        </div>

        <nav class="side-nav">
            @foreach ($menu as $item)
                @php
                    $aktif = request()->routeIs($item['route']);
                    $url = $item['href'] && Route::has($item['href']) ? route($item['href']) : '#';
                @endphp
                <a href="{{ $url }}" class="side-link {{ $aktif ? 'active' : '' }}">
                    <x-icon :name="$item['icon']" :size="26" />
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
    </aside>

    <main class="main">
        @yield('content')
    </main>

    @include('components.konfirmasi-keluar')
    <script src="{{ asset('js/admin.js') }}"></script>
    @stack('scripts')
</body>

</html>