{{-- T-026 (B-107, US-064): halaman Dokumen Organisasi.
     Daftar dari GET /api/dokumen, unggah ke POST /admin/dokumen/{jenis} (T-025).
     Semua peran dapat melihat dan membuka; formulir unggah hanya untuk Admin.
     Kotak cari memakai ?cari= pada endpoint yang sama (B-108, T-031).
     Hapus (Admin) lewat dialog konfirmasi ke DELETE /admin/dokumen/{id} (B-111, T-046).
     Jenis yang dapat diunggah diatur di DokumenController::halaman().
     T-051 (B-112, US-074): tab jenis, dialog unggah, dan galeri Dokumentasi Lama. --}}
@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Dokumen')

@push('styles')
    <style>
        .dok-halaman [hidden] { display: none !important; }
        .dok-bingkai { display: flex; flex-direction: column; gap: 16px; min-height: 560px; }
        .dok-sembunyi { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
        .dok-kepala { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px;
            padding: 20px 16px; border: 1px solid #f6ddd0; border-radius: 10px; background: #fef1ea; }
        .dok-tombol.utama { gap: 8px; border: 0; background: #8e3714; color: #fff; cursor: pointer; }
        .dok-tombol.utama:hover:not(:disabled) { background: #752c0f; }
        .dok-tab { display: flex; flex-wrap: wrap; gap: 6px; padding-bottom: 8px; border-bottom: 1px solid #f1dfd5; }
        .dok-tab button { min-height: 40px; padding: 0 14px; border: 1px solid #f2cdbb; border-radius: 8px; background: #fffaf7;
            color: var(--ink); font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
        .dok-tab button[aria-pressed="true"] { border-color: #8e3714; background: #8e3714; color: #fff; }
        .dok-info { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border: 1px solid #c3c6f5; border-radius: 8px;
            background: #e6e7fd; color: #262a63; font-size: 13px; line-height: 1.5; }
        .dok-info svg, .dok-cari svg, .dok-tombol svg { flex: none; width: 18px; height: 18px; }
        .dok-zona-luar { padding: 12px; border: 1px solid #f1dfd5; border-radius: 10px; }
        .dok-zona { display: flex; align-items: center; gap: 14px; padding: 16px; border: 1px dashed #e3a58a; border-radius: 8px; }
        .dok-zona.seret { background: #fef1ea; }
        .dok-zona > div { flex: 1; min-width: 0; }
        .dok-zona p { margin: 0; color: var(--coklat); font-size: 12px; line-height: 1.5; }
        .dok-zona p strong { display: block; color: var(--ink); font-size: 13px; }
        .dok-bulat { display: flex; flex: none; align-items: center; justify-content: center; width: 44px; height: 44px;
            border-radius: 50%; background: #fde0d1; color: #8e3714; }
        .dok-bulat svg { width: 22px; height: 22px; }
        .dok-galeri { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
        @media (min-width: 769px) and (max-width: 1100px) { .dok-galeri { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        .dok-foto { overflow: hidden; color: inherit; text-decoration: none; border: 1px solid #f1dfd5; border-radius: 10px; background: #fff; }
        .dok-foto:hover { border-color: #e3a58a; }
        .dok-foto img { display: block; width: 100%; aspect-ratio: 4 / 3; object-fit: cover; background: #fdf1ea; }
        .dok-foto span, .dok-foto strong { display: block; padding: 0 10px; font-size: 12px; overflow-wrap: anywhere; }
        .dok-foto span { padding-top: 10px; color: var(--coklat); }
        .dok-foto strong { padding-top: 4px; padding-bottom: 10px; color: var(--ink); }
        .dok-kosong { display: flex; flex: 1; flex-direction: column; align-items: center; justify-content: center; padding: 48px 16px; text-align: center; }
        .dok-kosong .dok-bulat { width: 58px; height: 58px; margin-bottom: 14px; border: 1px solid #f2cdbb; background: #fef1ea; }
        .dok-kosong strong { font-size: 14px; }
        .dok-kosong p { margin: 6px 0 0; color: var(--coklat); font-size: 12px; }

        .dok-kartu { background: #fff; border: 1px solid #f1dfd5; border-radius: 16px; padding: 24px; }
        .dok-kepala h1 { margin: 0; color: var(--coklat-tua); font-family: "Gelasio", serif; font-size: 28px; }
        .dok-kepala p { margin: 8px 0 0; color: var(--coklat); font-size: 14px; line-height: 1.6; }
        .dok-sub { margin: 0 0 16px; color: var(--coklat); font-size: 13px; line-height: 1.5; }

        .dok-form { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; align-items: start; }
        .dok-kolom { min-width: 0; }
        .dok-kolom label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; }
        .dok-kolom :is(input, select) { width: 100%; min-height: 44px; padding: 10px 12px; border: 1px solid #d9c3b8;
            border-radius: 8px; background: #fff; color: var(--ink); font: inherit; font-size: 14px; }
        .dok-kolom [aria-invalid="true"] { border-color: #b3211b; }
        .dok-bantuan { margin-top: 6px; color: var(--coklat); font-size: 12px; }
        .dok-galat { margin-top: 6px; color: #b3211b; font-size: 13px; }
        .dok-aksi { display: flex; justify-content: flex-end; gap: 10px; }
        .dok-tombol { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 0 20px;
            border-radius: 8px; background: var(--utama, #f4b99a); color: var(--utama-teks, #3b2a25); font-size: 14px; font-weight: 600; }
        .dok-tombol:hover:not(:disabled) { background: var(--utama-hover, #eeab88); }
        .dok-tombol:disabled { opacity: .6; cursor: wait; }
        .dok-halaman :is(a, button, input, select):focus-visible { outline: 3px solid #9a3f1d; outline-offset: 1px; }

        .dok-cari { display: flex; align-items: center; gap: 10px; min-height: 44px; padding: 0 6px 0 14px; border: 1px solid #d9c3b8;
            border-radius: 8px; background: #fff; color: var(--coklat); }
        .dok-cari:focus-within { border-color: #8e3714; }
        .dok-cari input { flex: 1; min-width: 0; min-height: 42px; border: 0; outline: 0; background: transparent; color: var(--ink); font: inherit; font-size: 13px; }
        .dok-cari input::-webkit-search-cancel-button { display: none; }
        .dok-cari button { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border: 0; background: none; color: var(--ink); cursor: pointer; }

        .dok-pesan { padding: 12px 14px; border-radius: 8px; background: #fdf1ea; color: var(--coklat-tua); font-size: 14px; }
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

        .dok-dialog h2 + .dok-sub { margin-bottom: 16px; }
        .dok-dialog form .dok-pesan { grid-column: 1 / -1; }
        .dok-dialog { max-height: 90vh; overflow-y: auto; width: min(460px, calc(100vw - 32px)); margin: auto; padding: 24px; border: 0; border-radius: 16px; background: #fff; color: var(--ink); }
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
            .dok-zona { flex-direction: column; text-align: center; }
            .dok-galeri { grid-template-columns: repeat(2, minmax(0, 1fr)); }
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
        <div class="dok-kartu dok-bingkai">
            <header class="dok-kepala">
                <div>
                    <h1>Dokumen Organisasi</h1>
                    <p>Arsip AD/ART, notulen rapat, kebijakan, dan dokumentasi lama.</p>
                </div>
                @if ($bolehUnggah)
                    <button type="button" class="dok-tombol utama" id="dokBukaUnggah">+ Unggah Dokumen</button>
                @endif
            </header>

            <div class="dok-tab" role="group" aria-label="Jenis dokumen">
                <button type="button" data-tab="" aria-pressed="true">Semua</button>
                <button type="button" data-tab="ad_art" aria-pressed="false">AD/ART</button>
                <button type="button" data-tab="notulen" aria-pressed="false">Notulen Rapat</button>
                <button type="button" data-tab="kebijakan" aria-pressed="false">Kebijakan</button>
                <button type="button" data-tab="dokumentasi_lama" aria-pressed="false">Dokumentasi Lama</button>
            </div>

            <p class="dok-sub" id="dokCatatanAdArt" style="margin: 0" hidden>AD/ART adalah Anggaran Dasar dan Anggaran Rumah
                Tangga, yaitu aturan dasar organisasi, bukan anggaran keuangan.</p>

            <form class="dok-cari" id="dokCariForm" role="search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                <input type="search" id="dokCari" maxlength="100" autocomplete="off"
                    placeholder="Cari judul dokumen" aria-label="Cari judul dokumen">
                <button type="button" id="dokHapusCari" aria-label="Hapus pencarian" hidden>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </form>

            <div class="dok-info" data-lama hidden>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                <span>Hanya dokumentasi terpilih yang diunggah di sini. Foto lengkap tetap tersimpan di hard disk eksternal.</span>
            </div>

            @if ($bolehUnggah)
                <div class="dok-zona-luar" data-lama hidden>
                    <div class="dok-zona" id="dokZona">
                        <span class="dok-bulat" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-8M4 17l5-5 7 7M17 3v6M14 6h6"/></svg>
                        </span>
                        <div>
                            <p><strong>Pilih foto JPG atau PNG untuk diunggah</strong>Format JPG atau PNG. Ukuran maksimal 5 MB per foto.</p>
                        </div>
                        <input type="file" id="dokFoto" accept=".jpg,.png" multiple hidden>
                        <button type="button" class="dok-tombol utama" id="dokPilihFoto">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 15V4m-4 4 4-4 4 4M4 15v5h16v-5"/></svg>
                            <span id="dokTeksFoto">Unggah Foto</span>
                        </button>
                    </div>
                </div>
            @endif

            <p class="dok-sembunyi" id="dokJumlah" aria-live="polite">Memuat dokumen…</p>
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

            <div class="dok-galeri" id="dokGaleri" hidden></div>

            <div class="dok-kosong" id="dokKosong" hidden>
                <span class="dok-bulat" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4M8.5 8.5l5 5m0-5-5 5"/></svg>
                </span>
                <strong id="dokKosongJudul"></strong>
                <p id="dokKosongTeks"></p>
            </div>
        </div>

        @if ($bolehUnggah)
            <dialog class="dok-dialog" id="dokDialogUnggah" aria-labelledby="dokUnggahJudul">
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
                        <p class="dok-bantuan" id="dokCatatanUnggah" style="margin: 6px 0 0; font-size: 12px" hidden>AD/ART adalah
                            Anggaran Dasar dan Anggaran Rumah Tangga, yaitu aturan dasar organisasi, bukan anggaran keuangan.</p>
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
                        <button type="button" class="dok-tombol" id="dokTutup">Batal</button>
                        <button type="submit" class="dok-tombol utama" id="dokKirim">Unggah</button>
                    </div>
                </form>
            </dialog>
        @endif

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

            const tanggalPendek = (t) => new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta', day: '2-digit', month: 'short', year: 'numeric',
            }).format(new Date(t.replace(' ', 'T') + 'Z'));

            const foto = (d) => {
                const a = buat('a', 'dok-foto');
                a.href = d.url_berkas;
                a.target = '_blank';
                a.rel = 'noopener';
                const gambar = buat('img');
                gambar.src = d.url_berkas;
                gambar.alt = d.judul;
                gambar.loading = 'lazy';
                a.append(gambar, buat('span', '', `Diunggah oleh ${d.nama_pengunggah}`), buat('strong', '', tanggalPendek(d.diunggah_pada)));
                return a;
            };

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
            let tab = '';
            let semua = null; // jawaban terakhir dari server; null selama belum berhasil dimuat

            const tampilkan = () => {
                const lama = tab === 'dokumentasi_lama';
                const data = (semua ?? []).filter((d) => !tab || d.jenis === tab);
                const ada = data.length > 0;

                el('dokIsi').replaceChildren(...(lama ? [] : data.map(baris)));
                el('dokGaleri').replaceChildren(...(lama ? data.map(foto) : []));
                el('dokTabel').hidden = lama || !ada;
                el('dokGaleri').hidden = !lama || !ada;
                el('dokKosong').hidden = semua === null || ada;
                el('dokKosongJudul').textContent = cari ? 'Data tidak ditemukan'
                    : lama ? 'Belum ada dokumentasi lama' : 'Belum ada dokumen';
                el('dokKosongTeks').textContent = cari ? 'Coba kata kunci lain.' : '';
                el('dokJumlah').textContent = semua === null ? '' : `${data.length} dokumen`;
            };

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

                    pesan(el('dokPesanDaftar'), '');
                    semua = hasil.data;
                    tampilkan();
                } catch {
                    if (nomor !== urutan) return;
                    semua = null;
                    tampilkan();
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

            let jeda;
            el('dokCari').addEventListener('input', () => {
                clearTimeout(jeda);
                el('dokHapusCari').hidden = el('dokCari').value === '';
                jeda = setTimeout(() => { cari = el('dokCari').value.trim(); muat(); }, 300);
            });
            el('dokCariForm').addEventListener('submit', (e) => {
                e.preventDefault();
                clearTimeout(jeda);
                aturCari(el('dokCari').value);
            });
            el('dokHapusCari').addEventListener('click', () => {
                clearTimeout(jeda);
                aturCari('');
                el('dokCari').focus();
            });

            const pilihTab = (kode) => {
                tab = kode;
                const lama = tab === 'dokumentasi_lama';
                document.querySelectorAll('[data-tab]').forEach((t) => t.setAttribute('aria-pressed', String(t.dataset.tab === tab)));
                document.querySelectorAll('[data-lama]').forEach((e) => { e.hidden = !lama; });
                el('dokCatatanAdArt').hidden = tab !== 'ad_art';
                el('dokCariForm').hidden = lama;
                pesan(el('dokPesanDaftar'), '');
                // Galeri tidak punya kotak cari, jadi kata kunci dikosongkan.
                clearTimeout(jeda);
                if (lama && el('dokCari').value) aturCari('');
                else tampilkan();
            };
            document.querySelectorAll('[data-tab]').forEach((t) => t.addEventListener('click', () => pilihTab(t.dataset.tab)));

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
                    el('dokCatatanUnggah').hidden = el('dokJenis').value !== 'ad_art'; // tambahan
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

                const dialogUnggah = el('dokDialogUnggah');
                el('dokBukaUnggah').addEventListener('click', () => {
                    form.reset();
                    if (tab) el('dokJenis').value = tab;
                    aturFormat();
                    galat('judul', null);
                    galat('berkas', null);
                    kabar(null);
                    dialogUnggah.showModal();
                });
                el('dokTutup').addEventListener('click', () => dialogUnggah.close());

                // Unggah foto langsung dari bagian Dokumentasi Lama, satu permintaan per foto.
                let mengunggah = false;
                const unggahFoto = async (berkas) => {
                    if (mengunggah || !berkas.length) return;
                    mengunggah = true;
                    el('dokPilihFoto').disabled = true;
                    let berhasil = 0;
                    const gagal = [];

                    for (const [i, f] of berkas.entries()) {
                        el('dokTeksFoto').textContent = `Mengunggah ${i + 1}/${berkas.length}…`;
                        if (!/\.(jpg|png)$/i.test(f.name)) { gagal.push(`${f.name}: harus JPG atau PNG.`); continue; }
                        if (f.size > MAKS_BYTE) { gagal.push(`${f.name}: ukuran maksimal 5 MB.`); continue; }

                        const isi = new FormData();
                        isi.append('judul', f.name.replace(/\.[^.]+$/, '').slice(0, 255) || 'Dokumentasi Lama');
                        isi.append('berkas', f);

                        try {
                            const r = await fetch(URL_UNGGAH.replace('__JENIS__', 'dokumentasi_lama'), {
                                method: 'POST',
                                body: isi,
                                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': TOKEN },
                            });
                            if (r.status === 401 || r.status === 419) {
                                gagal.push('Sesi Anda sudah berakhir. Muat ulang halaman, lalu coba lagi.');
                                break;
                            }
                            const hasil = await r.json().catch(() => ({}));
                            if (r.ok) berhasil++;
                            else gagal.push(`${f.name}: ${hasil.errors?.berkas?.[0] ?? hasil.pesan ?? 'gagal diunggah.'}`);
                        } catch {
                            gagal.push(`${f.name}: periksa koneksi, lalu coba lagi.`);
                        }
                    }

                    await muat();
                    mengunggah = false;
                    el('dokPilihFoto').disabled = false;
                    el('dokTeksFoto').textContent = 'Unggah Foto';
                    el('dokFoto').value = '';
                    pesan(el('dokPesanDaftar'), [berhasil ? `${berhasil} foto berhasil diunggah.` : '', ...gagal].join(' ').trim(),
                        gagal.length ? 'galat' : 'sukses');
                };

                el('dokPilihFoto').addEventListener('click', () => el('dokFoto').click());
                el('dokFoto').addEventListener('change', () => unggahFoto([...el('dokFoto').files]));
                const zona = el('dokZona');
                zona.addEventListener('dragover', (e) => { e.preventDefault(); zona.classList.add('seret'); });
                zona.addEventListener('dragleave', () => zona.classList.remove('seret'));
                zona.addEventListener('drop', (e) => {
                    e.preventDefault();
                    zona.classList.remove('seret');
                    unggahFoto([...e.dataTransfer.files]);
                });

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
                            dialogUnggah.close();
                            pilihTab(el('dokJenis').value);
                            await aturCari(''); // agar dokumen baru pasti terlihat
                            pesan(el('dokPesanDaftar'), hasil.pesan, 'sukses');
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