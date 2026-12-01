@extends('layouts.admin')

@section('title', 'Daftar Pemasukan Organisasi')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/bidang.css') }}?v={{ filemtime(public_path('css/bidang.css')) }}">

    <div class="content bidang-page">
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div class="program-header-info">
                    <h1>Pemasukan Organisasi</h1>
                    @php
                        $desimalTotal = fmod((float) $totalPemasukan, 1.0) !== 0.0 ? 2 : 0;
                    @endphp
                    <span class="program-bidang-badge">
                        Total Pemasukan: Rp {{ number_format((float) $totalPemasukan, $desimalTotal, ',', '.') }}
                    </span>
                </div>

                <a href="{{ route('keuangan.pemasukan.create') }}" class="btn-primary">
                    + Catat Pemasukan
                </a>
            </div>
        </div>

        @if (session('sukses'))
            <div class="akun-info-box kecil" role="status">{{ session('sukses') }}</div>
        @endif

        <div class="bidang-card program-daftar-card">
            <div class="program-card-heading">
                <div>
                    <h2>Daftar Transaksi Pemasukan</h2>
                    <p>Seluruh pemasukan organisasi yang tercatat oleh Bendahara.</p>
                </div>

                <form action="{{ route('keuangan.pemasukan.index') }}" method="GET" class="program-search">
                    <input type="search" name="cari" value="{{ request('cari') }}" maxlength="100"
                        placeholder="Cari keterangan..." aria-label="Cari keterangan pemasukan">
                    <button type="submit" aria-label="Cari">Cari</button>
                </form>
            </div>

            <div class="bidang-table-wrapper">
                <table class="bidang-table program-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tanggal</th>
                            <th>Rekening</th>
                            <th>Keterangan</th>
                            <th>Bidang</th>
                            <th>Kategori</th>
                            <th>Nomor Nota</th>
                            <th>Nominal</th>
                            <th>Jenis</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pemasukan as $index => $item)
                            @php
                                $nominalAngka = (float) $item->nominal;
                                $desimalItem  = fmod($nominalAngka, 1.0) !== 0.0 ? 2 : 0;
                                $labelStatus  = match ($item->status_posting) {
                                    'diposting' => 'Diposting',
                                    'batal'     => 'Batal',
                                    default     => 'Belum diposting',
                                };
                            @endphp
                            <tr>
                                <td>{{ $pemasukan->firstItem() + $index }}</td>
                                <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d-m-Y') }}</td>
                                <td>{{ $item->nama_rekening }}</td>
                                <td>{{ $item->keterangan }}</td>
                                <td>{{ $item->nama_bidang ?? '-' }}</td>
                                <td>{{ $item->nama_kategori ?? '-' }}</td>
                                <td>{{ $item->nomor_nota ?? '-' }}</td>
                                <td><strong>Rp {{ number_format($nominalAngka, $desimalItem, ',', '.') }}</strong></td>
                                <td><span class="program-bidang-badge">Masuk</span></td>
                                <td><span class="program-bidang-badge">{{ $labelStatus }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="bidang-kosong">
                                    {{ $pesan ?? 'Belum ada catatan pemasukan.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($pemasukan->hasPages())
                <div class="program-pagination">
                    <span>
                        Menampilkan {{ $pemasukan->firstItem() }}–{{ $pemasukan->lastItem() }}
                        dari {{ $pemasukan->total() }} transaksi
                    </span>
                    {{ $pemasukan->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection