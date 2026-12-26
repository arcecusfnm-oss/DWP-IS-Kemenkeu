{{-- T-134 (B-097, US-189): halaman Data Vendor, hanya Bendahara.
     Data dari GET dan POST /api/vendor (T-133). Formulir Ubah Vendor (T-139) memakai
     PUT /api/vendor/{id} dan dapat ditambahkan sebagai kolom Aksi pada tabel. --}}
@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Data Vendor')

@push('styles')
    <style>
        .ven-kartu { background: #fff; border: 1px solid #f1dfd5; border-radius: 16px; padding: 24px; }
        .ven-kepala h1 { margin: 0; color: var(--coklat-tua); font-family: "Gelasio", serif; font-size: 28px; }
        .ven-kepala p { margin: 8px 0 0; color: var(--coklat); font-size: 14px; line-height: 1.6; }
        .ven-kartu h2 { margin: 0 0 4px; font-size: 18px; color: var(--ink); }
        .ven-sub { margin: 0 0 16px; color: var(--coklat); font-size: 13px; line-height: 1.5; }

        .ven-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; align-items: start; }
        .ven-kolom { min-width: 0; }
        .ven-kolom label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; }
        .ven-kolom input { width: 100%; min-height: 44px; padding: 10px 12px; border: 1px solid #d9c3b8; border-radius: 8px;
            background: #fff; color: var(--ink); font: inherit; font-size: 14px; }
        .ven-kolom [aria-invalid="true"] { border-color: #b3211b; }
        .ven-galat { margin-top: 6px; color: #b3211b; font-size: 13px; }
        .ven-aksi { grid-column: 1 / -1; }
        .ven-aksi-tombol { display: flex; gap: 10px; flex-wrap: wrap; }
        .ven-tabel .ven-tombol { min-height: 36px; padding: 0 12px; width: auto; }
        .ven-edit-panel { margin-top: 16px; }
        .ven-tombol { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 0 20px;
            border-radius: 8px; background: var(--utama, #f4b99a); color: var(--utama-teks, #3b2a25); font-size: 14px; font-weight: 600; }
        .ven-tombol:hover:not(:disabled) { background: var(--utama-hover, #eeab88); }
        .ven-tombol:disabled { opacity: .6; cursor: wait; }
        .ven-halaman :is(button, input):focus-visible { outline: 3px solid #9a3f1d; outline-offset: 1px; }

        .ven-pesan { padding: 12px 14px; margin-bottom: 16px; border-radius: 8px; background: #fdf1ea; color: var(--coklat-tua); font-size: 14px; }
        .ven-pesan.sukses { background: #e6f4ea; color: #155c2c; }
        .ven-pesan.galat { background: #fdecea; color: #8f1d18; }
        .ven-pesan button { margin-left: 8px; font-weight: 600; text-decoration: underline; }

        .ven-tabel { width: 100%; border-collapse: collapse; font-size: 14px; table-layout: fixed; }
        .ven-tabel :is(th, td) { padding: 14px 12px; text-align: left; overflow-wrap: anywhere; vertical-align: top; }
        .ven-tabel thead th { background: #fbd9c8; font-size: 12px; }
        .ven-tabel tbody :is(th, td) { border-bottom: 1px solid #f1dfd5; }
        .ven-tabel tbody tr:last-child :is(th, td) { border-bottom: 0; }

        @media (max-width: 640px) {
            .content.ven-halaman { padding: 12px; gap: 12px; }
            .ven-kartu { padding: 16px; }
            .ven-kepala h1 { font-size: 23px; }
            .ven-form { grid-template-columns: minmax(0, 1fr); }
            .ven-tombol { width: 100%; }
            .ven-tabel :is(th, td) { padding: 12px 6px; }
        }
    </style>
@endpush

@section('content')
    <div class="content ven-halaman">
        <div class="ven-kartu ven-kepala">
            <h1>Data Vendor</h1>
            <p>Vendor yang tersimpan dapat dipilih saat mencatat pengeluaran.</p>
        </div>

        <section class="ven-kartu" aria-labelledby="venTambahJudul">
            <h2 id="venTambahJudul">Tambah Vendor</h2>
            <p class="ven-sub">Nama dan kontak wajib diisi.</p>

            <div class="ven-pesan" id="venPesanSimpan" role="status" tabindex="-1" hidden></div>

            <form class="ven-form" id="venForm" novalidate>
                <div class="ven-kolom">
                    <label for="venNama">Nama vendor</label>
                    <input type="text" id="venNama" name="nama_vendor" maxlength="150" autocomplete="off"
                        aria-describedby="venGalatNama">
                    <p class="ven-galat" id="venGalatNama" data-galat="nama_vendor" hidden></p>
                </div>

                <div class="ven-kolom">
                    <label for="venKontak">Kontak</label>
                    <input type="text" id="venKontak" name="kontak" maxlength="100" autocomplete="off"
                        placeholder="Nomor telepon atau email" aria-describedby="venGalatKontak">
                    <p class="ven-galat" id="venGalatKontak" data-galat="kontak" hidden></p>
                </div>

                <div class="ven-aksi">
                    <button type="submit" class="ven-tombol" id="venSimpan">Simpan Vendor</button>
                </div>
            </form>
        </section>

        <section class="ven-kartu" aria-labelledby="venDaftarJudul">
            <h2 id="venDaftarJudul">Daftar Vendor</h2>
            <p class="ven-sub" id="venJumlah" aria-live="polite">Memuat vendor…</p>

            <div class="ven-pesan" id="venPesanDaftar" role="status" hidden></div>

            <table class="ven-tabel" id="venTabel" hidden>
                <thead>
                    <tr>
                        <th scope="col">Nama vendor</th>
                        <th scope="col">Kontak</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody id="venIsi"></tbody>
            </table>

            <section class="ven-kartu ven-edit-panel" id="venEditPanel"
                aria-labelledby="venEditJudul" hidden>
                <h2 id="venEditJudul">Ubah Vendor</h2>
                <p class="ven-sub">Perbarui nama atau kontak vendor yang dipilih.</p>

                <div class="ven-pesan" id="venPesanEdit" role="status" tabindex="-1" hidden></div>

                <form class="ven-form" id="venEditForm" novalidate>
                    <div class="ven-kolom">
                        <label for="venEditNama">Nama vendor</label>
                        <input type="text" id="venEditNama" name="nama_vendor"
                            maxlength="150" autocomplete="off"
                            aria-describedby="venEditGalatNama">
                        <p class="ven-galat" id="venEditGalatNama"
                            data-galat-edit="nama_vendor" hidden></p>
                    </div>

                    <div class="ven-kolom">
                        <label for="venEditKontak">Kontak</label>
                        <input type="text" id="venEditKontak" name="kontak"
                            maxlength="100" autocomplete="off"
                            placeholder="Nomor telepon atau email"
                            aria-describedby="venEditGalatKontak">
                        <p class="ven-galat" id="venEditGalatKontak"
                            data-galat-edit="kontak" hidden></p>
                    </div>

                    <div class="ven-aksi ven-aksi-tombol">
                        <button type="submit" class="ven-tombol" id="venEditSimpan">
                            Simpan Perubahan
                        </button>
                        <button type="button" class="ven-tombol" id="venEditBatal">
                            Batal
                        </button>
                    </div>
                </form>
            </section>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const URL_VENDOR = "{{ route('api.vendor.index', [], false) }}";
            const URL_UPDATE = "{{ url('/api/vendor') }}";
            const URL_MASUK = "{{ route('login', [], false) }}";
            const TOKEN = "{{ csrf_token() }}";
            const KOLOM = { nama_vendor: 'Nama vendor wajib diisi.', kontak: 'Kontak wajib diisi.' };

            const el = (id) => document.getElementById(id);
            const form = el('venForm');
            const formEdit = el('venEditForm');
            let vendorAktif = null;

            const buat = (tag, teks) => {
                const e = document.createElement(tag);
                e.textContent = teks; // textContent: data tidak pernah menjadi HTML
                return e;
            };

            const pesan = (kotak, teks, jenis = '') => {
                kotak.hidden = !teks;
                kotak.className = `ven-pesan ${jenis}`;
                kotak.textContent = teks ?? '';
            };

            const kabar = (teks, jenis) => {
                pesan(el('venPesanSimpan'), teks, jenis);
                if (teks) el('venPesanSimpan').focus();
            };

            const galat = (kolom, teks) => {
                const p = form.querySelector(`[data-galat="${kolom}"]`);
                p.hidden = !teks;
                p.textContent = teks ?? '';
                form.elements[kolom].setAttribute('aria-invalid', teks ? 'true' : 'false');
            };

            const fokusGalat = () => {
                const salah = form.querySelector('[aria-invalid="true"]');
                salah?.focus();
                return Boolean(salah);
            };

            const baris = (v) => {
                const tr = document.createElement('tr');
                const nama = buat('th', v.nama_vendor);
                nama.scope = 'row';
                const kontak = buat('td', v.kontak);
                const kolomAksi = document.createElement('td');
                const tombolEdit = buat('button', 'Edit');
                tombolEdit.type = 'button';
                tombolEdit.className = 'ven-tombol';
                tombolEdit.addEventListener('click', () => bukaEdit(v));
                kolomAksi.append(tombolEdit);

                tr.append(nama, kontak, kolomAksi);
                return tr;
            };

            const galatEdit = (kolom, teks) => {
                const p = formEdit.querySelector(`[data-galat-edit="${kolom}"]`);
                p.hidden = !teks;
                p.textContent = teks ?? '';
                formEdit.elements[kolom].setAttribute('aria-invalid', teks ? 'true' : 'false');
            };

            const bersihkanEdit = () => {
                ['nama_vendor', 'kontak'].forEach((k) => galatEdit(k, null));
                pesan(el('venPesanEdit'), null);
            };

            const bukaEdit = (vendor) => {
                vendorAktif = vendor.id_vendor;
                formEdit.elements.nama_vendor.value = vendor.nama_vendor ?? '';
                formEdit.elements.kontak.value = vendor.kontak ?? '';
                bersihkanEdit();
                el('venEditPanel').hidden = false;
                el('venEditNama').focus();
                el('venEditPanel').scrollIntoView({ behavior: 'smooth', block: 'start' });
            };

            const tutupEdit = () => {
                el('venEditPanel').hidden = true;
                formEdit.reset();
                bersihkanEdit();
                vendorAktif = null;
            };

            el('venEditBatal').addEventListener('click', tutupEdit);

            formEdit.addEventListener('submit', async (e) => {
                e.preventDefault();

                if (vendorAktif === null || el('venEditSimpan').disabled) return;

                bersihkanEdit();

                const kolomWajib = {
                    nama_vendor: 'Nama vendor wajib diisi.',
                    kontak: 'Kontak wajib diisi.',
                };

                Object.entries(kolomWajib).forEach(([k, teks]) => {
                    galatEdit(k, formEdit.elements[k].value.trim() ? null : teks);
                });

                const salah = formEdit.querySelector('[aria-invalid="true"]');
                if (salah) {
                    salah.focus();
                    return;
                }

                el('venEditSimpan').disabled = true;
                el('venEditSimpan').textContent = 'Menyimpan…';

                try {
                    const r = await fetch(
                        `${URL_UPDATE}/${encodeURIComponent(vendorAktif)}`,
                        {
                            method: 'PUT',
                            body: new FormData(formEdit),
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': TOKEN,
                            },
                        }
                    );

                    const hasil = await r.json().catch(() => ({}));

                    if (r.status === 422) {
                        Object.keys(kolomWajib).forEach((k) => {
                            galatEdit(k, hasil.errors?.[k]?.[0]);
                        });

                        formEdit.querySelector('[aria-invalid="true"]')?.focus();
                    } else if (r.status === 401 || r.status === 419) {
                        pesan(
                            el('venPesanEdit'),
                            'Sesi Anda sudah berakhir. Muat ulang halaman, lalu coba lagi.',
                            'galat'
                        );
                        el('venPesanEdit').focus();
                    } else if (!r.ok) {
                        pesan(
                            el('venPesanEdit'),
                            hasil.pesan ?? 'Vendor belum bisa diperbarui. Silakan coba lagi.',
                            'galat'
                        );
                        el('venPesanEdit').focus();
                    } else {
                        tutupEdit();
                        await muat();
                        pesan(
                            el('venPesanDaftar'),
                            hasil.pesan ?? 'Data vendor berhasil diperbarui.',
                            'sukses'
                        );
                    }
                } catch {
                    pesan(
                        el('venPesanEdit'),
                        'Perubahan vendor belum bisa dikirim. Periksa koneksi, lalu coba lagi.',
                        'galat'
                    );
                    el('venPesanEdit').focus();
                } finally {
                    el('venEditSimpan').disabled = false;
                    el('venEditSimpan').textContent = 'Simpan Perubahan';
                }
            });

            const muat = async () => {
                try {
                    const r = await fetch(URL_VENDOR, { headers: { Accept: 'application/json' } });
                    if (r.status === 401) {
                        location.href = URL_MASUK;
                        return;
                    }
                    if (!r.ok) throw new Error(String(r.status));
                    const hasil = await r.json();

                    pesan(el('venPesanDaftar'), hasil.pesan);
                    el('venJumlah').textContent = `${hasil.total} vendor`;
                    el('venIsi').replaceChildren(...hasil.data.map(baris));
                    el('venTabel').hidden = hasil.total === 0;
                } catch {
                    el('venJumlah').textContent = '';
                    el('venTabel').hidden = true;
                    pesan(el('venPesanDaftar'), 'Daftar vendor belum bisa dimuat.', 'galat');
                    const ulang = buat('button', 'Coba lagi');
                    ulang.type = 'button';
                    ulang.addEventListener('click', muat);
                    el('venPesanDaftar').append(ulang);
                }
            };

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (el('venSimpan').disabled) return;
                kabar(null);

                // Pemeriksaan awal; penentunya tetap validasi di server.
                Object.entries(KOLOM).forEach(([k, teks]) => galat(k, form.elements[k].value.trim() ? null : teks));
                if (fokusGalat()) return;

                el('venSimpan').disabled = true;
                el('venSimpan').textContent = 'Menyimpan…';

                try {
                    const r = await fetch(URL_VENDOR, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': TOKEN },
                    });
                    const hasil = await r.json().catch(() => ({}));

                    if (r.status === 422) {
                        Object.keys(KOLOM).forEach((k) => galat(k, hasil.errors?.[k]?.[0]));
                        fokusGalat();
                    } else if (r.status === 401 || r.status === 419) {
                        kabar('Sesi Anda sudah berakhir. Muat ulang halaman, lalu coba lagi.', 'galat');
                    } else if (!r.ok) {
                        kabar(hasil.pesan ?? 'Vendor belum bisa disimpan. Silakan coba lagi.', 'galat');
                    } else {
                        form.reset();
                        kabar(hasil.pesan, 'sukses');
                        await muat();
                    }
                } catch {
                    kabar('Vendor belum bisa dikirim. Periksa koneksi, lalu coba lagi.', 'galat');
                } finally {
                    el('venSimpan').disabled = false;
                    el('venSimpan').textContent = 'Simpan Vendor';
                }
            });

            muat();
        })();
    </script>
@endpush
