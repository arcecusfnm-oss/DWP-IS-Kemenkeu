@extends('layouts.admin')

@section('title', $judul)

@include('admin.arsip-data._gaya')

@section('content')
@php
    $db = \Illuminate\Support\Facades\DB::class;
    $tgl = fn ($t) => $t ? \Carbon\Carbon::parse($t)->locale('id')->translatedFormat('d F Y') : '-';
    $namaBidang = $db::table('bidang')->where('id_bidang', $data->id_bidang)->value('nama_bidang') ?? '-';
    $program = $jenis === 'program-kerja';
    $isian = $program ? [
        'Bidang' => $namaBidang,
        'Jadwal' => $tgl($data->tanggal_mulai).' – '.$tgl($data->tanggal_selesai),
        'Sasaran Peserta' => $data->sasaran_peserta,
        'Anggaran' => $data->anggaran === null ? '-' : 'Rp'.number_format((float) $data->anggaran, 0, ',', '.'),
        'Tempat' => $data->tempat,
        'Tujuan' => $data->tujuan,
    ] : [
        'Bidang' => $namaBidang,
        'Tanggal Kegiatan' => $tgl($data->tanggal_kegiatan),
        'Status Laporan' => $data->status,
        'Penjelasan Singkat' => $data->penjelasan_singkat,
    ];
    $kegiatan = $program
        ? $db::table('kegiatan')->where('id_program_kerja', $data->getKey())->whereNull('dihapus_pada')->pluck('nama_kegiatan')
        : collect();
@endphp
<div class="content ars">
    <a href="{{ route('admin.arsip-data.index') }}">← Kembali ke Daftar Arsip</a>
    <div class="ars-kartu ars-detail">
        <h2>{{ ($program ? $data->nama_program : $data->judul_kegiatan) ?? $judul }} <span class="ars-pil baca">Diarsipkan</span></h2>
        <div class="ars-isi">
            @foreach ($isian as $label => $nilai)
                <div @class(['lebar' => in_array($label, ['Tempat', 'Tujuan', 'Penjelasan Singkat'])])>
                    <small>{{ $label }}</small>{{ $nilai ?? '-' }}
                </div>
            @endforeach
        </div>
        @if ($kegiatan->isNotEmpty())
            <h3>Kegiatan</h3>
            @foreach ($kegiatan as $nama)
                <div class="ars-keg">✓ {{ $nama }}</div>
            @endforeach
        @endif
        <div class="ars-info">Data arsip hanya dapat dibaca.</div>
    </div>
</div>
@endsection