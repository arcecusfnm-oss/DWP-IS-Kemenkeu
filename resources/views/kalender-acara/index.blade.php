{{-- T-003 (B-113, US-012): Kalender Acara bulanan untuk semua peran.
     Data dari GET /api/kalender-acara (T-002). Layout mengikuti peran. --}}
@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Kalender Acara')

@push('styles')
    <style>
        .kal-kepala h1 { margin: 0; color: var(--coklat-tua); font-family: "Gelasio", serif; font-size: 28px; }
        .kal-kepala p { margin: 8px 0 0; color: var(--coklat); font-size: 14px; }

        .kal-tata { display: grid; grid-template-columns: minmax(0, 1fr); gap: 20px; align-items: start; }
        .kal-tata.ada-detail { grid-template-columns: minmax(0, 1fr) 320px; }

        .kal-kartu, .kal-detail { background: #fff; border: 1px solid #f1dfd5; border-radius: 16px; padding: 24px; }

        .kal-alat { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 18px; }
        .kal-alat h2 { flex: 1; min-width: 150px; margin: 0 6px; font-size: 20px; color: var(--ink); }
        .kal-tombol { display: inline-flex; align-items: center; justify-content: center; min-width: 44px; height: 44px;
            padding: 0 12px; border: 1px solid #d9c3b8; border-radius: 8px; background: #fff; color: var(--ink); }
        .kal-tombol:hover { background: var(--peach-muda); }
        .kal-tombol.utama { background: var(--peach); border-color: var(--peach); font-size: 14px; font-weight: 600; }
        .kal-saring { height: 44px; max-width: 100%; padding: 0 12px; border: 1px solid #d9c3b8; border-radius: 8px;
            background: #fff; color: var(--ink); font: inherit; font-size: 14px; }
        .kal-kartu :is(button, select):focus-visible, .kal-detail button:focus-visible {
            outline: 3px solid #9a3f1d; outline-offset: 1px; }

        .kal-pesan { margin-bottom: 14px; padding: 12px 14px; border-radius: 8px; background: #fdf1ea;
            color: var(--coklat-tua); font-size: 14px; }
        .kal-pesan.galat { background: #fdecea; color: #8f1d18; }
        .kal-pesan button { margin-left: 8px; font-weight: 600; text-decoration: underline; }

        .kal-kisi { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); border: 1px solid #ead5ca;
            border-radius: 10px; overflow: hidden; background: #ead5ca; gap: 1px; }
        .kal-kisi.memuat { opacity: .5; }
        .kal-nama-hari { padding: 12px 4px; background: #fbd9c8; text-align: center; font-size: 12px; font-weight: 600; }
        .kal-hari { position: relative; min-width: 0; min-height: 108px; padding: 8px; background: #fff; }
        .kal-hari.luar { background: #f8f5f3; }
        .kal-angka { display: inline-flex; align-items: center; justify-content: center; min-width: 24px; height: 24px;
            font-size: 13px; font-weight: 600; }
        .kal-hari.minggu .kal-angka { color: #b3211b; }
        .kal-hari.luar .kal-angka { color: #766a65; font-weight: 400; }
        .kal-hari.hari-ini { background: #fff6f1; box-shadow: inset 0 0 0 2px #9a3f1d; }
        .kal-hari.hari-ini .kal-angka { border-radius: 50%; background: #9a3f1d; color: #fff; }

        .kal-acara { display: block; width: 100%; margin-top: 4px; padding: 5px 6px; border-left: 4px solid var(--warna);
            border-radius: 4px; background: color-mix(in srgb, var(--warna) 15%, #fff); color: var(--warna);
            font-size: 11px; font-weight: 600; text-align: left; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .kal-acara:hover, .kal-acara.dipilih { background: color-mix(in srgb, var(--warna) 28%, #fff); }
        .kal-lainnya { margin-top: 4px; padding: 3px 4px; color: var(--coklat-tua); font-size: 11px; font-weight: 600; }
        .kal-lainnya:hover { text-decoration: underline; }
        .kal-buka-hari { display: none; }

        .kal-keterangan { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 18px;
            padding-top: 14px; border-top: 1px solid #f1dfd5; font-size: 12px; }
        .kal-bidang { display: inline-block; padding: 5px 12px; border-radius: 999px; font-size: 12px; font-weight: 600;
            background: color-mix(in srgb, var(--warna) 15%, #fff); color: var(--warna); }

        .kal-detail-kepala { display: flex; align-items: center; justify-content: space-between; gap: 10px;
            padding-bottom: 12px; margin-bottom: 16px; border-bottom: 1px solid #f1dfd5; }
        .kal-detail-kepala h2 { margin: 0; font-size: 17px; }
        .kal-tutup { width: 44px; height: 44px; margin: -8px -10px -8px 0; font-size: 26px; line-height: 1; }
        .kal-detail h3 { margin: 0 0 8px; font-size: 16px; overflow-wrap: anywhere; }
        .kal-detail dl { margin: 16px 0 0; }
        .kal-detail dt { font-size: 12px; font-weight: 600; color: var(--coklat); }
        .kal-detail dd { margin: 2px 0 14px; font-size: 14px; line-height: 1.55; overflow-wrap: anywhere; white-space: pre-line; }
        .kal-status { display: inline-block; margin-top: 8px; padding: 5px 12px; border-radius: 999px; background: #f1eeec;
            color: #4d423d; font-size: 12px; font-weight: 600; }
        .kal-daftar .kal-acara { margin-top: 8px; padding: 12px; font-size: 13px; white-space: normal; overflow-wrap: anywhere; }
        .kal-kembali { display: inline-block; min-height: 44px; font-size: 13px; font-weight: 600; color: #9a3f1d; }
        .kal-latar { display: none; }

        @media (max-width: 1200px) {
            .kal-tata.ada-detail { grid-template-columns: minmax(0, 1fr); }
            .kal-detail { position: fixed; left: 0; right: 0; bottom: 0; z-index: 41; max-height: 80vh; overflow-y: auto;
                border-radius: 16px 16px 0 0; }
            .kal-latar:not([hidden]) { display: block; position: fixed; inset: 0; z-index: 40; background: rgba(40, 25, 18, .45); }
        }

        /* Ponsel: kotak hari menjadi satu tombol, acara tampil sebagai garis warna. */
        @media (max-width: 640px) {
            .content.kal-halaman { padding: 12px; gap: 12px; }
            .kal-kartu { padding: 12px; }
            .kal-kepala h1 { font-size: 23px; }
            .kal-alat { gap: 8px; }
            .kal-alat h2 { order: -1; flex-basis: 100%; margin: 0; font-size: 18px; }
            .kal-saring { flex: 1; min-width: 0; }
            .kal-nama-hari { padding: 9px 0; font-size: 11px; }
            .kal-hari { min-height: 58px; padding: 4px; }
            .kal-acara { height: 5px; margin-top: 3px; padding: 0; border: 0; border-radius: 3px; background: var(--warna); font-size: 0; }
            .kal-lainnya { padding: 0; font-size: 0; }
            .kal-lainnya::after { content: attr(data-singkat); font-size: 10px; }
            .kal-kisi .kal-acara, .kal-lainnya { pointer-events: none; }
            .kal-buka-hari { display: block; position: absolute; inset: 0; width: 100%; height: 100%; }
            .kal-daftar .kal-acara { height: auto; margin-top: 8px; padding: 14px 12px; border-left: 4px solid var(--warna);
                background: color-mix(in srgb, var(--warna) 15%, #fff); font-size: 14px; }
        }
    </style>
@endpush

@section('content')
    <div class="content kal-halaman">
        <div class="kal-kartu kal-kepala">
            <h1>Kalender Acara</h1>
            <p>Jadwal kegiatan program kerja Dharma Wanita Persatuan Kementerian Keuangan.</p>
        </div>

        <div class="kal-tata" id="kalTata">
            <section class="kal-kartu" aria-label="Kalender bulanan">
                <div class="kal-alat">
                    <button type="button" class="kal-tombol" id="kalSebelum" aria-label="Bulan sebelumnya">&#8249;</button>
                    <button type="button" class="kal-tombol" id="kalBerikut" aria-label="Bulan berikutnya">&#8250;</button>
                    <h2 id="kalJudul" aria-live="polite"></h2>
                    <button type="button" class="kal-tombol utama" id="kalHariIni">Hari ini</button>
                    <select class="kal-saring" id="kalSaring" aria-label="Saring menurut bidang">
                        <option value="">Semua Bidang</option>
                    </select>
                </div>

                <div class="kal-pesan" id="kalPesan" role="status" hidden></div>
                <div class="kal-kisi" id="kalKisi"></div>
                <div class="kal-keterangan" id="kalKeterangan"></div>
            </section>

            <div class="kal-latar" id="kalLatar" hidden></div>
            <aside class="kal-detail" id="kalDetail" aria-label="Detail kegiatan" tabindex="-1" hidden>
                <div class="kal-detail-kepala">
                    <h2 id="kalDetailJudul">Detail Kegiatan</h2>
                    <button type="button" class="kal-tutup" id="kalTutup" aria-label="Tutup detail">&times;</button>
                </div>
                <div id="kalDetailIsi"></div>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const URL_DATA = {{ Illuminate\Support\Js::from(route('api.kalender-acara.index', [], false)) }};
            const URL_MASUK = {{ Illuminate\Support\Js::from(route('login', [], false)) }};
            const HARI = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
            const MAKS_TAMPIL = 2;

            const el = (id) => document.getElementById(id);
            const buat = (tag, kelas, teks) => {
                const e = document.createElement(tag);
                if (kelas) e.className = kelas;
                if (teks !== undefined) e.textContent = teks; // textContent: data tidak pernah menjadi HTML
                return e;
            };

            // Tanggal diolah sebagai teks TTTT-BB-HH agar tidak bergeser karena zona waktu.
            const keUtc = (t) => new Date(t + 'T00:00:00Z');
            const keTeks = (d) => d.toISOString().slice(0, 10);
            const format = (t, opsi) => new Intl.DateTimeFormat('id-ID', { timeZone: 'UTC', ...opsi }).format(keUtc(t));
            const panjang = (t) => format(t, { day: 'numeric', month: 'long', year: 'numeric' });
            const hariIni = () => new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date());

            let data = null;
            let urutan = 0;
            let pemicu = null;
            let idDipilih = null;

            const acaraTersaring = () => {
                const bidang = el('kalSaring').value;
                return data.data.filter((a) => bidang === '' || String(a.id_bidang) === bidang);
            };
            const acaraPada = (t) => acaraTersaring().filter((a) => a.tanggal_mulai <= t && a.tanggal_selesai >= t);

            const pesan = (teks, galat = false) => {
                const p = el('kalPesan');
                p.hidden = !teks;
                p.classList.toggle('galat', galat);
                p.textContent = teks ?? '';
            };

            const tombolAcara = (a, buka) => {
                const b = buat('button', 'kal-acara', a.nama_kegiatan);
                b.type = 'button';
                b.title = a.nama_kegiatan;
                b.style.setProperty('--warna', a.warna);
                b.classList.toggle('dipilih', a.id_kegiatan === idDipilih);
                b.addEventListener('click', () => buka(a, b));
                return b;
            };

            const gambar = () => {
                const kisi = el('kalKisi');
                kisi.replaceChildren(...HARI.map((h) => buat('div', 'kal-nama-hari', h)));

                const awal = data.bulan + '-01';
                const geser = (keUtc(awal).getUTCDay() + 6) % 7; // minggu dimulai Senin
                const mulai = keUtc(awal);
                const akhir = keUtc(awal);
                akhir.setUTCMonth(akhir.getUTCMonth() + 1, 0);
                const jumlah = Math.ceil((geser + akhir.getUTCDate()) / 7) * 7;
                mulai.setUTCDate(1 - geser);

                for (let i = 0; i < jumlah; i++) {
                    const tgl = keTeks(mulai);
                    const kotak = buat('div', 'kal-hari');
                    const luar = !tgl.startsWith(data.bulan);
                    kotak.classList.toggle('luar', luar);
                    kotak.classList.toggle('minggu', i % 7 === 6);
                    kotak.classList.toggle('hari-ini', tgl === hariIni());
                    if (tgl === hariIni()) kotak.setAttribute('aria-current', 'date');
                    kotak.append(buat('span', 'kal-angka', String(mulai.getUTCDate())));

                    const acara = luar ? [] : acaraPada(tgl);
                    acara.slice(0, MAKS_TAMPIL).forEach((a) => kotak.append(tombolAcara(a, bukaAcara)));

                    if (acara.length > MAKS_TAMPIL) {
                        const sisa = acara.length - MAKS_TAMPIL;
                        const lain = buat('button', 'kal-lainnya', `+${sisa} lainnya`);
                        lain.type = 'button';
                        lain.dataset.singkat = `+${sisa}`;
                        lain.addEventListener('click', () => bukaHari(tgl, lain));
                        kotak.append(lain);
                    }

                    if (acara.length) {
                        const buka = buat('button', 'kal-buka-hari');
                        buka.type = 'button';
                        buka.setAttribute('aria-label', `${panjang(tgl)}, ${acara.length} acara`);
                        buka.addEventListener('click', () => acara.length === 1 ? bukaAcara(acara[0], buka) : bukaHari(tgl, buka));
                        kotak.append(buka);
                    }

                    kisi.append(kotak);
                    mulai.setUTCDate(mulai.getUTCDate() + 1);
                }

                const kosong = acaraTersaring().length === 0;
                pesan(kosong ? (data.pesan ?? 'Tidak ada acara untuk bidang ini pada bulan ini.') : null);
            };

            const gambarBidang = () => {
                const saring = el('kalSaring');
                const dipilih = saring.value;
                saring.replaceChildren(new Option('Semua Bidang', ''),
                    ...data.bidang.map((b) => new Option(b.nama_bidang, b.id_bidang)));
                saring.value = dipilih;

                el('kalKeterangan').replaceChildren(buat('strong', '', 'Keterangan Bidang:'), ...data.bidang.map((b) => {
                    const p = buat('span', 'kal-bidang', b.nama_bidang);
                    p.style.setProperty('--warna', b.warna);
                    return p;
                }));
            };

            const tampilkanDetail = (judul, isi, dari) => {
                if (dari && !el('kalDetail').contains(dari)) pemicu = dari;
                el('kalDetailJudul').textContent = judul;
                el('kalDetailIsi').replaceChildren(...isi);
                el('kalDetail').hidden = false;
                el('kalLatar').hidden = false;
                el('kalTata').classList.add('ada-detail');
                el('kalDetail').focus({ preventScroll: true });
            };

            const tutupDetail = () => {
                if (el('kalDetail').hidden) return;
                el('kalDetail').hidden = true;
                el('kalLatar').hidden = true;
                el('kalTata').classList.remove('ada-detail');
                document.querySelectorAll('.kal-acara.dipilih').forEach((e) => e.classList.remove('dipilih'));
                idDipilih = null;
                if (pemicu?.isConnected) pemicu.focus({ preventScroll: true });
                pemicu = null;
            };

            const bukaAcara = (a, dari, kembali) => {
                idDipilih = a.id_kegiatan;
                document.querySelectorAll('#kalKisi .kal-acara.dipilih').forEach((e) => e.classList.remove('dipilih'));
                if (dari?.closest('#kalKisi') && dari.classList.contains('kal-acara')) dari.classList.add('dipilih');

                const isi = [];
                if (kembali) {
                    const b = buat('button', 'kal-kembali', '‹ Kembali ke daftar');
                    b.type = 'button';
                    b.addEventListener('click', kembali);
                    isi.push(b);
                }

                const bidang = buat('span', 'kal-bidang', a.nama_bidang);
                bidang.style.setProperty('--warna', a.warna);
                isi.push(buat('h3', '', a.nama_kegiatan), bidang);

                if (a.status_program !== 'Disetujui') {
                    isi.push(document.createTextNode(' '), buat('span', 'kal-status', `Program: ${a.status_program}`));
                }

                const dl = buat('dl');
                const baris = [
                    ['Tanggal', a.tanggal_mulai === a.tanggal_selesai
                        ? panjang(a.tanggal_mulai)
                        : `${panjang(a.tanggal_mulai)} – ${panjang(a.tanggal_selesai)}`],
                    ['Program Kerja', a.nama_program],
                    ['Tempat', a.tempat],
                    ['Deskripsi', a.deskripsi],
                ];
                baris.forEach(([label, nilai]) => dl.append(buat('dt', '', label), buat('dd', '', nilai || '-')));
                isi.push(dl);

                tampilkanDetail('Detail Kegiatan', isi, dari);
            };

            const bukaHari = (tgl, dari) => {
                const daftar = buat('div', 'kal-daftar');
                acaraPada(tgl).forEach((a) => daftar.append(tombolAcara(a, () => bukaAcara(a, null, () => bukaHari(tgl)))));
                tampilkanDetail(`Acara ${panjang(tgl)}`, [daftar], dari);
            };

            const muat = async (bulan) => {
                const nomor = ++urutan; // hanya jawaban terakhir yang dipakai saat tombol ditekan cepat
                tutupDetail();
                el('kalKisi').classList.add('memuat');

                try {
                    const r = await fetch(`${URL_DATA}?bulan=${encodeURIComponent(bulan)}`, { headers: { Accept: 'application/json' } });
                    if (r.status === 401) {
                        location.href = URL_MASUK;
                        return;
                    }
                    if (!r.ok) throw new Error(String(r.status));
                    const hasil = await r.json();
                    if (nomor !== urutan) return;

                    data = hasil;
                    el('kalJudul').textContent = format(data.bulan + '-01', { month: 'long', year: 'numeric' });
                    gambarBidang();
                    gambar();
                    history.replaceState(history.state, '', `?bulan=${data.bulan}`);
                } catch {
                    if (nomor !== urutan) return;
                    pesan('Kalender belum bisa dimuat.', true);
                    const ulang = buat('button', '', 'Coba lagi');
                    ulang.type = 'button';
                    ulang.addEventListener('click', () => muat(bulan));
                    el('kalPesan').append(ulang);
                } finally {
                    if (nomor === urutan) el('kalKisi').classList.remove('memuat');
                }
            };

            el('kalSebelum').addEventListener('click', () => data && muat(data.bulan_sebelumnya));
            el('kalBerikut').addEventListener('click', () => data && muat(data.bulan_berikutnya));
            el('kalHariIni').addEventListener('click', () => muat(hariIni().slice(0, 7)));
            el('kalSaring').addEventListener('change', () => { tutupDetail(); if (data) gambar(); });
            el('kalTutup').addEventListener('click', tutupDetail);
            el('kalLatar').addEventListener('click', tutupDetail);
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') tutupDetail(); });

            const diminta = new URLSearchParams(location.search).get('bulan') ?? '';
            muat(/^20\d{2}-(0[1-9]|1[0-2])$/.test(diminta) ? diminta : hariIni().slice(0, 7));
        })();
    </script>
@endpush
