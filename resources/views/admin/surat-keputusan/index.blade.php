{{-- T-076 (B-128): formulir pencatatan SK dan daftar SK.
     Data dari SuratKeputusanController (T-075):
     GET  api.surat-keputusan.index -> { data: [{ id_surat_keputusan, nomor_sk, tanggal, perihal, status_penetapan }] }
     POST api.surat-keputusan.store -> 201 { pesan } | 422 { errors } --}}
@extends('layouts.admin')

@section('title', 'Surat Keputusan')

@push('styles')
    <style>
        .sk-panel { background: #fff; border: 1px solid #f1d5c7; border-radius: 12px; padding: 20px; margin-bottom: 20px; min-width: 0; }
        .sk-panel h2 { margin: 0 0 16px; font-size: 18px; color: #3a2a22; }
        .sk-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 16px; }
        .sk-isian label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #3a2a22; }
        .sk-isian input, .sk-isian select, .sk-cari {
            width: 100%; height: 42px; padding: 0 12px; box-sizing: border-box; font: inherit; color: #3a2a22;
            background: #fff; border: 1px solid #e6c9ba; border-radius: 8px;
        }
        .sk-isian input:focus, .sk-isian select:focus, .sk-cari:focus { outline: 2px solid #c2653d; outline-offset: 1px; }
        .sk-isian [aria-invalid="true"] { border-color: #b42318; }
        .sk-galat { margin: 6px 0 0; font-size: 13px; color: #b42318; }
        .sk-wajib { color: #b42318; }
        .sk-aksi { display: flex; justify-content: flex-end; margin-top: 16px; }
        .sk-tombol { min-height: 42px; padding: 0 20px; font: inherit; font-weight: 600; color: #fff; background: #8d3812; border: 0; border-radius: 8px; cursor: pointer; }
        .sk-tombol:disabled { opacity: .6; cursor: wait; }
        .sk-pesan { margin: 0 0 14px; padding: 12px 16px; color: #20491a; background: #e8f3e5; border: 1px solid #b9d9b2; border-radius: 8px; }
        .sk-pesan.galat { color: #8d3812; background: #fdf1ea; border-color: #f1d5c7; }
        .sk-kepala-daftar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px; }
        .sk-kepala-daftar h2 { margin: 0; }
        .sk-cari { max-width: 300px; }
        .sk-tabel-wrap { overflow-x: auto; }
        .sk-tabel { width: 100%; min-width: 640px; }
        .sk-kosong { padding: 28px 12px; text-align: center; color: #75665c; }

        @media (max-width: 640px) {
            .sk-panel { padding: 14px; }
            .sk-grid { grid-template-columns: minmax(0, 1fr); }
            .sk-tombol { width: 100%; }
            .sk-cari { max-width: none; }
        }
    </style>
@endpush

@section('content')
    <div class="content akun-page">
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div>
                    <h1>Surat Keputusan</h1>
                    <p>Catat surat keputusan (SK) dan lihat daftar pencatatannya.
                        <a href="{{ route('surat.index') }}">Kembali ke Daftar Surat</a></p>
                </div>
            </div>
        </div>

        <div class="sk-pesan" id="skPesan" role="status" hidden></div>

        <section class="sk-panel">
            <h2>Catat SK Baru</h2>
            <form id="skForm" method="POST" action="{{ route('api.surat-keputusan.store') }}" novalidate>
                @csrf
                <div class="sk-grid">
                    <div class="sk-isian">
                        <label for="nomor_sk">Nomor SK <span class="sk-wajib">*</span></label>
                        <input type="text" id="nomor_sk" name="nomor_sk" maxlength="100" required>
                        <p class="sk-galat" data-galat="nomor_sk" hidden></p>
                    </div>
                    <div class="sk-isian">
                        <label for="tanggal">Tanggal <span class="sk-wajib">*</span></label>
                        <input type="date" id="tanggal" name="tanggal" required>
                        <p class="sk-galat" data-galat="tanggal" hidden></p>
                    </div>
                    <div class="sk-isian">
                        <label for="perihal">Perihal <span class="sk-wajib">*</span></label>
                        <input type="text" id="perihal" name="perihal" maxlength="255" required>
                        <p class="sk-galat" data-galat="perihal" hidden></p>
                    </div>
                    <div class="sk-isian">
                        <label for="status_penetapan">Penetapan <span class="sk-wajib">*</span></label>
                        <select id="status_penetapan" name="status_penetapan" required>
                            <option value="">Pilih penetapan</option>
                            <option value="sudah">Sudah</option>
                            <option value="belum">Belum</option>
                            <option value="batal">Batal</option>
                        </select>
                        <p class="sk-galat" data-galat="status_penetapan" hidden></p>
                    </div>
                </div>
                <div class="sk-aksi">
                    <button type="submit" class="sk-tombol" id="skSimpan">Simpan SK</button>
                </div>
            </form>
        </section>

        <section class="sk-panel">
            <div class="sk-kepala-daftar">
                <h2>Daftar SK</h2>
                <input type="search" class="sk-cari" id="skCari" maxlength="100"
                    placeholder="Cari nomor atau perihal..." aria-label="Cari nomor atau perihal SK">
            </div>
            <div class="sk-tabel-wrap">
                <table class="akun-tabel sk-tabel">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nomor SK</th>
                            <th>Tanggal</th>
                            <th>Perihal</th>
                            <th>Penetapan</th>
                        </tr>
                    </thead>
                    <tbody id="skBaris" data-sumber="{{ route('api.surat-keputusan.index') }}"></tbody>
                </table>
            </div>
            <p class="sk-kosong" id="skKosong" aria-live="polite">Memuat data...</p>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const LABEL = { sudah: 'Sudah', belum: 'Belum', batal: 'Batal' };

            const form = document.getElementById('skForm');
            const tombol = document.getElementById('skSimpan');
            const pesan = document.getElementById('skPesan');
            const cari = document.getElementById('skCari');
            const tbody = document.getElementById('skBaris');
            const kosong = document.getElementById('skKosong');

            let daftar = [];
            let gagalMuat = false;

            function tampilPesan(teks, galat = false) {
                pesan.textContent = teks;
                pesan.classList.toggle('galat', galat);
                pesan.hidden = false;
                pesan.scrollIntoView({ block: 'nearest' });
            }

            function setGalat(nama, teks) {
                const p = form.querySelector(`[data-galat="${nama}"]`);
                if (!p) return;
                p.textContent = teks;
                p.hidden = !teks;
                form.elements[nama].setAttribute('aria-invalid', teks ? 'true' : 'false');
            }

            function bersihkanGalat() {
                ['nomor_sk', 'tanggal', 'perihal', 'status_penetapan'].forEach((n) => setGalat(n, ''));
                pesan.hidden = true;
            }

            function formatTanggal(t) {
                const [y, m, d] = String(t || '').slice(0, 10).split('-');
                return d ? `${d}/${m}/${y}` : '-';
            }

            function gambar() {
                if (gagalMuat) return;

                const kata = cari.value.trim().toLowerCase();
                const hasil = daftar.filter((s) =>
                    `${s.nomor_sk}\n${s.perihal}`.toLowerCase().includes(kata));

                tbody.replaceChildren();
                hasil.forEach((s, i) => {
                    const tr = document.createElement('tr');
                    [i + 1, s.nomor_sk, formatTanggal(s.tanggal), s.perihal,
                        LABEL[s.status_penetapan] || s.status_penetapan]
                    .forEach((isi) => {
                        const td = document.createElement('td');
                        td.textContent = isi;
                        tr.append(td);
                    });
                    tbody.append(tr);
                });

                kosong.textContent = daftar.length ? 'Data tidak ditemukan' : 'Belum ada SK tercatat.';
                kosong.hidden = hasil.length > 0;
            }

            async function muat() {
                try {
                    const res = await fetch(tbody.dataset.sumber, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    daftar = (await res.json()).data || [];
                    gagalMuat = false;
                    gambar();
                } catch (e) {
                    gagalMuat = true;
                    tbody.replaceChildren();
                    kosong.textContent = 'Daftar SK gagal dimuat. Muat ulang halaman.';
                    kosong.hidden = false;
                }
            }

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                bersihkanGalat();
                tombol.disabled = true;
                tombol.textContent = 'Menyimpan...';

                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                        body: new FormData(form),
                    });
                    const body = await res.json().catch(() => ({}));

                    if (res.status === 201) {
                        form.reset();
                        cari.value = '';
                        tampilPesan(body.pesan || 'SK berhasil disimpan.');
                        await muat();
                    } else if (res.status === 422) {
                        Object.entries(body.errors || {}).forEach(([nama, isi]) => setGalat(nama, isi[0]));
                        form.querySelector('[aria-invalid="true"]')?.focus();
                    } else if (res.status === 401 || res.status === 419) {
                        tampilPesan('Sesi berakhir. Muat ulang halaman lalu coba lagi.', true);
                    } else if (res.status === 403) {
                        tampilPesan('Anda tidak memiliki akses untuk mencatat SK.', true);
                    } else {
                        tampilPesan(body.pesan || 'Data gagal disimpan. Coba lagi.', true);
                    }
                } catch (err) {
                    tampilPesan('Data gagal disimpan. Periksa koneksi lalu coba lagi.', true);
                } finally {
                    tombol.disabled = false;
                    tombol.textContent = 'Simpan SK';
                }
            });

            cari.addEventListener('input', gambar);
            muat();
        })();
    </script>
@endpush