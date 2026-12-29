<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dasbor') - {{ config('app.nama_sistem') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Gelasio:wght@500;600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}"
        onerror="document.documentElement.classList.add('css-fallback')">
    @include('components.css-fallback')
    <link rel="stylesheet" href="{{ asset('css/bidang.css') }}?v={{ filemtime(public_path('css/bidang.css')) }}" onerror="document.documentElement.classList.add('css-fallback')">

    @stack('styles')
    {{-- T-151: tema warna peach, harus paling akhir --}}
    <link rel="stylesheet" href="{{ asset('css/tema.css') }}?v={{ filemtime(public_path('css/tema.css')) }}"
        onerror="document.documentElement.classList.add('css-fallback')">
</head>

@php
    $pengguna = auth()->user();
    $namaPeran = $pengguna->peran?->nama_peran ?? 'Pengguna Bidang';
    $bolehKegiatan = \App\Support\PeranProgramKerja::bolehKelolaKegiatan($pengguna);

    // Menu Bidang dipusatkan di config/menu.php.
    // Status disabled tetap mengikuti aturan akses per peran.
    $menu = config('menu.bidang');

    $bolehLihatDhawaFest =
        \App\Support\PeranProgramKerja::bolehLihatDhawaFest($pengguna);

    if (! $bolehLihatDhawaFest) {
        $menu = array_values(array_filter(
            $menu,
            fn ($item) => $item['label'] !== 'Dhawa Fest'
        ));
    }

    foreach ($menu as &$item) {
        $item['disabled'] = false;

        switch ($item['label']) {
            case 'Dasbor':
                $item['disabled'] = $namaPeran !== 'Anggota Bidang';
                if ($item['disabled']) {
                    $item['href'] = '#';
                }
                break;

            case 'Cari Keahlian':
            case 'Laporan Kegiatan':
                $item['disabled'] = ! in_array(
                    $namaPeran,
                    ['Pimpinan Bidang', 'Anggota Bidang'],
                    true
                );
                break;

            case 'Kegiatan':
                $item['disabled'] = ! $bolehKegiatan;
                break;

            case 'Laporan Realisasi':
                $item['disabled'] = $namaPeran !== 'Anggota Bidang';
                break;
        }
    }
    unset($item);
@endphp

<body>

    <header class="topbar bidang-topbar">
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

            <a href="{{ route('profil-saya') }}"
                class="profile {{ request()->routeIs('profil-saya') ? 'active' : '' }}"
                aria-label="Profil Saya">
                <span class="avatar">
                    <x-icon name="user" :size="24" />
                </span>

                <div class="profile-text">
                    <strong>{{ $pengguna->nama_lengkap }}</strong>
                    <span>{{ $namaPeran }}</span>
                </div>
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="logout-top">
                    <x-icon name="logout" :size="20" />
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </header>

    <aside id="sidebar" class="sidebar bidang-sidebar">
        <div class="side-brand">
            <span class="side-brand-icon">
                <x-icon name="landmark" :size="20" />
            </span>

            <div>
                <strong class="serif">DWP Kemenkeu</strong>
                <small>Sistem Informasi</small>
            </div>
        </div>

        <nav class="side-nav">
            @foreach ($menu as $item)
                @php
                    $aktif = $item['route'] && request()->routeIs(...(array) $item['route']);
                    $url = $item['disabled'] ? '#' : route($item['href']);
                @endphp

                <a href="{{ $url }}"
                    class="side-link {{ $aktif ? 'active' : '' }} {{ $item['disabled'] ? 'menu-disabled' : '' }}"
                    @if ($item['disabled']) aria-disabled="true" tabindex="-1" @endif>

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