@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))
@section('title', 'Laporan Keuangan')

@php
    $rp = fn ($n) => ((float) $n < 0 ? '-' : '') . 'Rp ' . number_format(abs((float) $n), 0, ',', '.');
@endphp

@push('styles')
<style>
    .lk { padding: 20px 14px; color: #24140d; }
    .lk h1, .lk h2, .lk h3 { margin: 0; }
    .lk-judul, .lk-angka > div, .lk-card { background: #fff; border: 1px solid #ecd5c6; border-radius: 14px; box-shadow: 0 3px 10px rgba(80, 45, 25, .14); }
    .lk-judul { padding: 18px; margin-bottom: 16px; }
    .lk-judul h1 { font-size: 24px; }
    .lk p { margin: 4px 0 0; font-size: 12px; color: #8a5a44; }
    .lk-angka { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin: 0 48px 20px; }
    .lk-angka > div { padding: 14px 16px 16px; font-size: 11px; }
    .lk-angka strong { display: block; margin-top: 8px; font-size: 22px; }
    .lk-card { overflow: hidden; margin-bottom: 20px; }
    .lk-card header { padding: 14px 18px; }
    .lk-card h2 { font-size: 17px; }
    .lk-tabel { overflow-x: auto; }
    .lk table { width: 100%; border-collapse: collapse; font-size: 12px; min-width: 600px; }
    .lk th, .lk td { padding: 12px 18px; text-align: left; border-bottom: 1px solid #f1e4dc; }
    .lk thead th, .lk tfoot td { background: #fdf0ea; font-weight: 700; }
    .lk tfoot td { border-bottom: 0; }
    .lk .kanan { text-align: right; white-space: nowrap; }
    .lk-kosong { min-height: 300px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 24px; margin-bottom: 20px; }
    .lk-ikon { width: 40px; height: 40px; border-radius: 50%; background: #fdeee4; border: 1px solid #ecd5c6; display: flex; align-items: center; justify-content: center; margin-bottom: 16px; }
    .lk-kosong h3 { font-size: 15px; margin-bottom: 4px; }
    @media (max-width: 640px) { .lk-angka { margin-inline: 0; } }
</style>
@endpush

@section('content')
<div class="lk">
    <div class="lk-judul">
        <h1 class="serif">Laporan Keuangan</h1>
        <p>Ringkasan dari transaksi yang sudah diposting.</p>
    </div>

    <div class="lk-angka">
        <div>Total Pemasukan <strong class="serif">{{ $rp($total_pemasukan) }}</strong></div>
        <div>Total Pengeluaran <strong class="serif">{{ $rp($total_pengeluaran) }}</strong></div>
        <div>Saldo <strong class="serif">{{ $rp($saldo) }}</strong></div>
    </div>

    @if ($pesan)
        <div class="lk-card lk-kosong">
            <span class="lk-ikon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#5a2410" stroke-width="2" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h5"/>
                </svg>
            </span>
            <h3 class="serif">{{ $pesan }}</h3>
            <p>Laporan akan terisi setelah ada transaksi yang diposting.</p>
        </div>
    @else
        <section class="lk-card">
            <header><h2 class="serif">Rincian per Rekening</h2></header>
            <div class="lk-tabel">
                <table>
                    <thead>
                        <tr><th>Rekening</th><th class="kanan">Pemasukan</th><th class="kanan">Pengeluaran</th><th class="kanan">Saldo</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($per_rekening as $r)
                            <tr>
                                <td>{{ $r['nama_rekening'] }}</td>
                                <td class="kanan">{{ $rp($r['total_pemasukan']) }}</td>
                                <td class="kanan">{{ $rp($r['total_pengeluaran']) }}</td>
                                <td class="kanan">{{ $rp($r['saldo']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total</td>
                            <td class="kanan">{{ $rp($total_pemasukan) }}</td>
                            <td class="kanan">{{ $rp($total_pengeluaran) }}</td>
                            <td class="kanan">{{ $rp($saldo) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    @endif

    {{-- Dana dicairkan tetap tampil walau belum ada transaksi terposting --}}
    @if (! $pesan || $dana_dicairkan['jumlah_permintaan'] > 0)
        <section class="lk-card">
            <header>
                <h2 class="serif">Dana Dicairkan</h2>
                <p>Tidak dijumlahkan ke Total Pengeluaran.</p>
            </header>
            <div class="lk-tabel">
                <table>
                    <thead>
                        <tr><th>Tanggal Bayar</th><th>Nomor Nota</th><th>Bidang</th><th>Keperluan</th><th>Rekening Asal</th><th class="kanan">Jumlah</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($dana_dicairkan['data'] as $d)
                            <tr>
                                <td>{{ $d->tanggal_pencairan ? \Carbon\Carbon::parse($d->tanggal_pencairan)->locale('id')->translatedFormat('d M Y') : '-' }}</td>
                                <td><strong>{{ $d->nomor_nota }}</strong></td>
                                <td>{{ $d->nama_bidang }}</td>
                                <td>{{ $d->peruntukan }}</td>
                                <td>{{ $d->nama_rekening_asal ?? '-' }}</td>
                                <td class="kanan">{{ $rp($d->jumlah_dicairkan ?? $d->nominal) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6">Belum ada dana dicairkan.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr><td colspan="5">Total Dana Dicairkan</td><td class="kanan">{{ $rp($dana_dicairkan['total']) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection