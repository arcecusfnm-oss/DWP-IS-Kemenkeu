{{-- T-056 (B-033): kolom pencarian keahlian dan tabel hasil.
     Data dari api.anggota.cari-keahlian (PencarianKeahlianController@cari, T-055):
     GET ?q=<2-100 karakter>  ->  { hasil: [{ nama_lengkap, nama_bidang, nama_unit_kerja }] }, maks. 50 baris.
     Layout mengikuti peran (PeranProgramKerja::layoutHalaman), sama seperti Struktur Organisasi. --}}
@extends($layout)

@section('title', 'Cari Keahlian Anggota')

@section('content')
    <style>
        .keahlian-page {
            display: flex;
            flex-direction: column;
            gap: 28px;
            padding: 28px;
        }

        .keahlian-kepala,
        .keahlian-panel {
            background: #fff;
            border: 1px solid #f0e4dd;
            border-radius: 18px;
            box-shadow: 0 1px 3px rgba(60, 30, 15, .08);
        }

        .keahlian-kepala {
            padding: 28px 34px;
        }

        .keahlian-kepala h1 {
            margin: 0 0 8px;
            color: #5b2c1c;
        }

        .keahlian-kepala p {
            margin: 0;
            color: #7a6a62;
        }

        .keahlian-panel {
            padding: 24px;
        }

        .keahlian-form {
            display: flex;
            gap: 10px;
        }

        .keahlian-input {
            position: relative;
            flex: 1;
        }

        .keahlian-input svg {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #9a8a82;
            pointer-events: none;
        }

        .keahlian-input input {
            width: 100%;
            height: 46px;
            padding: 0 14px 0 44px;
            border: 1px solid #d9c9c0;
            border-radius: 10px;
            font: inherit;
            font-size: 15px;
            box-sizing: border-box;
        }

        .keahlian-input input:focus {
            outline: none;
            border-color: #e8967a;
            box-shadow: 0 0 0 3px rgba(232, 150, 122, .2);
        }

        .keahlian-input input[aria-invalid="true"] {
            border-color: #c0392b;
        }

        .keahlian-tombol {
            height: 46px;
            padding: 0 22px;
            border: 0;
            border-radius: 10px;
            background: var(--warna-utama, #c96f4a);
            color: #fff;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }

        .keahlian-tombol:disabled {
            opacity: .6;
            cursor: wait;
        }

        .keahlian-bantuan {
            margin: 8px 0 0;
            font-size: 13px;
            color: #7a6a62;
        }

        .keahlian-bantuan.galat {
            color: #b42318;
        }

        .keahlian-status {
            padding: 32px 16px;
            text-align: center;
            color: #5b4a42;
        }

        .keahlian-status strong {
            display: block;
            font-size: 17px;
            margin-bottom: 4px;
            color: #3a2a22;
        }

        .keahlian-status.galat strong {
            color: #b42318;
        }

        .keahlian-ringkas {
            margin: 0 0 12px;
            font-size: 14px;
            color: #5b4a42;
        }

        .keahlian-tabel-wrap {
            overflow-x: auto;
        }

        .keahlian-tabel {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .keahlian-tabel th,
        .keahlian-tabel td {
            padding: 12px 14px;
            text-align: left;
            border-bottom: 1px solid #f0e4dd;
        }

        .keahlian-tabel th {
            background: #fff6f0;
            font-size: 12px;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #7a6a62;
        }

        .keahlian-tabel td:first-child {
            width: 48px;
            color: #9a8a82;
        }

        @media (max-width: 600px) {
            .keahlian-form {
                flex-direction: column;
            }

            .keahlian-page {
                padding: 14px;
                gap: 16px;
            }

            .keahlian-kepala,
            .keahlian-panel {
                padding: 16px;
            }

            /* Tabel jadi kartu di layar ponsel */
            .keahlian-tabel thead {
                display: none;
            }

            .keahlian-tabel tr {
                display: block;
                padding: 10px 0;
                border-bottom: 1px solid #f0e4dd;
            }

            .keahlian-tabel td {
                display: flex;
                gap: 8px;
                padding: 4px 0;
                border: 0;
            }

            .keahlian-tabel td::before {
                content: attr(data-label);
                min-width: 120px;
                font-weight: 600;
                color: #7a6a62;
            }

            .keahlian-tabel td:first-child {
                display: none;
            }
        }
    </style>

    <section class="keahlian-page">
        <header class="keahlian-kepala">
            <h1>Cari Keahlian Anggota</h1>
            <p>Temukan anggota berdasarkan keahlian, keterampilan, atau pengetahuan yang bisa dibagikan.</p>
        </header>

        <div class="keahlian-panel">
            <form class="keahlian-form" id="keahlianForm" role="search" novalidate
                data-endpoint="{{ route('api.anggota.cari-keahlian') }}">
                <label for="keahlianQ" class="sr-only" style="position:absolute;left:-9999px">Kata kunci keahlian</label>
                <div class="keahlian-input">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>
                    <input type="search" id="keahlianQ" name="q" maxlength="100" autocomplete="off"
                        placeholder="Contoh: menjahit, bahasa Inggris, akuntansi" value="{{ request('q') }}"
                        aria-describedby="keahlianBantuan">
                </div>
                <button type="submit" class="keahlian-tombol" id="keahlianTombol">Cari</button>
            </form>
            <p class="keahlian-bantuan" id="keahlianBantuan">Masukkan minimal 2 karakter.</p>
        </div>

        <div class="keahlian-panel" id="keahlianHasil" aria-live="polite">
            <div class="keahlian-status" id="keahlianStatus">
                <strong>Mulai pencarian</strong>
                Ketik kata kunci keahlian lalu tekan Cari.
            </div>

            <div id="keahlianTabelBungkus" hidden>
                <p class="keahlian-ringkas" id="keahlianRingkas"></p>
                <div class="keahlian-tabel-wrap">
                    <table class="keahlian-tabel">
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
            </div>
        </div>

        <noscript>
            <p class="keahlian-status galat">Halaman ini memerlukan JavaScript untuk melakukan pencarian.</p>
        </noscript>
    </section>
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

            function tampilHasil(hasil, kata) {
                if (!hasil.length) {
                    tampilStatus('Data tidak ditemukan', `Tidak ada anggota dengan keahlian "${kata}".`);
                    return;
                }

                tbody.replaceChildren();
                hasil.forEach((a, i) => {
                    const tr = document.createElement('tr');
                    tr.append(
                        sel(i + 1, 'No'),
                        sel(a.nama_lengkap, 'Nama'),
                        sel(a.nama_bidang, 'Bidang'),
                        sel(a.nama_unit_kerja, 'Unit Kerja Asal')
                    );
                    tbody.append(tr);
                });

                ringkas.textContent = hasil.length >= BATAS_HASIL ?
                    `Menampilkan ${BATAS_HASIL} hasil pertama untuk "${kata}". Perjelas kata kunci untuk mempersempit hasil.` :
                    `Ditemukan ${hasil.length} anggota dengan keahlian "${kata}".`;

                status.hidden = true;
                bungkus.hidden = false;
            }

            async function cari(kata) {
                if (pengendali) pengendali.abort();
                pengendali = new AbortController();

                tombol.disabled = true;
                tombol.textContent = 'Mencari...';
                tampilStatus('Mencari...', '');

                try {
                    const url = endpoint + '?' + new URLSearchParams({ q: kata });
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
                    tampilHasil(Array.isArray(data.hasil) ? data.hasil : [], kata);
                } catch (e) {
                    if (e.name === 'AbortError') return;
                    tampilStatus('Pencarian gagal', 'Terjadi kesalahan. Silakan coba lagi.', true);
                } finally {
                    tombol.disabled = false;
                    tombol.textContent = 'Cari';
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