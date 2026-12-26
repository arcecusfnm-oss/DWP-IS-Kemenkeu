<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak - {{ config('app.nama_sistem') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px;
            background: #F8F3ED; font-family: 'Inter', sans-serif; color: #493126; }
        main { width: 100%; max-width: 520px; overflow: hidden; text-align: center; background: #fff; border-radius: 14px;
            box-shadow: 0 8px 30px rgba(73, 49, 38, .08); }
        .bar { padding: 8px 16px; background: #F4B99A; text-align: left; font-size: 12px; font-weight: 600; }
        .isi { padding: 40px 28px; }
        .kode { margin: 0 0 12px; font-size: 64px; font-weight: 700; }
        h1 { margin: 0 0 14px; font-size: 23px; }
        p { color: #75645A; font-size: 14px; line-height: 1.8; }
        a { display: inline-block; margin-top: 16px; padding: 12px 24px; border-radius: 8px; background: #F4B99A;
            color: #493126; font-size: 14px; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <div class="bar">{{ config('app.nama_sistem') }}</div>
        <div class="isi">
            <p class="kode">403</p>
            <h1>Akses Ditolak</h1>
            <p>Maaf, akun Anda tidak memiliki hak untuk membuka halaman ini.</p>
            <a href="{{ url('/') }}">Kembali ke Beranda</a>
        </div>
    </main>
</body>
</html>