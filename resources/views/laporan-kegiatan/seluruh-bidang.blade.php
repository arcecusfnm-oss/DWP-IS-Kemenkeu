@extends(auth()->user()?->peran?->nama_peran === 'Admin' ? 'layouts.admin' : 'layouts.penasihat')

@section('title', 'Laporan Kegiatan')

@php
    $adalahAdmin = auth()->user()?->peran?->nama_peran === 'Admin';
    $daftarBidang = \Illuminate\Support\Facades\DB::table('bidang')
        ->orderBy('nama_bidang')
        ->get(['id_bidang', 'nama_bidang']);
@endphp

@section('content')
<div class="content bidang-page lk-page">
    <div class="lk-header-card">
        <div>
            <h1>Laporan Kegiatan</h1>
            <p>Daftar laporan kegiatan dari semua bidang.</p>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:10px;">
            <a href="{{ route('laporan-kegiatan.rekap-semester') }}"
            style="display:inline-flex;align-items:center;padding:12px 20px;border:1px solid #F4B89A;border-radius:10px;background:#F4B89A;color:#2b2b2b;font-weight:600;text-decoration:none;">
                Rekap Laporan
            </a>
            <a href="{{ route('laporan-kegiatan.riwayat') }}" class="lk-btn-riwayat">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                Riwayat
            </a>
        </div>
    </div>

    <div class="lk-table-card"
         id="lkSeluruhBidang"
         data-daftar="{{ route('api.laporan-kegiatan.seluruh-bidang.index') }}">

        <div class="lk-filter-bar">
            <div class="lk-filter-group">
                <label for="lkFilterBidang">Bidang</label>
                <select id="lkFilterBidang" class="lk-filter-select">
                    <option value="">Semua Bidang</option>
                    @php $bidangAwal = \App\Support\PeranPemantau::bidangWakil(auth()->user())?->id_bidang; @endphp
                    @foreach ($daftarBidang as $b)
                        <option value="{{ $b->id_bidang }}" @selected($bidangAwal == $b->id_bidang)>{{ $b->nama_bidang }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lk-filter-group">
                <label for="lkFilterStatus">Status</label>
                <select id="lkFilterStatus" class="lk-filter-select">
                    <option value="">Semua Status</option>
                    <option value="Terkirim">Terkirim</option>
                    <option value="Diperiksa">Diperiksa</option>
                    <option value="Dikembalikan">Dikembalikan</option>
                </select>
            </div>

            <div class="lk-filter-actions">
                <button type="button" id="lkBtnTerapkan" class="lk-btn-terapkan">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    <span>Terapkan</span>
                </button>
                <button type="button" id="lkBtnReset" class="lk-btn-reset">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
                    <span>Atur Ulang</span>
                </button>
            </div>
        </div>

        <div class="lk-table-wrap">
            <table class="lk-tabel">
                <thead>
                    <tr>
                        <th class="lk-col-no">No</th>
                        <th>Judul Laporan</th>
                        <th>Bidang</th>
                        <th>Penjelasan</th>
                        <th>Tanggal Kegiatan</th>
                        <th>Status</th>
                        <th class="lk-col-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="lkBaris">
                    <tr><td colspan="7" class="lk-kosong">Memuat data...</td></tr>
                </tbody>
            </table>
        </div>

        <div class="lk-card-footer" id="lkHalaman" hidden>
            <div class="lk-pagination-info" id="lkInfo"></div>
            <div class="lk-pagination-nav" id="lkNav"></div>
        </div>
    </div>
</div>

{{-- Modal Detail Laporan Mode Baca --}}
<div class="lk-modal-backdrop" id="lkModal" hidden role="dialog" aria-modal="true" aria-labelledby="lkModalJudul">
    <div class="lk-modal-box">
        <div class="lk-modal-header">
            <div>
                <h3 id="lkModalJudul">Detail Laporan Kegiatan</h3>
                <span class="lk-badge" id="lkModalStatus"></span>
            </div>
            <button type="button" class="lk-modal-tutup" id="lkModalTutup" aria-label="Tutup">&times;</button>
        </div>

        <div class="lk-modal-body" id="lkModalBody">
            <p class="lk-kosong">Memuat detail laporan...</p>
        </div>

        <div class="lk-modal-footer">
            <button type="button" class="lk-btn-tutup" id="lkModalBtnTutup">Tutup</button>
        </div>
    </div>
</div>
@endsection

@include('laporan-kegiatan._tautan-realisasi')

@push('styles')
<style>
    .lk-page {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .lk-header-card {
        background: #fff;
        border: 1px solid #EBDAD0;
        border-radius: 14px;
        padding: 22px 26px;
    }

    .lk-header-card {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .lk-btn-riwayat {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 20px;
        border: 1px solid #8C3B14;
        border-radius: 10px;
        background: #FFF1EC;
        color: #8C3B14;
        font-weight: 600;
        text-decoration: none;
    }

    .lk-header-card h1 {
        font-family: 'Gelasio', serif;
        margin: 0 0 6px;
        font-size: 24px;
        font-weight: 700;
        color: #5C280E;
    }

    .lk-header-card p {
        margin: 0;
        font-size: 13.5px;
        color: #7A6A62;
    }

    .lk-table-card {
        background: #fff;
        border: 1px solid #EBDAD0;
        border-radius: 14px;
        overflow: hidden;
    }

    .lk-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 14px;
        padding: 18px 22px;
        background: #fff;
    }

    .lk-filter-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .lk-filter-group label {
        font-size: 12px;
        font-weight: 600;
        color: #6B5B53;
    }

    .lk-filter-select {
        appearance: none;
        -webkit-appearance: none;
        background-color: #FBE6D9;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='15' height='15' viewBox='0 0 24 24' fill='none' stroke='%233B2F2A' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 12px center;
        color: #3B2F2A;
        font: inherit;
        font-size: 13.5px;
        font-weight: 500;
        padding: 9px 36px 9px 14px;
        border: 1px solid #F0D6C6;
        border-radius: 10px;
        cursor: pointer;
        min-width: 175px;
        outline: none;
    }

    .lk-filter-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .lk-btn-terapkan,
    .lk-btn-reset {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 16px;
        font: inherit;
        font-size: 13.5px;
        font-weight: 600;
        border-radius: 10px;
        cursor: pointer;
        transition: background-color 0.15s;
    }

    .lk-btn-terapkan {
        background: #1B4D2E;
        color: #fff;
        border: 1px solid #1B4D2E;
    }

    .lk-btn-terapkan:hover {
        background: #153d24;
    }

    .lk-btn-reset {
        background: #FBE6D9;
        color: #4A3327;
        border: 1px solid #F0D6C6;
    }

    .lk-btn-reset:hover {
        background: #f6dac8;
    }

    .lk-btn-terapkan svg,
    .lk-btn-reset svg {
        width: 15px;
        height: 15px;
    }

    .lk-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .lk-tabel {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
        color: #2D221D;
    }

    .lk-tabel thead tr {
        background: #FCEAE0;
        border-top: 1px solid #F0D6C6;
        border-bottom: 1px solid #F0D6C6;
    }

    .lk-tabel th {
        padding: 13px 18px;
        text-align: left;
        font-size: 12.5px;
        font-weight: 700;
        color: #3B2F2A;
        white-space: nowrap;
    }

    .lk-tabel td {
        padding: 14px 18px;
        border-bottom: 1px solid #F4EAE4;
        vertical-align: middle;
    }

    .lk-tabel tbody tr:last-child td {
        border-bottom: none;
    }

    .lk-col-no {
        width: 56px;
        text-align: center !important;
        color: #6B5B53;
    }

    .lk-col-center {
        text-align: center !important;
    }

    .lk-judul-cell {
        font-weight: 700;
        color: #2D221D;
    }

    .lk-penjelasan-cell {
        max-width: 320px;
        color: #4A3B34;
    }

    .lk-tanggal-cell {
        color: #4A3B34;
        white-space: nowrap;
    }

    /* Badge Bidang */
    .lk-bidang-pill {
        display: inline-block;
        padding: 3px 11px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        background: #F3F4F6;
        color: #374151;
    }

    .lk-bidang--pendidikan { background: #BBF7D0; color: #166534; }
    .lk-bidang--ekonomi { background: #FEF08A; color: #854D0E; }
    .lk-bidang--sosial { background: #DBEAFE; color: #1E40AF; }
    .lk-bidang--sekretariat { background: #FED7AA; color: #9A3412; }
    .lk-bidang--bendahara { background: #E9D5FF; color: #6B21A8; }

    /* Badge Status */
    .lk-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .lk-badge--terkirim { background: #E0E7FF; color: #3730A3; }
    .lk-badge--diperiksa { background: #BBF7D0; color: #166534; }
    .lk-badge--dikembalikan { background: #FEE2E2; color: #991B1B; }

    .lk-btn-eye {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        padding: 0;
        background: transparent;
        border: none;
        border-radius: 8px;
        color: #3B2F2A;
        cursor: pointer;
        transition: background-color 0.15s, color 0.15s;
    }

    .lk-btn-eye:hover {
        background: #FCEAE0;
        color: #8C3B14;
    }

    .lk-btn-eye svg {
        width: 18px;
        height: 18px;
    }

    .lk-kosong {
        text-align: center;
        padding: 28px 16px;
        color: #7A6A62;
        font-size: 13.5px;
    }

    .lk-card-footer {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 22px;
        border-top: 1px solid #F4EAE4;
        background: #fff;
    }

    .lk-pagination-info {
        font-size: 13px;
        color: #6B5B53;
    }

    .lk-pagination-nav {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .lk-page-btn {
        min-width: 34px;
        height: 34px;
        padding: 0 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font: inherit;
        font-size: 13px;
        font-weight: 500;
        color: #3B2F2A;
        background: #fff;
        border: 1px solid #E5D6CD;
        border-radius: 8px;
        cursor: pointer;
    }

    .lk-page-btn:hover:not(:disabled):not(.is-active) {
        background: #FFF6F0;
    }

    .lk-page-btn.is-active {
        background: #8C3B14;
        border-color: #8C3B14;
        color: #fff;
        font-weight: 600;
    }

    .lk-page-btn:disabled {
        opacity: 0.45;
        cursor: default;
    }

    /* Modal Detail Mode Baca */
    .lk-modal-backdrop { position: fixed; inset: 0; z-index: 1000; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(34, 24, 19, 0.52); }
    .lk-modal-box { width: 100%; max-width: 640px; max-height: 90vh; display: flex; flex-direction: column; background: #fff; border: 2px solid #F4B997; border-radius: 16px; box-shadow: 0 18px 40px rgba(0,0,0,0.18); overflow: hidden; }
    .lk-modal-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 18px 20px; border-bottom: 1px solid #F4B997; background: linear-gradient(135deg, #FDF1EA 0%, #FCE5D8 100%); }
    .lk-modal-header h3 { margin: 0 0 6px; font-size: 17px; color: #2D221D; }
    .lk-modal-tutup { background: #fff; border: 1px solid #F4B997; border-radius: 8px; font-size: 20px; line-height: 1; color: #C8643B; cursor: pointer; padding: 2px 8px; }
    .lk-modal-tutup:hover { background: #FDF1EA; }
    .lk-modal-body { padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px; font-size: 14px; color: #3B2F2A; background: #FFFCFA; }
    .lk-detail-item { display: flex; flex-direction: column; gap: 4px; padding-bottom: 10px; border-bottom: 1px dashed #F3DFD3; }
    .lk-detail-item:last-child { border-bottom: none; padding-bottom: 0; }
    .lk-detail-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #C8643B; }
    .lk-detail-nilai { line-height: 1.55; white-space: pre-wrap; overflow-wrap: anywhere; }
    .lk-catatan-box { padding: 12px 14px; background: #FDF1EA; border: 1px solid #F4B997; border-radius: 10px; }
    .lk-catatan-item { padding: 8px 0; border-bottom: 1px dashed #E8C5B0; font-size: 13px; }
    .lk-catatan-item:last-child { border-bottom: none; padding-bottom: 0; }
    .lk-catatan-meta { font-size: 11px; color: #7d4328; margin-bottom: 2px; }
    .lk-modal-footer { padding: 14px 20px; border-top: 1px solid #F4B997; display: flex; justify-content: flex-end; background: #FDF1EA; }
    .lk-btn-tutup { padding: 8px 18px; font: inherit; font-size: 13px; font-weight: 600; color: #fff; background: #8C3B14; border: none; border-radius: 8px; cursor: pointer; }
    .lk-btn-tutup:hover { background: #732f0f; }
</style>
@endpush

@push('scripts')
<script>
(() => {
    const kontainer = document.getElementById('lkSeluruhBidang');
    const urlDaftar = kontainer.dataset.daftar;
    const baris = document.getElementById('lkBaris');
    const halaman = document.getElementById('lkHalaman');
    const info = document.getElementById('lkInfo');
    const nav = document.getElementById('lkNav');
    const filterBidang = document.getElementById('lkFilterBidang');
    const filterStatus = document.getElementById('lkFilterStatus');
    const btnTerapkan = document.getElementById('lkBtnTerapkan');
    const btnReset = document.getElementById('lkBtnReset');

    const modal = document.getElementById('lkModal');
    const modalJudul = document.getElementById('lkModalJudul');
    const modalStatus = document.getElementById('lkModalStatus');
    const modalBody = document.getElementById('lkModalBody');
    const modalTutup = document.getElementById('lkModalTutup');
    const modalBtnTutup = document.getElementById('lkModalBtnTutup');

    const BULAN_SINGKAT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    const formatTanggalSingkat = (t) => {
        const [y, m, d] = String(t || '').slice(0, 10).split('-');
        const idx = Number(m) - 1;
        if (!y || !d || idx < 0 || idx > 11) return '-';
        return `${Number(d)} ${BULAN_SINGKAT[idx]} ${y}`;
    };

    const waktu = (w) => {
        if (!w) return '-';

        let nilai = String(w).trim().replace(' ', 'T');

        // Timestamp tanpa zona waktu diasumsikan UTC.
        if (!/(Z|[+-]\d{2}:?\d{2})$/i.test(nilai)) {
            nilai += 'Z';
        }

        const d = new Date(nilai);
        if (Number.isNaN(d.getTime())) return String(w);

        return d.toLocaleString('id-ID', {
            timeZone: 'Asia/Jakarta',
            dateStyle: 'medium',
            timeStyle: 'short',
        });
    };

    const kelasBidang = (nama) => {
        const n = String(nama || '').toLowerCase();
        if (n.includes('pendidikan')) return 'lk-bidang-pill lk-bidang--pendidikan';
        if (n.includes('ekonomi')) return 'lk-bidang-pill lk-bidang--ekonomi';
        if (n.includes('sosial')) return 'lk-bidang-pill lk-bidang--sosial';
        if (n.includes('sekretariat')) return 'lk-bidang-pill lk-bidang--sekretariat';
        if (n.includes('bendahara')) return 'lk-bidang-pill lk-bidang--bendahara';
        return 'lk-bidang-pill';
    };

    const kelasStatus = (status) => {
        const s = String(status || '').toLowerCase();
        if (s === 'diperiksa') return 'lk-badge lk-badge--diperiksa';
        if (s === 'dikembalikan') return 'lk-badge lk-badge--dikembalikan';
        return 'lk-badge lk-badge--terkirim';
    };

    async function ambil(url) {
        const res = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
        const data = await res.json().catch(() => ({}));
        return { res, data };
    }

    function barisKosong(teks) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 7;
        td.className = 'lk-kosong';
        td.textContent = teks;
        tr.append(td);
        baris.replaceChildren(tr);
    }

    function buatDetailItem(label, nilai) {
        const wrap = document.createElement('div');
        wrap.className = 'lk-detail-item';
        const lbl = document.createElement('div');
        lbl.className = 'lk-detail-label';
        lbl.textContent = label;
        const val = document.createElement('div');
        val.className = 'lk-detail-nilai';
        val.textContent = nilai || '-';
        wrap.append(lbl, val);
        return wrap;
    }

    async function bukaDetail(id) {
        modalJudul.textContent = 'Detail Laporan Kegiatan';
        modalStatus.textContent = '';
        modalStatus.className = 'lk-badge';
        modalBody.innerHTML = '<p class="lk-kosong">Memuat detail laporan...</p>';
        modal.hidden = false;

        try {
            const { res, data } = await ambil(`${urlDaftar}/${id}`);
            if (!res.ok) throw new Error(data.pesan || 'Detail laporan belum bisa dimuat.');

            const l = data.laporan || data;
            const catatan = data.catatan || [];

            modalJudul.textContent = l.judul_kegiatan || 'Detail Laporan Kegiatan';
            modalStatus.textContent = l.status || '-';
            modalStatus.className = kelasStatus(l.status);

            const frag = document.createDocumentFragment();
            frag.append(
                buatDetailItem('Bidang', l.nama_bidang),
                buatDetailItem('Kegiatan Program Kerja', l.nama_kegiatan),
                buatDetailItem('Tanggal Kegiatan', formatTanggalSingkat(l.tanggal_kegiatan)),
                buatDetailItem('Penjelasan Singkat', l.penjelasan_singkat),
                buatDetailItem('Dikirim Oleh / Pada', `${l.nama_pengirim || '-'} • ${waktu(l.dikirim_pada)}`),
                buatDetailItem('Diperiksa Oleh / Pada', `${l.nama_pemeriksa || '-'} • ${waktu(l.diperiksa_pada)}`)
            );

            if (l.catatan_terakhir || catatan.length) {
                const box = document.createElement('div');
                box.className = 'lk-catatan-box';
                const judulCat = document.createElement('div');
                judulCat.className = 'lk-detail-label';
                judulCat.style.marginBottom = '6px';
                judulCat.textContent = 'Catatan Pemeriksaan / Pengembalian';
                box.append(judulCat);

                if (catatan.length) {
                    catatan.forEach((c) => {
                        const item = document.createElement('div');
                        item.className = 'lk-catatan-item';
                        const meta = document.createElement('div');
                        meta.className = 'lk-catatan-meta';
                        meta.textContent = `${c.nama_pembuat || 'Admin'} • ${waktu(c.created_at)}`;
                        const isi = document.createElement('div');
                        isi.textContent = c.isi;
                        item.append(meta, isi);
                        box.append(item);
                    });
                } else if (l.catatan_terakhir) {
                    const isi = document.createElement('div');
                    isi.textContent = l.catatan_terakhir;
                    box.append(isi);
                }
                frag.append(box);
            }

            frag.append(kotakTautanRealisasi(l.id_laporan_kegiatan));
            modalBody.replaceChildren(frag);
        } catch (e) {
            const err = document.createElement('p');
            err.className = 'lk-kosong';
            err.textContent = e.message || 'Detail laporan belum bisa dimuat.';
            modalBody.replaceChildren(err);
        }
    }

    function tutupModal() {
        modal.hidden = true;
    }

    function renderPaginasi(data) {
        if (!data.total) {
            halaman.hidden = true;
            return;
        }

        halaman.hidden = false;
        const dari = data.from ?? 1;
        const sampai = data.to ?? data.data.length;
        info.innerHTML = `Menampilkan <strong>${dari}-${sampai}</strong> dari <strong>${data.total}</strong> laporan`;

        if (data.last_page <= 1) {
            nav.replaceChildren();
            return;
        }

        const btns = [];
        const buatBtn = (label, page, disabled = false, active = false) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = `lk-page-btn${active ? ' is-active' : ''}`;
            b.textContent = label;
            b.disabled = disabled;
            if (!disabled && !active) {
                b.addEventListener('click', () => muatDaftar(page));
            }
            return b;
        };

        btns.push(buatBtn('‹', data.current_page - 1, data.current_page <= 1));
        for (let p = 1; p <= data.last_page; p++) {
            btns.push(buatBtn(String(p), p, false, p === data.current_page));
        }
        btns.push(buatBtn('›', data.current_page + 1, data.current_page >= data.last_page));

        nav.replaceChildren(...btns);
    }

    async function muatDaftar(nomor = 1) {
        try {
            const params = new URLSearchParams({ page: String(nomor) });
            if (filterBidang.value) params.set('id_bidang', filterBidang.value);
            if (filterStatus.value) params.set('status', filterStatus.value);

            const { res, data } = await ambil(`${urlDaftar}?${params.toString()}`);
            if (!res.ok) throw new Error(data.pesan || 'Daftar laporan belum bisa dimuat.');

            renderPaginasi(data);

            if (!data.data.length) return barisKosong('Belum ada laporan kegiatan.');

            const startNo = ((data.current_page - 1) * (data.per_page || data.data.length)) + 1;

            baris.replaceChildren(...data.data.map((l, idx) => {
                const tr = document.createElement('tr');

                const tdNo = document.createElement('td');
                tdNo.className = 'lk-col-no';
                tdNo.textContent = String(startNo + idx);
                tr.append(tdNo);

                const tdJudul = document.createElement('td');
                tdJudul.className = 'lk-judul-cell';
                tdJudul.textContent = l.judul_kegiatan || '-';
                tr.append(tdJudul);

                const tdBidang = document.createElement('td');
                const pill = document.createElement('span');
                pill.className = kelasBidang(l.nama_bidang);
                pill.textContent = l.nama_bidang || '-';
                tdBidang.append(pill);
                tr.append(tdBidang);

                const tdPenjelasan = document.createElement('td');
                tdPenjelasan.className = 'lk-penjelasan-cell';
                tdPenjelasan.textContent = l.penjelasan_singkat || '-';
                tr.append(tdPenjelasan);

                const tdTanggal = document.createElement('td');
                tdTanggal.className = 'lk-tanggal-cell';
                tdTanggal.textContent = formatTanggalSingkat(l.tanggal_kegiatan);
                tr.append(tdTanggal);

                const tdStatus = document.createElement('td');
                const badge = document.createElement('span');
                badge.className = kelasStatus(l.status);
                badge.textContent = l.status || '-';
                tdStatus.append(badge);
                tr.append(tdStatus);

                const tdAksi = document.createElement('td');
                tdAksi.className = 'lk-col-center';
                const btnEye = document.createElement('button');
                btnEye.type = 'button';
                btnEye.className = 'lk-btn-eye';
                btnEye.setAttribute('aria-label', 'Lihat Detail Laporan');
                btnEye.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`;
                btnEye.addEventListener('click', () => bukaDetail(l.id_laporan_kegiatan));
                tdAksi.append(btnEye);
                tr.append(tdAksi);

                return tr;
            }));
        } catch (e) {
            barisKosong(e.message || 'Daftar laporan belum bisa dimuat.');
        }
    }

    btnTerapkan.addEventListener('click', () => muatDaftar(1));
    btnReset.addEventListener('click', () => {
        filterBidang.value = '';
        filterStatus.value = '';
        muatDaftar(1);
    });

    modalTutup.addEventListener('click', tutupModal);
    modalBtnTutup.addEventListener('click', tutupModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) tutupModal();
    });

    muatDaftar();
})();
</script>
@endpush