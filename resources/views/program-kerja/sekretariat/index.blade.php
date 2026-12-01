@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Program Kerja Sekretariat')

@section('content')
    @php
        $layoutBidang = \App\Support\PeranProgramKerja::layoutHalaman(auth()->user()) === 'layouts.bidang';
    @endphp

    @unless ($layoutBidang)
        <link rel="stylesheet" href="{{ asset('css/bidang.css') }}?v={{ filemtime(public_path('css/bidang.css')) }}">
    @endunless

    <div class="content bidang-page">
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div class="program-header-info">
                    <h1>Program Kerja {{ $namaBidang }}</h1>
                    <span class="program-bidang-badge">
                        Total Anggaran {{ $tahunAnggaran }}: Rp {{ number_format($totalAnggaran, 0, ',', '.') }}
                    </span>
                </div>

                <a href="{{ route('program-kerja.sekretariat.create') }}" class="btn-primary">
                    + Tambah Program Kerja
                </a>
            </div>
        </div>

        @if (session('sukses'))
            <div class="akun-info-box kecil" role="status">{{ session('sukses') }}</div>
        @endif

        <div class="bidang-card program-daftar-card">
            <div class="bidang-table-wrapper">
                <table class="bidang-table program-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Program</th>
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
                                    @if (! empty($program->catatan_revisi))
                                        <div style="font-size: 12px; color: #b91c1c; margin-top: 4px;">
                                            Catatan revisi: {{ $program->catatan_revisi }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    {{ \Carbon\Carbon::parse($program->tanggal_mulai)->format('d-m-Y') }}
                                    s.d.
                                    {{ \Carbon\Carbon::parse($program->tanggal_selesai)->format('d-m-Y') }}
                                </td>
                                <td>{{ $program->tempat }}</td>
                                <td>Rp {{ number_format((float) $program->anggaran, 0, ',', '.') }}</td>
                                <td><span class="program-bidang-badge">{{ $program->status }}</span></td>
                                <td>
                                    <a href="{{ route('program-kerja.sekretariat.edit', $program->id_program_kerja) }}"
                                       class="btn-secondary">
                                        Ubah
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="bidang-kosong">
                                    {{ $pesan ?? 'Belum ada program kerja untuk bidang Sekretariat.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($programKerja->hasPages())
                <div class="program-pagination">
                    {{ $programKerja->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection