@extends('layouts.admin')

@section('title', 'Kelola Templat Laporan')

@section('content')
<div class="content akun-page">
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>Kelola Templat Laporan</h1>
                <p>Kelola templat yang digunakan untuk laporan kegiatan seluruh bidang.</p>
            </div>

            <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                <a href="{{ route('admin.kegiatan-belum-dilaporkan.index') }}"
                    style="display:inline-flex; align-items:center; gap:8px; padding:12px 20px; border:1px solid #8C3B14; border-radius:10px; background:#FFF1EC; color:#8C3B14; font-weight:600; text-decoration:none;">
                    Kegiatan Belum Dilaporkan
                </a>

                <a href="{{ route('admin.pemeriksaan-laporan.index') }}"
                    style="display:inline-flex; align-items:center; gap:8px; padding:12px 20px; border:1px solid #8C3B14; border-radius:10px; background:#8C3B14; color:#FFFFFF; font-weight:600; text-decoration:none;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 11l3 3L22 4" />
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                    </svg>
                    Pemeriksaan Laporan
                </a>

                <a href="{{ route('laporan-kegiatan.riwayat') }}" style="display:inline-flex; align-items:center; gap:8px; padding:12px 20px; border:1px solid #8C3B14; border-radius:10px; background:#FFF1EC; color:#8C3B14; font-weight:600; text-decoration:none;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    Riwayat
                </a>

                <a href="{{ route('laporan-kegiatan.rekap-semester') }}" style="display:inline-flex; align-items:center; gap:8px; padding:12px 20px; border:1px solid #166534; border-radius:10px; background:#166534; color:#FFFFFF; font-weight:600; text-decoration:none;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                    Rekap Semester
                </a>

                @if (!$templat)
                    <a href="{{ route('admin.template-laporan.edit') }}" class="bidang-btn-tambah">
                        <span>+</span>
                        Tambah Templat
                    </a>
                @else
                    <a href="{{ route('admin.template-laporan.edit') }}" class="bidang-btn-tambah">
                        <span>+</span>
                        Ubah Templat
                    </a>
                @endif
            </div>
        </div>
    </div>

    <x-pesan-konfirmasi :galat="false" />

    <x-pesan-konfirmasi :sukses="false" />

    <div class="bidang-card">
        <div class="akun-tabel-wrap">
            <table class="akun-tabel">
                <thead>
                    <tr>
                        <th>NO</th>
                        <th>NAMA TEMPLAT</th>
                        <th>LABEL KOLOM</th>
                        <th>TERAKHIR DIPERBARUI</th>
                        <th style="text-align:center;">AKSI</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($templat ? [$templat] : [] as $item)
                        <tr>
                            <td>1</td>
                            <td>
                                <strong>Templat Laporan Global</strong>
                                <div style="font-size:12px;color:#777;margin-top:4px;">
                                    Digunakan oleh seluruh bidang
                                </div>
                            </td>
                            <td>
                                <div style="line-height:1.9;">
                                    <div><strong>Judul:</strong> {{ $item->label_judul_kegiatan }}</div>
                                    <div><strong>Tanggal:</strong> {{ $item->label_tanggal_kegiatan }}</div>
                                    <div><strong>Penjelasan:</strong> {{ $item->label_penjelasan_singkat }}</div>
                                    <div><strong>Dokumentasi:</strong> {{ $item->label_dokumentasi }}</div>
                                </div>
                            </td>
                            <td>
                                {{ $item->updated_at
                                    ? \Illuminate\Support\Carbon::parse($item->updated_at)->format('d-m-Y H:i')
                                    : '-' }}
                            </td>
                            <td>
                                <div class="akun-aksi" style="display:flex;justify-content:center;">
                                    <div class="akun-aksi-slot">
                                        <a href="{{ route('admin.template-laporan.edit') }}"
                                            title="Ubah Templat"
                                            aria-label="Ubah Templat"
                                            style="color:var(--coklat-tua);">
                                            <svg width="18" height="18" viewBox="0 0 24 24"
                                                fill="none" stroke="currentColor" stroke-width="2"
                                                stroke-linecap="round" stroke-linejoin="round"
                                                aria-hidden="true">
                                                <path d="M12 20h9" />
                                                <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z" />
                                            </svg>
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;padding:35px 12px;color:#777;">
                                Templat laporan belum tersedia. Silakan tambahkan templat terlebih dahulu.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection