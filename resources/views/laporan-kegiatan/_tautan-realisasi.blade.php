{{-- T-097 (B-085, US-152): laporan realisasi pada detail laporan kegiatan.
     Data dan hak menautkan dari GET/PUT /api/laporan-kegiatan/{id}/laporan-realisasi (T-096).
     Pakai: elemen.append(kotakTautanRealisasi(idLaporanKegiatan)) --}}
@push('styles')
    <style>
        .tr-kotak { padding-top: 14px; border-top: 1px solid #eaded6; font-size: 13px; color: #3B2F2A; min-width: 0; flex-shrink: 0; }
        .tr-judul { margin-bottom: 8px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #C8643B; }
        .tr-kotak.tr-form { padding: 0; border: 0; font-size: inherit; }
        .tr-form .akun-input select { width: 100%; }
        
        .tr-kotak:not(.tr-form) label { display: block; margin: 0 0 6px; font-weight: 600; }
        .tr-kotak:not(.tr-form) select { width: 100%; min-height: 44px; padding: 8px 12px; border: 1px solid #d9c3b8; border-radius: 8px; background: #fff; font: inherit; }
        .tr-kecil { margin-top: 6px; font-size: 12px; color: #7A6A62; }
        .tr-kartu { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 14px; background: #FDF1EA; border: 1px solid #f0d9cd; border-radius: 10px; }
        .tr-info { flex: 1 1 200px; min-width: 0; overflow-wrap: anywhere; }
        .tr-ikon { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 8px; background: #ffdccd; color: #9A421F; }
        .tr-kotak .tr-lihat { display: block; margin-top: 4px; padding: 0; border: 0; background: none; color: #2f5d2a; font: inherit; font-weight: 600; text-decoration: underline; cursor: pointer; }
        .tr-aksi { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
        .tr-kotak .tr-btn { min-height: 40px; padding: 0 16px; border: 1px solid #2f5d2a !important; border-radius: 8px; background: #fff !important; color: #2f5d2a !important; font: inherit; font-weight: 600; cursor: pointer; }
        .tr-kotak .tr-btn.utama { border-color: #9A421F !important; background: #9A421F !important; color: #fff !important; }
        .tr-kotak .tr-btn:disabled { opacity: .6; cursor: wait; }
        .tr-pesan:not(:empty) { margin-bottom: 10px; padding: 10px 14px; border-radius: 8px; background: #d7f0cf; color: #155c2c; font-weight: 600; }
        .tr-pesan.galat:not(:empty) { background: #ffdccd; color: #8f1d18; }
        .tr-detail { margin: auto; width: min(520px, calc(100% - 32px)); max-height: calc(100vh - 32px); padding: 20px; border: 0; border-radius: 12px; box-sizing: border-box; }
        .tr-detail::backdrop { background: rgba(60, 40, 30, .45); }
        .tr-foto { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; margin: 10px 0; }
        .tr-foto img { width: 100%; height: 100px; object-fit: cover; border-radius: 8px; }
    </style>
@endpush

@push('scripts')
    <script>
        window.kotakTautanRealisasi = (idLaporan, { diFormulir = false } = {}) => {
            const URL_TAUTAN = "{{ route('api.laporan-kegiatan.laporan-realisasi.show', ['id' => '__ID__'], false) }}".replace('__ID__', encodeURIComponent(idLaporan));
            const TOKEN = "{{ csrf_token() }}";

            const buat = (tag, kelas, teks) => {
                const e = document.createElement(tag);
                if (kelas) e.className = kelas;
                if (teks !== undefined) e.textContent = teks; // data tidak pernah menjadi HTML
                return e;
            };
            const tanggal = (t) => new Date(t).toLocaleDateString('id-ID', { dateStyle: 'long' });
            const nama = (r) => {
                const teks = String(r.judul_kegiatan || r.penjelasan_singkat || '');
                return teks.length > 60 ? `${teks.slice(0, 60)}…` : teks;
            };
            const tombol = (teks, kelas, aksi) => {
                const t = buat('button', kelas, teks);
                t.type = 'button';
                t.addEventListener('click', aksi);
                return t;
            };
            const URL_REALISASI = "{{ route('api.laporan-realisasi.index', [], false) }}";

            const bukaDetail = async (r) => {
                const res = await fetch(`${URL_REALISASI}/${r.id_laporan_realisasi}`, { headers: { Accept: 'application/json' } });
                if (!res.ok) return alert('Laporan realisasi ini tidak dapat dibuka.');
                const { data, dokumentasi } = await res.json();
                const dialog = buat('dialog', 'tr-detail');
                const foto = buat('div', 'tr-foto');
                dokumentasi.forEach((f) => {
                    const img = buat('img');
                    img.src = `${URL_REALISASI}/${data.id_laporan_realisasi}/dokumentasi/${f.id_dokumentasi_realisasi}`;
                    img.alt = f.nama_file_asli;
                    foto.append(img);
                });
                dialog.append(
                    buat('div', 'tr-judul', 'Laporan Realisasi'),
                    buat('div', 'tr-kecil', tanggal(data.tanggal)),
                    buat('p', '', data.penjelasan_singkat),
                    foto,
                    tombol('Tutup', 'tr-btn utama', () => dialog.close()),
                );
                dialog.addEventListener('close', () => dialog.remove());
                kotak.append(dialog);
                dialog.showModal();
            };

            const kotak = buat('div', diFormulir ? 'tr-kotak tr-form' : 'tr-kotak');
            const isi = buat('div');
            isi.append(buat('div', 'tr-isi', 'Memuat…'));
            if (!diFormulir) kotak.append(buat('div', 'tr-judul', 'Laporan Realisasi'));
            kotak.append(isi);

            const kartu = (r) => {
                const k = buat('div', 'tr-kartu');
                const info = buat('div', 'tr-info');
                info.append(
                    buat('strong', '', `${tanggal(r.tanggal)} - ${nama(r)}`),
                    buat('div', 'tr-kecil', `${r.jumlah_foto} foto`),
                    tombol('Lihat laporan realisasi', 'tr-lihat', () => bukaDetail(r)),
                );
                k.append(buat('span', 'tr-ikon', '▤'), info);
                return k;
            };

            const gambar = (data, teksPesan = '', ganti = false) => {
                const r = data.laporan_realisasi;
                const pesan = buat('div', 'tr-pesan', teksPesan);
                pesan.setAttribute('role', 'status');
                isi.replaceChildren(pesan);

                const simpanTautan = async (nilai, pemicu) => {
                    pemicu.disabled = true;
                    let teks = 'Tautan belum bisa disimpan. Periksa koneksi, lalu coba lagi.';
                    try {
                        const res = await fetch(URL_TAUTAN, {
                            method: 'PUT',
                            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': TOKEN },
                            body: JSON.stringify({ laporan_realisasi_id: nilai }),
                        });
                        const hasil = await res.json().catch(() => ({}));
                        if (res.ok) return gambar({ ...data, laporan_realisasi: hasil.laporan_realisasi }, hasil.pesan);
                        teks = (res.status === 401 || res.status === 419)
                            ? 'Sesi Anda sudah berakhir. Muat ulang halaman, lalu coba lagi.'
                            : hasil.pesan || 'Tautan belum bisa disimpan.';
                    } catch {
                        // Pesan bawaan di atas sudah sesuai.
                    }
                    pesan.className = 'tr-pesan galat';
                    pesan.textContent = teks;
                    pemicu.disabled = false;
                };

                if (r && !ganti && !diFormulir) {
                    const k = kartu(r);
                    if (data.boleh_menautkan) {
                        k.append(
                            tombol('Ganti', 'tr-btn', () => gambar(data, '', true)),
                            tombol('Lepas Tautan', 'tr-btn', (e) => simpanTautan(null, e.currentTarget)),
                        );
                    }
                    isi.append(k);
                    return;
                }

                if (!data.boleh_menautkan) {
                    isi.append(buat('div', '', 'Belum ada laporan realisasi yang ditautkan.'));
                    return;
                }

                const id = `trPilih${idLaporan}`;
                const label = buat('label', '', diFormulir ? 'Laporan Realisasi (opsional)' : 'Tautkan laporan realisasi (opsional)');
                label.htmlFor = id;
                const pilih = buat('select');
                pilih.id = id;
                pilih.add(new Option('Tidak ditautkan', ''));
                data.pilihan.forEach((p) => pilih.add(new Option(`${tanggal(p.tanggal)} - ${nama(p)}`, p.id_laporan_realisasi)));
                pilih.value = r?.id_laporan_realisasi ?? '';

                const petunjuk = data.pilihan.length
                    ? 'Hanya laporan realisasi bidang Anda yang tampil.'
                    : 'Belum ada laporan realisasi di bidang Anda.';
                const nilai = () => (pilih.value ? Number(pilih.value) : null);
                const bungkus = buat('div', diFormulir ? 'akun-input' : '');
                bungkus.append(pilih);
                isi.append(label, bungkus);

                if (diFormulir) {
                    // Di formulir Ubah: tautan langsung tersimpan saat pilihan diganti
                    isi.append(buat('div', 'tr-kecil', `${petunjuk} Tautan langsung tersimpan saat dipilih.`));
                    pilih.addEventListener('change', () => simpanTautan(nilai(), pilih));
                    if (r) isi.append(tombol('Lihat laporan realisasi', 'tr-lihat', () => bukaDetail(r)));
                    return;
                }

                const aksi = buat('div', 'tr-aksi');
                aksi.append(tombol('Simpan Tautan', 'tr-btn utama', (e) => simpanTautan(nilai(), e.currentTarget)));
                isi.append(buat('div', 'tr-kecil', petunjuk), aksi);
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