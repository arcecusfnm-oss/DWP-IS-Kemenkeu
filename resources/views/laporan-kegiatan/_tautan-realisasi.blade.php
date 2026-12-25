{{-- T-097 (B-085, US-152): laporan realisasi pada detail laporan kegiatan.
     Data dan hak menautkan dari GET/PUT /api/laporan-kegiatan/{id}/laporan-realisasi (T-096).
     Pakai: elemen.append(kotakTautanRealisasi(idLaporanKegiatan)) --}}
@push('styles')
    <style>
        .tr-kotak { padding: 12px 14px; background: #FDF1EA; border: 1px solid #F4B997; border-radius: 10px; font-size: 13px; color: #3B2F2A; min-width: 0; flex-shrink: 0; }
        .tr-judul { margin-bottom: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #9a3f1d; }
        .tr-isi { line-height: 1.55; white-space: pre-wrap; overflow-wrap: anywhere; }
        .tr-kecil { margin-top: 4px; font-size: 12px; color: #7d4328; }
        .tr-kotak label { display: block; margin: 12px 0 6px; font-weight: 600; }
        .tr-baris { display: flex; flex-wrap: wrap; gap: 8px; }
        .tr-baris select { flex: 1 1 240px; min-width: 0; max-width: 100%; min-height: 44px; padding: 8px 10px; border: 1px solid #d9c3b8; border-radius: 8px; background: #fff; font: inherit; }
        .tr-baris button { min-height: 44px; padding: 0 16px; border: 0; border-radius: 8px; background: #f4b99a; color: #3b2a25; font: inherit; font-weight: 600; cursor: pointer; }
        .tr-baris button:disabled { opacity: .6; cursor: wait; }
        .tr-kotak :is(select, button):focus-visible { outline: 3px solid #9a3f1d; outline-offset: 1px; }
        .tr-pesan { margin-top: 8px; font-weight: 600; color: #155c2c; }
        .tr-pesan.galat { color: #8f1d18; }
        @media (max-width: 480px) { .tr-baris select, .tr-baris button { flex: 1 1 100%; } }
    </style>
@endpush

@push('scripts')
    <script>
        window.kotakTautanRealisasi = (idLaporan) => {
            const URL_TAUTAN = "{{ route('api.laporan-kegiatan.laporan-realisasi.show', ['id' => '__ID__'], false) }}".replace('__ID__', encodeURIComponent(idLaporan));
            const TOKEN = "{{ csrf_token() }}";

            const buat = (tag, kelas, teks) => {
                const e = document.createElement(tag);
                if (kelas) e.className = kelas;
                if (teks !== undefined) e.textContent = teks; // data tidak pernah menjadi HTML
                return e;
            };
            const tanggal = (t) => String(t || '').slice(0, 10).split('-').reverse().join('-');
            const nama = (r) => {
                const teks = String(r.judul_kegiatan || r.penjelasan_singkat || '');
                return teks.length > 60 ? `${teks.slice(0, 60)}…` : teks;
            };

            const kotak = buat('div', 'tr-kotak');
            const isi = buat('div');
            isi.append(buat('div', 'tr-isi', 'Memuat…'));
            kotak.append(buat('div', 'tr-judul', 'Laporan Realisasi'), isi);

            const tampilTautan = (wadah, r) => {
                if (!r) {
                    wadah.replaceChildren(buat('div', 'tr-isi', 'Belum ada laporan realisasi yang ditautkan.'));
                    return;
                }
                wadah.replaceChildren(
                    buat('strong', 'tr-isi', r.judul_kegiatan || '(Tanpa judul)'),
                    buat('div', 'tr-kecil', `${tanggal(r.tanggal)} • ${r.status}`),
                    buat('div', 'tr-isi', r.penjelasan_singkat),
                );
            };

            const gambar = (data) => {
                const tautan = buat('div');
                tampilTautan(tautan, data.laporan_realisasi);
                isi.replaceChildren(tautan);

                if (!data.boleh_menautkan) return;

                const id = `trPilih${idLaporan}`;
                const label = buat('label', '', 'Pilihan Laporan Realisasi');
                label.htmlFor = id;
                const pilih = buat('select');
                pilih.id = id;
                pilih.add(new Option('-- Tidak ditautkan --', ''));
                data.pilihan.forEach((r) => pilih.add(new Option(`${tanggal(r.tanggal)} • ${nama(r)} (${r.status})`, r.id_laporan_realisasi)));
                pilih.value = data.laporan_realisasi?.id_laporan_realisasi ?? '';

                const simpan = buat('button', '', 'Simpan Tautan');
                simpan.type = 'button';
                const pesan = buat('div', 'tr-pesan');
                pesan.setAttribute('role', 'status');

                simpan.addEventListener('click', async () => {
                    simpan.disabled = true;
                    pesan.textContent = '';
                    let teks = 'Tautan belum bisa disimpan. Periksa koneksi, lalu coba lagi.';
                    let berhasil = false;

                    try {
                        const r = await fetch(URL_TAUTAN, {
                            method: 'PUT',
                            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': TOKEN },
                            body: JSON.stringify({ laporan_realisasi_id: pilih.value ? Number(pilih.value) : null }),
                        });
                        const hasil = await r.json().catch(() => ({}));
                        berhasil = r.ok;

                        if (r.status === 401 || r.status === 419) {
                            teks = 'Sesi Anda sudah berakhir. Muat ulang halaman, lalu coba lagi.';
                        } else {
                            teks = hasil.pesan || 'Tautan belum bisa disimpan.';
                        }
                        if (berhasil) tampilTautan(tautan, hasil.laporan_realisasi);
                    } catch {
                        // Pesan bawaan di atas sudah sesuai.
                    }

                    pesan.className = berhasil ? 'tr-pesan' : 'tr-pesan galat';
                    pesan.textContent = teks;
                    simpan.disabled = false;
                });

                const baris = buat('div', 'tr-baris');
                baris.append(pilih, simpan);
                isi.append(label, baris);
                if (!data.pilihan.length) {
                    isi.append(buat('div', 'tr-kecil', 'Belum ada laporan realisasi di bidang Anda.'));
                }
                isi.append(pesan);
            };

            fetch(URL_TAUTAN, { headers: { Accept: 'application/json' } })
                .then(async (r) => {
                    if (!r.ok) throw new Error();
                    gambar(await r.json());
                })
                .catch(() => isi.replaceChildren(buat('div', 'tr-isi', 'Laporan realisasi belum bisa dimuat.')));

            return kotak;
        };
    </script>
@endpush
