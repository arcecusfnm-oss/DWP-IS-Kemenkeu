@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Program Kerja Sekretariat')

@section('content')
    @php
        $tahunAktif = (int) ($tahunAnggaran ?? now()->year);
        $bacaSaja   = (bool) ($bacaSaja ?? false);
    @endphp

    @unless (\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()) === 'layouts.bidang')
        <link rel="stylesheet" href="{{ asset('css/bidang.css') }}?v={{ filemtime(public_path('css/bidang.css')) }}">
    @endunless

    <div class="content bidang-page">

        {{-- HEADER --}}
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div class="program-header-info">
                    <h1>Program Kerja</h1>
                    <span class="program-bidang-badge">{{ $namaBidang ?? 'Sekretariat' }}</span>
                    @if ($bacaSaja)
                        <span class="program-bidang-badge">Hanya baca</span>
                    @endif
                </div>

                @unless ($bacaSaja)
                    <a href="{{ route('program-kerja.sekretariat.create') }}" class="bidang-btn-tambah">
                        <span>+</span> Tambah Program Kerja
                    </a>
                @endunless
            </div>
        </div>

        {{-- NOTIFIKASI --}}
        <x-pesan-konfirmasi :galat="false" />

        <x-pesan-konfirmasi :sukses="false" />

        {{-- REKAP ANGGARAN --}}
        <div class="bidang-card" style="margin-bottom: 20px; padding: 20px;">
            <h2 style="margin: 0 0 8px;">Total Anggaran {{ $tahunAktif }}</h2>
            <p style="font-size: 1.5rem; font-weight: 700; margin: 0;">
                Rp {{ number_format($totalAnggaran ?? 0, 0, ',', '.') }}
            </p>
        </div>

        {{-- DAFTAR PROGRAM --}}
        <div class="bidang-card program-daftar-card">
            <div class="program-card-heading">
                <div>
                    <h2>Daftar Program Kerja</h2>
                    <p>Daftar program kerja yang dimiliki bidang Sekretariat.</p>
                </div>

                <form action="{{ route('program-kerja.sekretariat.index') }}" method="GET" class="pk-cari" role="search">
                    <svg class="pk-cari-ikon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="search"
                           name="cari"
                           value="{{ request('cari') }}"
                           placeholder="Cari nama program..."
                           aria-label="Cari nama program">

                    <input type="hidden" name="tahun" value="{{ $tahunAktif }}">

                    <button type="submit" class="pk-sr-only">Cari</button>
                </form>
            </div>

            <div class="bidang-table-wrapper">
                <table class="bidang-table program-table pk-tabel">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Proker / Kegiatan</th>
                            <th>Jadwal</th>
                            <th>Tempat</th>
                            <th>Anggaran</th>
                            <th>Status</th>
                            @unless ($bacaSaja)
                                <th>Aksi</th>
                            @endunless
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($programKerja as $index => $program)
                            <tr>
                                <td>{{ $programKerja->firstItem() + $index }}</td>

                                <td>
                                    <strong>{{ $program->nama_program }}</strong>

                                    @if (filled($program->catatan_revisi))
                                        <div class="catatan-revisi">
                                            <strong>{{ $program->status === 'Ditolak' ? 'Alasan ditolak:' : 'Catatan revisi:' }}</strong>
                                            <span>{{ $program->catatan_revisi }}</span>
                                        </div>
                                    @endif
                                </td>

                                <td>
                                    {{ $program->tanggal_mulai ? \Carbon\Carbon::parse($program->tanggal_mulai)->format('d-m-Y') : '-' }}
                                    s.d.
                                    {{ $program->tanggal_selesai ? \Carbon\Carbon::parse($program->tanggal_selesai)->format('d-m-Y') : '-' }}
                                </td>

                                <td>{{ $program->tempat ?: '-' }}</td>

                                <td>
                                    {{ $program->anggaran !== null ? 'Rp ' . number_format((float) $program->anggaran, 0, ',', '.') : '-' }}
                                </td>

                                <td>
                                    @php
                                        $statusProgram = $program->status ?? 'Diajukan';
                                        $kelasStatus = match ($statusProgram) {
                                            'Disetujui' => 'status-proker-disetujui',
                                            'Perlu Revisi' => 'status-proker-revisi',
                                            'Ditolak' => 'status-proker-ditolak',
                                            default => 'status-proker-diajukan',
                                        };
                                    @endphp

                                    <span class="status-proker {{ $kelasStatus }}">
                                        {{ $statusProgram }}
                                    </span>
                                    <a href="{{ route('program-kerja.persetujuan', $program->id_program_kerja) }}" style="display:block;margin-top:4px;font-size:.75rem;color:#8d3812;white-space:nowrap;">Riwayat persetujuan</a>
                                    @if ($statusProgram === 'Diajukan')
                                        <small style="display:block;margin-top:4px;font-size:.75rem;color:#6b5b52;">{{ \App\Support\PersetujuanProker::keterangan((int) ($program->tahap_disetujui ?? 0)) }}</small>
                                    @endif
                                </td>

                                @unless ($bacaSaja)
                                <td>
                                    <div class="pk-aksi-sekretariat">
                                        @if ($program->status !== 'Ditolak')
                                        <a href="{{ route('program-kerja.sekretariat.edit', $program->id_program_kerja) }}"
                                           class="pk-ikon pk-ikon-ubah" title="Ubah program kerja" aria-label="Ubah">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                                        </a>
                                        @endif

                                        @if (strcasecmp((string) $program->status, 'Disetujui') === 0)
                                            <button type="button" disabled
                                                    title="Program yang sudah disetujui tidak dapat dihapus"
                                                    aria-label="Hapus"
                                                    class="pk-ikon pk-ikon-hapus">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M10 11v6M14 11v6"/></svg>
                                            </button>
                                        @else
                                            <button type="button"
                                                    data-hapus-sekretariat
                                                    data-url="{{ route('program-kerja.sekretariat.destroy', $program->id_program_kerja) }}"
                                                    data-nama="{{ $program->nama_program }}"
                                                    title="Hapus program kerja"
                                                    aria-label="Hapus"
                                                    class="pk-ikon pk-ikon-hapus">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M10 11v6M14 11v6"/></svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                @endunless
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $bacaSaja ? 6 : 7 }}" class="bidang-kosong">
                                    @if (request('cari'))
                                        Program kerja tidak ditemukan.
                                    @else
                                        {{ $pesan ?? 'Belum ada program kerja untuk bidang Sekretariat.' }}
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    <tfoot>
                        <tr>
                            <td colspan="4">
                                <strong>TOTAL ANGGARAN ({{ $tahunAktif }})</strong>
                            </td>
                            <td>
                                <strong>Rp {{ number_format($totalAnggaran ?? 0, 0, ',', '.') }}</strong>
                            </td>
                            <td colspan="{{ $bacaSaja ? 1 : 2 }}"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if ($programKerja->total() > 0)
                <div class="program-pagination pk-info">
                    <span>
                        Menampilkan <strong>{{ $programKerja->firstItem() }}</strong>&ndash;<strong>{{ $programKerja->lastItem() }}</strong>
                        dari <strong>{{ $programKerja->total() }}</strong> program
                    </span>

                    @if ($programKerja->hasPages())
                        {{ $programKerja->links() }}
                    @endif
                </div>
            @endif
        </div>
    </div>

    <x-dialog-hapus
        id="dialogHapusSekretariat"
        pemicu="data-hapus-sekretariat"
        judul="Hapus Program Kerja Sekretariat?"
        awalan="Program kerja"
        akhiran="akan dihapus dari daftar program kerja Sekretariat." />

    <style>
        .status-proker {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-proker-diajukan {
            background: #FFF3D6;
            color: #8A5A00;
        }

        .status-proker-disetujui {
            background: #E3F3E6;
            color: #1F6B3A;
        }

        .status-proker-revisi {
            background: #FBE4E0;
            color: #9B2C1F;
        }

        .status-proker-ditolak { background: #f3d6d2; color: #7a1a12; }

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
            /* Tabel daftar program (selaras dengan tabel admin) */
        .bidang-table-wrapper { overflow-x: auto; }
        .pk-tabel { width: 100%; min-width: 860px; border-collapse: collapse; }
        .pk-tabel thead th { padding: 14px 16px; text-align: left; font-size: 13px; font-weight: 700; color: #1f1612; background: #fdeee6; border: 0; white-space: nowrap; }
        .pk-tabel tbody td { padding: 16px; font-size: 14px; color: #3a2a22; vertical-align: middle; border: 0; border-bottom: 1px solid #f3e6df; }
        .pk-tabel tfoot td { padding: 14px 16px; font-size: 14px; color: #3a2a22; background: #fff; border: 0; }
        .pk-tabel th:last-child, .pk-tabel td:last-child { width: 1%; white-space: nowrap; }
        .pk-info { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 4px 0; font-size: 13px; color: #8a7f78; }
        .pk-info strong { color: #3a2a22; }

        /* Aksi berupa ikon */
        .bidang-table td .pk-aksi-sekretariat { display: flex !important; flex-direction: row !important; flex-wrap: nowrap !important; align-items: center; justify-content: flex-start; gap: 4px; width: auto; }
        .pk-ikon { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; padding: 0; background: transparent; border: 0; border-radius: 8px; cursor: pointer; text-decoration: none; transition: background .15s; }
        .pk-ikon-ubah { color: #63351f; }
        .pk-ikon-ubah:hover { background: #fdeee6; }
        .pk-ikon-hapus { color: #8d1f17; }
        .pk-ikon-hapus:hover { background: #fdeceb; }
        .pk-ikon:focus-visible { outline: 2px solid #8d3812; outline-offset: 2px; }
        .pk-ikon:disabled { color: #b9aea8; cursor: not-allowed; background: transparent; }
            /* Kolom pencarian */
        .pk-cari { position: relative; display: block; width: min(340px, 100%); margin: 0; }
        .pk-cari input[type="search"] { display: block; width: 100%; box-sizing: border-box; height: 44px; padding: 0 14px 0 42px; font: inherit; font-size: 14px; color: #3a2a22; background: #fde3d6; border: 1px solid transparent; border-radius: 10px; -webkit-appearance: none; appearance: none; }
        .pk-cari input[type="search"]::placeholder { color: #9c8378; }
        .pk-cari input[type="search"]:focus { outline: none; border-color: #8d3812; box-shadow: 0 0 0 3px rgba(141, 56, 18, .14); }
        .pk-cari-ikon { position: absolute; top: 50%; left: 14px; transform: translateY(-50%); color: #7a4a38; pointer-events: none; }
        .pk-sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
    </style>
@endsection
