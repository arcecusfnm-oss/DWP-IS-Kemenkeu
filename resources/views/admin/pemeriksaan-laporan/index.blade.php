@extends('layouts.admin')

@section('title', 'Pemeriksaan Laporan Kegiatan')

@section('content')
<div class="content akun-page">
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>Pemeriksaan Laporan Kegiatan</h1>
                <p>Periksa laporan berstatus Terkirim dan tambahkan catatan umpan balik setelah laporan diperiksa.</p>
            </div>
        </div>
    </div>

    <div class="bidang-card" style="margin-bottom: 18px;">
        <h2 style="margin: 0 0 12px; font-size: 17px;">Antrean Laporan Terkirim</h2>
        <div class="pl-table-wrap">
            <table class="pl-table" id="tabelAntrean">
                <thead>
                    <tr>
                        <th>Bidang</th>
                        <th>Judul Laporan</th>
                        <th>Kegiatan</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="bodyAntrean">
                    <tr>
                        <td colspan="6">Memuat antrean laporan...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bidang-card" id="panelDetail" hidden>
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;">
            <h2 id="detailJudul" style="margin: 0; font-size: 18px;">Detail Laporan</h2>
            <span id="detailStatus" class="pl-badge">-</span>
        </div>

        <div class="pl-detail-grid" id="detailGrid"></div>

        <div class="pl-aksi-bar">
            <button type="button" class="pl-btn pl-btn-primary" id="btnTandaiDiperiksa">Tandai Diperiksa</button>
            <button type="button" class="pl-btn pl-btn-warn" id="btnKembalikan">Kembalikan</button>
        </div>

        <div class="pl-catatan-box" id="kotakCatatanAdmin" hidden>
            <h3>Catatan Umpan Balik Admin</h3>
            <form id="formCatatanAdmin">
                <label for="inputCatatanAdmin" style="display:block; font-size:13px; margin-bottom:6px;">
                    Isi Catatan (minimal 1 karakter)
                </label>
                <textarea id="inputCatatanAdmin" name="isi" rows="3"
                    placeholder="Tuliskan catatan umpan balik untuk laporan yang sudah diperiksa..."></textarea>
                <div class="pl-aksi-bar">
                    <button type="submit" class="pl-btn pl-btn-primary" id="btnKirimCatatan">Simpan Catatan</button>
                </div>
                <p id="pesanGalatCatatan" class="pl-msg-galat" role="alert" hidden></p>
                <p id="pesanSuksesCatatan" class="pl-msg-sukses" role="status" hidden></p>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .pl-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .pl-table {
        width: 100%;
        min-width: 640px;
        border-collapse: collapse;
        font-size: 14px;
    }

    .pl-table th,
    .pl-table td {
        padding: 10px 12px;
        border-bottom: 1px solid #f0e2da;
        text-align: left;
        vertical-align: top;
    }

    .pl-table th {
        font-weight: 600;
        color: #4b3830;
        background: #fdf6f2;
    }

    .pl-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 8px;
        border: 1px solid #d4b8a8;
        background: #fff;
        color: #3a2922;
        font-size: 13px;
        font-weight: 500;
        cursor: pointer;
    }

    .pl-btn-primary {
        background: #b85d3b;
        border-color: #b85d3b;
        color: #fff;
    }

    .pl-btn-warn {
        background: #fff7ed;
        border-color: #fdba74;
        color: #9a3412;
    }

    .pl-btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .pl-detail-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 12px;
        margin-top: 12px;
    }

    .pl-field {
        padding: 10px 12px;
        border-radius: 8px;
        background: #fdf8f5;
        border: 1px solid #f1e3db;
    }

    .pl-field-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #7d6358;
        margin-bottom: 4px;
    }

    .pl-field-val {
        font-size: 14px;
        color: #2d1f19;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .pl-aksi-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 14px;
    }

    .pl-catatan-box {
        margin-top: 16px;
        padding: 14px;
        border-radius: 10px;
        background: #fdf1ea;
        border: 1px solid #f4b997;
        max-width: 100%;
        box-sizing: border-box;
    }

    .pl-catatan-box h3 {
        margin: 0 0 8px;
        font-size: 15px;
    }

    .pl-catatan-box textarea {
        width: 100%;
        box-sizing: border-box;
        padding: 10px 12px;
        border-radius: 8px;
        border: 1px solid #dfb79f;
        background: #fff;
        font-family: inherit;
        font-size: 14px;
        resize: vertical;
    }

    .pl-msg-galat {
        margin: 8px 0 0;
        color: #b42318;
        font-size: 13px;
        overflow-wrap: anywhere;
    }

    .pl-msg-sukses {
        margin: 8px 0 0;
        color: #1f5c1a;
        font-size: 13px;
        overflow-wrap: anywhere;
    }

    .pl-badge {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        background: #eef2ff;
        color: #1e3a8a;
    }

    .pl-badge-diperiksa {
        background: #dcfce7;
        color: #166534;
    }

    @media (max-width: 420px) {
        .pl-aksi-bar .pl-btn,
        .pl-catatan-box .pl-btn {
            width: 100%;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    (function () {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
        const bodyAntrean = document.getElementById('bodyAntrean');
        const panelDetail = document.getElementById('panelDetail');
        const detailJudul = document.getElementById('detailJudul');
        const detailStatus = document.getElementById('detailStatus');
        const detailGrid = document.getElementById('detailGrid');
        const btnTandaiDiperiksa = document.getElementById('btnTandaiDiperiksa');
        const btnKembalikan = document.getElementById('btnKembalikan');
        const kotakCatatanAdmin = document.getElementById('kotakCatatanAdmin');
        const formCatatanAdmin = document.getElementById('formCatatanAdmin');
        const inputCatatanAdmin = document.getElementById('inputCatatanAdmin');
        const btnKirimCatatan = document.getElementById('btnKirimCatatan');
        const pesanGalatCatatan = document.getElementById('pesanGalatCatatan');
        const pesanSuksesCatatan = document.getElementById('pesanSuksesCatatan');

        let laporanAktif = null;

        function setStatusBadge(status) {
            detailStatus.textContent = status || '-';
            detailStatus.classList.toggle('pl-badge-diperiksa', status === 'Diperiksa');
        }

        function aturVisibilitasCatatan(status) {
            const bolehCatatan = status === 'Diperiksa';
            kotakCatatanAdmin.hidden = !bolehCatatan;
            if (!bolehCatatan) {
                pesanGalatCatatan.hidden = true;
                pesanSuksesCatatan.hidden = true;
            }
        }

        function buatField(label, nilai) {
            const wrap = document.createElement('div');
            wrap.className = 'pl-field';

            const lbl = document.createElement('div');
            lbl.className = 'pl-field-label';
            lbl.textContent = label;

            const val = document.createElement('div');
            val.className = 'pl-field-val';
            val.textContent = nilai || '-';

            wrap.append(lbl, val);
            return wrap;
        }

        async function muatAntrean() {
            try {
                const res = await fetch('/api/pemeriksaan-laporan', {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.pesan || 'Gagal memuat antrean laporan.');

                const rows = Array.isArray(data.data) ? data.data : [];
                if (!rows.length) {
                    const tr = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = 6;
                    td.textContent = 'Belum ada laporan dalam antrean pemeriksaan.';
                    tr.append(td);
                    bodyAntrean.replaceChildren(tr);
                    return;
                }

                const trList = rows.map((item) => {
                    const tr = document.createElement('tr');

                    const tdBidang = document.createElement('td');
                    tdBidang.textContent = item.nama_bidang || '-';

                    const tdJudul = document.createElement('td');
                    tdJudul.textContent = item.judul_kegiatan || '-';

                    const tdKegiatan = document.createElement('td');
                    tdKegiatan.textContent = item.nama_kegiatan || '-';

                    const tdTanggal = document.createElement('td');
                    tdTanggal.textContent = item.tanggal_kegiatan || '-';

                    const tdStatus = document.createElement('td');
                    tdStatus.textContent = item.status || '-';

                    const tdAksi = document.createElement('td');
                    const btnPeriksa = document.createElement('button');
                    btnPeriksa.type = 'button';
                    btnPeriksa.className = 'pl-btn';
                    btnPeriksa.textContent = 'Buka & Periksa';
                    btnPeriksa.addEventListener('click', () => bukaDetail(item.id_laporan_kegiatan));
                    tdAksi.append(btnPeriksa);

                    tr.append(tdBidang, tdJudul, tdKegiatan, tdTanggal, tdStatus, tdAksi);
                    return tr;
                });

                bodyAntrean.replaceChildren(...trList);
            } catch (err) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 6;
                td.textContent = err.message || 'Gagal memuat antrean laporan.';
                tr.append(td);
                bodyAntrean.replaceChildren(tr);
            }
        }

        async function bukaDetail(id) {
            panelDetail.hidden = false;
            detailJudul.textContent = 'Memuat detail laporan...';
            setStatusBadge('');
            aturVisibilitasCatatan('');
            detailGrid.replaceChildren();

            try {
                const res = await fetch(`/api/pemeriksaan-laporan/${id}`, {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.pesan || 'Detail laporan tidak ditemukan.');

                const l = data.laporan || data;
                laporanAktif = l;

                detailJudul.textContent = l.judul_kegiatan || 'Detail Laporan';
                setStatusBadge(l.status);
                aturVisibilitasCatatan(l.status);

                btnTandaiDiperiksa.disabled = l.status !== 'Terkirim';
                btnKembalikan.disabled = l.status !== 'Terkirim';

                detailGrid.replaceChildren(
                    buatField('Bidang', l.nama_bidang),
                    buatField('Kegiatan', l.nama_kegiatan),
                    buatField('Tanggal Kegiatan', l.tanggal_kegiatan),
                    buatField('Pengirim', l.nama_pengirim),
                    buatField('Penjelasan Singkat', l.penjelasan_singkat)
                );
            } catch (err) {
                detailJudul.textContent = 'Gagal memuat detail';
                detailGrid.replaceChildren(buatField('Pesan', err.message || 'Terjadi kesalahan.'));
            }
        }

        btnTandaiDiperiksa.addEventListener('click', async () => {
            if (!laporanAktif) return;
            btnTandaiDiperiksa.disabled = true;
            try {
                const res = await fetch(`/api/pemeriksaan-laporan/${laporanAktif.id_laporan_kegiatan}/periksa`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.pesan || 'Gagal menandai laporan Diperiksa.');

                laporanAktif.status = 'Diperiksa';
                setStatusBadge('Diperiksa');
                aturVisibilitasCatatan('Diperiksa');
                btnKembalikan.disabled = true;
                pesanSuksesCatatan.textContent = data.pesan || 'Laporan ditandai Diperiksa. Silakan isi catatan jika diperlukan.';
                pesanSuksesCatatan.hidden = false;
                muatAntrean();
            } catch (err) {
                pesanGalatCatatan.textContent = err.message || 'Gagal menandai laporan Diperiksa.';
                pesanGalatCatatan.hidden = false;
                kotakCatatanAdmin.hidden = false;
                btnTandaiDiperiksa.disabled = false;
            }
        });

        btnKembalikan.addEventListener('click', async () => {
            if (!laporanAktif) return;
            const alasan = window.prompt('Masukkan alasan pengembalian laporan:');
            if (alasan === null) return;
            if (!alasan.trim()) {
                window.alert('Alasan pengembalian laporan wajib diisi.');
                return;
            }

            btnKembalikan.disabled = true;
            try {
                const res = await fetch(`/api/pemeriksaan-laporan/${laporanAktif.id_laporan_kegiatan}/kembalikan`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ catatan: alasan.trim() }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.pesan || 'Gagal mengembalikan laporan.');

                laporanAktif.status = 'Dikembalikan';
                setStatusBadge('Dikembalikan');
                aturVisibilitasCatatan('Dikembalikan');
                btnTandaiDiperiksa.disabled = true;
                muatAntrean();
            } catch (err) {
                window.alert(err.message || 'Gagal mengembalikan laporan.');
                btnKembalikan.disabled = false;
            }
        });

        formCatatanAdmin.addEventListener('submit', async (e) => {
            e.preventDefault();
            pesanGalatCatatan.hidden = true;
            pesanSuksesCatatan.hidden = true;

            if (!laporanAktif) {
                pesanGalatCatatan.textContent = 'Pilih laporan terlebih dahulu.';
                pesanGalatCatatan.hidden = false;
                return;
            }

            const isiTrim = (inputCatatanAdmin.value || '').trim();
            if (isiTrim.length < 1) {
                pesanGalatCatatan.textContent = 'Catatan laporan wajib diisi (minimal 1 karakter).';
                pesanGalatCatatan.hidden = false;
                inputCatatanAdmin.focus();
                return;
            }

            btnKirimCatatan.disabled = true;
            try {
                const res = await fetch(`/api/pemeriksaan-laporan/${laporanAktif.id_laporan_kegiatan}/catatan`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ isi: isiTrim }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    pesanGalatCatatan.textContent = data.pesan || 'Catatan laporan belum bisa disimpan.';
                    pesanGalatCatatan.hidden = false;
                    return;
                }

                inputCatatanAdmin.value = '';
                pesanSuksesCatatan.textContent = data.pesan || 'Catatan laporan berhasil ditambahkan.';
                pesanSuksesCatatan.hidden = false;
            } catch (_) {
                pesanGalatCatatan.textContent = 'Terjadi gangguan jaringan saat menyimpan catatan.';
                pesanGalatCatatan.hidden = false;
            } finally {
                btnKirimCatatan.disabled = false;
            }
        });

        muatAntrean();
    })();
</script>
@endpush