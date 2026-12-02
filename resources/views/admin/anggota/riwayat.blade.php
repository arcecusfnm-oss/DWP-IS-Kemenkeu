@extends('layouts.admin')

@section('title', 'Riwayat Perpindahan Bidang')

@push('styles')
    <style>
        .riwayat-panel-heading {
            padding: 20px 24px 12px;
        }

        .riwayat-panel-heading h2 {
            color: var(--ink);
            font-family: "Inter", sans-serif;
            font-size: 22px;
            font-weight: 700;
            line-height: 1.4;
        }

        .riwayat-panel-heading p {
            margin-top: 2px;
            color: var(--coklat);
            font-size: 14px;
        }

        .riwayat-perpindahan-page .akun-tabel {
            min-width: 760px;
        }
    </style>
@endpush

@section('content')
    <div class="content akun-page riwayat-perpindahan-page">

        {{-- Header mengikuti halaman Kelola Anggota --}}
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div>
                    <h1>Riwayat Perpindahan Bidang</h1>
                    <p>Hanya baca</p>
                </div>
            </div>
        </div>

        {{-- Keterangan halaman --}}
        <div class="akun-info-box kecil">
            <x-icon name="list" :size="18" />
            Halaman ini menampilkan catatan perpindahan bidang anggota. Data riwayat tidak dapat diubah atau dihapus.
        </div>

        {{-- Panel daftar riwayat mengikuti Kelola Anggota --}}
        <div class="akun-panel">
            <div class="akun-tabel-wrap">
                <table class="akun-tabel">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Anggota</th>
                            <th>Bidang Lama</th>
                            <th>Bidang Baru</th>
                            <th>Tanggal Pindah</th>
                            <th>Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($riwayat as $index => $item)
                            <tr>
                                <td>{{ $riwayat->firstItem() + $index }}</td>
                                <td>{{ $item->nama_anggota }}</td>
                                <td>{{ $item->bidang_lama }}</td>
                                <td>{{ $item->bidang_baru }}</td>
                                <td>{{ \Carbon\Carbon::parse($item->tanggal_pindah)->format('d-m-Y H:i') }}</td>
                                <td>{{ $item->nama_pelaku }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="bidang-kosong">
                                    Belum ada riwayat perpindahan bidang.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="akun-footer">
                <span>
                    Menampilkan
                    <b>{{ $riwayat->firstItem() ?? 0 }}–{{ $riwayat->lastItem() ?? 0 }}</b>
                    dari <b>{{ $riwayat->total() }}</b> riwayat
                </span>

                @if ($riwayat->hasPages())
                    {{ $riwayat->links() }}
                @endif
            </div>
        </div>
    </div>
@endsection
