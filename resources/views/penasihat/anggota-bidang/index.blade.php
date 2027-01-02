@extends('layouts.penasihat')
@section('title', 'Anggota Bidang')

@section('content')
<div class="content akun-page">
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>Anggota Bidang</h1>
                <p>Ringkasan jumlah anggota aktif pada setiap bidang.</p>
            </div>
        </div>
    </div>

    <section class="pa-statistik" aria-label="Jumlah anggota per bidang">
        <div id="pa-status" role="status" aria-live="polite">Memuat data bidang...</div>
        <div id="pa-daftar" class="pa-grid" hidden></div>
    </section>

    <section class="ar-ringkas" aria-labelledby="ar-judul"
             data-url-anggota="{{ route('api.anggota.ringkas-seluruh-bidang') }}"
             data-url-bidang="{{ route('api.statistik.anggota-per-bidang') }}">
        <div class="ar-kartu">
            <div class="ar-kepala">
                <div>
                    <h2 id="ar-judul">Daftar Anggota Seluruh Bidang</h2>
                    <p>Nama, bidang, dan unit kerja asal anggota aktif.</p>
                </div>

                <label class="ar-filter">
                    <span>Filter Bidang</span>
                    <select id="ar-filter-bidang" data-awal="{{ \App\Support\PeranPemantau::bidangWakil(auth()->user())?->nama_bidang }}" disabled>
                        <option value="">Semua Bidang</option>
                    </select>
                </label>
            </div>

            <div class="ar-tabel-wrap" id="ar-tabel-wrap">
                <table class="ar-tabel">
                    <thead>
                        <tr>
                            <th class="ar-no">No</th>
                            <th>Nama Asli</th>
                            <th>Bidang</th>
                            <th>Unit Kerja Asal</th>
                        </tr>
                    </thead>
                    <tbody id="ar-tbody"></tbody>
                </table>
            </div>

            <div id="ar-status" role="status" aria-live="polite">Memuat data anggota...</div>

            <div class="ar-kaki" id="ar-kaki" hidden>
                <span id="ar-info"></span>
                <nav class="ar-halaman" id="ar-halaman" aria-label="Halaman daftar anggota"></nav>
            </div>
        </div>
    </section>
</div>
@endsection

