@extends('layouts.bidang')
@section('title', 'Profil Saya')

@section('content')
@php
    $kelompok = [
        'Identitas' => [
            'nama_asli'            => 'Nama Asli',
            'nama_panggilan'       => 'Nama Panggilan',
            'tempat_tanggal_lahir' => 'Tempat, Tanggal Lahir',
            'alamat_lengkap'       => 'Alamat Lengkap',
            'email'                => 'Email',
        ],
        'Keluarga dan Unit Kerja' => [
            'nama_suami'       => 'Nama Suami',
            'unit_kerja_suami' => 'Unit Kerja Suami',
        ],
        'Pendidikan dan Pekerjaan' => [
            'tingkat_pendidikan'      => 'Tingkat Pendidikan Terakhir',
            'bidang_pendidikan'       => 'Bidang Pendidikan',
            'keahlian'                => 'Keahlian',
            'bidang_usaha'            => 'Bidang Usaha',
            'bekerja'                 => 'Bekerja',
            'instansi_tempat_bekerja' => 'Instansi Tempat Bekerja',
        ],
        'Kepengurusan' => [
            'posisi_kepengurusan' => 'Posisi di Kepengurusan',
            'bidang_kepengurusan' => 'Bidang di Kepengurusan',
        ],
    ];
@endphp

<div class="content profil-saya-page">
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div class="ps-header-baris">
                <h1>Profil Saya</h1>
                @if ($anggota && $anggota->bidang_kepengurusan !== '-')
                    <span class="ps-badge">{{ $anggota->bidang_kepengurusan }}</span>
                @endif
            </div>
        </div>
    </div>

    @if (! $anggota)
        <div class="ps-kartu ps-kosong" role="status">
            Data anggota belum tersedia, hubungi Admin
        </div>
    @else
        <div class="ps-kartu ps-grid">
            <aside class="ps-kiri">
                @if ($anggota->foto !== '-')
                    <img class="ps-foto" src="{{ $anggota->foto }}" alt="Foto close up {{ $anggota->nama_asli }}">
                @else
                    <div class="ps-foto ps-foto-kosong" role="img" aria-label="Belum ada foto">
                        <svg viewBox="0 0 100 100" fill="currentColor" aria-hidden="true">
                            <circle cx="50" cy="38" r="15"/>
                            <path d="M14 100C14 72 32 62 50 62C68 62 86 72 86 100Z"/>
                        </svg>
                    </div>
                @endif
                <h2 class="ps-nama">{{ $anggota->nama_asli }}</h2>
                <p class="ps-posisi">{{ $anggota->posisi_kepengurusan }}</p>
            </aside>

            <div class="ps-panel">
                @foreach ($kelompok as $judul => $kolom)
                    <section aria-labelledby="ps-{{ $loop->index }}">
                        <h3 class="ps-judul" id="ps-{{ $loop->index }}">{{ $judul }}</h3>
                        <div class="ps-tabel-wrap">
                            <table class="ps-tabel">
                                <tbody>
                                    @foreach ($kolom as $kunci => $label)
                                        <tr>
                                            <th scope="row">{{ $label }}</th>
                                            <td>{{ $anggota->{$kunci} }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endforeach

                {{-- Slot tombol "Ubah Profil": diisi di T-051 (B-032), jangan dibuat di T-046 --}}
                <div class="ps-aksi"></div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('styles')
<style>
    .profil-saya-page .ps-kartu { margin-top: 12px; background: #fff; border-radius: 16px; padding: 20px 24px; box-shadow: 0 2px 10px rgba(80,50,30,.08); }
    .profil-saya-page .bidang-header-card { margin-bottom: 0 !important; }
    .profil-saya-page { gap: 0 !important; row-gap: 0 !important; }
    .profil-saya-page .ps-kartu { margin-top: 12px; }
    .profil-saya-page .ps-header-baris { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; }
    .ps-badge { display: inline-block; padding: 3px 12px; border-radius: 999px; background: #FDEDE8; color: #8C3B22; font-size: .8rem; font-weight: 600; }
    .ps-kosong { color: #65615c; }
    .ps-grid { display: grid; grid-template-columns: 280px 1fr; gap: 32px; align-items: start; }
    .ps-kiri { display: flex; flex-direction: column; align-items: center; text-align: center; padding-top: 8px; }
    .ps-foto { width: 160px; height: 160px; border-radius: 50%; object-fit: cover; border: 5px solid #2F5D2A; background: #FDEDE8; }
    .ps-foto-kosong { background: #fff; color: #2F5D2A; overflow: hidden; }
    .ps-foto-kosong svg { width: 100%; height: 100%; display: block; }
    .ps-nama { margin: 16px 0 4px; font-size: 1.4rem; color: #2F5D2A; overflow-wrap: anywhere; }
    .ps-posisi { margin: 0; color: #65615c; overflow-wrap: anywhere; }
    .ps-panel { border: 1px solid #f0ded5; border-top: 3px solid #C8643B; border-radius: 10px; overflow: hidden; }
    .ps-panel section + section { border-top: 1px solid #f0ded5; }
    .ps-judul { margin: 0; padding: 10px 20px; background: #FDEDE8; color: #8C3B22; font-size: .8rem; letter-spacing: .04em; text-transform: uppercase; }
    .ps-tabel-wrap { overflow-x: auto; padding: 0 20px; }
    .ps-tabel { width: 100%; min-width: 420px; border-collapse: collapse; }
    .ps-tabel th, .ps-tabel td { padding: 11px 8px; border-bottom: 1px solid #f0ede9; text-align: left; vertical-align: top; font-size: .92rem; overflow-wrap: anywhere; }
    .ps-tabel th { width: 38%; color: #65615c; font-weight: 600; }
    .ps-tabel td { color: #2f2520; white-space: pre-line; }
    .ps-tabel tr:last-child th, .ps-tabel tr:last-child td { border-bottom: none; }
    .ps-aksi { display: flex; justify-content: flex-end; gap: 8px; padding: 0 20px 16px; }
    .ps-aksi:empty { padding: 0; }
    @media (max-width: 768px) {
        .profil-saya-page .ps-kartu { padding: 18px 14px; }
        .ps-grid { grid-template-columns: 1fr; gap: 20px; }
        .ps-kiri { padding-top: 0; }
        .ps-foto { width: 120px; height: 120px; }
        .ps-tabel-wrap { padding: 0 12px; overflow-x: visible; }
        .ps-tabel { min-width: 0; }
        .ps-tabel, .ps-tabel tbody, .ps-tabel tr, .ps-tabel th, .ps-tabel td { display: block; width: 100%; }
        .ps-tabel tr { padding: 10px 0; border-bottom: 1px solid #f0ede9; }
        .ps-tabel tr:last-child { border-bottom: none; }
        .ps-tabel th, .ps-tabel td { padding: 0; border-bottom: none; }
        .ps-tabel th { margin-bottom: 2px; font-size: .8rem; overflow-wrap: normal; }
        .ps-aksi { flex-wrap: wrap; padding: 0 12px 12px; }
    }
</style>
@endpush