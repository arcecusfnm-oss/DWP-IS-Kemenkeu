@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

{{-- T-152 (B-094): daftar dan unggah bukti satu transaksi. --}}
@section('title', 'Bukti Transaksi')

@php
    $bendahara = auth()->user()->peran?->nama_peran === 'Bendahara';
    $belumDiposting = $transaksi->status_posting === 'belum_diposting';
@endphp

@section('content')
    <link rel="stylesheet" href="{{ asset('css/bidang.css') }}?v={{ filemtime(public_path('css/bidang.css')) }}">

    <div class="content bidang-page bkt-halaman">
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div class="program-header-info">
                    <h1>Bukti Transaksi</h1>
                    <span class="program-bidang-badge">{{ $transaksi->jenis === 'masuk' ? 'Pemasukan' : 'Pengeluaran' }}</span>
                </div>
            </div>
            <dl class="bkt-info">
                <div><dt>Tanggal</dt><dd>{{ \Carbon\Carbon::parse($transaksi->tanggal)->format('d-m-Y') }}</dd></div>
                <div><dt>Nominal</dt><dd>Rp {{ number_format((float) $transaksi->nominal, 0, ',', '.') }}</dd></div>
                <div class="bkt-ket"><dt>Keterangan</dt><dd>{{ $transaksi->keterangan }}</dd></div>
            </dl>
        </div>

        @if (! $belumDiposting)
            <div class="bkt-kunci" role="note">
                <strong>Transaksi sudah diposting</strong>
                <span>Bukti tidak dapat ditambah atau diganti.</span>
            </div>
        @endif

        <x-unggah-lampiran
            :url="route('keuangan.transaksi.bukti.store', $transaksi->id_transaksi_keuangan, false)"
            :daftar="$daftarBukti"
            :bisa-unggah="$bendahara && $belumDiposting"
            id-kolom="id_bukti_transaksi"
            judul="Bukti Transaksi"
            nama-field="bukti"
            kunci-hasil="bukti"
            :maks-foto-mb="5" />

        <p>
            <a class="bkt-kembali" href="{{ route($bendahara ? ($transaksi->jenis === 'masuk' ? 'keuangan.pemasukan.index' : 'keuangan.pengeluaran.index') : 'keuangan.laporan.index') }}">
                {{ $bendahara ? 'Kembali ke daftar' : 'Ke Laporan Keuangan' }}
            </a>
        </p>
    </div>
@endsection

@push('styles')
<style>
    .bkt-halaman { max-width: 860px; margin-left: auto; margin-right: auto; overflow-wrap: anywhere; }
    .bkt-halaman .bidang-header-card { margin-bottom: 16px; }
    .bkt-info { display: grid; grid-template-columns: auto auto 1fr; gap: 16px 40px; margin: 16px 0 0; padding-top: 16px; border-top: 1px solid #DBC0B5; }
    .bkt-info dt { font-size: 13px; color: #8a7268; }
    .bkt-info dd { margin: 4px 0 0; font-weight: 600; color: #3A2A22; }
    .bkt-kunci { display: flex; flex-direction: column; gap: 4px; margin-bottom: 16px; padding: 14px 18px; border-radius: 8px; border-left: 4px solid #8D3812; background: #FFDBCE; color: #8D3812; }
    .bkt-halaman .ul-list-item { border: 1px solid #DBC0B5; border-radius: 8px; padding: 12px; margin-top: 10px; background: #FFF8F5; }
    .bkt-halaman .ul-list-info a { display: inline-block; font-size: 15px; font-weight: 600; color: #C8643B; text-decoration: underline; }
    @if (! ($bendahara && $belumDiposting))
    .bkt-halaman .ul-optional { display: none; }
    @endif
    @media (max-width: 600px) {
        .bkt-info { grid-template-columns: 1fr 1fr; gap: 14px; }
        .bkt-ket { grid-column: 1 / -1; }
    }
    .bkt-kembali {
        display: inline-flex; align-items: center; min-height: 44px; padding: 0 20px;
        border: 1px solid #C8643B; border-radius: 8px; background: #fff;
        color: #C8643B; font-weight: 600; text-decoration: none;
    }
    .bkt-kembali:hover { background: #FFF8F5; }
</style>
@endpush