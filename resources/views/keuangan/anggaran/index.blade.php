{{-- T-104 (B-099, US-179): halaman Anggaran Program Kerja.
     Bendahara membuat dan melihat semua; Penasihat melihat semua (tab di Program Kerja);
     Pimpinan dan Anggota Bidang hanya melihat anggaran bidangnya (dibatasi di endpoint T-103).
     Kolom Aksi (T-109, B-100): Ubah Anggaran dan Riwayat, hanya untuk Bendahara,
     memakai PUT dan GET riwayat dari T-108. --}}
@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Anggaran')

@push('styles')
    <style>
        .ang-kartu { background: #fff; border: 1px solid #f1dfd5; border-radius: 16px; padding: 24px; }
        .ang-kepala { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
        .ang-kepala h1 { margin: 0; color: var(--coklat-tua); font-family: "Gelasio", serif; font-size: 28px; }
        .ang-kepala p { margin: 8px 0 0; color: var(--coklat); font-size: 14px; line-height: 1.6; }
        .ang-baca { padding: 6px 14px; border-radius: 999px; background: #f1eeec; color: #4d423d; font-size: 13px; font-weight: 600; }
        .ang-kartu h2 { margin: 0 0 4px; font-size: 18px; color: var(--ink); }
        .ang-sub { margin: 0 0 16px; color: var(--coklat); font-size: 13px; line-height: 1.5; }

        .ang-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; align-items: start; }
        .ang-saring { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; margin-bottom: 18px; }
        .ang-saring .ang-kolom { flex: 1 1 150px; }
        .ang-kolom { min-width: 0; }
        .ang-kolom label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; }
        .ang-kolom label span { color: var(--coklat); font-weight: 400; }
        .ang-kolom :is(input, select) { width: 100%; min-height: 44px; padding: 10px 12px; border: 1px solid #d9c3b8;
            border-radius: 8px; background: #fff; color: var(--ink); font: inherit; font-size: 14px; }
        .ang-kolom [aria-invalid="true"] { border-color: #b3211b; }
        .ang-kolom select:disabled { background: #f8f5f3; color: #766a65; }
        .ang-galat { margin-top: 6px; color: #b3211b; font-size: 13px; }
        .ang-lebar { grid-column: 1 / -1; }
        .ang-tombol { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 0 20px;
            border-radius: 8px; background: var(--utama, #f4b99a); color: var(--utama-teks, #3b2a25); font-size: 14px; font-weight: 600; }
        .ang-tombol:hover:not(:disabled) { background: var(--utama-hover, #eeab88); }
        .ang-tombol:disabled { opacity: .6; cursor: wait; }
        .ang-tombol.kedua { background: #fdf1ea; }
        .ang-halaman :is(button, input, select):focus-visible { outline: 3px solid #9a3f1d; outline-offset: 1px; }

        .ang-pesan { padding: 12px 14px; margin-bottom: 16px; border-radius: 8px; background: #fdf1ea; color: var(--coklat-tua); font-size: 14px; }
        .ang-pesan.sukses { background: #e6f4ea; color: #155c2c; }
        .ang-pesan.galat { background: #fdecea; color: #8f1d18; }
        .ang-pesan button { margin-left: 8px; font-weight: 600; text-decoration: underline; }

        .ang-total { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 6px 16px; padding: 14px 16px; margin-bottom: 18px;
            border: 1px solid #f1d3c4; border-radius: 10px; background: #fdf6f3; font-size: 14px; }
        .ang-total strong { font-size: 16px; }

        .ang-tabel { width: 100%; border-collapse: collapse; font-size: 14px; }
        .ang-tabel :is(th, td) { padding: 14px 10px; text-align: left; vertical-align: top; overflow-wrap: break-word; }
        .ang-tabel thead th { background: #fbd9c8; font-size: 12px; }
        .ang-tabel :is(th, td):nth-child(-n+2) { white-space: nowrap; }
        .ang-tabel tbody td { border-bottom: 1px solid #f1dfd5; }
        .ang-tabel tbody tr:last-child td { border-bottom: 0; }
        .ang-tabel .ang-nominal { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .ang-bidang { display: inline-block; padding: 4px 10px; border-radius: 999px; background: #fde8dc; color: #5a2d1c;
            font-size: 12px; font-weight: 600; white-space: nowrap; }

        .ang-aksi { display: flex; flex-wrap: wrap; gap: 8px; }
        .ang-aksi button { min-height: 44px; padding: 0 14px; border: 1px solid #d9c3b8; border-radius: 8px; background: #fff;
            color: var(--coklat-tua); font-size: 13px; font-weight: 600; }
        .ang-aksi button:hover { background: #fdf1ea; }

        .ang-dialog { width: min(480px, calc(100vw - 32px)); max-height: calc(100vh - 48px); margin: auto; padding: 24px;
            overflow-y: auto; border: 0; border-radius: 16px; color: var(--ink); }
        .ang-dialog::backdrop { background: rgba(43, 26, 20, .55); }
        .ang-dialog h2 { margin: 0 0 4px; font-family: "Gelasio", serif; font-size: 22px; color: var(--coklat-tua); }
        .ang-dialog .ang-sub { overflow-wrap: anywhere; }
        .ang-lama { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 4px 16px; padding: 12px 14px; margin: 0 0 16px;
            border-radius: 8px; background: #fdf1ea; font-size: 14px; }
        .ang-dialog-aksi { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
        .ang-riwayat { margin: 0; padding: 0; list-style: none; }
        .ang-riwayat li { padding: 12px 0; border-bottom: 1px solid #f1dfd5; font-size: 14px; line-height: 1.5; overflow-wrap: anywhere; }
        .ang-riwayat li:last-child { border-bottom: 0; }
        .ang-riwayat small { display: block; color: var(--coklat); font-size: 13px; }

        .ang-kosong { padding: 36px 16px; border: 1px dashed #d9c3b8; border-radius: 12px; background: #fdf9f7; text-align: center; }
        .ang-kosong strong { display: block; color: var(--coklat-tua); }
        .ang-kosong p { margin: 6px 0 0; color: var(--coklat); font-size: 13px; }

        /* Ponsel dan tablet kecil: setiap baris tabel menjadi kartu agar tidak perlu gulir ke samping. */
        @media (max-width: 1240px) {
            .ang-tabel, .ang-tabel tbody, .ang-tabel tr, .ang-tabel td { display: block; }
            .ang-tabel thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
            .ang-tabel tr { padding: 14px 0; border-bottom: 1px solid #f1dfd5; }
            .ang-tabel tbody tr:last-child { border-bottom: 0; }
            .ang-tabel tbody td { padding: 4px 0; border: 0; }
            .ang-tabel td.ang-nomor { display: none; }
            .ang-tabel td[data-label]::before { content: attr(data-label) ": "; color: var(--coklat); font-size: 12px; }
            .ang-tabel .ang-nominal { text-align: left; font-weight: 600; }
            .ang-aksi { margin-top: 6px; }
        }

        @media (max-width: 640px) {
            .content.ang-halaman { padding: 12px; gap: 12px; }
            .ang-kartu { padding: 16px; }
            .ang-kepala h1 { font-size: 23px; }
            .ang-form { grid-template-columns: minmax(0, 1fr); }
            .ang-saring .ang-kolom { flex-basis: 100%; }
            .ang-tombol { flex: 1; }
            .ang-form .ang-tombol { width: 100%; }
        }
    </style>
@endpush

@section('content')
    <div class="content ang-halaman">
        <div class="ang-kartu ang-kepala">
            <div>
                <h1>Anggaran Program Kerja</h1>
                <p>{{ $bolehBuat || $adalahPenasihat ? 'Anggaran program kerja dari semua bidang.' : 'Anggaran program kerja bidang Anda.' }}</p>
            </div>
            @unless ($bolehBuat)
                <span class="ang-baca">Mode baca</span>
            @endunless
        </div>

        @if ($bolehBuat)
            <section class="ang-kartu" aria-labelledby="angBuatJudul">
                <h2 id="angBuatJudul">Buat Anggaran</h2>
                <p class="ang-sub">Format anggaran sama untuk semua bidang.</p>

                <div class="ang-pesan" id="angPesanSimpan" role="status" tabindex="-1" hidden></div>

                <form class="ang-form" id="angForm" novalidate>
                    <div class="ang-kolom">
                        <label for="angTahun">Tahun</label>
                        <input type="text" id="angTahun" name="tahun_anggaran" inputmode="numeric" maxlength="4" autocomplete="off"
                            value="{{ now('Asia/Jakarta')->year }}" aria-describedby="angGalatTahun">
                        <p class="ang-galat" id="angGalatTahun" data-galat="tahun_anggaran" hidden></p>
                    </div>

                    <div class="ang-kolom">
                        <label for="angBidang">Bidang</label>
                        <select id="angBidang" name="id_bidang" aria-describedby="angGalatBidang">
                            <option value="">Pilih bidang</option>
                            @foreach ($daftarBidang as $bidang)
                                <option value="{{ $bidang->id_bidang }}">{{ $bidang->nama_bidang }}</option>
                            @endforeach
                        </select>
                        <p class="ang-galat" id="angGalatBidang" data-galat="id_bidang" hidden></p>
                    </div>

                    <div class="ang-kolom">
                        <label for="angProgram">Program kerja</label>
                        <select id="angProgram" name="id_program_kerja" data-program="{{ $daftarProgram->toJson() }}"
                            aria-describedby="angGalatProgram" disabled>
                            <option value="">Pilih bidang lebih dulu</option>
                        </select>
                        <p class="ang-galat" id="angGalatProgram" data-galat="id_program_kerja" hidden></p>
                    </div>

                    <div class="ang-kolom">
                        <label for="angKategori">Mata anggaran <span>(opsional)</span></label>
                        <select id="angKategori" name="id_kategori_keuangan" aria-describedby="angGalatKategori">
                            <option value="">Pilih mata anggaran</option>
                            @foreach ($daftarKategori as $kategori)
                                <option value="{{ $kategori->id_kategori_keuangan }}">{{ $kategori->nama_kategori }}</option>
                            @endforeach
                        </select>
                        <p class="ang-galat" id="angGalatKategori" data-galat="id_kategori_keuangan" hidden></p>
                    </div>

                    <div class="ang-kolom">
                        <label for="angNominal">Nominal</label>
                        <input type="text" id="angNominal" name="nominal" inputmode="numeric" autocomplete="off"
                            value="Rp " placeholder="Contoh: Rp 1.250.000" aria-describedby="angGalatNominal">
                        <p class="ang-galat" id="angGalatNominal" data-galat="nominal" hidden></p>
                    </div>

                    <div class="ang-kolom">
                        <label for="angKeterangan">Keterangan <span>(opsional)</span></label>
                        <input type="text" id="angKeterangan" name="keterangan" maxlength="2000" autocomplete="off"
                            aria-describedby="angGalatKeterangan">
                        <p class="ang-galat" id="angGalatKeterangan" data-galat="keterangan" hidden></p>
                    </div>

                    <div class="ang-lebar">
                        <button type="submit" class="ang-tombol" id="angSimpan">Simpan Anggaran</button>
                    </div>
                </form>
            </section>
        @endif

        <section class="ang-kartu" aria-label="Daftar anggaran">
                <h2>Daftar Anggaran</h2>
                <p class="ang-sub">Urut menurut tahun, bidang, dan program kerja.</p>
            <form class="ang-saring" id="angSaring">
                <div class="ang-kolom">
                    <label for="angSaringTahun">Tahun</label>
                    <select id="angSaringTahun" data-kolom="tahun_anggaran" data-nama="tahun_anggaran" data-semua="Semua Tahun"></select>
                </div>
                @if ($bolehBuat || $adalahPenasihat)
                    <div class="ang-kolom">
                        <label for="angSaringBidang">Bidang</label>
                        @php $bidangAwal = \App\Support\PeranPemantau::bidangWakil(auth()->user()); @endphp
                        <select id="angSaringBidang" data-kolom="id_bidang" data-nama="nama_bidang" data-semua="Semua Bidang"
                            data-awal="{{ $bidangAwal?->id_bidang }}" data-awal-nama="{{ $bidangAwal?->nama_bidang }}"></select>
                    </div>
                @endif
                <div class="ang-kolom">
                    <label for="angSaringProgram">Program kerja</label>
                    <select id="angSaringProgram" data-kolom="id_program_kerja" data-nama="nama_program" data-semua="Semua Program Kerja"></select>
                </div>
                <div class="ang-kolom">
                    <label for="angSaringKategori">Mata anggaran</label>
                    <select id="angSaringKategori" data-kolom="id_kategori_keuangan" data-nama="nama_kategori" data-semua="Semua Mata Anggaran"></select>
                </div>
                <button type="submit" class="ang-tombol">Terapkan</button>
                <button type="button" class="ang-tombol kedua" id="angAturUlang">Atur Ulang</button>
            </form>

            <div class="ang-pesan" id="angPesanDaftar" role="status" tabindex="-1" hidden></div>

            <div id="angHasil" hidden>
                <div class="ang-total" role="status">
                    <span id="angTotalLabel"></span>
                    <strong id="angTotal"></strong>
                </div>

                <table class="ang-tabel" id="angTabel">
                    <thead>
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col">Tahun</th>
                            <th scope="col">Nama Program</th>
                            <th scope="col">Bidang</th>
                            <th scope="col">Mata Anggaran</th>
                            <th scope="col" class="ang-nominal">Nominal</th>
                            <th scope="col">Keterangan</th>
                            @if ($bolehBuat)
                                <th scope="col">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody id="angIsi"></tbody>
                </table>

                <div class="ang-kosong" id="angKosong">
                    <strong>Belum ada anggaran</strong>
                    <p>Data anggaran untuk filter yang dipilih belum tersedia.</p>
                </div>
            </div>
        </section>

        @if ($bolehBuat)
            <dialog class="ang-dialog" id="angDialogUbah" aria-labelledby="angUbahJudul">
                <h2 id="angUbahJudul">Ubah Anggaran</h2>
                <p class="ang-sub" id="angUbahProgram"></p>
                <div class="ang-pesan" id="angPesanUbah" role="alert" hidden></div>

                <form id="angFormUbah" novalidate>
                    <p class="ang-lama"><span>Nominal saat ini</span> <strong id="angNominalLama"></strong></p>
                    <div class="ang-kolom">
                        <label for="angNominalBaru">Nominal baru</label>
                        <input type="text" id="angNominalBaru" name="nominal" inputmode="decimal" autocomplete="off"
                            aria-describedby="angGalatUbah">
                        <p class="ang-galat" id="angGalatUbah" hidden></p>
                    </div>
                    <div class="ang-dialog-aksi">
                        <button type="button" class="ang-tombol kedua" data-tutup>Batal</button>
                        <button type="submit" class="ang-tombol" id="angSimpanUbah">Simpan Perubahan</button>
                    </div>
                </form>
            </dialog>

            <dialog class="ang-dialog" id="angDialogRiwayat" aria-labelledby="angRiwayatJudul">
                <h2 id="angRiwayatJudul">Riwayat Anggaran</h2>
                <p class="ang-sub" id="angRiwayatProgram"></p>
                <div class="ang-pesan" id="angPesanRiwayat" role="status" hidden></div>
                <ul class="ang-riwayat" id="angRiwayatIsi"></ul>
                <div class="ang-dialog-aksi">
                    <button type="button" class="ang-tombol kedua" data-tutup>Tutup</button>
                </div>
            </dialog>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const URL_DAFTAR = "{{ route('keuangan.anggaran-program-kerja.index', [], false) }}";
            const URL_SIMPAN = "{{ route('bendahara.anggaran-program-kerja.store', [], false) }}";
            const URL_MASUK = "{{ route('login', [], false) }}";
            const TOKEN = "{{ csrf_token() }}";

            const el = (id) => document.getElementById(id);
            const buat = (tag, kelas, teks) => {
                const e = document.createElement(tag);
                if (kelas) e.className = kelas;
                if (teks !== undefined) e.textContent = teks; // textContent: data tidak pernah menjadi HTML
                return e;
            };

            const pesan = (kotak, teks, jenis = '') => {
                kotak.hidden = !teks;
                kotak.className = `ang-pesan ${jenis}`;
                kotak.textContent = teks ?? '';
            };

            const rupiah = (n) => new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: n % 1 ? 2 : 0,
                maximumFractionDigits: 2,
            }).format(n);

            const saring = [...el('angSaring').querySelectorAll('select')];
            const tahunIni = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta', year: 'numeric' }).format(new Date());
            const form = el('angForm'); // hanya ada untuk Bendahara
            let data = [];
            let bukaUbah;
            let bukaRiwayat;

            // Pilihan filter diambil dari data yang boleh dilihat pengguna.
            const isiSaring = () => saring.forEach((s) => {
                const dipilih = s.value;
                const nilai = new Map(data.filter((a) => a[s.dataset.kolom] !== null)
                    .map((a) => [String(a[s.dataset.kolom]), String(a[s.dataset.nama])]));
                const urut = [...nilai].sort((x, y) => x[1].localeCompare(y[1], 'id', { numeric: true }));
                if (s.id === 'angSaringTahun') urut.reverse();
                s.replaceChildren(new Option(s.dataset.semua, ''), ...urut.map(([v, nama]) => new Option(nama, v)));
                s.value = nilai.has(dipilih) ? dipilih : '';
            });

            const pakaiTahun = (tahun) => {
                saring.forEach((s) => { s.value = ''; });
                const pilihan = [...el('angSaringTahun').options].map((o) => o.value);
                el('angSaringTahun').value = pilihan.includes(String(tahun)) ? String(tahun) : '';
            };

            // Wakil Ketua: filter awal ke bidangnya, sekali saja; setelah itu bebas diganti.
            let bidangAwalDipakai = false;
            const pakaiBidangAwal = () => {
                const s = el('angSaringBidang');
                if (bidangAwalDipakai || !s || !s.dataset.awal) return;
                bidangAwalDipakai = true;
                if (![...s.options].some((o) => o.value === s.dataset.awal)) {
                    s.append(new Option(s.dataset.awalNama, s.dataset.awal));
                }
                s.value = s.dataset.awal;
            };

            const sel = (label, teks, kelas = '') => {
                const td = buat('td', kelas, teks);
                if (label) td.dataset.label = label;
                return td;
            };

            const baris = (a, i) => {
                const tr = buat('tr');
                const program = sel('', undefined);
                program.append(buat('strong', '', a.nama_program));
                const bidang = sel('', undefined);
                bidang.append(buat('span', 'ang-bidang', a.nama_bidang));
                tr.append(
                    sel('', i + 1, 'ang-nomor'),
                    sel('Tahun', a.tahun_anggaran ?? '-'),
                    program,
                    bidang,
                    sel('Mata anggaran', a.nama_kategori ?? '-'),
                    sel('Nominal', rupiah(Number(a.nominal)), 'ang-nominal'),
                    sel('Keterangan', a.keterangan ?? '-'),
                );
                if (form) {
                    const kotak = buat('div', 'ang-aksi');
                    [['Ubah', () => bukaUbah(a)], ['Riwayat', () => bukaRiwayat(a)]].forEach(([nama, aksi]) => {
                        const tombol = buat('button', '', nama);
                        tombol.type = 'button';
                        tombol.setAttribute('aria-label', `${nama} anggaran ${a.nama_program}`);
                        tombol.addEventListener('click', aksi);
                        kotak.append(tombol);
                    });
                    const td = sel('', undefined);
                    td.append(kotak);
                    tr.append(td);
                }
                return tr;
            };

            const gambar = () => {
                const hasil = data.filter((a) => saring.every((s) => s.value === '' || String(a[s.dataset.kolom]) === s.value));
                // Dijumlahkan dalam sen agar tidak ada selisih pembulatan.
                const sen = hasil.reduce((n, a) => n + Math.round(Number(a.nominal) * 100), 0);
                const tahun = el('angSaringTahun').value;

                el('angTotalLabel').textContent = tahun ? `Total Anggaran ${tahun}` : 'Total Anggaran';
                el('angTotal').textContent = rupiah(sen / 100);
                el('angIsi').replaceChildren(...hasil.map(baris));
                el('angTabel').hidden = hasil.length === 0;
                el('angKosong').hidden = hasil.length > 0;
                el('angHasil').hidden = false;
            };

            const muat = async (tahun) => {
                pesan(el('angPesanDaftar'), null);

                try {
                    const r = await fetch(URL_DAFTAR, { headers: { Accept: 'application/json' } });
                    if (r.status === 401) {
                        location.href = URL_MASUK;
                        return;
                    }
                    const hasil = await r.json();
                    if (r.status === 403) {
                        pesan(el('angPesanDaftar'), hasil.pesan ?? 'Anda tidak memiliki hak akses.', 'galat');
                        return;
                    }
                    if (!r.ok) throw new Error(String(r.status));

                    data = hasil.data.sort((a, b) => (b.tahun_anggaran ?? 0) - (a.tahun_anggaran ?? 0)
                        || a.nama_bidang.localeCompare(b.nama_bidang, 'id')
                        || a.nama_program.localeCompare(b.nama_program, 'id'));
                    isiSaring();
                    pakaiTahun(tahun);
                    pakaiBidangAwal();
                    gambar();
                } catch {
                    el('angHasil').hidden = true;
                    pesan(el('angPesanDaftar'), 'Daftar anggaran belum bisa dimuat.', 'galat');
                    const ulang = buat('button', '', 'Coba lagi');
                    ulang.type = 'button';
                    ulang.addEventListener('click', () => muat(tahun));
                    el('angPesanDaftar').append(ulang);
                }
            };

            el('angSaring').addEventListener('submit', (e) => { e.preventDefault(); gambar(); });
            el('angAturUlang').addEventListener('click', () => { pakaiTahun(tahunIni); gambar(); });

            if (form) {
                const daftarProgram = JSON.parse(el('angProgram').dataset.program);
                const angka = (teks) => teks.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                const tanda = (teks) => (teks.includes('-') ? '-' : '');

                // Pesan berbahasa Indonesia per kolom, juga dipakai bila server menolak isian.
                const SALAH = {
                    tahun_anggaran: 'Tahun harus antara 2000 dan 2100.',
                    id_bidang: 'Bidang wajib dipilih.',
                    id_program_kerja: 'Program kerja wajib dipilih.',
                    id_kategori_keuangan: 'Mata anggaran tidak tersedia.',
                    nominal: 'Nominal harus lebih dari 0.',
                    keterangan: 'Keterangan maksimal 2000 karakter.',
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

                const kabar = (teks, jenis) => {
                    pesan(el('angPesanSimpan'), teks, jenis);
                    if (teks) el('angPesanSimpan').focus();
                };

                const aturProgram = () => {
                    const bidang = el('angBidang').value;
                    const program = daftarProgram.filter((p) => String(p.id_bidang) === bidang);
                    const awal = !bidang ? 'Pilih bidang lebih dulu'
                        : program.length ? 'Pilih program kerja' : 'Bidang ini belum punya program kerja';
                    el('angProgram').replaceChildren(new Option(awal, ''),
                        ...program.map((p) => new Option(p.nama_program, p.id_program_kerja)));
                    el('angProgram').disabled = program.length === 0;
                };

                el('angBidang').addEventListener('change', aturProgram);
                el('angNominal').addEventListener('input', () => {
                    const n = angka(el('angNominal').value).slice(0, 13);
                    el('angNominal').value = 'Rp ' + tanda(el('angNominal').value) + (n ? new Intl.NumberFormat('id-ID').format(Number(n)) : '');
                });

                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    if (el('angSimpan').disabled) return;
                    kabar(null);

                    const isi = {
                        tahun_anggaran: el('angTahun').value.trim(),
                        id_bidang: el('angBidang').value,
                        id_program_kerja: el('angProgram').value,
                        id_kategori_keuangan: el('angKategori').value || null,
                        nominal: tanda(el('angNominal').value) + angka(el('angNominal').value),
                        keterangan: el('angKeterangan').value.trim() || null,
                    };

                    // Pemeriksaan awal; penentunya tetap validasi di server.
                    Object.keys(SALAH).forEach((k) => galat(k, null));
                    if (!/^(20\d{2}|2100)$/.test(isi.tahun_anggaran)) galat('tahun_anggaran', SALAH.tahun_anggaran);
                    if (!isi.id_bidang) galat('id_bidang', SALAH.id_bidang);
                    if (!isi.id_program_kerja) galat('id_program_kerja', SALAH.id_program_kerja);
                    if (!(Number(isi.nominal) > 0)) galat('nominal', SALAH.nominal);
                    if (fokusGalat()) return;

                    el('angSimpan').disabled = true;
                    el('angSimpan').textContent = 'Menyimpan…';

                    try {
                        const r = await fetch(URL_SIMPAN, {
                            method: 'POST',
                            body: JSON.stringify(isi),
                            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': TOKEN },
                        });
                        const hasil = await r.json().catch(() => ({}));

                        if (r.status === 422 && hasil.errors) {
                            Object.keys(SALAH).forEach((k) => galat(k, hasil.errors[k] ? SALAH[k] : null));
                            fokusGalat();
                        } else if (r.status === 401 || r.status === 419) {
                            kabar('Sesi Anda sudah berakhir. Muat ulang halaman, lalu coba lagi.', 'galat');
                        } else if (!r.ok) {
                            kabar(hasil.pesan ?? 'Anggaran belum bisa disimpan. Silakan coba lagi.', 'galat');
                        } else {
                            form.reset();
                            aturProgram();
                            kabar(hasil.pesan, 'sukses');
                            await muat(isi.tahun_anggaran); // tampilkan tahun anggaran yang baru dibuat
                        }
                    } catch {
                        kabar('Anggaran belum bisa dikirim. Periksa koneksi, lalu coba lagi.', 'galat');
                    } finally {
                        el('angSimpan').disabled = false;
                        el('angSimpan').textContent = 'Simpan Anggaran';
                    }
                });

                // T-109: Ubah Anggaran dan riwayat perubahannya.
                const URL_ANGGARAN = "{{ route('bendahara.anggaran-program-kerja.update', ['id' => 0], false) }}".replace(/0$/, '');
                const dialogUbah = el('angDialogUbah');
                const dialogRiwayat = el('angDialogRiwayat');
                const inputBaru = el('angNominalBaru');
                let diubah = null;
                let dilihat = null;

                const sebutan = (a) => [a.nama_program, a.nama_bidang, a.tahun_anggaran].filter(Boolean).join(' · ');

                // "35.000.000,20" di layar, "35000000.20" untuk server.
                const tulisNominal = (teks) => {
                    const [bulat, ...sisa] = teks.replace(/[^\d,]/g, '').split(',');
                    const n = angka(bulat).slice(0, 13);
                    if (!n) return 'Rp ' + tanda(teks);
                    const depan = 'Rp ' + tanda(teks) + new Intl.NumberFormat('id-ID').format(Number(n));
                    return sisa.length ? `${depan},${sisa.join('').slice(0, 2)}` : depan;
                };
                const bacaNominal = (teks) => teks.replace(/[^\d,-]/g, '').replace(',', '.').replace(/\.$/, '');

                // Server menyimpan waktu dalam UTC, ditampilkan dalam WIB.
                const waktuWib = (nilai) => {
                    const w = new Date(`${nilai.replace(' ', 'T')}Z`);
                    const zona = { timeZone: 'Asia/Jakarta' };
                    const hari = w.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', ...zona });
                    return `${hari}, ${w.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', ...zona })} WIB`;
                };

                const galatUbah = (teks) => {
                    el('angGalatUbah').hidden = !teks;
                    el('angGalatUbah').textContent = teks ?? '';
                    inputBaru.setAttribute('aria-invalid', teks ? 'true' : 'false');
                    if (teks) inputBaru.focus();
                };

                bukaUbah = (a) => {
                    diubah = a;
                    el('angUbahProgram').textContent = sebutan(a);
                    el('angNominalLama').textContent = rupiah(Number(a.nominal));
                    inputBaru.value = tulisNominal(a.nominal.replace(/\.00$/, '').replace('.', ','));
                    galatUbah(null);
                    pesan(el('angPesanUbah'), null);
                    dialogUbah.showModal();
                    inputBaru.select();
                };

                inputBaru.addEventListener('input', () => { inputBaru.value = tulisNominal(inputBaru.value); });

                // Selama menyimpan, dialog tidak dapat ditutup supaya hasilnya selalu terlihat.
                dialogUbah.addEventListener('cancel', (e) => { if (el('angSimpanUbah').disabled) e.preventDefault(); });
                document.querySelectorAll('.ang-dialog [data-tutup]').forEach((t) => t.addEventListener('click', () => {
                    if (!el('angSimpanUbah').disabled) t.closest('dialog').close();
                }));

                el('angFormUbah').addEventListener('submit', async (e) => {
                    e.preventDefault();
                    if (el('angSimpanUbah').disabled) return;

                    const nominal = bacaNominal(inputBaru.value);
                    galatUbah(null);
                    pesan(el('angPesanUbah'), null);

                    // Pemeriksaan awal; penentunya tetap validasi di server.
                    if (!nominal) return galatUbah('Nominal anggaran wajib diisi.');
                    if (!(Number(nominal) > 0)) return galatUbah('Nominal anggaran harus lebih dari 0.');

                    el('angSimpanUbah').disabled = true;
                    el('angSimpanUbah').textContent = 'Menyimpan…';

                    try {
                        const r = await fetch(URL_ANGGARAN + diubah.id_anggaran_program_kerja, {
                            method: 'PUT',
                            body: JSON.stringify({ nominal }),
                            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': TOKEN },
                        });
                        const hasil = await r.json().catch(() => ({}));

                        if (r.status === 422) {
                            galatUbah(hasil.errors?.nominal?.[0] ?? hasil.pesan ?? 'Nominal anggaran tidak valid.');
                        } else if (r.status === 401 || r.status === 419) {
                            pesan(el('angPesanUbah'), 'Sesi Anda sudah berakhir. Muat ulang halaman, lalu coba lagi.', 'galat');
                        } else if (!r.ok) {
                            pesan(el('angPesanUbah'), hasil.pesan ?? 'Anggaran belum bisa diubah. Silakan coba lagi.', 'galat');
                        } else {
                            diubah.nominal = hasil.data.nilai_baru;
                            dialogUbah.close();
                            gambar(); // filter yang sedang dipakai tidak berubah
                            pesan(el('angPesanDaftar'), hasil.pesan, 'sukses');
                            el('angPesanDaftar').focus();
                        }
                    } catch {
                        pesan(el('angPesanUbah'), 'Koneksi terputus. Muat ulang halaman untuk memeriksa nominal terakhir.', 'galat');
                    } finally {
                        el('angSimpanUbah').disabled = false;
                        el('angSimpanUbah').textContent = 'Simpan Perubahan';
                    }
                });

                const barisRiwayat = (b) => {
                    const li = buat('li');
                    li.append(
                        `${rupiah(Number(b.nilai_lama))} menjadi `,
                        buat('strong', '', rupiah(Number(b.nilai_baru))),
                        buat('small', '', `${waktuWib(b.diubah_pada)} oleh ${b.diubah_oleh}`),
                    );
                    return li;
                };

                bukaRiwayat = async (a) => {
                    dilihat = a;
                    el('angRiwayatProgram').textContent = sebutan(a);
                    el('angRiwayatIsi').replaceChildren();
                    pesan(el('angPesanRiwayat'), 'Memuat riwayat…');
                    if (!dialogRiwayat.open) dialogRiwayat.showModal();

                    try {
                        const r = await fetch(`${URL_ANGGARAN}${a.id_anggaran_program_kerja}/riwayat`, { headers: { Accept: 'application/json' } });
                        if (r.status === 401) {
                            location.href = URL_MASUK;
                            return;
                        }
                        const hasil = await r.json();
                        if (dilihat !== a) return; // riwayat lain sudah dibuka
                        if (!r.ok) throw new Error(String(r.status));
                        pesan(el('angPesanRiwayat'), hasil.pesan);
                        el('angRiwayatIsi').replaceChildren(...hasil.data.map(barisRiwayat));
                    } catch {
                        if (dilihat !== a) return;
                        pesan(el('angPesanRiwayat'), 'Riwayat belum bisa dimuat.', 'galat');
                        const ulang = buat('button', '', 'Coba lagi');
                        ulang.type = 'button';
                        ulang.addEventListener('click', () => bukaRiwayat(a));
                        el('angPesanRiwayat').append(ulang);
                    }
                };
            }

            muat(tahunIni);
        })();
    </script>
@endpush
