@extends('layouts.admin')

@section('title', 'Daftar Arsip Data')

@include('admin.arsip-data._gaya')

@section('content')
@php
    $cari = is_string(request('cari')) ? trim(request('cari')) : '';
    $saring = fn ($data, $kolom) => $cari === '' ? $data
        : $data->filter(fn ($d) => mb_stripos((string) $d->{$kolom}, $cari) !== false);
    $tgl = fn ($t) => $t ? \Carbon\Carbon::parse($t)->locale('id')->translatedFormat('d M Y') : '-';
    $kelompok = [
        ['judul' => 'Arsip Program Kerja', 'jenis' => 'program-kerja', 'nama' => 'Nama Program', 'kolom' => 'nama_program',
            'tanggal' => 'tanggal_mulai', 'data' => $saring($programKerja, 'nama_program')],
        ['judul' => 'Arsip Laporan Kegiatan', 'jenis' => 'laporan-kegiatan', 'nama' => 'Judul Kegiatan', 'kolom' => 'judul_kegiatan',
            'tanggal' => 'tanggal_kegiatan', 'data' => $saring($laporanKegiatan, 'judul_kegiatan')],
    ];
@endphp
<div class="content ars">
    <div class="ars-kartu ars-kepala">
        <div>
            <h1>Daftar Arsip Data</h1>
            <p>Program kerja dan laporan kegiatan yang telah diarsipkan (hanya baca).</p>
        </div>
        <a class="ars-tombol" href="{{ route('admin.arsip-data-lama.index') }}">Kembali ke Pengarsipan</a>
    </div>

    <form class="ars-kartu ars-cari" method="GET" action="{{ route('admin.arsip-data.index') }}">
        <input type="search" name="cari" value="{{ $cari }}" maxlength="100" placeholder="Cari nama program atau judul laporan..." aria-label="Cari arsip">
        <button type="submit" class="ars-tombol">Cari</button>
        @if ($cari !== '')
            <a class="ars-tombol" href="{{ route('admin.arsip-data.index') }}">Atur Ulang</a>
        @endif
    </form>

    @foreach ($kelompok as $g)
        <section class="ars-kartu">
            <div class="ars-judul">
                <h2>{{ $g['judul'] }}</h2>
                <p>Total: {{ $g['data']->count() }} data</p>
            </div>
            <table>
                <thead>
                    <tr><th>{{ $g['nama'] }}</th><th>Tanggal</th><th>Status</th><th>Diarsipkan Pada</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($g['data'] as $item)
                        <tr>
                            <td data-label="{{ $g['nama'] }}">{{ $item->{$g['kolom']} ?? '-' }}</td>
                            <td data-label="Tanggal">{{ $tgl($item->{$g['tanggal']}) }}</td>
                            <td data-label="Status"><span class="ars-pil">{{ $item->status ?? '-' }}</span></td>
                            <td data-label="Diarsipkan">{{ $tgl($item->diarsipkan_pada) }}</td>
                            <td><a href="{{ route('admin.arsip-data.detail', ['jenis' => $g['jenis'], 'id' => $item->getKey()]) }}">Lihat Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="ars-kosong">{{ $cari !== '' ? 'Data tidak ditemukan.' : 'Belum ada data yang diarsipkan.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @endforeach
</div>
@endsection