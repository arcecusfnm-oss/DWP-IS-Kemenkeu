@extends('layouts.bidang')

@section('title', 'Program Kerja')

@section('content')
    @php
        $bolehKelola   = \App\Support\PeranProgramKerja::bolehKelolaProgram(auth()->user());
        $bolehKegiatan = \App\Support\PeranProgramKerja::bolehKelolaKegiatan(auth()->user());
        $adaAksi       = ($bolehKelola or $bolehKegiatan);
        $bolehHapus    = $bolehKelola;
        $idBidangSaya  = (int) auth()->user()?->id_bidang;

        $tahunAktif = (int) ($tahunAnggaran ?? now()->year);
        $totalAnggaranTahun = isset($totalAnggaran)
            ? (float) $totalAnggaran
            : (float) $programKerja->getCollection()
                ->filter(fn ($p) => $p->tanggal_mulai && \Carbon\Carbon::parse($p->tanggal_mulai)->year === $tahunAktif)
                ->sum('anggaran');
    @endphp

    <div class="content bidang-page">

        {{-- HEADER --}}
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div class="program-header-info">
                    <h1>Program Kerja</h1>
                    <span class="program-bidang-badge">
                        {{ $namaBidang ?? 'Bidang' }}
                    </span>
                </div>

                <div class="program-header-aksi">
                    <a href="{{ route('program-kerja.riwayat') }}" class="btn-riwayat-program">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        Riwayat
                    </a>

                    @if ($bolehKelola)
                        <a href="{{ route('program-kerja.create') }}" class="bidang-btn-tambah">
                            <span>+</span> Tambah Program Kerja
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <x-pesan-konfirmasi :galat="false" />

        <x-pesan-konfirmasi :sukses="false" />

        {{-- REKAP ANGGARAN TAHUN BERJALAN --}}
        <div class="bidang-card" style="margin-bottom: 20px; padding: 20px;">
            <h2 style="margin: 0 0 8px;">Total Anggaran {{ $tahunAnggaran ?? now()->year }}</h2>
            <p style="font-size: 1.5rem; font-weight: 700; margin: 0;">
                Rp {{ number_format($totalAnggaran ?? 0, 0, ',', '.') }}
            </p>
        </div>

        {{-- DAFTAR PROGRAM --}}
        <div class="bidang-card program-daftar-card">

            <div class="program-card-heading">
                <div>
                    <h2>Daftar Program Kerja</h2>
                    <p>Daftar program kerja yang dimiliki bidang ini.</p>
                </div>

                <form action="{{ route('program-kerja.bidang-saya') }}" method="GET" class="program-search">
                    <input type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari nama program..."
                        aria-label="Cari nama program">
                    <button type="submit" aria-label="Cari">
                        Cari
                    </button>
                </form>
            </div>

            <div class="bidang-table-wrapper">
                <table class="bidang-table program-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Proker / Kegiatan</th>
                            <th>Bidang</th>
                            <th>Tanggal Mulai</th>
                            <th>Tanggal Selesai</th>
                            <th>Status</th>
                            <th>Anggaran</th>
                            <th>Jumlah Kegiatan</th>
                            @if ($adaAksi)
                                <th class="program-col-aksi">Aksi</th>
                            @endif
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($programKerja as $index =>$program)
                            <tr>
                                <td>{{ $programKerja->firstItem() +$index }}</td>
                                <td>
                                    <strong>{{ $program->nama_program }}</strong>
                                </td>
                                <td>
                                    <span class="program-bidang-badge">
                                        {{ $namaBidang ?? '-' }}
                                    </span>
                                </td>
                                <td>
                                    {{ $program->tanggal_mulai ? \Carbon\Carbon::parse($program->tanggal_mulai)->format('d-m-Y') : '-' }}
                                </td>
                                <td>
                                    {{ $program->tanggal_selesai ? \Carbon\Carbon::parse($program->tanggal_selesai)->format('d-m-Y') : '-' }}
                                </td>
                                <td>
                                    @php
                                        $statusProgram = $program->status ?? 'Diajukan';
                                        $kelasStatus = match ($statusProgram) {
                                            'Disetujui'    => 'status-proker-disetujui',
                                            'Perlu Revisi' => 'status-proker-revisi',
                                            default        => 'status-proker-diajukan',
                                        };
                                    @endphp
                                    <span class="status-proker {{ $kelasStatus }}">{{ $statusProgram }}</span>

                                    @if (filled($program->catatan_revisi))
                                        <div class="catatan-revisi">
                                            <strong>Catatan revisi:</strong>
                                            <span>{{ $program->catatan_revisi }}</span>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    {{ $program->anggaran !== null ? 'Rp ' . number_format($program->anggaran, 0, ',', '.') : '-' }}
                                </td>
                                <td>{{ $program->jumlah_kegiatan ?? 0 }}</td>
                                @if ($adaAksi)
                                    <td class="program-col-aksi">
                                        <div class="program-aksi-group">
                                            @if ($bolehKegiatan)
                                                <a href="{{ route('program-kerja.kegiatan.create', ['id' => $program->id_program_kerja]) }}"
                                                   class="program-btn-edit pk-btn pk-btn-lihat">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h12"/></svg>
                                                    Kegiatan
                                                </a>
                                            @endif
                                            @if ($bolehKelola)
                                                <a href="{{ route('program-kerja.edit', ['id' => $program->id_program_kerja]) }}"
                                                   class="program-btn-edit pk-btn pk-btn-edit">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                                    Edit
                                                </a>
                                            @endif
                                            @if ($bolehHapus && (! isset($program->id_bidang) || (int) $program->id_bidang === $idBidangSaya))
                                                @if (strcasecmp((string) $program->status, 'Disetujui') === 0)
                                                    <button type="button" disabled
                                                            title="Program yang sudah disetujui tidak dapat dihapus"
                                                            class="program-btn-edit pk-btn pk-btn-hapus">
                                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg>
                                                        Hapus
                                                    </button>
                                                @else
                                                    <button type="button" data-hapus-program
                                                            data-url="{{ route('program-kerja.destroy', ['id' => $program->id_program_kerja]) }}"
                                                            data-nama="{{ $program->nama_program }}"
                                                            class="program-btn-edit pk-btn pk-btn-hapus">
                                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg>
                                                        Hapus
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $adaAksi ? 9 : 8 }}" class="bidang-kosong">
                                    @if (request('cari'))
                                        Program kerja tidak ditemukan.
                                    @else
                                        <div>Belum ada program kerja untuk bidang ini.</div>
                                        @if ($bolehKelola)
                                            <a href="{{ route('program-kerja.create') }}" class="bidang-btn-tambah" style="display: inline-flex; margin-top: 12px;">
                                                + Tambah Program Kerja
                                            </a>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    <tfoot>
                        <tr>
                            <td colspan="6"><strong>TOTAL ANGGARAN ({{ $tahunAktif }})</strong></td>
                            <td>
                                <strong>Rp {{ number_format($totalAnggaranTahun, 0, ',', '.') }}</strong>
                            </td>
                            <td colspan="{{ $adaAksi ? 2 : 1 }}"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if ($programKerja->hasPages())
                <div class="program-pagination">
                    <span>
                        Menampilkan {{ $programKerja->firstItem() }}–{{$programKerja->lastItem() }}
                        dari {{ $programKerja->total() }} program
                    </span>

                    {{ $programKerja->links() }}
                </div>
            @endif

        </div>
    </div>

    <x-dialog-hapus
        id="dialogHapusProgram"
        pemicu="data-hapus-program"
        judul="Hapus Program Kerja?"
        awalan="Program kerja"
        akhiran="beserta seluruh kegiatannya akan dihapus dari daftar program kerja bidang Anda." />

        <style>
        .status-proker {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        .status-proker-diajukan  { background: #FFF3D6; color: #8A5A00; }
        .status-proker-disetujui { background: #E3F3E6; color: #1F6B3A; }
        .status-proker-revisi    { background: #FBE4E0; color: #9B2C1F; }
        .catatan-revisi {
            margin-top: 8px;
            max-width: 280px;
            padding: 8px 10px;
            border-left: 3px solid #9B2C1F;
            border-radius: 4px;
            background: #FFF9F4;
            color: #493126;
            font-size: 12.5px;
            line-height: 1.5;
            text-align: left;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .pk-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 14px;
            border: 0;
            border-radius: 8px;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            line-height: 1;
            text-decoration: none;
            cursor: pointer;
        }
        .pk-btn:hover:not(:disabled) { filter: brightness(.9); color: #fff; }
        .pk-btn:disabled { opacity: .5; cursor: not-allowed; }
        .pk-btn-lihat { background: #1F2A5A; }
        .pk-btn-edit  { background: #C8643B; }
        .pk-btn-hapus { background: #8D3812; }
    </style>
@endsection