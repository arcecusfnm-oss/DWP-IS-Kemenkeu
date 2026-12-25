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

        <div class="pl-foto-box" id="kotakFoto" hidden>
            <h3>Foto Dokumentasi</h3>
            <div class="pl-foto-grid" id="gridFoto"></div>
            <p id="pesanFoto" class="pl-foto-kosong" hidden>Belum ada foto dokumentasi.</p>
        </div>
        <div id="kotakRealisasi" style="margin-top: 16px;"></div>
        <p id="pesanAksi" class="pl-msg-sukses" role="status" hidden></p>

        <div class="pl-aksi-bar">
            <button type="button" class="pl-btn pl-btn-primary" id="btnTandaiDiperiksa">Tandai Diperiksa</button>
            <button type="button" class="pl-btn pl-btn-warn" id="btnKembalikan">Kembalikan ke Bidang</button>
        </div>

        <div class="pl-catatan-box" id="kotakCatatanAdmin" hidden>
            <h3>Catatan Umpan Balik Admin</h3>
            <form id="formCatatanAdmin">
                <label for="inputCatatanAdmin" style="display:block; font-size:13px; margin-bottom:6px;">
                    Isi Catatan (minimal 1 karakter)
                </label>
                <textarea id="inputCatatanAdmin" name="isi" maxlength="2000" rows="3"
                    placeholder="Tuliskan catatan umpan balik untuk laporan yang sudah diperiksa..."></textarea>
                <div class="pl-aksi-bar">
                    <button type="submit" class="pl-btn pl-btn-primary" id="btnKirimCatatan">Simpan Catatan</button>
                </div>
                <p id="pesanGalatCatatan" class="pl-msg-galat" role="alert" hidden></p>
                <p id="pesanSuksesCatatan" class="pl-msg-sukses" role="status" hidden></p>
            </form>
        </div>
    </div>
    <dialog class="kb-dialog" id="kbDialog" aria-labelledby="kbJudul">
    <div class="kb-kepala">
        <span class="kb-ikon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/></svg>
        </span>
        <div>
            <h2 id="kbJudul">Kembalikan laporan ke bidang?</h2>
            <p class="kb-sub">Status laporan menjadi Dikembalikan dan dapat diubah kembali oleh bidang pengisi.</p>
        </div>
    </div>

    <label for="kbAlasan" class="kb-label">Alasan pengembalian</label>
    <textarea id="kbAlasan" rows="3" maxlength="1000" placeholder="Tulis alasan agar bidang tahu apa yang perlu diperbaiki"></textarea>
    <p id="kbGalat" class="kb-galat" role="alert" hidden></p>

    <div class="kb-aksi">
        <button type="button" class="kb-batal" id="kbBatal">Batal</button>
        <button type="button" class="kb-ya" id="kbYa">Kembalikan</button>
    </div>
</dialog>
</div>
@endsection

