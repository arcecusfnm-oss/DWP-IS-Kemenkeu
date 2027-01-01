<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #24140d;
        }

        h1 {
            font-size: 17px;
            text-align: center;
            margin-bottom: 5px;
        }

        .periode {
            text-align: center;
            color: #666;
            margin-bottom: 20px;
        }

        h2 {
            font-size: 13px;
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        th, td {
            border: 1px solid #ccc;
            padding: 7px;
            text-align: left;
        }

        th {
            background: #fdf0ea;
        }

        .angka {
            text-align: right;
        }

        .ringkasan td:first-child {
            width: 40%;
        }

        .kosong {
            text-align: center;
            color: #666;
            padding: 15px;
        }
    </style>
</head>
<body>
    <h1>Laporan Keuangan Organisasi</h1>
    <div class="periode">
        Semester {{ $semester }} Tahun {{ $tahun }}
        ({{ $tanggal_mulai }} sampai {{ $tanggal_selesai }})
    </div>

    <h2>Ringkasan Keuangan</h2>
    <table class="ringkasan">
        <tr>
            <td>Total Pemasukan</td>
            <td class="angka">Rp {{ number_format($total_pemasukan, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Total Pengeluaran</td>
            <td class="angka">Rp {{ number_format($total_pengeluaran, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Saldo</td>
            <td class="angka">Rp {{ number_format($saldo, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Jumlah Transaksi Diposting</td>
            <td>{{ $ringkasan['jumlah_transaksi_diposting'] }}</td>
        </tr>
    </table>

    <h2>Rincian per Rekening</h2>
    <table>
        <thead>
            <tr>
                <th>Rekening</th>
                <th class="angka">Pemasukan</th>
                <th class="angka">Pengeluaran</th>
                <th class="angka">Saldo</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($per_rekening as $rekening)
                <tr>
                    <td>{{ $rekening['nama_rekening'] }}</td>
                    <td class="angka">Rp {{ number_format($rekening['total_pemasukan'], 0, ',', '.') }}</td>
                    <td class="angka">Rp {{ number_format($rekening['total_pengeluaran'], 0, ',', '.') }}</td>
                    <td class="angka">Rp {{ number_format($rekening['saldo'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="kosong">Belum ada transaksi.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th>Total</th>
                <th class="angka">Rp {{ number_format($total_pemasukan, 0, ',', '.') }}</th>
                <th class="angka">Rp {{ number_format($total_pengeluaran, 0, ',', '.') }}</th>
                <th class="angka">Rp {{ number_format($saldo, 0, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>

    <h2>Dana Dicairkan</h2>
    <table>
        <thead>
            <tr>
                <th>Tanggal Bayar</th>
                <th>Nomor Nota</th>
                <th>Bidang</th>
                <th>Keperluan</th>
                <th class="angka">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dana_dicairkan['data'] as $dana)
                <tr>
                    <td>
                        {{ $dana->tanggal_pencairan
                            ? \Carbon\Carbon::parse($dana->tanggal_pencairan)->format('d/m/Y')
                            : '-' }}
                    </td>
                    <td>{{ $dana->nomor_nota }}</td>
                    <td>{{ $dana->nama_bidang }}</td>
                    <td>{{ $dana->peruntukan }}</td>
                    <td class="angka">
                        Rp {{ number_format($dana->jumlah_dicairkan ?? $dana->nominal, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="kosong">Belum ada dana dicairkan.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4">Total Dana Dicairkan</th>
                <th class="angka">Rp {{ number_format($dana_dicairkan['total'], 0, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>
</body>
</html>
