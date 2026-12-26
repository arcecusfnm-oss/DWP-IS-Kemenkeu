@extends('layouts.admin')

@section('title', 'Daftar Arsip Data')

@include('admin.arsip-data._gaya')

@section('content')
@php
    $tab = request('tab') === 'laporan' ? 'laporan' : 'program';
    $cari = is_string(request('cari')) ? trim(request('cari')) : '';
    $bidang = \Illuminate\Support\Facades\DB::table('bidang')->pluck('nama_bidang', 'id_bidang');
    $tgl = fn ($t) => $t ? \Carbon\Carbon::parse($t)->locale('id')->translatedFormat('d M Y') : '-';
    $saring = fn ($data, $kolom) => $cari === '' ? $data
        : $data->filter(fn ($d) => mb_stripos((string) $d->{$kolom}, $cari) !== false);
    $panel = [
        'program' => ['jenis' => 'program-kerja', 'label' => 'program kerja', 'nama' => 'Nama Program', 'kolom' => 'nama_program',
            'judulTanggal' => 'Jadwal', 'tanggal' => 'tanggal_mulai', 'data' => $saring($programKerja, 'nama_program')],
        'laporan' => ['jenis' => 'laporan-kegiatan', 'label' => 'laporan kegiatan', 'nama' => 'Judul Laporan', 'kolom' => 'judul_kegiatan',
            'judulTanggal' => 'Tanggal Kegiatan', 'tanggal' => 'tanggal_kegiatan', 'data' => $saring($laporanKegiatan, 'judul_kegiatan')],
    ];
@endphp
<div class="content ars">
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>Daftar Arsip Data</h1>
                <p>Daftar program kerja dan laporan kegiatan yang telah diarsipkan.</p>
            </div>
            <span class="ars-pil baca">Mode baca</span>
        </div>

        <nav class="ars-tab">
            <a href="{{ route('admin.arsip-data-lama.index') }}">Arsipkan Data</a>
            <a href="{{ route('admin.arsip-data.index') }}" class="aktif">Buka Arsip</a>
        </nav>
    </div>

    <div class="ars-kartu">
        <div class="ars-alat">
            <div class="ars-jenis">
                <a href="{{ route('admin.arsip-data.index') }}" @class(['aktif' => $tab === 'program'])>Program Kerja ({{ $programKerja->count() }})</a>
                <a href="{{ route('admin.arsip-data.index', ['tab' => 'laporan']) }}" @class(['aktif' => $tab === 'laporan'])>Laporan Kegiatan ({{ $laporanKegiatan->count() }})</a>
            </div>
            <form class="ars-cari" method="GET" action="{{ route('admin.arsip-data.index') }}">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="search" name="cari" value="{{ $cari }}" maxlength="100" aria-label="Cari arsip"
                    placeholder="{{ $tab === 'program' ? 'Cari nama program kerja' : 'Cari judul laporan' }}">
                <button type="submit" class="ars-tombol">Cari</button>
            </form>
        </div>

        @foreach ($panel as $kunci => $g)
            <section data-panel @if ($kunci !== $tab) hidden @endif>
                <table>
                    <thead>
                        <tr><th>No</th><th>{{ $g['nama'] }}</th><th>Bidang</th><th>{{ $g['judulTanggal'] }}</th><th>Diarsipkan Pada</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($g['data']->values() as $i => $item)
                            <tr data-baris>
                                <td data-label="No">{{ $i + 1 }}</td>
                                <td><strong>{{ $item->{$g['kolom']} ?? '-' }}</strong></td>
                                <td data-label="Bidang">{{ $bidang[$item->id_bidang] ?? '-' }}</td>
                                <td data-label="{{ $g['judulTanggal'] }}">{{ $tgl($item->{$g['tanggal']}) }}</td>
                                <td data-label="Diarsipkan">{{ $tgl($item->diarsipkan_pada) }}</td>
                                <td><span class="ars-pil">Diarsipkan</span></td>
                                <td><a data-lihat href="{{ route('admin.arsip-data.detail', ['jenis' => $g['jenis'], 'id' => $item->getKey()]) }}">Lihat</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7">{{ $cari !== '' ? 'Data tidak ditemukan.' : 'Belum ada data yang diarsipkan.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="ars-kaki">
                    <p data-info data-label-data="{{ $g['label'] }}"></p>
                    <div class="ars-halaman"></div>
                </div>
            </section>
        @endforeach
    </div>

    <dialog class="ars-dialog" id="arsDialog">
        <div id="arsIsi"></div>
        <form method="dialog"><button class="ars-tombol">Tutup</button></form>
    </dialog>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-panel]').forEach((panel) => {
    const baris = [...panel.querySelectorAll('[data-baris]')];
    const info = panel.querySelector('[data-info]');
    const nav = panel.querySelector('.ars-halaman');
    const per = 6;
    const tampil = (hal) => {
        baris.forEach((b, i) => { b.hidden = i < (hal - 1) * per || i >= hal * per; });
        if (!baris.length) return;
        info.textContent = `Menampilkan ${(hal - 1) * per + 1}-${Math.min(hal * per, baris.length)} dari ${baris.length} ${info.dataset.labelData}`;
        nav.replaceChildren(...Array.from({ length: Math.ceil(baris.length / per) }, (_, i) => {
            const t = document.createElement('button');
            t.type = 'button';
            t.textContent = i + 1;
            t.className = i + 1 === hal ? 'aktif' : '';
            t.onclick = () => tampil(i + 1);
            return t;
        }));
    };
    tampil(1);
});

// "Lihat" membuka detail sebagai popup; kalau gagal, buka halaman detailnya.
document.querySelectorAll('[data-lihat]').forEach((link) => link.addEventListener('click', async (e) => {
    e.preventDefault();
    try {
        const r = await fetch(link.href);
        const isi = new DOMParser().parseFromString(await r.text(), 'text/html').querySelector('.ars-detail');
        if (!r.ok || !isi) throw new Error();
        document.getElementById('arsIsi').replaceChildren(isi);
        document.getElementById('arsDialog').showModal();
    } catch {
        location.href = link.href;
    }
}));
</script>
@endpush