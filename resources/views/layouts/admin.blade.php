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

    if ($adminUnit === 'Penasihat') {
        $menu = config('menu.admin_penasihat');
        $profilUrl = '#';
    } elseif (in_array($adminUnit, ['Penanggung Jawab', 'Ketua DWP'], true)) {
        $menu = config('menu.penanggung_jawab');
        $profilUrl = '#';
    } elseif ($adminUnit === 'Admin') {
        $menu = config('menu.admin');
        $profilUrl = route('admin.profil');
    } else {
        $menu = [];
        $profilUrl = '#';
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