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
    .pdl th:last-child, .pdl td:last-child { padding-right: 30px; text-align: right; }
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
</style>
@endpush

@section('content')
<div class="pd pdl">
    <div class="pd-card pdl-judul">
        <h1 class="serif">Permintaan Dana</h1>
        <p>Verifikasi dan kelola pencairan permintaan dana dari seluruh bidang.</p>
    </div>

    <div class="pd-card pdl-daftar">
        <h3 class="serif">Daftar Permintaan Dana</h3>
        <form class="pd-filter" method="GET">
            <div class="pdl-cari">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#3b2f2a" stroke-width="3" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15.500 15.500 5.500 5.500"/></svg>
                <input type="search" id="pdCari" placeholder="Cari nama kegiatan atau bidang...">
            </div>
            <select name="status" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                @foreach ($daftarStatus as $s)
                    <option value="{{ $s }}" @selected($status === $s)>{{ $label[$s] ?? ucfirst($s) }}</option>
                @endforeach
            </select>
        </form>

        <div class="pd-tabel">
            <table>
                <thead>
                    <tr><th>Tanggal Pengajuan</th><th>Bidang</th><th>Nama Kegiatan</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($permintaan as $p)
                        <tr data-cari="{{ strtolower($p->nama_kegiatan . ' ' . $p->nama_bidang) }}">
                            <td>{{ \Carbon\Carbon::parse($p->tanggal)->locale('id')->translatedFormat('d M Y') }}</td>
                            <td>{{ $p->nama_bidang }}</td>
                            <td><strong>{{ $p->nama_kegiatan }}</strong></td>
                            <td>Rp {{ number_format((float) $p->nominal, 0, ',', '.') }}</td>
                            <td><span class="pd-badge pd-{{ $p->status }}">{{ $label[$p->status] ?? ucfirst($p->status) }}</span></td>
                            <td>
                                @if ($bendahara)
                                    <a href="{{ route('keuangan.permintaan-dana.show', $p->id_permintaan_dana) }}"
                                       class="pd-btn {{ ['diajukan' => 'pd-utama', 'disetujui' => 'pd-hijau'][$p->status] ?? '' }}">
                                        {{ ['diajukan' => 'Periksa', 'disetujui' => 'Cairkan'][$p->status] ?? 'Lihat' }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Belum ada permintaan dana.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $permintaan->links('pagination::simple-default') }}
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('pdCari').addEventListener('input', (e) => {
    const kata = e.target.value.toLowerCase();
    document.querySelectorAll('tr[data-cari]').forEach((baris) => {
        baris.hidden = !baris.dataset.cari.includes(kata);
    });
});
</script>
@endpush