@push('styles')
<style>
    .pa-statistik { margin-top: 22px; }
    .pa-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 155px), 1fr)); gap: 12px; }
    .pa-card { background: #fff; border: 1px solid #f0e8e2; border-radius: 16px; padding: 16px; box-shadow: 0 4px 14px rgba(80, 50, 30, .05); display: flex; flex-direction: column; justify-content: space-between; gap: 10px; }
    .pa-card h3 { margin: 0; font-size: .85rem; font-weight: 500; color: #7c675b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pa-tengah { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .pa-angka-wrap { display: flex; align-items: baseline; gap: 5px; font-family: Georgia, 'Times New Roman', serif; color: #111; min-width: 0; }
    .pa-count { font-size: 1.75rem; line-height: 1; font-weight: 700; }
    .pa-satuan { font-size: .85rem; font-weight: 700; }
    .pa-ikon { width: 34px; height: 34px; border-radius: 9px; background: #FBE8DA; color: #4a2c1d; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .pa-ikon svg { width: 17px; height: 17px; }
    #pa-status { padding: 20px; border-radius: 12px; background: #f8f6f3; color: #65615c; }
    #pa-status.error { background: #fff0ef; color: #9b2c2c; }
</style>
@endpush

@push('scripts')
<script>
(() => {
    const status = document.getElementById('pa-status');
    const daftar = document.getElementById('pa-daftar');

    fetch(@json(route('api.statistik.anggota-per-bidang')), {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin'
    })
    .then(response => {
        if (!response.ok) throw new Error('Gagal mengambil data');
        return response.json();
    })
    .then(payload => {
        const statistik = Array.isArray(payload.statistik) ? payload.statistik : [];
        daftar.replaceChildren();

        statistik.forEach(item => {
            const card = document.createElement('article');
            card.className = 'pa-card';

            const nama = document.createElement('h3');
            nama.textContent = item.nama_bidang ?? 'Bidang tanpa nama';

            const tengah = document.createElement('div');
            tengah.className = 'pa-tengah';

            const angkaWrap = document.createElement('div');
            angkaWrap.className = 'pa-angka-wrap';

            const jumlah = document.createElement('span');
            jumlah.className = 'pa-count';
            jumlah.textContent = Number(item.jumlah_anggota ?? 0).toLocaleString('id-ID');

            const satuan = document.createElement('span');
            satuan.className = 'pa-satuan';
            satuan.textContent = 'Anggota';

            angkaWrap.append(jumlah, satuan);

            const ikon = document.createElement('div');
            ikon.className = 'pa-ikon';
            ikon.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';

            tengah.append(angkaWrap, ikon);

            card.append(nama, tengah);
            daftar.append(card);
        });

        daftar.hidden = statistik.length === 0;
        status.hidden = statistik.length > 0;
        status.textContent = statistik.length ? '' : 'Belum ada data bidang.';
    })
    .catch(() => {
        status.textContent = 'Data gagal dimuat. Silakan muat ulang halaman.';
        status.classList.add('error');
    });
})();
</script>
@endpush

@push('styles')
<style>
    .ar-ringkas { margin-top: 28px; }
    .ar-kepala { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 14px; padding: 20px 24px; }
    .ar-kepala h2 { margin: 0; font-size: 1.15rem; }
    .ar-kepala p { margin: 4px 0 0; color: #777; font-size: .9rem; }
    .ar-filter { display: flex; flex-direction: column; gap: 6px; color: #6e5a4f; font-size: .85rem; font-weight: 600; }
    .ar-filter select { min-width: 200px; max-width: 100%; padding: 10px 14px; border: 0; border-radius: 10px; background: #F7DEC8; color: #2f2520; font-size: .92rem; font-weight: 500; outline-offset: 2px; cursor: pointer; }

    .ar-kartu { background: #fff; border-radius: 16px; box-shadow: 0 2px 10px rgba(80, 50, 30, .08); overflow: hidden; }
    .ar-tabel-wrap { overflow-x: auto; }
    .ar-tabel { width: 100%; min-width: 520px; border-collapse: collapse; }
    .ar-tabel th { padding: 14px 20px; background: #FDEDE8; color: #3b2a22; font-size: .72rem; font-weight: 700; letter-spacing: .05em; text-align: left; text-transform: uppercase; }
    .ar-tabel td { padding: 16px 20px; border-bottom: 1px solid #f0ede9; color: #4a3a32; font-size: .92rem; text-align: left; }
    .ar-tabel tbody tr:last-child td { border-bottom: none; }
    .ar-tabel .ar-no { width: 60px; text-align: center; }
    .ar-tabel td.ar-no { color: #65615c; }
    .ar-tabel td.ar-nama { font-weight: 700; color: #2f2520; }
    .ar-badge { display: inline-block; padding: 4px 12px; border-radius: 999px; background: #FBE3DC; color: #8C3B22; font-size: .75rem; font-weight: 600; white-space: nowrap; }

    .ar-kaki { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 20px; border-top: 1px solid #f0ede9; }
    .ar-kaki[hidden] { display: none; }
    #ar-info { color: #65615c; font-size: .78rem; }
    .ar-halaman { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
    .ar-halaman button { min-width: 34px; height: 34px; padding: 0 12px; border: 0; border-radius: 8px; background: transparent; color: #4a3a32; font-size: .82rem; cursor: pointer; }
    .ar-halaman button:hover:not(:disabled):not(.aktif) { background: #FDEDE8; }
    .ar-halaman button.aktif { background: #A0432A; color: #fff; font-weight: 700; }
    .ar-halaman button:disabled { color: #b5aca5; cursor: default; }
    .ar-halaman .ar-nav { background: #FDEDE8; }

    #ar-status { padding: 24px 20px; color: #65615c; }
    #ar-status.error { background: #fff0ef; color: #9b2c2c; }
</style>
@endpush

@push('scripts')
<script>
(() => {
    const seksi = document.querySelector('.ar-ringkas');
    const filter = document.getElementById('ar-filter-bidang');
    const status = document.getElementById('ar-status');
    const wrap = document.getElementById('ar-tabel-wrap');
    const tbody = document.getElementById('ar-tbody');
    const kaki = document.getElementById('ar-kaki');
    const info = document.getElementById('ar-info');
    const nav = document.getElementById('ar-halaman');
    if (!seksi || !filter) return;

    const PER_HALAMAN = 5;
    let semua = [];
    let halaman = 1;

    const ambil = url => fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(r => { if (!r.ok) throw new Error('gagal'); return r.json(); });

    function tombol(teks, aktif, mati, klik, kelas) {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = teks;
        if (kelas) b.className = kelas;
        if (aktif) { b.classList.add('aktif'); b.setAttribute('aria-current', 'page'); }
        b.disabled = !!mati;
        if (klik) b.addEventListener('click', klik);
        return b;
    }

    function gambar() {
        const pilihan = filter.value;
        const baris = pilihan ? semua.filter(a => a.nama_bidang === pilihan) : semua;
        const total = baris.length;
        const jumlahHalaman = Math.max(1, Math.ceil(total / PER_HALAMAN));
        if (halaman > jumlahHalaman) halaman = jumlahHalaman;

        const mulai = (halaman - 1) * PER_HALAMAN;
        const tampil = baris.slice(mulai, mulai + PER_HALAMAN);

        tbody.replaceChildren();
        tampil.forEach((a, i) => {
            const tr = document.createElement('tr');

            const tdNo = document.createElement('td');
            tdNo.className = 'ar-no';
            tdNo.textContent = mulai + i + 1;

            const tdNama = document.createElement('td');
            tdNama.className = 'ar-nama';
            tdNama.textContent = a.nama_lengkap ?? '-';

            const tdBidang = document.createElement('td');
            const badge = document.createElement('span');
            badge.className = 'ar-badge';
            badge.textContent = a.nama_bidang ?? '-';
            tdBidang.append(badge);

            const tdUnit = document.createElement('td');
            tdUnit.textContent = a.nama_unit_kerja ?? '-';

            tr.append(tdNo, tdNama, tdBidang, tdUnit);
            tbody.append(tr);
        });

        const ada = total > 0;
        kaki.hidden = !ada;
        status.hidden = ada;
        status.classList.remove('error');
        status.textContent = ada ? '' : 'Data tidak ditemukan';
        if (!ada) return;

        info.textContent = `Menampilkan ${mulai + 1}-${mulai + tampil.length} dari ${total} anggota`;

        nav.replaceChildren();
        const pindah = n => () => { halaman = n; gambar(); };
        nav.append(tombol('‹ Sebelumnya', false, halaman === 1, pindah(halaman - 1), 'ar-nav'));
        for (let n = 1; n <= jumlahHalaman; n++) {
            nav.append(tombol(String(n), n === halaman, false, pindah(n)));
        }
        nav.append(tombol('Selanjutnya ›', false, halaman === jumlahHalaman, pindah(halaman + 1), 'ar-nav'));
    }

    Promise.all([
        ambil(seksi.dataset.urlAnggota),
        ambil(seksi.dataset.urlBidang).catch(() => ({ statistik: [] }))
    ]).then(([dataAnggota, dataBidang]) => {
        semua = Array.isArray(dataAnggota.anggota) ? dataAnggota.anggota : [];

        const nama = new Set();
        (Array.isArray(dataBidang.statistik) ? dataBidang.statistik : [])
            .forEach(b => { if (b.nama_bidang) nama.add(b.nama_bidang); });
        semua.forEach(a => { if (a.nama_bidang) nama.add(a.nama_bidang); });

        [...nama].sort((x, y) => x.localeCompare(y, 'id')).forEach(n => {
            const opt = document.createElement('option');
            opt.value = n;
            opt.textContent = n;
            filter.append(opt);
        });

        filter.disabled = false;
        if (filter.dataset.awal && nama.has(filter.dataset.awal)) filter.value = filter.dataset.awal;
        gambar();
    }).catch(() => {
        status.hidden = false;
        status.classList.add('error');
        status.textContent = 'Data gagal dimuat. Silakan muat ulang halaman.';
    });

    filter.addEventListener('change', () => { halaman = 1; gambar(); });
})();
</script>
@endpush