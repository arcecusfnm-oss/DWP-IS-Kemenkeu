@extends('layouts.bidang')

@section('title', 'Laporan Bidang Lain')

@section('content')
<div class="content bidang-page lk-page">

    <div class="kartu-besar">
        @include('partials.kartu-besar')
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div>
                    <h1>Laporan Bidang Lain</h1>
                    <p>Daftar laporan kegiatan dari bidang lain yang telah dikirim atau diperiksa (mode baca saja).</p>
                </div>
            </div>
        </div>

        <div class="bidang-alert" id="lkblGalat" role="alert" hidden></div>

        <div class="bidang-card program-daftar-card">
            <div class="program-card-heading lk-daftar-head">
                <div>
                    <h2>Daftar Laporan Kegiatan Bidang Lain</h2>
                    <p>Pilih bidang atau status untuk menyaring laporan yang tampil.</p>
                </div>
                <div class="lkbl-filter-grup">
                    <select id="lkblFilterBidang" class="lk-filter-select" aria-label="Filter Bidang">
                        <option value="">Semua Bidang Lain</option>
                    </select>
                    <select id="lkblFilterStatus" class="lk-filter-select" aria-label="Filter Status">
                        <option value="">Semua Status</option>
                        <option value="Terkirim">Terkirim</option>
                        <option value="Dikembalikan">Dikembalikan</option>
                        <option value="Diperiksa">Diperiksa</option>
                    </select>
                </div>
            </div>

            <div class="bidang-table-wrapper lk-gulir">
                <table class="bidang-table program-table lk-tabel"
                       id="lkblTabel"
                       data-sumber="{{ route('api.laporan-kegiatan.bidang-lain') }}">
                    <thead>
                        <tr>
                            <th>BIDANG</th>
                            <th>JUDUL</th>
                            <th>KEGIATAN</th>
                            <th>TANGGAL</th>
                            <th>PENJELASAN</th>
                            <th>STATUS</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="lkblBaris">
                        <tr><td colspan="7" class="bidang-kosong">Memuat data...</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="lk-halaman" id="lkblHalaman" hidden>
                <button type="button" id="lkblSebelum">‹ Sebelumnya</button>
                <span id="lkblInfo"></span>
                <button type="button" id="lkblLanjut">Selanjutnya ›</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Detail Mode Baca Saja (tanpa tombol tambah, ubah, atau hapus) --}}