@include('laporan-kegiatan._tautan-realisasi')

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

    .pl-foto-box { margin-top: 16px; }
    .pl-foto-box h3 { margin: 0 0 8px; font-size: 15px; }
    .pl-foto-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 10px; }
    .pl-foto-item { display: block; border: 1px solid #f1e3db; border-radius: 8px; background: #fdf8f5; overflow: hidden; text-decoration: none; color: inherit; }
    .pl-foto-item img { display: block; width: 100%; height: 110px; object-fit: cover; background: #f0e2da; }
    .pl-foto-nama { padding: 6px 8px; font-size: 12px; color: #4b3830; overflow-wrap: anywhere; }
    .pl-foto-kosong { margin: 0; font-size: 13px; color: #7d6358; }

    @media (max-width: 420px) {
        .pl-aksi-bar .pl-btn,
        .pl-catatan-box .pl-btn {
            width: 100%;
        }
    }
</style>
@endpush
@push('styles')
<style>
    .pl-badge-dikembalikan { background: #fff1db; color: #8a5300; }

    .kb-dialog { position: fixed; inset: 0; margin: auto; height: fit-content; width: min(480px, calc(100vw - 24px)); box-sizing: border-box; padding: 24px; color: #3a2a22; background: #fff; border: 1px solid #f1d5c7; border-radius: 18px; box-shadow: 0 18px 48px rgba(60, 30, 15, .22); }
    .kb-dialog::backdrop { background: rgba(40, 20, 10, .45); }
    .kb-kepala { display: flex; align-items: flex-start; gap: 14px; margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px solid #f1d5c7; }
    .kb-ikon { flex: 0 0 auto; display: grid; place-items: center; width: 44px; height: 44px; border-radius: 50%; background: #fde3d6; color: #8d3812; }
    .kb-dialog h2 { margin: 0; font-size: 18px; line-height: 1.3; }
    .kb-sub { margin: 4px 0 0; font-size: 13px; color: #877368; }
    .kb-label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; }
    .kb-dialog textarea { width: 100%; box-sizing: border-box; padding: 10px 12px; font: inherit; font-size: 14px; border: 1px solid #dfb79f; border-radius: 8px; resize: vertical; }
    .kb-dialog textarea.kb-invalid { border-color: #b42318; }
    .kb-galat { margin: 6px 0 0; font-size: 13px; color: #b42318; overflow-wrap: anywhere; }
    .kb-aksi { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; margin-top: 20px; }
    .kb-batal, .kb-ya { padding: 10px 22px; font: inherit; font-size: 14px; font-weight: 600; border-radius: 10px; cursor: pointer; }
    .kb-batal { color: #8d3812; background: #fff; border: 1px solid #8d3812; }
    .kb-ya { color: #fff; background: #8d3812; border: 1px solid #8d3812; }
    .kb-batal:disabled, .kb-ya:disabled { opacity: .6; cursor: not-allowed; }
    @media (max-width: 480px) {
        .kb-dialog { padding: 18px; }
        .kb-aksi .kb-batal, .kb-aksi .kb-ya { flex: 1; }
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
        const kotakFoto = document.getElementById('kotakFoto');
        const gridFoto = document.getElementById('gridFoto');
        const pesanFoto = document.getElementById('pesanFoto');
        const btnTandaiDiperiksa = document.getElementById('btnTandaiDiperiksa');
        const btnKembalikan = document.getElementById('btnKembalikan');
        const kotakCatatanAdmin = document.getElementById('kotakCatatanAdmin');
        const formCatatanAdmin = document.getElementById('formCatatanAdmin');
        const inputCatatanAdmin = document.getElementById('inputCatatanAdmin');
        const btnKirimCatatan = document.getElementById('btnKirimCatatan');
        const pesanGalatCatatan = document.getElementById('pesanGalatCatatan');
        const pesanSuksesCatatan = document.getElementById('pesanSuksesCatatan');
        const pesanAksi = document.getElementById('pesanAksi');
        const dialogKembalikan = document.getElementById('kbDialog');
        const kbAlasan = document.getElementById('kbAlasan');
        const kbGalat = document.getElementById('kbGalat');
        const kbBatal = document.getElementById('kbBatal');
        const kbYa = document.getElementById('kbYa');

        let laporanAktif = null;

        function setStatusBadge(status) {
            detailStatus.textContent = status || '-';
            detailStatus.classList.toggle('pl-badge-diperiksa', status === 'Diperiksa');
            detailStatus.classList.toggle('pl-badge-dikembalikan', status === 'Dikembalikan');
        }

        function aturVisibilitasCatatan(status) {
            const bolehCatatan = ['Terkirim', 'Diperiksa'].includes(status);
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

        function resetFoto() {
            kotakFoto.hidden = true;
            gridFoto.replaceChildren();
            pesanFoto.hidden = true;
        }

        // B-060 AC1: foto dokumentasi tampil pada detail laporan (hanya URL internal yang dipakai).
        function tampilkanFoto(daftar) {
            resetFoto();
            kotakFoto.hidden = false;

            const foto = daftar.filter((f) => typeof f.url === 'string' && f.url.startsWith('/'));
            if (!foto.length) {
                pesanFoto.hidden = false;
                return;
            }

            const kartu = foto.map((f) => {
                const a = document.createElement('a');
                a.className = 'pl-foto-item';
                a.href = f.url;
                a.target = '_blank';
                a.rel = 'noopener';

                const img = document.createElement('img');
                img.src = f.url;
                img.alt = f.nama_file_asli || 'Foto dokumentasi';
                img.loading = 'lazy';
                img.addEventListener('error', () => {
                    const teks = document.createElement('div');
                    teks.className = 'pl-foto-nama';
                    teks.textContent = 'Foto tidak dapat dimuat.';
                    img.replaceWith(teks);
                });

                const nama = document.createElement('div');
                nama.className = 'pl-foto-nama';
                nama.textContent = f.nama_file_asli || '-';

                a.append(img, nama);
                return a;
            });

            gridFoto.replaceChildren(...kartu);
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
            pesanAksi.hidden = true;
            detailJudul.textContent = 'Memuat detail laporan...';
            setStatusBadge('');
            aturVisibilitasCatatan('');
            detailGrid.replaceChildren();
            resetFoto();
            document.getElementById('kotakRealisasi').replaceChildren();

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

                tampilkanFoto(Array.isArray(data.foto) ? data.foto : []);
                document.getElementById('kotakRealisasi').replaceChildren(kotakTautanRealisasi(l.id_laporan_kegiatan));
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

        function resetDialogKembalikan() {
            kbAlasan.value = '';
            kbAlasan.classList.remove('kb-invalid');
            kbGalat.hidden = true;
            kbYa.disabled = false;
            kbBatal.disabled = false;
            kbYa.textContent = 'Kembalikan';
        }

        btnKembalikan.addEventListener('click', () => {
            if (!laporanAktif || laporanAktif.status !== 'Terkirim') return;
            resetDialogKembalikan();
            dialogKembalikan.showModal();
            kbAlasan.focus();
        });

        kbBatal.addEventListener('click', () => dialogKembalikan.close());
        dialogKembalikan.addEventListener('cancel', (e) => { if (kbYa.disabled) e.preventDefault(); });

        kbYa.addEventListener('click', async () => {
            if (!laporanAktif) return;

            const alasan = kbAlasan.value.trim();
            if (!alasan) {
                kbAlasan.classList.add('kb-invalid');
                kbGalat.textContent = 'Alasan pengembalian wajib diisi.';
                kbGalat.hidden = false;
                kbAlasan.focus();
                return;
            }

            kbYa.disabled = true;
            kbBatal.disabled = true;
            kbYa.textContent = 'Memproses...';

            try {
                const res = await fetch(`/api/pemeriksaan-laporan/${laporanAktif.id_laporan_kegiatan}/kembalikan`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ catatan: alasan }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.pesan || 'Gagal mengembalikan laporan.');

                dialogKembalikan.close();
                laporanAktif.status = 'Dikembalikan';
                setStatusBadge('Dikembalikan');
                aturVisibilitasCatatan('Dikembalikan');
                btnTandaiDiperiksa.disabled = true;
                btnKembalikan.disabled = true;
                pesanAksi.textContent = data.pesan || 'Laporan berhasil dikembalikan.';
                pesanAksi.hidden = false;
                muatAntrean();
            } catch (err) {
                kbGalat.textContent = err.message || 'Gagal mengembalikan laporan.';
                kbGalat.hidden = false;
                kbYa.disabled = false;
                kbBatal.disabled = false;
                kbYa.textContent = 'Kembalikan';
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