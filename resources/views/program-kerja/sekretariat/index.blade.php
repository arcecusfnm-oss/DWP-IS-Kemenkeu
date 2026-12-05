@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Program Kerja Sekretariat')

@section('content')
    @php
        $tahunAktif = (int) ($tahunAnggaran ?? now()->year);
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
                </div>

                <a href="{{ route('program-kerja.sekretariat.create') }}" class="bidang-btn-tambah">
                    <span>+</span> Tambah Program Kerja
                </a>
            </div>
        </div>

        {{-- NOTIFIKASI --}}
        @if (session('sukses'))
            <div class="bidang-alert bidang-alert-sukses" role="status">
                {{ session('sukses') }}
            </div>
        @endif

        @if (session('galat'))
            <div class="bidang-alert" role="alert">
                {{ session('galat') }}
            </div>
        @endif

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

                <form action="{{ route('program-kerja.sekretariat.index') }}"
                      method="GET" class="program-search">
                    <input type="search"
                           name="cari"
                           value="{{ request('cari') }}"
                           placeholder="Cari nama program..."
                           aria-label="Cari nama program">

                    <input type="hidden" name="tahun" value="{{ $tahunAktif }}">

                    <button type="submit" aria-label="Cari">Cari</button>
                </form>
            </div>

            <div class="bidang-table-wrapper">
                <table class="bidang-table program-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Proker / Kegiatan</th>
                            <th>Jadwal</th>
                            <th>Tempat</th>
                            <th>Anggaran</th>
                            <th>Status</th>
                            <th>Aksi</th>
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
                                            <strong>Catatan revisi:</strong>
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
                                            default => 'status-proker-diajukan',
                                        };
                                    @endphp

                                    <span class="status-proker {{ $kelasStatus }}">
                                        {{ $statusProgram }}
                                    </span>
                                </td>

                                <td>
                                    <div class="pk-aksi-sekretariat">
                                        <a href="{{ route('program-kerja.sekretariat.edit', $program->id_program_kerja) }}"
                                           class="pk-btn-ubah">
                                            Ubah
                                        </a>

                                        @if (strcasecmp((string) $program->status, 'Disetujui') === 0)
                                            <button type="button"
                                                    disabled
                                                    title="Program yang sudah disetujui tidak dapat dihapus"
                                                    class="pk-btn-hapus program-btn-disabled">
                                                Hapus
                                            </button>
                                        @else
                                            <button type="button"
                                                    data-hapus-sekretariat
                                                    data-url="{{ route('program-kerja.sekretariat.destroy', $program->id_program_kerja) }}"
                                                    data-nama="{{ $program->nama_program }}"
                                                    class="pk-btn-hapus">
                                                Hapus
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="bidang-kosong">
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
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if ($programKerja->hasPages())
                <div class="program-pagination">
                    <span>
                        Menampilkan {{ $programKerja->firstItem() }}–{{ $programKerja->lastItem() }}
                        dari {{ $programKerja->total() }} program
                    </span>

                    {{ $programKerja->links() }}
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
    </style>
@endsection