<div class="lk-modal-backdrop" id="lkblModal" hidden role="dialog" aria-modal="true" aria-labelledby="lkblModalJudul">
    <div class="lk-modal-box">
        <div class="lk-modal-header">
            <div>
                <h3 id="lkblModalJudul">Detail Laporan Bidang Lain</h3>
                <span class="lk-status" id="lkblModalStatus"></span>
            </div>
            <button type="button" class="lk-modal-tutup" id="lkblModalTutup" aria-label="Tutup">×</button>
        </div>

        <div class="lk-modal-body" id="lkblModalBody"></div>

        <div class="lk-modal-footer">
            <button type="button" class="lk-btn-tutup" id="lkblModalBtnTutup">Tutup</button>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .lkbl-filter-grup {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }

    #lkblFilterBidang,
    #lkblFilterStatus {
        appearance: none;
        -webkit-appearance: none;
        background-color: #FCE5D8;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%233B2F2A' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        color: #3B2F2A;
        font: inherit;
        font-size: 14px;
        font-weight: 500;
        padding: 10px 40px 10px 16px;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        min-width: 190px;
        outline: none;
        transition: background-color 0.15s;
    }

    #lkblFilterBidang:hover,
    #lkblFilterBidang:focus,
    #lkblFilterStatus:hover,
    #lkblFilterStatus:focus {
        background-color: #FAD8C5;
    }

    .lk-page, .lk-page .kartu-besar, .lk-page .bidang-card { max-width: 100%; box-sizing: border-box; }
    .lk-gulir { width: 100%; max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }

    .lk-status {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 600;
        border-radius: 999px;
        border: 1px solid #d9c8bc;
        background: #f6efe9;
        color: #5b463c;
        white-space: nowrap;
    }
    .lk-status[data-status="Terkirim"] { background: #e0f1fc; border-color: #b5ddf5; color: #14608c; }
    .lk-status[data-status="Diperiksa"] { background: #c6efbd; border-color: #9edb92; color: #1f5c1a; }
    .lk-status[data-status="Dikembalikan"] { background: #fdebd8; border-color: #f7cfa6; color: #9a4a12; }

    .lk-btn-detail {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        font: inherit;
        font-size: 12px;
        font-weight: 600;
        color: #7d4328;
        background: #fdf1ea;
        border: 1px solid #f4b997;
        border-radius: 8px;
        cursor: pointer;
        white-space: nowrap;
        transition: background .15s;
    }
    .lk-btn-detail:hover { background: #fbe3d5; }
    .lk-btn-detail svg { width: 15px; height: 15px; flex-shrink: 0; }

    .lk-halaman { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 10px; padding: 14px; font-size: 13px; }
    .lk-halaman button { padding: 8px 12px; font: inherit; background: #fff; border: 1px solid #D9C8BC; border-radius: 8px; cursor: pointer; }
    .lk-halaman button:disabled { opacity: .5; cursor: default; }

    .lk-modal-backdrop { position: fixed; inset: 0; z-index: 1000; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(34, 24, 19, 0.52); }
    .lk-modal-backdrop[hidden] { display: none; }
    .lk-modal-box { width: 100%; max-width: 600px; max-height: 90vh; display: flex; flex-direction: column; background: #fff; border: 2px solid #F4B997; border-radius: 16px; box-shadow: 0 18px 40px rgba(0,0,0,0.18); overflow: hidden; }
    .lk-modal-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 18px 20px; border-bottom: 1px solid #F4B997; background: linear-gradient(135deg, #FDF1EA 0%, #FCE5D8 100%); }
    .lk-modal-header h3 { margin: 0 0 6px; font-size: 17px; color: #2D221D; overflow-wrap: anywhere; }
    .lk-modal-tutup { background: #fff; border: 1px solid #F4B997; border-radius: 8px; font-size: 20px; line-height: 1; color: #C8643B; cursor: pointer; padding: 2px 8px; flex-shrink: 0; }
    .lk-modal-tutup:hover { background: #FDF1EA; }
    .lk-modal-body { padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px; font-size: 14px; color: #3B2F2A; background: #FFFCFA; }
    .lk-detail-item { display: flex; flex-direction: column; gap: 4px; padding-bottom: 10px; border-bottom: 1px dashed #F3DFD3; }
    .lk-detail-item:last-child { border-bottom: none; padding-bottom: 0; }
    .lk-detail-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #C8643B; }
    .lk-detail-nilai { line-height: 1.55; white-space: pre-wrap; overflow-wrap: anywhere; }
    .lk-modal-footer { padding: 14px 20px; border-top: 1px solid #F4B997; display: flex; justify-content: flex-end; background: #FDF1EA; }
    .lk-btn-tutup { padding: 8px 18px; font: inherit; font-size: 13px; font-weight: 600; color: #fff; background: #C8643B; border: none; border-radius: 8px; cursor: pointer; }
    .lk-btn-tutup:hover { background: #b15430; }

    @media (max-width: 640px) {
        .lk-daftar-head { flex-direction: column; align-items: stretch; gap: 10px; }
        .lkbl-filter-grup { flex-direction: column; align-items: stretch; width: 100%; }
        #lkblFilterBidang, #lkblFilterStatus { width: 100%; min-width: 0; box-sizing: border-box; }
        .lk-modal-backdrop { padding: 10px; }
        .lk-modal-header, .lk-modal-body, .lk-modal-footer { padding: 14px; }
        .lk-modal-footer .lk-btn-tutup { width: 100%; text-align: center; box-sizing: border-box; }
    }
</style>
@endpush

@push('scripts')
<script>
(() => {
    const tabel = document.getElementById('lkblTabel');
    const baris = document.getElementById('lkblBaris');
    const galat = document.getElementById('lkblGalat');
    const filterBidang = document.getElementById('lkblFilterBidang');
    const filterStatus = document.getElementById('lkblFilterStatus');
    const halaman = document.getElementById('lkblHalaman');
    const sebelum = document.getElementById('lkblSebelum');
    const lanjut = document.getElementById('lkblLanjut');
    const infoHalaman = document.getElementById('lkblInfo');

    const modal = document.getElementById('lkblModal');
    const modalJudul = document.getElementById('lkblModalJudul');
    const modalStatus = document.getElementById('lkblModalStatus');
    const modalBody = document.getElementById('lkblModalBody');
    const modalTutup = document.getElementById('lkblModalTutup');
    const modalBtnTutup = document.getElementById('lkblModalBtnTutup');

    let halamanKini = 1;
    let daftarBidangTermuat = false;

    const tanggal = (t) => {
        const [y, m, d] = String(t || '').slice(0, 10).split('-');
        return d ? `${d}-${m}-${y}` : '-';
    };

    const pesanGalat = (teks) => {
        galat.textContent = teks;
        galat.hidden = !teks;
    };

    const barisKosong = (teks) => {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 7;
        td.className = 'bidang-kosong';
        td.textContent = teks;
        tr.append(td);
        baris.replaceChildren(tr);
    };

    const buatSel = (teks) => {
        const td = document.createElement('td');
        const bersih = String(teks ?? '').trim();
        td.textContent = bersih !== '' ? bersih : '-';
        return td;
    };

    const buatDetailItem = (label, nilai) => {
        const wrap = document.createElement('div');
        wrap.className = 'lk-detail-item';
        const lbl = document.createElement('div');
        lbl.className = 'lk-detail-label';
        lbl.textContent = label;
        const val = document.createElement('div');
        val.className = 'lk-detail-nilai';
        const bersih = String(nilai ?? '').trim();
        val.textContent = bersih !== '' ? bersih : '-';
        wrap.append(lbl, val);
        return wrap;
    };

    function bukaDetail(laporan) {
        modalJudul.textContent = laporan.judul_kegiatan || 'Detail Laporan Bidang Lain';
        modalStatus.textContent = laporan.status || '-';
        if (laporan.status) {
            modalStatus.dataset.status = laporan.status;
        } else {
            delete modalStatus.dataset.status;
        }

        modalBody.replaceChildren(
            buatDetailItem('Bidang', laporan.nama_bidang),
            buatDetailItem('Kegiatan Program Kerja', laporan.nama_kegiatan),
            buatDetailItem('Tanggal Kegiatan', tanggal(laporan.tanggal_kegiatan)),
            buatDetailItem('Penjelasan Singkat', laporan.penjelasan_singkat)
        );
        modal.hidden = false;
    }

    function tutupModal() {
        modal.hidden = true;
    }

    async function muatDaftar(nomor = 1) {
        pesanGalat('');
        try {
            const params = new URLSearchParams({ page: String(nomor) });
            if (filterBidang.value) params.set('id_bidang', filterBidang.value);
            if (filterStatus.value) params.set('status', filterStatus.value);

            const res = await fetch(`${tabel.dataset.sumber}?${params.toString()}`, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            const data = await res.json().catch(() => ({}));

            if (!res.ok) {
                throw new Error(data.pesan || 'Daftar laporan bidang lain belum bisa dimuat.');
            }

            if (!daftarBidangTermuat && Array.isArray(data.daftar_bidang)) {
                data.daftar_bidang.forEach((b) => {
                    filterBidang.add(new Option(b.nama_bidang, b.id_bidang));
                });
                daftarBidangTermuat = true;
            }

            halamanKini = data.current_page || 1;
            const totalHalaman = data.last_page || 1;
            halaman.hidden = totalHalaman <= 1;
            sebelum.disabled = halamanKini <= 1;
            lanjut.disabled = halamanKini >= totalHalaman;
            infoHalaman.textContent = `Halaman ${halamanKini} dari ${totalHalaman}`;

            const daftar = Array.isArray(data.data) ? data.data : [];
            if (!daftar.length) {
                return barisKosong(data.pesan || 'Belum ada laporan');
            }

            baris.replaceChildren(...daftar.map((l) => {
                const tr = document.createElement('tr');
                tr.append(
                    buatSel(l.nama_bidang),
                    buatSel(l.judul_kegiatan),
                    buatSel(l.nama_kegiatan),
                    buatSel(tanggal(l.tanggal_kegiatan)),
                    buatSel(l.penjelasan_singkat)
                );

                const tdStatus = document.createElement('td');
                const badge = document.createElement('span');
                badge.className = 'lk-status';
                badge.textContent = l.status || '-';
                if (l.status) badge.dataset.status = l.status;
                tdStatus.append(badge);
                tr.append(tdStatus);

                const tdAksi = document.createElement('td');
                const btnDetail = document.createElement('button');
                btnDetail.type = 'button';
                btnDetail.className = 'lk-btn-detail';
                btnDetail.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg><span>Detail</span>`;
                btnDetail.addEventListener('click', () => bukaDetail(l));
                tdAksi.append(btnDetail);
                tr.append(tdAksi);

                return tr;
            }));
        } catch (e) {
            pesanGalat(e.message || 'Daftar laporan bidang lain belum bisa dimuat.');
            barisKosong('Belum ada laporan');
        }
    }

    filterBidang.addEventListener('change', () => muatDaftar(1));
    filterStatus.addEventListener('change', () => muatDaftar(1));
    sebelum.addEventListener('click', () => muatDaftar(halamanKini - 1));
    lanjut.addEventListener('click', () => muatDaftar(halamanKini + 1));
    modalTutup.addEventListener('click', tutupModal);
    modalBtnTutup.addEventListener('click', tutupModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) tutupModal();
    });

    muatDaftar();
})();
</script>
@endpush