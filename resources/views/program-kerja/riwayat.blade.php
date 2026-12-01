@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Riwayat Program Kerja')

@section('content')
    @php
        $layoutBidang = \App\Support\PeranProgramKerja::layoutHalaman(auth()->user()) === 'layouts.bidang';
    @endphp

    @unless ($layoutBidang)
        {{-- Layout non-bidang memuat bidang.css untuk gaya program-* --}}
        <link rel="stylesheet" href="{{ asset('css/bidang.css') }}?v={{ filemtime(public_path('css/bidang.css')) }}">
    @endunless

    <div class="content bidang-page">

        {{-- HEADER --}}
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div class="program-header-info">
                    <h1>Riwayat Program Kerja</h1>
                    <span class="program-bidang-badge">Hanya baca</span>
                </div>
            </div>
        </div>

        <div class="akun-info-box kecil">
            <x-icon name="list" :size="18" />
            Halaman ini menampilkan arsip program kerja berdasarkan tahun jadwal pelaksanaan dalam mode baca.
        </div>

        @if ($errors->any())
            <div class="akun-info-box kecil" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- DAFTAR RIWAYAT PROGRAM --}}
        <div class="bidang-card program-daftar-card">

            <div class="program-card-heading">
                <div>
                    <h2>Daftar Riwayat Program Kerja ({{ $tahunDipilih }})</h2>
                    <p>Filter program kerja berdasarkan tahun jadwal pelaksanaan.</p>
                </div>

                <form action="{{ route('program-kerja.riwayat') }}" method="GET" class="program-search">
                    <label for="tahun" class="sr-only">Tahun</label>
                    <select id="tahun" name="tahun" aria-label="Filter tahun program kerja">
                        @foreach ($daftarTahun as $tahun)
                            <option value="{{ $tahun }}" @selected((int) $tahunDipilih === (int) $tahun)>
                                {{ $tahun }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" aria-label="Tampilkan">Tampilkan</button>
                </form>
            </div>

            <div class="bidang-table-wrapper">
                <table class="bidang-table program-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Program</th>
                            <th>Bidang</th>
                            <th>Tanggal Mulai</th>
                            <th>Tanggal Selesai</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($programKerja as $index => $program)
                            <tr>
                                <td>{{ $programKerja->firstItem() + $index }}</td>
                                <td><strong>{{ $program->nama_program }}</strong></td>
                                <td>
                                    <span class="program-bidang-badge">{{ $program->nama_bidang }}</span>
                                </td>
                                <td>
                                    {{ $program->tanggal_mulai ? \Carbon\Carbon::parse($program->tanggal_mulai)->format('d-m-Y') : '-' }}
                                </td>
                                <td>
                                    {{ $program->tanggal_selesai ? \Carbon\Carbon::parse($program->tanggal_selesai)->format('d-m-Y') : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="bidang-kosong">
                                    {{ $pesan ?? 'Data tidak ditemukan' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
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
@endsection