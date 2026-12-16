@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))
@section('title', 'Permintaan Dana')
@include('keuangan.permintaan-dana._gaya')

@php
    $label = ['diajukan' => 'Menunggu Verifikasi', 'disetujui' => 'Disetujui', 'dicairkan' => 'Dicairkan'];
    $bendahara = auth()->user()?->peran?->nama_peran === 'Bendahara';
@endphp

@push('styles')
<style>
    .pd.pdl { padding: 16px; }
    .pdl .pd-card { border: 0; border-radius: 18px; box-shadow: 0 3px 10px rgba(80, 45, 25, .18); }
    .pdl .pdl-judul { padding: 20px 18px 26px; background: rgba(255, 255, 255, .94); margin-bottom: 24px; }
    .pdl h1 { font-size: 36px; line-height: 1.2; color: #24140d; }
    .pdl .pdl-judul p { margin: 4px 0 0; font-size: 12px; color: #7c6b60; }
    .pdl .pdl-daftar { padding: 24px 0 40px; min-height: 505px; box-sizing: border-box; box-shadow: none; }
    .pdl h3 { margin: 0 18px 16px; font-size: 16px; }
    .pdl .pd-filter { grid-template-columns: 1fr 192px; gap: 12px; margin: 0 18px 10px; }
    .pdl .pdl-cari { position: relative; }
    .pdl .pdl-cari svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); }
    .pdl .pd-filter input, .pdl .pd-filter select { height: 34px; padding: 0 12px; font-size: 12px; border-color: #f0cdb8; }
    .pdl .pd-filter input { padding-left: 34px; background: #fffaf7; }
    .pdl table { font-size: 12px; min-width: 700px; }
    .pdl th { height: 28px; padding: 0 12px; border: 0; color: #3b2f2a; }
    .pdl td { height: 57px; padding: 0 12px; border-bottom: 1px solid #f1e4dc; }
    .pdl th:first-child, .pdl td:first-child { padding-left: 30px; }
    .pdl th:last-child, .pdl td:last-child { padding-right: 30px; }
    .pdl.is-bendahara th:last-child, .pdl.is-bendahara td:last-child { text-align: right; }
    .pdl tbody tr:last-child td { border-bottom: 0; }
    .pdl .pd-badge { padding: 3px 8px; font-size: 10px; border: 1px solid #ddd; white-space: nowrap; }
    .pdl .pd-diajukan { background: #fef3c4; border-color: #f7df86; color: #8a5a00; }
    .pdl .pd-disetujui { background: #c6efbd; border-color: #9edb92; color: #1f5c1a; }
    .pdl .pd-dicairkan { background: #e0f1fc; border-color: #b5ddf5; color: #14608c; }
    .pdl .pd-dikembalikan { background: #fdebd8; border-color: #f7cfa6; color: #9a4a12; }
    .pdl .pd-ditolak { background: #fbdcd3; border-color: #f3b5a5; color: #9b2c17; }
    .pdl td .pd-btn { min-width: 46px; padding: 9px 11px; font-size: 12px; text-align: center; }
    .pdl td .pd-utama { background: #c8643b; border-color: #c8643b; color: #2b1208; }
    .pdl td .pd-hijau { background: #2f5d2b; border-color: #2f5d2b; color: #fff; }
    .pdl-paginasi { padding: 14px 18px 0; }

    /* Kondisi Kosong di Tengah */
    .pdl td.pdl-kosong {
        text-align: center !important;
        padding: 72px 16px;
        border-bottom: 0;
    }
    .pdl-kosong-ikon {
        width: 48px;
        height: 48px;
        border-radius: 9999px;
        background: #fdf0e8;
        color: #c8643b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
    }
    .pdl-kosong-judul {
        font-size: 16px;
        font-weight: 700;
        color: #24140d;
        margin: 0 0 4px;
    }
    .pdl-kosong-sub {
        font-size: 12px;
        color: #7c6b60;
        margin: 0;
    }

    @media (max-width: 640px) {
        .pd.pdl { padding: 10px; }
        .pdl .pdl-judul { padding: 16px 14px 18px; margin-bottom: 14px; }
        .pdl h1 { font-size: 26px; }
        .pdl .pdl-daftar { padding: 18px 0 24px; min-height: auto; }
        .pdl h3 { margin: 0 14px 12px; }
        .pdl .pd-filter { grid-template-columns: 1fr; gap: 8px; margin: 0 14px 12px; }
        .pdl th:first-child, .pdl td:first-child { padding-left: 14px; }
        .pdl th:last-child, .pdl td:last-child { padding-right: 14px; }
    }
</style>
@endpush

@section('content')
<div class="pd pdl {{ $bendahara ? 'is-bendahara' : '' }}">
    <div class="pd-card pdl-judul">
        <h1 class="serif">Permintaan Dana</h1>
        <p>{{ $bendahara ? 'Verifikasi dan kelola pencairan permintaan dana dari seluruh bidang.' : 'Daftar permintaan dana dari seluruh bidang.' }}</p>
    </div>

    <div class="pd-card pdl-daftar">
        <h3 class="serif">Daftar Permintaan Dana</h3>
        <form class="pd-filter" method="GET" action="{{ route('permintaan-dana.index') }}">
            <div class="pdl-cari">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#3b2f2a" stroke-width="3" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15.500 15.500 5.500 5.500"/></svg>
                <input type="search" id="pdCari" placeholder="Cari nama kegiatan atau bidang...">
            </div>
            <select name="status" aria-label="Filter status" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                @foreach ($daftarStatus as $s)
                    <option value="{{ $s }}" @selected($status === $s)>{{ $label[$s] ?? ucfirst($s) }}</option>
                @endforeach
            </select>
        </form>

        <div class="pd-tabel">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal Pengajuan</th>
                        <th>Bidang</th>
                        <th>Nama Kegiatan</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        @if ($bendahara)
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($permintaan as $p)
                        <tr data-cari="{{ strtolower($p->nama_kegiatan . ' ' . $p->nama_bidang) }}">
                            <td>{{ \Carbon\Carbon::parse($p->tanggal)->locale('id')->translatedFormat('d M Y') }}</td>
                            <td>{{ $p->nama_bidang }}</td>
                            <td><strong>{{ $p->nama_kegiatan }}</strong></td>
                            <td>Rp {{ number_format((float) $p->nominal, 0, ',', '.') }}</td>
                            <td><span class="pd-badge pd-{{ $p->status }}">{{ $label[$p->status] ?? ucfirst($p->status) }}</span></td>
                            @if ($bendahara)
                                <td>
                                    <a href="{{ route('keuangan.permintaan-dana.show', $p->id_permintaan_dana) }}"
                                       class="pd-btn {{ ['diajukan' => 'pd-utama', 'disetujui' => 'pd-hijau'][$p->status] ?? '' }}">
                                        {{ ['diajukan' => 'Periksa', 'disetujui' => 'Cairkan'][$p->status] ?? 'Lihat' }}
                                    </a>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $bendahara ? 6 : 5 }}" class="pdl-kosong">
                                <span class="pdl-kosong-ikon" aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="9" y1="13" x2="15" y2="13"></line>
                                        <line x1="9" y1="17" x2="13" y2="17"></line>
                                    </svg>
                                </span>
                                <p class="pdl-kosong-judul serif">
                                    {{ $status ? 'Data tidak ditemukan.' : ($pesan ?? 'Belum ada permintaan dana.') }}
                                </p>
                                <p class="pdl-kosong-sub">
                                    {{ $status ? 'Tidak ada permintaan dana dengan status yang dipilih.' : 'Permintaan dana yang diajukan bidang akan tampil di sini.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse

                    @if ($permintaan->total() > 0)
                        <tr id="pdCariKosong" hidden>
                            <td colspan="{{ $bendahara ? 6 : 5 }}" class="pdl-kosong">
                                <span class="pdl-kosong-ikon" aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="11" cy="11" r="8"></circle>
                                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                    </svg>
                                </span>
                                <p class="pdl-kosong-judul serif">Data tidak ditemukan.</p>
                                <p class="pdl-kosong-sub">Coba gunakan kata kunci kegiatan atau bidang lainnya.</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <div class="pdl-paginasi">
            {{ $permintaan->links('pagination::simple-default') }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('pdCari').addEventListener('input', (e) => {
    const kata = e.target.value.toLowerCase();
    let tampil = 0;
    document.querySelectorAll('tr[data-cari]').forEach((baris) => {
        const cocok = baris.dataset.cari.includes(kata);
        baris.hidden = !cocok;
        if (cocok) tampil++;
    });
    const kosong = document.getElementById('pdCariKosong');
    if (kosong) {
        kosong.hidden = tampil > 0;
    }
});
</script>
@endpush