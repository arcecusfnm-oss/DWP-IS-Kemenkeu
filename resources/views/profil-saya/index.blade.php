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

    @if (session('sukses'))
        <div class="ps-alert ps-alert-ok" role="status">{{ session('sukses') }}</div>
    @endif
    @if (session('galat'))
        <div class="ps-alert ps-alert-err" role="alert">{{ session('galat') }}</div>
    @endif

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
                <div class="ps-aksi">
                    <a href="{{ route('profil-saya.ubah') }}" class="ps-btn ps-btn-utama" id="psUbah"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>Ubah Profil</a>
                </div>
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

    .ps-alert { margin-top: 12px; padding: 12px 16px; border-radius: 10px; font-size: .92rem; }
    .ps-alert-ok { background: #E8F3E6; color: #2F5D2A; border: 1px solid #c9e0c4; }
    .ps-alert-err { background: #FDEDE8; color: #8C3B22; border: 1px solid #f3c9bb; }
    .ps-alert-form { margin: 16px 20px 0; }
    #psBaca[hidden], .ps-form[hidden] { display: none; }
    .ps-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 40px; padding: 9px 20px; border-radius: 8px; border: 1px solid transparent; font: 600 .9rem "Inter", sans-serif; cursor: pointer; }
    .ps-btn-utama { background: #2F5D2A; color: #fff; }
    .ps-btn-utama:disabled { opacity: .5; cursor: not-allowed; }
    .ps-btn-batal { background: #fff; color: #5b4a42; border-color: #d9c9c0; }
    .ps-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px 20px; padding: 20px; }
    .ps-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
    .ps-lebar, .ps-kunci-judul { grid-column: 1 / -1; }
    .ps-field label { font-size: .85rem; font-weight: 600; color: #65615c; }
    .ps-input { width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #e9d8d0; border-radius: 8px; background: #fff; color: #2f2520; font: inherit; }
    .ps-input:focus { outline: none; border-color: #C8643B; box-shadow: 0 0 0 3px rgba(200, 100, 59, .16); }
    .ps-input:disabled { background: #f6f1ed; color: #65615c; cursor: not-allowed; }
    .ps-invalid { border-color: #d4351c; background: #fff5f2; }
    .ps-error { color: #b42318; font-size: .8rem; font-weight: 600; }
    .ps-bantu { color: #8a7f78; font-size: .78rem; }
    .ps-kunci-judul { margin-top: 8px; padding-top: 16px; border-top: 1px solid #f0ded5; color: #8C3B22; font-size: .82rem; font-weight: 600; }
    .ps-form-aksi { display: flex; justify-content: flex-end; gap: 8px; padding: 0 20px 20px; }
    @media (max-width: 768px) {
        .ps-form-grid { grid-template-columns: minmax(0, 1fr); padding: 14px; }
        .ps-form-aksi { padding: 0 14px 16px; }
        .ps-form-aksi .ps-btn { flex: 1; }
        .ps-alert-form { margin: 14px 14px 0; }
    }
    /* T-051 tema admin: warna dan font mengikuti halaman admin */
    .ps-foto { border-color: var(--coklat-tua, #5c2a12); }
    .ps-foto-kosong { color: var(--coklat-tua, #5c2a12); border-color: var(--coklat-tua, #5c2a12); }
    .ps-nama { font-family: "Inter", sans-serif; font-size: 20px; font-weight: 600; color: var(--ink, #3b2a25); }
    .ps-posisi { color: #78665d; font-size: 14px; }

    .ps-panel { position: relative; background: #fff; border: 1px solid #f1e3dc; border-radius: 14px; overflow: hidden; }
    .ps-panel::before { content: ""; display: block; height: 4px; background: linear-gradient(90deg, #f3d5c6, #c2653d, #f3d5c6); }
    .ps-panel section + section { border-top: 1px solid #f1e3dc; }
    .ps-judul { padding: 14px 24px; background: #fbf5f0; border-bottom: 1px solid #f1e3dc; color: var(--ink, #3b2a25); font-family: "Inter", sans-serif; font-size: 17px; font-weight: 600; letter-spacing: 0; text-transform: none; }
    .ps-tabel-wrap { padding: 0 24px; }
    .ps-tabel th { color: var(--ink, #3b2a25); font-size: 14px; font-weight: 600; }
    .ps-tabel td { color: var(--ink, #2f2520); font-size: 14px; }
    .ps-tabel th, .ps-tabel td { border-bottom-color: #f3e8e1; }

    .ps-btn { gap: 8px; font-family: "Inter", sans-serif; }
    .ps-btn-utama { background: #eaa380; border-color: #eaa380; color: #3b2a25; }
    .ps-btn-utama:hover:not(:disabled) { background: #e39570; border-color: #e39570; }
    .ps-btn-batal { background: #fff; border-color: #eadbd3; color: var(--coklat-tua, #5c2a12); }
    .ps-field label { color: var(--coklat-tua, #5c2a12); font-size: 14px; }
    .ps-input { border-color: #e9d8d0; color: var(--ink, #2f2520); }
    .ps-input:disabled { background: #faf4ef; color: #78665d; }
    .ps-kunci-judul { border-top-color: #f1e3dc; color: #78665d; }
    @media (max-width: 768px) {
        .ps-judul { padding: 12px 16px; }
        .ps-tabel-wrap { padding: 0 12px; }
    }
    a.ps-btn { text-decoration: none; }
</style>
@endpush
