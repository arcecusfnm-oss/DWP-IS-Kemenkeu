@extends('layouts.bidang')

@section('title', 'Beranda')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<style>
    .db { color:#2B1A12; }
    .content.db { background:#fff; margin:24px; width:auto; border-radius:20px; padding:16px; box-sizing:border-box; }
    .db-judulblok { padding:14px 16px; border-radius:12px; background:#FEF0E9; }
    @media (max-width:480px) { .content.db { margin:12px; padding:12px; } }
    .db svg { width:16px; height:16px; flex:0 0 auto; fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
    .db h1, .db h2, .db-nilai { font-family:'Playfair Display', Georgia, serif; margin:0; }
    .db h1 { font-size:28px; }
    .db h2 { font-size:17px; }
    .db-baris { display:flex; flex-wrap:wrap; align-items:center; gap:12px; }
    .db-antara { justify-content:space-between; }
    .db-badge { padding:4px 12px; border-radius:999px; background:#FBE5DA; color:#B4532F; font-size:12px; }
    .db-sapaan, .db-sub { margin:4px 0 0; font-size:13px; color:#7A6A62; }
    .db-tombol { display:inline-flex; align-items:center; gap:8px; padding:9px 14px; border:1px solid #E8D5C9; border-radius:8px; background:#fff; color:#2B1A12; font:inherit; font-size:13px; text-decoration:none; }
    .db-tombol[aria-disabled="true"] { opacity:.6; cursor:not-allowed; }
    .db-tombol select { border:0; background:transparent; font:inherit; color:inherit; }

    .db-kartu-grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:16px; margin:18px 0; }
    .db-panel { background:#fff; border:1px solid #F0DCCF; border-radius:10px; }
    .db-kartu { padding:14px 16px; }
    .db-label { font-size:12px; font-weight:600; color:#7A6A62; }
    .db-ikon { display:grid; place-items:center; width:30px; height:30px; border-radius:8px; }
    .db-oranye { background:#FDE6DA; color:#B4532F; }
    .db-hijau { background:#CFF2C4; color:#1F6B2A; }
    .db-biru { background:#E2E3FA; color:#343A7A; }
    .db-abu { background:#EFEDEC; color:#5A4A40; }
    .db-nilai { margin:12px 0 4px; font-size:28px; color:#1F5B24; overflow-wrap:anywhere; }
    .db-nilai-uang { font-size:19px; line-height:36px; }
    .db-ket { margin:0; font-size:12px; color:#7A6A62; }

    .db-layout { display:grid; grid-template-columns:minmax(0, 1fr) 320px; gap:20px; align-items:start; }
    .db-kepala { padding:16px; }
    .db-tambah { background:#C8643B; border-color:#C8643B; color:#fff; font-weight:700; }
    .db-scroll { overflow-x:auto; }
    .db-tabel { width:100%; min-width:720px; border-collapse:collapse; font-size:13px; }
    .db-tabel th, .db-tabel td { padding:12px 10px; text-align:left; vertical-align:middle; border-top:1px solid #F3E4DA; }
    .db-tabel th { background:#FFF7F2; font-size:11px; color:#7A6A62; }
    .db-tabel td:first-child { font-weight:700; max-width:210px; }
    .db-pil { display:inline-block; padding:4px 10px; border-radius:999px; font-size:11px; font-weight:600; white-space:nowrap; }
    .db-link { display:inline-flex; align-items:center; gap:4px; margin-right:12px; font-weight:700; color:#1F2A5A; text-decoration:none; white-space:nowrap; }
    .db-link-ubah { color:#C8643B; }
    .db-kaki { padding:12px 16px; border-top:1px solid #F3E4DA; font-size:12px; color:#7A6A62; }
    .db-hal { min-width:32px; justify-content:center; padding:6px 10px; }
    .db-hal-aktif { background:#C8643B; border-color:#C8643B; color:#fff; }
    .db-info { display:flex; gap:10px; margin-top:14px; padding:12px 16px; background:#FDEDE4; font-size:12px; }

    .db-samping { padding:16px; }
    .db-kegiatan { display:flex; gap:12px; margin-top:12px; padding:10px; border:1px solid #F3E4DA; border-radius:8px; background:#FFFAF7; }
    .db-tgl { align-self:flex-start; min-width:38px; padding:6px; border-radius:8px; text-align:center; font-size:10px; font-weight:700; text-transform:uppercase; background:#FDDCCB; color:#B4532F; }
    .db-tgl strong { display:block; font-size:16px; }
    .db-judul { margin:0 0 6px; font-size:13px; font-weight:700; overflow-wrap:anywhere; }
    .db-meta { display:flex; gap:6px; margin:0; font-size:11.5px; color:#7A6A62; }
    .db-meta svg { width:13px; height:13px; }

    @media (max-width:1200px) { .db-layout { grid-template-columns:minmax(0, 1fr); } .db-kartu-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
    @media (max-width:640px) { .db-tombol, .db-link { min-height:44px; } }
    @media (max-width:480px) { .db-kartu-grid { grid-template-columns:minmax(0, 1fr); } }
</style>
@endpush

@section('content')
@php
    $bolehKelola = \App\Support\PeranProgramKerja::bolehKelolaProgram(auth()->user());
    $bulan = fn ($tgl) => \Carbon\Carbon::parse($tgl)->locale('id')->translatedFormat('M');
    $ikon = [
        'folder'   => '<path d="M3 6h6l2 2h10v11H3z"/>',
        'putar'    => '<path d="M20 8a8 8 0 0 0-14-2L4 8m0-5v5h5M4 16a8 8 0 0 0 14 2l2-2m0 5v-5h-5"/>',
        'kalender' => '<path d="M4 5h16v16H4zM4 10h16M8 3v4m8-4v4"/>',
        'dompet'   => '<path d="M3 6h18v13H3zM15 11h6v4h-6z"/>',
        'lokasi'   => '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11zM12 8v4"/>',
        'pensil'   => '<path d="M4 20l4-1L19 8l-3-3L5 16z"/>',
    ];
    $svg = fn ($n) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" aria-hidden="true">' . $ikon[$n] . '</svg>');
    $kartu = [
        ['Total Program Kerja', $totalProgram, "Rencana Kerja $tahun", 'folder', 'db-oranye'],
        ['Program Berjalan', $totalBerjalan, "$persenBerjalan% dari total program", 'putar', 'db-hijau'],
        ['Total Kegiatan', $totalKegiatan, "Terjadwal pada program $tahun", 'kalender', 'db-biru'],
        ['Total Anggaran', 'Rp ' . number_format($totalAnggaran, 0, ',', '.'), "Tahun Anggaran $tahun", 'dompet', 'db-oranye'],
    ];
@endphp

<div class="content bidang-page db">
    <div class="db-baris db-antara db-judulblok">
        <div>
            <div class="db-baris">
                <h1>Beranda</h1>
                <span class="db-badge">Bidang {{ $namaBidang }}</span>
            </div>
            <p class="db-sapaan">Selamat datang, <strong>{{ $namaPengguna }}</strong>. Berikut ringkasan kinerja dan kegiatan terbaru hari ini.</p>
        </div>
        <div class="db-baris">
            @if (auth()->user()->id_bidang)
                <a class="db-tombol" href="{{ route('bidang.halaman', auth()->user()->id_bidang) }}">Lihat Halaman Bidang ›</a>
            @endif
            <form method="GET" action="{{ route('dasbor.bidang') }}">
                <label class="db-tombol">
                    {{ $svg('kalender') }}
                    <select name="tahun" aria-label="Pilih tahun" onchange="this.form.submit()">
                        @foreach ($tahunTersedia as $t)
                            <option value="{{ $t }}" @selected($t === $tahun)>Tahun {{ $t }}</option>
                        @endforeach
                    </select>
                </label>
            </form>
        </div>
    </div>

    <x-pesan-konfirmasi />

    <div class="db-kartu-grid">
        @foreach ($kartu as [$label, $nilai, $ket, $namaIkon, $warna])
            <div class="db-panel db-kartu">
                <div class="db-baris db-antara">
                    <span class="db-label">{{ $label }}</span>
                    <span class="db-ikon {{ $warna }}">{{ $svg($namaIkon) }}</span>
                </div>
                <p class="db-nilai {{ $namaIkon === 'dompet' ? 'db-nilai-uang' : '' }}">
                    {{ $nilai }}
                    @if ($namaIkon === 'putar' && $totalBerjalan > 0)
                        <span class="db-pil db-hijau">Aktif</span>
                    @endif
                </p>
                <p class="db-ket">{{ $ket }}</p>
            </div>
        @endforeach
    </div>

    <div class="db-layout">
        <div>
            <div class="db-panel">
                <div class="db-baris db-antara db-kepala">
                    <div>
                        <h2>Daftar Program Kerja</h2>
                        <p class="db-sub">Rencana program kerja bidang {{ $namaBidang }} tahun {{ $tahun }}</p>
                    </div>
                    @if ($bolehKelola)
                        <a class="db-tombol db-tambah" href="{{ route('program-kerja.create') }}">+ Tambah Program Kerja</a>
                    @endif
                </div>

                <div class="db-scroll">
                    <table class="db-tabel">
                        <thead>
                            <tr><th>Nama Program</th><th>Periode</th><th>Jumlah Kegiatan</th><th>Anggaran</th><th>Status</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($programKerja as $p)
                                @php
                                    [$status, $warna] = $p->tanggal_mulai > $hariIni ? ['Akan Datang', 'db-biru']
                                        : ($p->tanggal_selesai < $hariIni ? ['Selesai', 'db-abu'] : ['Berjalan', 'db-hijau']);
                                @endphp
                                <tr>
                                    <td>{{ $p->nama_program }}</td>
                                    <td>{{ $bulan($p->tanggal_mulai) }} - {{ $bulan($p->tanggal_selesai) }} {{ \Carbon\Carbon::parse($p->tanggal_selesai)->year }}</td>
                                    <td><span class="db-pil db-oranye">{{ $p->jumlah_kegiatan }} Kegiatan</span></td>
                                    <td>{{ $p->anggaran !== null ? 'Rp ' . number_format($p->anggaran, 0, ',', '.') : '-' }}</td>
                                    <td><span class="db-pil {{ $warna }}">{{ $status }}</span></td>
                                    <td style="white-space:nowrap">
                                        <a class="db-link" href="{{ route('kegiatan.index', ['program' => $p->id_program_kerja]) }}">Lihat ›</a>
                                        @if ($bolehKelola)
                                            <a class="db-link db-link-ubah" href="{{ route('program-kerja.edit', ['id' => $p->id_program_kerja]) }}">{{ $svg('pensil') }} Ubah</a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6">Belum ada program kerja untuk tahun {{ $tahun }}.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($programKerja->total() > 0)
                    <div class="db-baris db-antara db-kaki">
                        <span>Menampilkan {{ $programKerja->firstItem() }}-{{ $programKerja->lastItem() }} dari {{ $programKerja->total() }} program</span>
                        @if ($programKerja->hasPages())
                            <nav class="db-baris" aria-label="Halaman program kerja">
                                @if (! $programKerja->onFirstPage())
                                    <a class="db-tombol db-hal" href="{{ $programKerja->previousPageUrl() }}">‹ Sebelumnya</a>
                                @endif
                                @for ($i = 1; $i <= $programKerja->lastPage(); $i++)
                                    <a class="db-tombol db-hal {{ $i === $programKerja->currentPage() ? 'db-hal-aktif' : '' }}" href="{{ $programKerja->url($i) }}">{{ $i }}</a>
                                @endfor
                                @if ($programKerja->hasMorePages())
                                    <a class="db-tombol db-hal" href="{{ $programKerja->nextPageUrl() }}">Berikutnya ›</a>
                                @endif
                            </nav>
                        @endif
                    </div>
                @endif
            </div>

            @if ($bolehKelola)
                <div class="db-info">Membutuhkan program baru? <strong>Klik Tambah Program Kerja untuk memulai.</strong></div>
            @endif
        </div>

        <aside class="db-panel db-samping">
            <div class="db-baris db-antara">
                <div class="db-baris">{{ $svg('kalender') }}<h2>Kegiatan Mendatang</h2></div>
                <a class="db-link" href="{{ route('kegiatan.index') }}">Lihat Semua ›</a>
            </div>

            @forelse ($kegiatanMendatang as $k)
                <div class="db-kegiatan">
                    <div class="db-tgl">
                        <strong>{{ \Carbon\Carbon::parse($k->tanggal_mulai)->format('d') }}</strong>
                        {{ $bulan($k->tanggal_mulai) }}
                    </div>
                    <div>
                        <p class="db-judul">{{ $k->nama_kegiatan }}</p>
                        <p class="db-meta">{{ $svg('lokasi') }} {{ $k->tempat ?: 'Lokasi belum diisi' }}</p>
                        @if ($k->tanggal_selesai !== $k->tanggal_mulai)
                            <p class="db-meta">{{ $svg('kalender') }} Sampai {{ \Carbon\Carbon::parse($k->tanggal_selesai)->format('d-m-Y') }}</p>
                        @endif
                    </div>
                </div>
            @empty
                <p class="db-sub">Belum ada kegiatan mendatang.</p>
            @endforelse
        </aside>
    </div>

    {{-- Acara mendatang bidang sudah ada di samping; di sini kegiatan terbaru dan tautan menu. --}}
    <div style="margin-top:18px">
        @include('dasbor._ringkasan', ['bagian' => ['terbaru', 'tautan']])
    </div>
</div>
@endsection
