{{-- T-079 (B-105, US-062): halaman Arsipkan Data, hanya Admin.
     Angka dari GET ringkasan (T-079), aksi memakai POST admin.arsip-data-lama (T-078).
     Daftar isi arsip (B-106, T-084) menjadi halaman tersendiri dan dapat ditautkan dari sini. --}}
@extends('layouts.admin')

@section('title', 'Arsip Data Lama')

@push('styles')
    <style>
        .ars-kartu { background: #fff; border: 1px solid #f1dfd5; border-radius: 16px; padding: 24px; }
        .ars-kepala h1 { margin: 0; color: var(--coklat-tua); font-family: "Gelasio", serif; font-size: 28px; }
        .ars-kepala p { margin: 8px 0 0; color: var(--coklat); font-size: 14px; line-height: 1.6; }
        .ars-kartu h2 { margin: 0 0 16px; font-size: 18px; color: var(--ink); }

        .ars-kolom { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; align-items: start; }
        .ars-isian { margin: 0 0 16px; min-width: 0; }
        .ars-isian :is(label, .ars-label) { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; }
        .ars-tetap { min-height: 44px; padding: 11px 12px; border: 1px solid #f1dfd5; border-radius: 8px; background: #fdf1ea; font-size: 14px; }
        .ars-isian select { width: 100%; min-height: 44px; padding: 10px 12px; border: 1px solid #d9c3b8; border-radius: 8px;
            background: #fff; color: var(--ink); font: inherit; font-size: 14px; }
        .ars-bantuan { margin: 6px 0 0; color: var(--coklat); font-size: 13px; line-height: 1.5; }

        .ars-angka { display: flex; gap: 12px; margin: 0 0 16px; }
        .ars-angka > div { flex: 1 1 0; min-width: 0; padding: 14px 16px; border: 1px solid #f1dfd5; border-radius: 10px; background: #fdf1ea; }
        .ars-angka dt { color: var(--coklat); font-size: 13px; }
        .ars-angka dd { margin: 4px 0 0; color: var(--coklat-tua); font-size: 24px; font-weight: 700; }

        .ars-pesan { padding: 12px 14px; margin-bottom: 16px; border-radius: 8px; background: #fdf1ea; color: var(--coklat-tua);
            font-size: 14px; line-height: 1.5; }
        .ars-pesan.sukses { background: #e6f4ea; color: #155c2c; }
        .ars-pesan.galat { background: #fdecea; color: #8f1d18; }
        .ars-pesan.info { background: #e4e6ff; color: #1f2a5a; }
        .ars-pesan small { display: block; margin-top: 2px; font-size: 13px; }
        .ars-pesan button { margin-left: 8px; font-weight: 600; text-decoration: underline; }
        .ars-halaman > .ars-pesan { margin-bottom: 0; }

        .ars-tombol { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 44px; padding: 0 20px;
            border: 1px solid transparent; border-radius: 8px; background: var(--utama, #eaa380); color: var(--utama-teks, #3b2a25);
            font-size: 14px; font-weight: 600; }
        .ars-tombol:hover:not(:disabled) { background: var(--utama-hover, #e39570); }
        .ars-tombol:disabled { opacity: .55; cursor: not-allowed; }
        .ars-tombol.garis { background: #fff; border-color: #d9c3b8; }
        .ars-tombol.garis:hover:not(:disabled) { background: #fdf1ea; }
        :is(.ars-halaman, .ars-dialog) :is(button, select):focus-visible { outline: 3px solid #9a3f1d; outline-offset: 1px; }

        .ars-dialog { width: min(460px, calc(100vw - 32px)); margin: auto; padding: 24px; border: 0; border-radius: 16px; color: var(--ink); }
        .ars-dialog::backdrop { background: rgba(43, 26, 20, .55); }
        .ars-dialog h2 { margin: 0 0 8px; font-family: "Gelasio", serif; font-size: 22px; color: var(--coklat-tua); }
        .ars-dialog p { margin: 0 0 20px; font-size: 14px; line-height: 1.6; }
        .ars-dialog-aksi { display: flex; justify-content: flex-end; gap: 10px; }

        @media (max-width: 900px) {
            .ars-kolom { grid-template-columns: minmax(0, 1fr); }
        }

        @media (max-width: 640px) {
            .content.ars-halaman { padding: 12px; gap: 12px; }
            .ars-kartu { padding: 16px; }
            .ars-kepala h1 { font-size: 23px; }
            .ars-kolom { gap: 12px; }
            #arsBuka { width: 100%; }
            .ars-dialog { padding: 20px; }
            .ars-dialog-aksi .ars-tombol { flex: 1 1 0; padding: 0 10px; }
        }
    </style>
@endpush

@section('content')
    <div class="content ars-halaman">
        <div class="ars-kartu ars-kepala">
            <h1>Arsip Data Lama</h1>
            <p>Pindahkan program kerja dan laporan lama agar daftar tetap ringkas.</p>
        </div>

        <div class="ars-pesan" id="arsHasil" role="status" tabindex="-1" hidden></div>

        <div class="ars-kolom">
            <section class="ars-kartu" aria-labelledby="arsAturJudul">
                <h2 id="arsAturJudul">Pengaturan Arsip</h2>

                <div class="ars-isian">
                    <span class="ars-label">Batas usia arsip</span>
                    <div class="ars-tetap">1 tahun</div>
                    <p class="ars-bantuan" id="arsBatas"></p>
                </div>

                <div class="ars-isian">
                    <label for="arsJenis">Jenis data</label>
                    <select id="arsJenis">
                        <option value="semua">Semua data</option>
                        <option value="program_kerja">Program kerja</option>
                        <option value="laporan_kegiatan">Laporan kegiatan</option>
                    </select>
                </div>
            </section>

            <section class="ars-kartu" aria-labelledby="arsRingkasJudul">
                <h2 id="arsRingkasJudul">Ringkasan Data yang Akan Diarsipkan</h2>

                <dl class="ars-angka" aria-live="polite">
                    <div data-jenis="program_kerja">
                        <dt>Program kerja</dt>
                        <dd id="arsProgram">…</dd>
                    </div>
                    <div data-jenis="laporan_kegiatan">
                        <dt>Laporan kegiatan</dt>
                        <dd id="arsLaporan">…</dd>
                    </div>
                </dl>

                <div class="ars-pesan" id="arsInfo" role="status" hidden></div>

                <button type="button" class="ars-tombol" id="arsBuka" disabled>
                    <x-icon name="archive" :size="18" />
                    <span id="arsBukaTeks">Arsipkan Data</span>
                </button>
            </section>
        </div>
    </div>

    <dialog class="ars-dialog" id="arsDialog" aria-labelledby="arsDialogJudul" aria-describedby="arsDialogTeks">
        <h2 id="arsDialogJudul">Arsipkan data lama?</h2>
        <p id="arsDialogTeks"></p>
        <div class="ars-dialog-aksi">
            <button type="button" class="ars-tombol garis" id="arsBatal">Batal</button>
            <button type="button" class="ars-tombol" id="arsYa">Ya, Arsipkan</button>
        </div>
    </dialog>
@endsection

@push('scripts')
    <script>
        (() => {
            const URL_RINGKASAN = "{{ route('admin.arsip-data-lama.ringkasan', [], false) }}";
            const URL_ARSIPKAN = "{{ route('admin.arsip-data-lama', [], false) }}";
            const URL_MASUK = "{{ route('login', [], false) }}";
            const TOKEN = "{{ csrf_token() }}";
            const INFO_BIASA = 'Data yang diarsipkan tidak tampil pada daftar biasa, tetapi tetap ada di riwayat.';
            const INFO_KOSONG = 'Tidak ada data untuk diarsipkan';

            const el = (id) => document.getElementById(id);
            const jenis = el('arsJenis');
            const dialog = el('arsDialog');
            let ringkasan = null;
            let sibuk = false;

            // textContent: data tidak pernah menjadi HTML
            const pesan = (kotak, teks, gaya = '') => {
                kotak.hidden = !teks;
                kotak.className = `ars-pesan ${gaya}`;
                kotak.textContent = teks ?? '';
            };

            const tanggal = (nilai) => new Date(`${nilai}T00:00:00Z`)
                .toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' });

            // Server menyimpan waktu dalam UTC, ditampilkan dalam WIB.
            const waktuWib = (nilai) => {
                const w = new Date(`${nilai.replace(' ', 'T')}Z`);
                const zona = { timeZone: 'Asia/Jakarta' };
                const hari = w.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', ...zona });
                const jam = w.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', ...zona });
                return `${hari}, ${jam} WIB`;
            };

            const terpilih = (nama) => jenis.value === 'semua' || jenis.value === nama;

            const sebutan = (program, laporan) => [
                terpilih('program_kerja') ? `${program} program kerja` : null,
                terpilih('laporan_kegiatan') ? `${laporan} laporan kegiatan` : null,
            ].filter(Boolean).join(' dan ');

            const total = () => (terpilih('program_kerja') ? ringkasan.jumlah_program_kerja : 0)
                + (terpilih('laporan_kegiatan') ? ringkasan.jumlah_laporan_kegiatan : 0);

            const tampilkan = () => {
                document.querySelectorAll('.ars-angka [data-jenis]').forEach((kotak) => {
                    kotak.hidden = !terpilih(kotak.dataset.jenis);
                });
                if (!ringkasan) return;

                el('arsProgram').textContent = ringkasan.jumlah_program_kerja;
                el('arsLaporan').textContent = ringkasan.jumlah_laporan_kegiatan;
                el('arsBatas').textContent = `Data sebelum ${tanggal(ringkasan.batas_tanggal)} akan diarsipkan.`;

                const kosong = total() === 0;
                pesan(el('arsInfo'), kosong ? INFO_KOSONG : INFO_BIASA, 'info');
                el('arsBuka').disabled = kosong || sibuk;
            };

            const muat = async () => {
                try {
                    const r = await fetch(URL_RINGKASAN, { headers: { Accept: 'application/json' } });
                    if (r.status === 401) {
                        location.href = URL_MASUK;
                        return;
                    }
                    if (!r.ok) throw new Error(String(r.status));
                    ringkasan = await r.json();
                    tampilkan();
                } catch {
                    ringkasan = null;
                    el('arsProgram').textContent = '–';
                    el('arsLaporan').textContent = '–';
                    el('arsBuka').disabled = true;
                    pesan(el('arsInfo'), 'Ringkasan belum bisa dimuat.', 'galat');
                    const ulang = document.createElement('button');
                    ulang.type = 'button';
                    ulang.textContent = 'Coba lagi';
                    ulang.addEventListener('click', muat);
                    el('arsInfo').append(ulang);
                }
            };

            const kabar = (teks, gaya, keterangan) => {
                pesan(el('arsHasil'), teks, gaya);
                if (keterangan) {
                    const kecil = document.createElement('small');
                    kecil.textContent = keterangan;
                    el('arsHasil').append(kecil);
                }
                el('arsHasil').focus();
            };

            const atur = (nilai) => {
                sibuk = nilai;
                jenis.disabled = nilai;
                el('arsBuka').disabled = nilai || !ringkasan || total() === 0;
                el('arsBukaTeks').textContent = nilai ? 'Mengarsipkan…' : 'Arsipkan Data';
            };

            const arsipkan = async () => {
                if (sibuk) return;
                dialog.close();
                pesan(el('arsHasil'), null);
                atur(true);

                try {
                    const r = await fetch(URL_ARSIPKAN, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': TOKEN },
                        body: JSON.stringify({ jenis: jenis.value }),
                    });
                    const hasil = await r.json().catch(() => ({}));

                    if (r.status === 401) {
                        location.href = URL_MASUK;
                        return;
                    }

                    if (r.status === 419) {
                        kabar('Sesi Anda sudah berakhir. Muat ulang halaman, lalu coba lagi.', 'galat');
                    } else if (!r.ok) {
                        kabar('Data belum bisa diarsipkan. Silakan coba lagi.', 'galat');
                    } else {
                        const program = hasil.jumlah_program_kerja_diarsipkan;
                        const laporan = hasil.jumlah_laporan_diarsipkan;

                        if (program + laporan === 0) {
                            kabar(hasil.pesan, 'info');
                        } else {
                            kabar(
                                `Pengarsipan selesai. ${sebutan(program, laporan)} dipindahkan ke arsip.`,
                                'sukses',
                                `Dijalankan pada ${waktuWib(hasil.diarsipkan_pada)}`
                            );
                        }
                    }
                } catch {
                    kabar('Koneksi terputus. Periksa ringkasan di bawah sebelum mencoba lagi.', 'galat');
                }

                await muat();
                atur(false);
            };

            jenis.addEventListener('change', () => {
                pesan(el('arsHasil'), null);
                tampilkan();
            });

            el('arsBuka').addEventListener('click', () => {
                const data = sebutan(ringkasan.jumlah_program_kerja, ringkasan.jumlah_laporan_kegiatan);
                el('arsDialogTeks').textContent =
                    `${data} sebelum ${tanggal(ringkasan.batas_tanggal)} akan dipindahkan ke arsip.`;
                dialog.showModal();
            });

            el('arsBatal').addEventListener('click', () => dialog.close());
            el('arsYa').addEventListener('click', arsipkan);

            muat();
        })();
    </script>
@endpush
