@extends('layouts.bidang')

@section('title', 'Laporan Kegiatan')

@section('content')
<div class="content bidang-page lk-page">

    <div class="kartu-besar">
    @include('partials.kartu-besar')
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>Laporan Kegiatan</h1>
                <p>Isi laporan kegiatan bidang Anda. Laporan tersimpan sebagai Draf.</p>
            </div>
        </div>
    </div>

    <div class="bidang-alert bidang-alert-sukses" id="lkSukses" role="status" hidden></div>
    <div class="bidang-alert" id="lkGalat" role="alert" hidden></div>

    <form class="akun-form pk-form" id="lkForm" novalidate
          data-formulir="{{ route('api.laporan-kegiatan.formulir') }}"
          data-daftar="{{ route('api.laporan-kegiatan.index') }}"
          data-simpan="{{ route('api.laporan-kegiatan.store') }}">
        @csrf

        <div class="akun-form-judul">
            <h2><i></i> Isi Laporan Kegiatan</h2>
            <span>* Kolom wajib diisi</span>
        </div>

        <div class="akun-field" data-field="id_kegiatan">
            <label for="id_kegiatan">Kegiatan <em>*</em></label>
            <div class="akun-input">
                <select id="id_kegiatan" name="id_kegiatan">
                    <option value="">-- Pilih Kegiatan --</option>
                </select>
            </div>
            <p class="akun-hint" id="lkKosongKegiatan" hidden>Belum ada kegiatan pada program kerja bidang Anda.</p>
            <p class="akun-error" hidden></p>
        </div>

        <div class="akun-field" data-field="judul_kegiatan">
            <label for="judul_kegiatan"><span data-label="judul_kegiatan">Judul Kegiatan</span> <em>*</em></label>
            <div class="akun-input">
                <input type="text" id="judul_kegiatan" name="judul_kegiatan" maxlength="255">
            </div>
            <p class="akun-error" hidden></p>
        </div>

        <div class="akun-field" data-field="tanggal_kegiatan">
            <label for="tanggal_kegiatan"><span data-label="tanggal_kegiatan">Tanggal Kegiatan</span> <em>*</em></label>
            <div class="akun-input">
                <input type="date" id="tanggal_kegiatan" name="tanggal_kegiatan">
            </div>
            <p class="akun-error" hidden></p>
        </div>

        <div class="akun-field" data-field="penjelasan_singkat">
            <label for="penjelasan_singkat"><span data-label="penjelasan_singkat">Penjelasan Singkat</span> <em>*</em></label>
            <div class="akun-input">
                <textarea id="penjelasan_singkat" name="penjelasan_singkat" rows="5" maxlength="2000"></textarea>
            </div>
            <p class="akun-hint" id="lkHitung"></p>
            <p class="akun-error" hidden></p>
        </div>

        <div class="akun-field">
            <label><span data-label="dokumentasi">Dokumentasi</span></label>
            <div class="lk-slot">Unggah dokumentasi belum tersedia.</div>
        </div>

        <div class="akun-form-aksi">
            <button type="submit" class="akun-btn-simpan" id="lkSimpan" disabled>Simpan sebagai Draf</button>
        </div>
    </form>
    </div>

    <div class="bidang-card program-daftar-card">
        <div class="program-card-heading">
            <div>
                <h2>Daftar Laporan Bidang Saya</h2>
                <p>Laporan kegiatan yang sudah tersimpan.</p>
            </div>
        </div>

        <div class="bidang-table-wrapper lk-gulir">
            <table class="bidang-table program-table lk-tabel">
                <thead>
                    <tr>
                        <th>JUDUL</th>
                        <th>KEGIATAN</th>
                        <th>TANGGAL</th>
                        <th>PENJELASAN</th>
                        <th>STATUS</th>
                    </tr>
                </thead>
                <tbody id="lkBaris">
                    <tr><td colspan="5" class="bidang-kosong">Memuat data...</td></tr>
                </tbody>
            </table>
        </div>

        <div class="lk-halaman" id="lkHalaman" hidden>
            <button type="button" id="lkSebelum">‹ Sebelumnya</button>
            <span id="lkInfo"></span>
            <button type="button" id="lkLanjut">Selanjutnya ›</button>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .lk-page [hidden] { display: none !important; }
    .lk-page .akun-form { margin-bottom: 20px; }
    .lk-page .akun-input textarea { width: 100%; resize: vertical; }
    .lk-slot { padding: 18px; text-align: center; font-size: 13px; color: #75645A; border: 1px dashed #D9C8BC; border-radius: 10px; }
    .lk-gulir { overflow-x: auto; }
    .lk-tabel { width: 100%; min-width: 720px; }
    .lk-tabel td { overflow-wrap: anywhere; vertical-align: top; }
    .lk-status { display: inline-block; padding: 4px 10px; font-size: 12px; font-weight: 600; color: #7d4328; background: #fdf1ea; border-radius: 999px; white-space: nowrap; }
    .lk-halaman { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 10px; padding: 14px; font-size: 13px; }
    .lk-halaman button { padding: 8px 12px; font: inherit; background: #fff; border: 1px solid #D9C8BC; border-radius: 8px; cursor: pointer; }
    .lk-halaman button:disabled { opacity: .5; cursor: default; }
</style>
@endpush

@push('scripts')
<script>
(() => {
    const form = document.getElementById('lkForm');
    const simpan = document.getElementById('lkSimpan');
    const sukses = document.getElementById('lkSukses');
    const galat = document.getElementById('lkGalat');
    const pilih = document.getElementById('id_kegiatan');
    const penjelasan = document.getElementById('penjelasan_singkat');
    const baris = document.getElementById('lkBaris');
    const halaman = document.getElementById('lkHalaman');
    const sebelum = document.getElementById('lkSebelum');
    const lanjut = document.getElementById('lkLanjut');
    let halamanKini = 1;
    let timerSukses;

    const tanggal = (t) => {
        const [y, m, d] = String(t || '').slice(0, 10).split('-');
        return d ? `${d}-${m}-${y}` : '-';
    };

    const pesan = (el, teks) => {
        el.textContent = teks;
        el.hidden = !teks;
    };

    async function ambil(url, opsi = {}) {
        const res = await fetch(url, { credentials: 'same-origin', ...opsi, headers: { Accept: 'application/json', ...(opsi.headers || {}) } });
        const data = await res.json().catch(() => ({}));
        return { res, data };
    }

    function hitung() {
        document.getElementById('lkHitung').textContent = `${penjelasan.value.length} / ${penjelasan.maxLength} karakter`;
    }

    function bersihkanGalat() {
        form.querySelectorAll('[data-field]').forEach((f) => {
            f.classList.remove('has-error');
            pesan(f.querySelector('.akun-error'), '');
        });
    }

    function tampilGalatKolom(errors) {
        Object.entries(errors).forEach(([kunci, daftar]) => {
            const f = form.querySelector(`[data-field="${kunci}"]`);
            if (!f) return;
            f.classList.add('has-error');
            pesan(f.querySelector('.akun-error'), daftar[0]);
        });
    }

    async function muatFormulir() {
        try {
            const { res, data } = await ambil(form.dataset.formulir);
            if (!res.ok) throw new Error(data.pesan || 'Formulir belum bisa dimuat.');

            data.kolom.forEach((k) => {
                const label = form.querySelector(`[data-label="${k.kunci}"]`);
                if (label) label.textContent = k.label;
            });
            data.kegiatan.forEach((k) => {
                pilih.add(new Option(`${k.nama_kegiatan} (${k.nama_program}, ${tanggal(k.tanggal_mulai)})`, k.id_kegiatan));
            });
            penjelasan.maxLength = data.batas_penjelasan;
            document.getElementById('tanggal_kegiatan').max = data.tanggal_maks;
            document.getElementById('lkKosongKegiatan').hidden = data.kegiatan.length > 0;
            simpan.disabled = data.kegiatan.length === 0;
            hitung();
        } catch (e) {
            pesan(galat, e.message || 'Formulir belum bisa dimuat.');
        }
    }

    function barisKosong(teks) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 5;
        td.className = 'bidang-kosong';
        td.textContent = teks;
        tr.append(td);
        baris.replaceChildren(tr);
    }

    async function muatDaftar(nomor = 1) {
        try {
            const { res, data } = await ambil(`${form.dataset.daftar}?page=${nomor}`);
            if (!res.ok) throw new Error(data.pesan || 'Daftar laporan belum bisa dimuat.');

            halamanKini = data.current_page;
            halaman.hidden = data.last_page <= 1;
            sebelum.disabled = data.current_page <= 1;
            lanjut.disabled = data.current_page >= data.last_page;
            document.getElementById('lkInfo').textContent = `Halaman ${data.current_page} dari ${data.last_page}`;

            if (!data.data.length) return barisKosong('Belum ada laporan kegiatan.');

            baris.replaceChildren(...data.data.map((l) => {
                const tr = document.createElement('tr');
                [l.judul_kegiatan, l.nama_kegiatan, tanggal(l.tanggal_kegiatan), l.penjelasan_singkat].forEach((isi) => {
                    const td = document.createElement('td');
                    td.textContent = isi;
                    tr.append(td);
                });
                const td = document.createElement('td');
                const label = document.createElement('span');
                label.className = 'lk-status';
                label.textContent = l.status;
                td.append(label);
                tr.append(td);
                return tr;
            }));
        } catch (e) {
            barisKosong(e.message || 'Daftar laporan belum bisa dimuat.');
        }
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        bersihkanGalat();
        clearTimeout(timerSukses);
        pesan(sukses, '');
        pesan(galat, '');
        simpan.disabled = true;

        try {
            const token = form.querySelector('[name="_token"]').value;
            const isian = Object.fromEntries(new FormData(form));
            delete isian._token;

            const { res, data } = await ambil(form.dataset.simpan, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify(isian),
            });

            if (res.status === 422) {
                tampilGalatKolom(data.errors || {});
                pesan(galat, 'Periksa kembali isian Anda.');
            } else if (res.status === 419 || res.status === 401) {
                pesan(galat, 'Sesi berakhir. Salin isian Anda, lalu muat ulang halaman.');
            } else if (!res.ok) {
                pesan(galat, data.pesan || 'Laporan belum bisa disimpan.');
            } else {
                form.reset();
                hitung();
                pesan(sukses, data.pesan);
                clearTimeout(timerSukses);
                timerSukses = setTimeout(() => pesan(sukses, ''), 8000);
                await muatDaftar(1);
            }
        } catch (e) {
            pesan(galat, 'Laporan belum bisa disimpan. Periksa koneksi Anda.');
        } finally {
            simpan.disabled = false;
        }
    });

    penjelasan.addEventListener('input', hitung);
    sebelum.addEventListener('click', () => muatDaftar(halamanKini - 1));
    lanjut.addEventListener('click', () => muatDaftar(halamanKini + 1));

    muatFormulir();
    muatDaftar();
})();
</script>
@endpush