@extends('layouts.admin')

@section('title', 'Daftar Arsip Data')

@section('content')
<div class="content akun-page">
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>Daftar Arsip Data</h1>
                <p>Daftar program kerja dan laporan kegiatan yang telah diarsipkan.</p>
            </div>
            <a class="skb-pindah" href="{{ route('admin.arsip-data-lama.index') }}">
                Kembali ke Pengarsipan
            </a>
        </div>
    </div>

    <section class="bidang-header-card" style="margin-top: 20px;">
        <h2>Arsip Program Kerja</h2>
        <p>Total: {{ $programKerja->count() }} data</p>

        <div style="overflow-x:auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Program</th>
                        <th>Tanggal Mulai</th>
                        <th>Tanggal Selesai</th>
                        <th>Status</th>
                        <th>Diarsipkan Pada</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($programKerja as $item)
                    <tr>
                        <td>{{ $item->nama_program ?? '-' }}</td>
                        <td>{{ $item->tanggal_mulai ?? '-' }}</td>
                        <td>{{ $item->tanggal_selesai ?? '-' }}</td>
                        <td>{{ $item->status ?? '-' }}</td>
                        <td>{{ $item->diarsipkan_pada?->format('d-m-Y H:i') ?? '-' }}</td>
                        <td>
                            <a href="{{ route('admin.arsip-data.detail', ['jenis' => 'program-kerja', 'id' => $item->getKey()]) }}">
                                Lihat Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada program kerja yang diarsipkan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="bidang-header-card" style="margin-top: 20px;">
        <h2>Arsip Laporan Kegiatan</h2>
        <p>Total: {{ $laporanKegiatan->count() }} data</p>

        <div style="overflow-x:auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Judul Kegiatan</th>
                        <th>Tanggal Kegiatan</th>
                        <th>Status</th>
                        <th>Diarsipkan Pada</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($laporanKegiatan as $item)
                    <tr>
                        <td>{{ $item->judul_kegiatan ?? '-' }}</td>
                        <td>{{ $item->tanggal_kegiatan ?? '-' }}</td>
                        <td>{{ $item->status ?? '-' }}</td>
                        <td>{{ $item->diarsipkan_pada?->format('d-m-Y H:i') ?? '-' }}</td>
                        <td>
                            <a href="{{ route('admin.arsip-data.detail', ['jenis' => 'laporan-kegiatan', 'id' => $item->getKey()]) }}">
                                Lihat Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada laporan kegiatan yang diarsipkan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
