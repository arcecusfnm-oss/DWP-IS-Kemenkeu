{{-- T-056 (B-033): kolom pencarian keahlian dan tabel hasil.
     Data dari api.anggota.cari-keahlian (PencarianKeahlianController@cari, T-055):
     GET ?q=<2-100 karakter>  ->  { hasil: [{ nama_lengkap, nama_bidang, nama_unit_kerja }] }, maks. 50 baris.
     Layout mengikuti peran (PeranProgramKerja::layoutHalaman), sama seperti Struktur Organisasi. --}}
@extends($layout)

@section('title', 'Cari Keahlian Anggota')

@section('content')
    <style>
        /* pk-kh: pola Kelola Anggota; hanya hal yang belum ada di admin.css */
        .pk-kh [hidden] { display: none !important; }
        .pk-kh .akun-filter .akun-cari { flex: 1 1 280px; max-width: none; margin-left: 0; }
        .pk-kh .akun-filter .bidang-btn-tambah { height: 44px; border: 0; cursor: pointer; font-family: inherit; }
        .pk-kh .akun-filter .bidang-btn-tambah:disabled { opacity: .6; cursor: wait; }
        .pk-kh-bantuan { margin: -8px 24px 18px; font-size: 12px; color: var(--coklat); }
        .pk-kh-bantuan.galat { color: #b42318; }
        .pk-kh-status { gap: 6px; line-height: 1.6; font-size: 14px; color: var(--coklat); }
        .pk-kh-status:not([hidden])::before { content: ""; width: 96px; height: 96px; margin-bottom: 18px; border-radius: 50%; background: var(--peach-kartu, #fdf1ea) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 24 24' fill='none' stroke='%238d3812' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='m21 21-4.3-4.3'/%3E%3C/svg%3E") center / 40px no-repeat; }
        .pk-kh-status strong { display: block; font-size: 22px; color: #000; }
        .pk-kh-status.galat strong { color: #8d3812; }
        .pk-kh .akun-tabel { min-width: 560px; }
        .pk-kh .akun-footer { margin: 0; }
        @media (max-width: 640px) {
            .pk-kh .akun-filter .bidang-btn-tambah { width: 100%; justify-content: center; }
        }
    </style>

    <div class="content akun-page pk-kh">

        {{-- Kepala halaman --}}
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div>
                    <h1>Cari Keahlian Anggota</h1>
                    <p>Temukan anggota berdasarkan keahlian, keterampilan, atau pengetahuan yang bisa dibagikan.</p>
                </div>
            </div>
        </div>

        <div class="akun-panel">

            {{-- Pencarian --}}
            <form class="akun-filter" id="keahlianForm" role="search" novalidate
                data-endpoint="{{ route('api.anggota.cari-keahlian') }}">
                <label for="keahlianQ" class="sr-only" style="position:absolute;left:-9999px">Kata kunci keahlian</label>
                <div class="akun-cari">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>
                    <input type="search" id="keahlianQ" name="q" maxlength="100" autocomplete="off"
                        placeholder="Contoh: menjahit, bahasa Inggris, akuntansi" value="{{ request('q') }}"
                        aria-describedby="keahlianBantuan">
                </div>
                <button type="submit" class="bidang-btn-tambah" id="keahlianTombol">Cari</button>
            </form>
            <p class="pk-kh-bantuan" id="keahlianBantuan">Masukkan minimal 2 karakter.</p>

            {{-- Hasil --}}
            <div id="keahlianHasil" aria-live="polite">
                <div class="akun-kosong pk-kh-status" id="keahlianStatus">
                    <strong>Mulai pencarian</strong>
                    Ketik kata kunci keahlian lalu tekan Cari.
                </div>

                <div id="keahlianTabelBungkus" hidden>
                    <div class="akun-tabel-wrap">
                        <table class="akun-tabel keahlian-tabel">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Bidang</th>
                                    <th>Unit Kerja Asal</th>
                                </tr>
                            </thead>
                            <tbody id="keahlianBaris"></tbody>
                        </table>
                    </div>
                    <div class="akun-footer" id="keahlianRingkas"></div>
                </div>
            </div>
        </div>

        <noscript>
            <div class="akun-alert akun-alert-galat" role="alert">
                <strong>Halaman ini memerlukan JavaScript untuk melakukan pencarian.</strong>
            </div>
        </noscript>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const BATAS_HASIL = 50; 

            const form = document.getElementById('keahlianForm');
            const endpoint = form.dataset.endpoint;
            const input = document.getElementById('keahlianQ');
            const tombol = document.getElementById('keahlianTombol');
            const bantuan = document.getElementById('keahlianBantuan');
            const status = document.getElementById('keahlianStatus');
            const bungkus = document.getElementById('keahlianTabelBungkus');
            const ringkas = document.getElementById('keahlianRingkas');
            const tbody = document.getElementById('keahlianBaris');
            const bantuanAwal = bantuan.textContent;

            let pengendali = null; // batalkan permintaan lama kalau ada pencarian baru

            function tampilStatus(judul, teks, galat = false) {
                status.replaceChildren();
                const s = document.createElement('strong');
                s.textContent = judul;
                status.append(s, document.createTextNode(teks || ''));
                status.classList.toggle('galat', galat);
                status.hidden = false;
                bungkus.hidden = true;
            }

            function setBantuan(teks, galat) {
                bantuan.textContent = teks;
                bantuan.classList.toggle('galat', galat);
                input.setAttribute('aria-invalid', galat ? 'true' : 'false');
            }

            function sel(teks, label) {
                const td = document.createElement('td');
                td.dataset.label = label;
                td.textContent = teks && String(teks).trim() !== '' ? teks : '—';
                return td;
            }

            const navigasi = document.createElement('div');
            navigasi.style.cssText = 'display:flex;justify-content:center;align-items:center;gap:12px;flex-wrap:wrap;margin-top:16px';
            navigasi.setAttribute('aria-label', 'Navigasi halaman hasil pencarian');
            bungkus.append(navigasi);

            function tampilHasil(hasil, kata, pagination = {}) {
                const halaman = Number(pagination.current_page || 1);
                const batas = Number(pagination.per_page || 10);
                const total = Number(pagination.total || 0);
                const terakhir = Number(pagination.last_page || 1);

                if (!total) {
                    bungkus.hidden = true;
                    navigasi.replaceChildren();
                    tampilStatus('Data tidak ditemukan', `Tidak ada anggota dengan keahlian "${kata}".`);
                    return;
                }

                tbody.replaceChildren();
                hasil.forEach((a, i) => {
                    const tr = document.createElement('tr');
                    tr.append(
                        sel((halaman - 1) * batas + i + 1, 'No'),
                        sel(a.nama_lengkap, 'Nama'),
                        sel(a.nama_bidang, 'Bidang'),
                        sel(a.nama_unit_kerja, 'Unit Kerja Asal')
                    );
                    tbody.append(tr);
                });

                const awal = (halaman - 1) * batas + 1;
                const akhir = Math.min(halaman * batas, total);
                ringkas.textContent = `Menampilkan ${awal}–${akhir} dari ${total} anggota untuk "${kata}".`;

                navigasi.replaceChildren();

                function tombolHalaman(teks, tujuan, nonaktif) {
                    const tombolHalaman = document.createElement('button');
                    tombolHalaman.type = 'button';
                    tombolHalaman.className = 'bidang-btn-tambah';
                    tombolHalaman.textContent = teks;
                    tombolHalaman.disabled = nonaktif;
                    tombolHalaman.addEventListener('click', () => cari(kata, tujuan));
                    navigasi.append(tombolHalaman);
                }

                tombolHalaman('Sebelumnya', halaman - 1, halaman <= 1);

                const info = document.createElement('span');
                info.textContent = `Halaman ${halaman} dari ${terakhir}`;
                info.setAttribute('aria-live', 'polite');
                navigasi.append(info);

                tombolHalaman('Berikutnya', halaman + 1, halaman >= terakhir);

                status.hidden = true;
                bungkus.hidden = false;
            }

            async function cari(kata, halaman = 1) {
                if (pengendali) pengendali.abort();
                pengendali = new AbortController();

                tombol.disabled = true;
                tombol.textContent = 'Mencari...';
                tampilStatus('Mencari...', '');
                bungkus.hidden = true;

                try {
                    const url = endpoint + '?' + new URLSearchParams({
                        q: kata,
                        page: String(halaman)
                    });

                    const res = await fetch(url, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                        signal: pengendali.signal,
                    });

                    if (res.status === 422) {
                        const body = await res.json().catch(() => ({}));
                        const pesan = body.errors?.q?.[0] || 'Kata kunci tidak valid.';
                        setBantuan(pesan, true);
                        tampilStatus('Kata kunci tidak valid', '', true);
                        return;
                    }
                    if (res.status === 401 || res.status === 419) {
                        tampilStatus('Sesi berakhir', 'Silakan masuk kembali.', true);
                        return;
                    }
                    if (res.status === 403) {
                        tampilStatus('Akses ditolak', 'Akun Anda tidak memiliki akses ke pencarian keahlian.', true);
                        return;
                    }
                    if (!res.ok) throw new Error('HTTP ' + res.status);

                    const data = await res.json();
                    tampilHasil(
                        Array.isArray(data.hasil) ? data.hasil : [],
                        kata,
                        data.pagination || {}
                    );
                } catch (e) {
                    if (e.name === 'AbortError') return;
                    tampilStatus('Pencarian gagal', 'Terjadi kesalahan. Silakan coba lagi.', true);
                } finally {
                    if (!pengendali.signal.aborted) {
                        tombol.disabled = false;
                        tombol.textContent = 'Cari';
                    }
                }
            }

            form.addEventListener('submit', (e) => {
                e.preventDefault();
                const kata = input.value.trim();

                if (kata.length < 2) {
                    setBantuan('Kata kunci minimal 2 karakter.', true);
                    tampilStatus('Mulai pencarian', 'Ketik kata kunci keahlian lalu tekan Cari.');
                    input.focus();
                    return;
                }
                setBantuan(bantuanAwal, false);

                // Simpan kata kunci di URL supaya bisa dimuat ulang / dibagikan.
                const u = new URL(window.location.href);
                u.searchParams.set('q', kata);
                history.replaceState(null, '', u);

                cari(kata);
            });

            input.addEventListener('input', () => {
                if (bantuan.classList.contains('galat')) setBantuan(bantuanAwal, false);
            });

            // Kalau halaman dibuka dengan ?q=..., langsung cari.
            const awal = input.value.trim();
            if (awal.length >= 2) cari(awal);
        })();
    </script>
@endpush