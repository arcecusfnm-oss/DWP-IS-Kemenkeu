<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 28px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #222;
        }

        h1 {
            font-size: 16px;
            text-align: center;
            margin-bottom: 5px;
        }

        .subjudul {
            text-align: center;
            color: #555;
            margin-bottom: 20px;
        }

        h2 {
            font-size: 12px;
            margin-top: 18px;
            margin-bottom: 8px;
            border-bottom: 1px solid #aaa;
            padding-bottom: 4px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td {
            border: 1px solid #bbb;
            padding: 7px;
            vertical-align: top;
        }

        .label {
            width: 27%;
            font-weight: bold;
            background: #f0f0f0;
        }

        .catatan {
            border: 1px solid #bbb;
            padding: 8px;
            margin-bottom: 8px;
        }

        .catatan-meta {
            color: #555;
            font-size: 9px;
            margin-bottom: 5px;
        }

        .foto-container {
            margin-bottom: 14px;
            page-break-inside: avoid;
        }

        .foto {
            max-width: 100%;
            max-height: 420px;
        }

        .foto-nama {
            font-size: 9px;
            color: #555;
            margin-top: 4px;
        }

        .footer {
            margin-top: 20px;
            font-size: 9px;
            color: #666;
            text-align: right;
        }
    </style>
</head>
<body>
    <h1>Laporan Kegiatan</h1>
    <div class="subjudul">
        Dokumen laporan kegiatan bidang
    </div>

    <table>
        <tr>
            <td class="label">Judul Kegiatan</td>
            <td>{{ $laporan->judul_kegiatan ?: $laporan->nama_kegiatan ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Nama Kegiatan</td>
            <td>{{ $laporan->nama_kegiatan ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Kegiatan</td>
            <td>
                {{ $laporan->tanggal_kegiatan
                    ? \Carbon\Carbon::parse($laporan->tanggal_kegiatan)->format('d/m/Y')
                    : '-' }}
            </td>
        </tr>
        <tr>
            <td class="label">Penjelasan Singkat</td>
            <td>{!! nl2br(e($laporan->penjelasan_singkat ?: '-')) !!}</td>
        </tr>
        <tr>
            <td class="label">Status</td>
            <td>{{ $laporan->status ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Dikirim Pada</td>
            <td>
                {{ $laporan->dikirim_pada
                    ? \Carbon\Carbon::parse($laporan->dikirim_pada)->timezone('Asia/Jakarta')->format('d/m/Y H:i')
                    : '-' }}
            </td>
        </tr>
        <tr>
            <td class="label">Diperiksa Pada</td>
            <td>
                {{ $laporan->diperiksa_pada
                    ? \Carbon\Carbon::parse($laporan->diperiksa_pada)->timezone('Asia/Jakarta')->format('d/m/Y H:i')
                    : '-' }}
            </td>
        </tr>
    </table>

    <h2>Catatan Sekretariat</h2>

    @if ($catatan->isNotEmpty())
        @foreach ($catatan as $item)
            <div class="catatan">
                <div class="catatan-meta">
                    {{ $item->nama_pembuat ?: 'Sekretariat' }}
                    |
                    {{ $item->created_at
                        ? \Carbon\Carbon::parse($item->created_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i')
                        : '-' }}
                </div>
                {!! nl2br(e($item->isi)) !!}
            </div>
        @endforeach
    @elseif ($laporan->catatan_terakhir)
        <div class="catatan">
            {!! nl2br(e($laporan->catatan_terakhir)) !!}
        </div>
    @else
        <p>Belum ada catatan.</p>
    @endif

    <h2>Dokumentasi Foto</h2>

    @if (count($foto) > 0)
        @foreach ($foto as $item)
            <div class="foto-container">
                <img class="foto" src="{{ $item['data_uri'] }}" alt="Dokumentasi kegiatan">
                <div class="foto-nama">{{ $item['nama_file_asli'] }}</div>
            </div>
        @endforeach
    @else
        <p>Belum ada dokumentasi foto.</p>
    @endif

    <div class="footer">
        Dicetak pada: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }}
    </div>
</body>
</html>
