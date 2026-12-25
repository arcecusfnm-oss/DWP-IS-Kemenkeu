{{-- T-026 (B-107, US-064): halaman Dokumen Organisasi.
     Daftar dari GET /api/dokumen, unggah ke POST /admin/dokumen/{jenis} (T-025).
     Semua peran dapat melihat dan membuka; formulir unggah hanya untuk Admin.
     Kotak cari memakai ?cari= pada endpoint yang sama (B-108, T-031).
     Hapus (Admin) lewat dialog konfirmasi ke DELETE /admin/dokumen/{id} (B-111, T-046).
     Jenis yang dapat diunggah diatur di DokumenController::halaman(). --}}
@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Dokumen')

@push('styles')
    <style>
        .dok-kartu { background: #fff; border: 1px solid #f1dfd5; border-radius: 16px; padding: 24px; }
        .dok-kepala h1 { margin: 0; color: var(--coklat-tua); font-family: "Gelasio", serif; font-size: 28px; }
        .dok-kepala p { margin: 8px 0 0; color: var(--coklat); font-size: 14px; line-height: 1.6; }
        .dok-kartu h2 { margin: 0 0 4px; font-size: 18px; color: var(--ink); }
        .dok-sub { margin: 0 0 16px; color: var(--coklat); font-size: 13px; line-height: 1.5; }

        .dok-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; align-items: start; }
        .dok-kolom { min-width: 0; }
        .dok-kolom label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; }
        .dok-kolom :is(input, select) { width: 100%; min-height: 44px; padding: 10px 12px; border: 1px solid #d9c3b8;
            border-radius: 8px; background: #fff; color: var(--ink); font: inherit; font-size: 14px; }
        .dok-kolom [aria-invalid="true"] { border-color: #b3211b; }
        .dok-bantuan { margin-top: 6px; color: var(--coklat); font-size: 12px; }
        .dok-galat { margin-top: 6px; color: #b3211b; font-size: 13px; }
        .dok-aksi { grid-column: 1 / -1; }
        .dok-tombol { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 0 20px;
            border-radius: 8px; background: var(--utama, #f4b99a); color: var(--utama-teks, #3b2a25); font-size: 14px; font-weight: 600; }
        .dok-tombol:hover:not(:disabled) { background: var(--utama-hover, #eeab88); }
        .dok-tombol:disabled { opacity: .6; cursor: wait; }
        .dok-halaman :is(a, button, input, select):focus-visible { outline: 3px solid #9a3f1d; outline-offset: 1px; }

        .dok-cari { display: flex; gap: 10px; margin-bottom: 16px; }
        .dok-cari input { flex: 1; min-width: 0; max-width: 420px; min-height: 44px; padding: 10px 12px; border: 1px solid #d9c3b8;
            border-radius: 8px; background: #fff; color: var(--ink); font: inherit; font-size: 14px; }
        .dok-hapus-cari { min-height: 44px; padding: 0 8px; color: #9a3f1d; font-size: 14px; font-weight: 600; text-decoration: underline; }

        .dok-pesan { padding: 12px 14px; margin-bottom: 16px; border-radius: 8px; background: #fdf1ea; color: var(--coklat-tua); font-size: 14px; }
        .dok-pesan.sukses { background: #e6f4ea; color: #155c2c; }
        .dok-pesan.galat { background: #fdecea; color: #8f1d18; }
        .dok-pesan button { margin-left: 8px; font-weight: 600; text-decoration: underline; }

        .dok-tabel { width: 100%; border-collapse: collapse; font-size: 14px; }
        .dok-tabel th { padding: 12px; background: #fbd9c8; text-align: left; font-size: 12px; }
        .dok-tabel td { padding: 14px 12px; border-bottom: 1px solid #f1dfd5; vertical-align: top; overflow-wrap: anywhere; }
        .dok-tabel tr:last-child td { border-bottom: 0; }
        .dok-tabel small { display: block; margin-top: 4px; color: var(--coklat); font-size: 12px; }
        .dok-jenis { display: inline-block; padding: 4px 10px; border-radius: 999px; background: #fde8dc; color: #5a2d1c;
            font-size: 12px; font-weight: 600; white-space: nowrap; }
        .dok-buka { display: inline-flex; align-items: center; min-height: 44px; margin: -12px 0; color: #9a3f1d; font-weight: 600; text-decoration: underline; }
        .dok-hapus { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; min-width: 44px; margin-left: 12px; padding: 6px 12px; border: 1px solid #b42318; border-radius: 6px; background: #fff; color: #b42318; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
        .dok-hapus:hover { background: #fdecea; }
        .dok-hapus:disabled { opacity: .6; cursor: wait; }

        .dok-dialog { width: min(460px, calc(100vw - 32px)); margin: auto; padding: 24px; border: 0; border-radius: 16px; background: #fff; color: var(--ink); }
        .dok-dialog::backdrop { background: rgba(43, 26, 20, .55); }
        .dok-dialog h2 { margin: 0 0 8px; font-family: "Gelasio", serif; font-size: 22px; color: var(--coklat-tua); }
        .dok-dialog p { margin: 0 0 20px; font-size: 14px; line-height: 1.6; overflow-wrap: anywhere; }
        .dok-dialog-aksi { display: flex; justify-content: flex-end; gap: 10px; }
        .dok-dialog-aksi button { min-height: 44px; padding: 0 20px; border: 1px solid #d9c3b8; border-radius: 8px; background: #fff; color: var(--ink); font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; }
        .dok-dialog-aksi .dok-ya { border-color: #b42318; background: #b42318; color: #fff; }
        .dok-dialog-aksi button:disabled { opacity: .6; cursor: wait; }
        .dok-dialog button:focus-visible { outline: 3px solid #9a3f1d; outline-offset: 2px; }

        /* Ponsel: setiap baris tabel menjadi kartu agar tidak perlu gulir ke samping. */
        @media (max-width: 768px) {
            .content.dok-halaman { padding: 12px; gap: 12px; }
            .dok-kartu { padding: 16px; }
            .dok-kepala h1 { font-size: 23px; }
            .dok-form { grid-template-columns: minmax(0, 1fr); }
            .dok-tombol { width: 100%; }
            .dok-cari { flex-wrap: wrap; }
            .dok-cari input { max-width: none; }
            .dok-cari .dok-tombol { width: auto; }
            .dok-hapus-cari { flex-basis: 100%; }
            .dok-tabel, .dok-tabel tbody, .dok-tabel tr, .dok-tabel td { display: block; }
            .dok-tabel thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
            .dok-tabel tr { padding: 14px 0; border-bottom: 1px solid #f1dfd5; }
            .dok-tabel tr:last-child { border-bottom: 0; }
            .dok-tabel td { padding: 4px 0; border: 0; }
            .dok-tabel td[data-label]::before { content: attr(data-label) ": "; color: var(--coklat); font-size: 12px; }
            .dok-buka { margin: 0; }
            .dok-hapus { margin-left: 12px; }
            .dok-dialog { padding: 20px; }
            .dok-dialog-aksi button { flex: 1 1 0; }
        }
    </style>
@endpush

@section('content')
    <div class="content dok-halaman">
        <div class="dok-kartu dok-kepala">
            <h1>Dokumen Organisasi</h1>
            <p>AD/ART adalah Anggaran Dasar dan Anggaran Rumah Tangga, yaitu aturan dasar organisasi,
                bukan anggaran keuangan.</p>
        </div>

        @if ($bolehUnggah)
            <section class="dok-kartu" aria-labelledby="dokUnggahJudul">
                <h2 id="dokUnggahJudul">Unggah Dokumen</h2>
                <p class="dok-sub">Dokumen yang diunggah dapat dilihat oleh semua pengguna sistem.</p>

                <div class="dok-pesan" id="dokPesanUnggah" role="status" tabindex="-1" hidden></div>

                <form class="dok-form" id="dokForm" novalidate>
                    <div class="dok-kolom">
                        <label for="dokJenis">Jenis dokumen</label>
                        <select id="dokJenis">
                            @foreach ($jenisUnggah as $kode => $jenis)
                                <option value="{{ $kode }}" data-format="{{ implode(',', $jenis['format']) }}">{{ $jenis['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="dok-kolom">
                        <label for="dokJudul">Judul dokumen</label>
                        <input type="text" id="dokJudul" name="judul" maxlength="255" autocomplete="off"
                            aria-describedby="dokGalatJudul">
                        <p class="dok-galat" id="dokGalatJudul" data-galat="judul" hidden></p>
                    </div>

                    <div class="dok-kolom">
                        <label for="dokBerkas">Berkas</label>
                        <input type="file" id="dokBerkas" name="berkas" aria-describedby="dokBantuan dokGalatBerkas">
                        <p class="dok-bantuan" id="dokBantuan"></p>
                        <p class="dok-galat" id="dokGalatBerkas" data-galat="berkas" hidden></p>
                    </div>

                    <div class="dok-aksi">
                        <button type="submit" class="dok-tombol" id="dokKirim">Unggah</button>
                    </div>
                </form>
            </section>
        @endif

        <section class="dok-kartu" aria-labelledby="dokDaftarJudul">
            <h2 id="dokDaftarJudul">Daftar Dokumen</h2>
            <p class="dok-sub" id="dokJumlah" aria-live="polite">Memuat dokumen…</p>

            <form class="dok-cari" id="dokCariForm" role="search">
                <input type="search" id="dokCari" maxlength="100" autocomplete="off"
                    placeholder="Cari judul dokumen" aria-label="Cari judul dokumen">
                <button type="submit" class="dok-tombol">Cari</button>
                <button type="button" class="dok-hapus-cari" id="dokHapusCari" hidden>Tampilkan semua</button>
            </form>

            <div class="dok-pesan" id="dokPesanDaftar" role="status" tabindex="-1" hidden></div>

            <table class="dok-tabel" id="dokTabel" hidden>
                <thead>
                    <tr>
                        <th scope="col">Judul</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Pengunggah</th>
                        <th scope="col">Tanggal unggah</th>
                        <th scope="col">Berkas</th>
                    </tr>
                </thead>
                <tbody id="dokIsi"></tbody>
            </table>
        </section>

        @if ($bolehUnggah)
            <dialog class="dok-dialog" id="dokDialog" aria-labelledby="dokDialogJudul" aria-describedby="dokDialogTeks">
                <h2 id="dokDialogJudul">Hapus dokumen?</h2>
                <p id="dokDialogTeks"></p>
                <div class="dok-dialog-aksi">
                    <button type="button" id="dokBatal" autofocus>Batal</button>
                    <button type="button" class="dok-ya" id="dokYa">Hapus</button>
                </div>
            </dialog>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const URL_DAFTAR = "{{ route('api.dokumen.index', [], false) }}";
            const URL_UNGGAH = "{{ route('admin.dokumen.store', ['jenis' => '__JENIS__'], false) }}";
            const URL_HAPUS = "{{ route('admin.dokumen.hapus', ['id' => '__ID__'], false) }}";
            const URL_MASUK = "{{ route('login', [], false) }}";
            const BOLEH_HAPUS = @json($bolehUnggah);
            const TOKEN = "{{ csrf_token() }}";
            const MAKS_BYTE = 5 * 1024 * 1024; // sama dengan DokumenController::BATAS_KB

            const el = (id) => document.getElementById(id);
            const buat = (tag, kelas, teks) => {
                const e = document.createElement(tag);
                if (kelas) e.className = kelas;
                if (teks !== undefined) e.textContent = teks; // textContent: data tidak pernah menjadi HTML
                return e;
            };

            const pesan = (kotak, teks, jenis = '') => {
                kotak.hidden = !teks;
                kotak.className = `dok-pesan ${jenis}`;
                kotak.textContent = teks ?? '';
            };

            // Waktu di basis data tersimpan UTC; ditampilkan dalam WIB.
            const waktu = (t) => new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit',
            }).format(new Date(t.replace(' ', 'T') + 'Z')) + ' WIB';

            const ukuran = (b) => b < 1024 * 1024
                ? `${Math.max(1, Math.round(b / 1024))} KB`
                : `${(b / 1024 / 1024).toFixed(1).replace('.', ',')} MB`;

            const baris = (d) => {
                const tr = buat('tr');

                const judul = buat('td');
                judul.append(buat('strong', '', d.judul), buat('small', '', `${d.nama_file_asli} · ${ukuran(d.ukuran_file)}`));

                const jenis = buat('td');
                jenis.append(buat('span', 'dok-jenis', d.label_jenis));

                const pengunggah = buat('td', '', d.nama_pengunggah);
                pengunggah.dataset.label = 'Pengunggah';

                const tanggal = buat('td', '', waktu(d.diunggah_pada));
                tanggal.dataset.label = 'Diunggah';

                const aksi = buat('td');
                const buka = buat('a', 'dok-buka', 'Buka');
                buka.href = d.url_berkas;
                buka.target = '_blank';
                buka.rel = 'noopener';
                buka.setAttribute('aria-label', `Buka ${d.judul} di tab baru`);
                aksi.append(buka);

                if (BOLEH_HAPUS) {
                    const hapus = buat('button', 'dok-hapus', 'Hapus');
                    hapus.type = 'button';
                    hapus.setAttribute('aria-label', `Hapus dokumen ${d.judul}`);

                    hapus.addEventListener('click', () => tanyaHapus(d));

                    aksi.append(hapus);
                }

                tr.append(judul, jenis, pengunggah, tanggal, aksi);
                return tr;
            };

            let cari = '';
            let urutan = 0;

            const muat = async () => {
                const nomor = ++urutan; // hanya jawaban pencarian terakhir yang dipakai
                const kata = cari;

                try {
                    const url = kata ? `${URL_DAFTAR}?cari=${encodeURIComponent(kata)}` : URL_DAFTAR;
                    const r = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (r.status === 401) {
                        location.href = URL_MASUK;
                        return;
                    }
                    if (!r.ok) throw new Error(String(r.status));
                    const hasil = await r.json();
                    if (nomor !== urutan) return;

                    pesan(el('dokPesanDaftar'), hasil.pesan);
                    el('dokJumlah').textContent = kata
                        ? `${hasil.total} dokumen dengan judul memuat “${kata}”`
                        : `${hasil.total} dokumen`;
                    el('dokIsi').replaceChildren(...hasil.data.map(baris));
                    el('dokTabel').hidden = hasil.total === 0;
                } catch {
                    if (nomor !== urutan) return;
                    el('dokTabel').hidden = true;
                    el('dokJumlah').textContent = '';
                    pesan(el('dokPesanDaftar'), 'Daftar dokumen belum bisa dimuat.', 'galat');
                    const ulang = buat('button', '', 'Coba lagi');
                    ulang.type = 'button';
                    ulang.addEventListener('click', muat);
                    el('dokPesanDaftar').append(ulang);
                }
            };

            const aturCari = (kata) => {
                cari = kata.trim();
                el('dokCari').value = cari;
                el('dokHapusCari').hidden = cari === '';
                return muat();
            };

            el('dokCariForm').addEventListener('submit', (e) => {
                e.preventDefault();
                aturCari(el('dokCari').value);
            });
            el('dokHapusCari').addEventListener('click', () => {
                aturCari('');
                el('dokCari').focus();
            });

            const dialog = el('dokDialog'); // hanya ada untuk Admin
            let terpilih = null;
            let menghapus = false;

            const tanyaHapus = (d) => {
                terpilih = d;
                el('dokDialogTeks').textContent = `Dokumen “${d.judul}” akan dihapus dari daftar.`;
                dialog.showModal();
            };

            const sedangMenghapus = (ya) => {
                menghapus = ya;
                el('dokBatal').disabled = ya;
                el('dokYa').disabled = ya;
                el('dokYa').textContent = ya ? 'Menghapus…' : 'Hapus';
            };

            const hapusDokumen = async () => {
                if (menghapus) return;
                sedangMenghapus(true);

                let teks = 'Dokumen belum bisa dihapus. Periksa koneksi, lalu coba lagi.';
                let jenis = 'galat';

                try {
                    const url = URL_HAPUS.replace('__ID__', encodeURIComponent(terpilih.id_dokumen));
                    const r = await fetch(url, {
                        method: 'DELETE',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': TOKEN },
                    });

                    if (r.status === 401) {
                        location.href = URL_MASUK;
                        return;
                    }

                    const hasil = await r.json().catch(() => ({}));

                    if (r.ok) {
                        teks = hasil.pesan || 'Dokumen berhasil dihapus.';
                        jenis = 'sukses';
                    } else if (r.status === 419) {
                        teks = 'Sesi Anda sudah berakhir. Muat ulang halaman, lalu coba lagi.';
                    } else {
                        teks = hasil.pesan || 'Dokumen belum bisa dihapus. Silakan coba lagi.';
                    }
                } catch {
                    // Pesan bawaan di atas sudah sesuai.
                }

                await muat(); // daftar disegarkan juga bila dokumen sudah dihapus lebih dulu
                dialog.close();
                sedangMenghapus(false);
                pesan(el('dokPesanDaftar'), teks, jenis);
                el('dokPesanDaftar').focus();
            };

            if (dialog) {
                el('dokBatal').addEventListener('click', () => dialog.close());
                el('dokYa').addEventListener('click', hapusDokumen);
                // Tombol Esc diabaikan selama penghapusan berjalan.
                dialog.addEventListener('cancel', (e) => { if (menghapus) e.preventDefault(); });
            }

            const form = el('dokForm'); // hanya ada untuk Admin

            if (form) {
                const format = () => el('dokJenis').selectedOptions[0].dataset.format.split(',');
                const namaFormat = () => format().map((f) => f.toUpperCase()).join(' atau ');

                const aturFormat = () => {
                    el('dokBerkas').accept = format().map((f) => '.' + f).join(',');
                    el('dokBantuan').textContent = `Format ${namaFormat()}, maksimal 5 MB.`;
                };

                const galat = (kolom, teks) => {
                    form.querySelector(`[data-galat="${kolom}"]`).hidden = !teks;
                    form.querySelector(`[data-galat="${kolom}"]`).textContent = teks ?? '';
                    form.elements[kolom].setAttribute('aria-invalid', teks ? 'true' : 'false');
                };

                // Pemeriksaan awal agar pesan muncul cepat; penentunya tetap validasi di server.
                const periksa = () => {
                    const berkas = el('dokBerkas').files[0];
                    const ekstensi = berkas?.name.split('.').pop().toLowerCase();

                    galat('judul', el('dokJudul').value.trim() ? null : 'Judul dokumen wajib diisi.');
                    galat('berkas', !berkas ? 'Berkas wajib dipilih.'
                        : !format().includes(ekstensi) ? `Berkas harus berformat ${namaFormat()}.`
                        : berkas.size > MAKS_BYTE ? 'Ukuran berkas maksimal 5 MB.'
                        : null);

                    const salah = form.querySelector('[aria-invalid="true"]');
                    salah?.focus();
                    return !salah;
                };

                const kabar = (teks, jenis) => {
                    pesan(el('dokPesanUnggah'), teks, jenis);
                    if (teks) el('dokPesanUnggah').focus();
                };

                el('dokJenis').addEventListener('change', () => { aturFormat(); galat('berkas', null); });

                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    if (el('dokKirim').disabled) return;
                    kabar(null);
                    if (!periksa()) return;

                    const isi = new FormData(form);
                    el('dokKirim').disabled = true;
                    el('dokKirim').textContent = 'Mengunggah…';

                    try {
                        const r = await fetch(URL_UNGGAH.replace('__JENIS__', el('dokJenis').value), {
                            method: 'POST',
                            body: isi,
                            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': TOKEN },
                        });
                        const hasil = await r.json().catch(() => ({}));

                        if (r.status === 422) {
                            ['judul', 'berkas'].forEach((k) => galat(k, hasil.errors?.[k]?.[0]));
                            form.querySelector('[aria-invalid="true"]')?.focus();
                        } else if (r.status === 413) {
                            galat('berkas', 'Ukuran berkas maksimal 5 MB.');
                        } else if (r.status === 401 || r.status === 419) {
                            kabar('Sesi Anda sudah berakhir. Muat ulang halaman, lalu coba lagi.', 'galat');
                        } else if (!r.ok) {
                            kabar(hasil.pesan ?? 'Dokumen belum bisa disimpan. Silakan coba lagi.', 'galat');
                        } else {
                            const jenis = el('dokJenis').value;
                            form.reset();
                            el('dokJenis').value = jenis;
                            kabar(hasil.pesan, 'sukses');
                            await aturCari(''); // agar dokumen baru pasti terlihat
                        }
                    } catch {
                        kabar('Dokumen belum bisa dikirim. Periksa koneksi, lalu coba lagi.', 'galat');
                    } finally {
                        el('dokKirim').disabled = false;
                        el('dokKirim').textContent = 'Unggah';
                    }
                });

                aturFormat();
            }

            muat();
        })();
    </script>
@endpush
