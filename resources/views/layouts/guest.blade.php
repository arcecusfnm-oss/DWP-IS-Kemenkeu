<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.nama_sistem') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Libre+Baskerville:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/dwp.css') }}">
    @stack('styles')
    {{-- T-151: tema warna peach, harus paling akhir --}}
    <link rel="stylesheet" href="{{ asset('css/tema.css') }}?v={{ filemtime(public_path('css/tema.css')) }}"
        onerror="document.documentElement.classList.add('css-fallback')">
</head>
<body class="@yield('body-class', 'halaman-tamu')">
    @yield('content')

    @stack('scripts')
</body>
</html>