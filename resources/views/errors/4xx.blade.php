@php
    $kode = isset($exception) ? $exception->getStatusCode() : 400;
    [$judul, $pesan] = match ($kode) {
        401 => ['Silakan masuk', 'Masuk terlebih dahulu untuk membuka halaman ini.'],
        405 => ['Cara akses tidak didukung', 'Alamat ini tidak bisa dibuka langsung.'],
        419 => ['Sesi berakhir', 'Kembali ke halaman sebelumnya, muat ulang, lalu coba lagi.'],
        422 => ['Isian tidak valid', 'Periksa kembali data atau filter yang dikirim.'],
        429 => ['Terlalu banyak permintaan', 'Tunggu sebentar, lalu coba lagi.'],
        default => ['Permintaan tidak dapat diproses', 'Silakan kembali dan coba lagi.'],
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $judul }} - {{ config('app.nama_sistem') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Gelasio:wght@700&family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px;
            background: #F8F3ED; font-family: 'Inter', sans-serif; color: #493126; }
        main { width: 100%; max-width: 520px; overflow: hidden; text-align: center; background: #fff; border-radius: 14px;
            box-shadow: 0 8px 30px rgba(73, 49, 38, .08); }
        .bar { padding: 8px 16px; background: #F4B99A; text-align: left; font-size: 12px; font-weight: 600; }
        .isi { padding: 40px 28px; }
        .kode { margin: 0 0 12px; font-size: 64px; font-weight: 700; }
        h1 { margin: 18px 0 8px; font-family: 'Gelasio', serif; font-size: 28px; color: #2b1a14; }
        .ikon { display: inline-flex; align-items: center; justify-content: center; width: 58px; height: 58px; border-radius: 50%; background: #FDDCCB; color: #8C3B14; }
        p { color: #75645A; font-size: 14px; line-height: 1.8; }
        a { display: inline-block; margin-top: 16px; padding: 12px 24px; border-radius: 8px; background: #9a421c; color: #fff; font-size: 14px; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <div class="isi">
            <span class="ikon" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.01"/></svg></span>
            <h1>{{ $judul }}</h1>
            <p>{{ $pesan }}</p>
            <a href="{{ url('/') }}">Kembali ke Dasbor</a>
        </div>
    </main>
</body>
</html>
