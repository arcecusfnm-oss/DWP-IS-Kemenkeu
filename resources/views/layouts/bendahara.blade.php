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
    $adminNama = auth()->user()->nama_lengkap;
    $adminUnit = 'Bendahara';

    // href null = halamannya belum siap, jadi link-nya '#'
    $menu = [
        ['label' => 'Dasbor', 'icon' => 'dashboard', 'href' => null, 'route' => 'bendahara.dashboard'],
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
    ];

    // Ikon sidebar Bendahara, mengikuti Figma (kunci = label menu)
    $ikon = [
        'Mata Anggaran' => '<path fill-rule="evenodd" d="M3 3h8.5L22 13.5 13.5 22 3 11.500zM7.500 5.700a1.800 1.800 0 1 0 0 3.600 1.800 1.800 0 0 0 0-3.600z"/>',
        'Pemasukan' => '<path fill-rule="evenodd" d="M4 4h13v3h3v3.300a6.500 6.500 0 0 0-8.700 9.700H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm0 2v1h11V6zM17.500 11.500a5.500 5.500 0 1 0 0 11 5.500 5.500 0 0 0 0-11zm-1 2.500h2v2h2v2h-2v2h-2v-2h-2v-2h2z"/>',
        'Pengeluaran' => '<path fill-rule="evenodd" d="M4 4h13v3h3v3.300a6.500 6.500 0 0 0-8.700 9.700H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm0 2v1h11V6zM17.500 11.500a5.500 5.500 0 1 0 0 11 5.500 5.500 0 0 0 0-11zm-3 4.500h6v2h-6z"/>',
        'Laporan Keuangan' => '<path fill-rule="evenodd" d="M5 2h10l5 5v15H5zm3 11v6h2v-6zm3.500-3v9h2v-9zm3.500 5v4h2v-4z"/>',
        'Alokasi Dana' => '<path d="M5 3h14a2 2 0 0 1 2 2v2.3c.6.3 1 1 1 1.7v6c0 .7-.4 1.4-1 1.7V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zm0 2v14h14v-2h-6a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h6V5zm8 4v6h7V9zm3 1.500a1.500 1.500 0 1 1 0 3 1.500 1.500 0 0 1 0-3z"/>',
    ];

    $profilUrl = route('profil-saya');
@endphp

<body>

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
            <button class="icon-btn" type="button" aria-label="Notifikasi">
                <x-icon name="bell" :size="24" />
            </button>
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
                    @if (isset($ikon[$item['label']]))
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"
                        style="flex-shrink: 0">{!! $ikon[$item['label']] !!}</svg>
                    @else
                        {{-- Dasbor dan Struktur Organisasi: ikon sama dengan peran lain --}}
                        <x-icon :name="$item['icon']" :size="26" />
                    @endif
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