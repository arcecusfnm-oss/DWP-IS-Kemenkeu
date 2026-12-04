{{-- T-070 (B-040): pilih / lepas program kerja pada surat masuk. Hanya tampil untuk Admin.
     Endpoint TautanSuratProgramController (T-068). Variabel dari induk: $id, $surat. --}}
@if (auth()->user()->peran?->nama_peran === 'Admin')
    <section class="ubs-card" id="tautanProgram"
        data-pilihan="{{ route('api.tautan-surat-program.pilihan') }}"
        data-tautkan="{{ route('api.tautan-surat-program.tautkan', $id) }}"
        data-lepas="{{ route('api.tautan-surat-program.lepas', $id) }}"
        data-token="{{ csrf_token() }}"
        data-saat-ini="{{ $surat->id_program_kerja }}">
        <h3>Program Kerja Terkait</h3>
        <p class="tp-status" id="tpStatus">Memuat...</p>

        <label class="tp-label" for="tpPilih">Pilih program kerja</label>
        <select id="tpPilih" class="tp-pilih" disabled></select>

        <p class="tp-pesan" id="tpPesan" role="status" hidden></p>

        <div class="tp-aksi">
            <button type="button" class="tp-btn" id="tpSimpan" disabled>Tautkan</button>
            <button type="button" class="tp-btn tp-lepas" id="tpLepas" hidden>Lepas Tautan</button>
        </div>
    </section>

    <dialog class="tp-dialog" id="tpKonfirmasi" aria-labelledby="tpJudul">
        <h2 id="tpJudul">Lepas tautan?</h2>
        <p>Surat tidak akan tampil lagi di program kerja tersebut. Catatan surat tetap tersimpan.</p>
        <div class="tp-aksi">
            <button type="button" class="tp-btn tp-lepas" id="tpBatal">Batal</button>
            <button type="button" class="tp-btn" id="tpYa">Ya, Lepas</button>
        </div>
    </dialog>

    @push('styles')
        <style>
            .tp-status { margin: 0 0 12px; font-size: 13px; overflow-wrap: anywhere; }
            .tp-label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; }
            .tp-pilih { width: 100%; max-width: 100%; min-height: 44px; padding: 0 10px; font: inherit; color: #3a2a22; background: #fff1ea; border: 1px solid #f1d5c7; border-radius: 10px; }
            .tp-pesan { margin: 8px 0 0; font-size: 12.5px; font-weight: 600; color: #20491a; }
            .tp-pesan.galat { color: #b42318; }
            .tp-aksi { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
            .tp-btn { flex: 1 1 120px; min-height: 40px; padding: 0 14px; font: inherit; font-weight: 600; color: #fff; background: #8d3812; border: 1px solid #8d3812; border-radius: 10px; cursor: pointer; }
            .tp-btn.tp-lepas { color: #8d3812; background: #fff; }
            .tp-btn:disabled { opacity: .55; cursor: not-allowed; }
            .tp-dialog { position: fixed; inset: 0; margin: auto; height: fit-content; width: min(400px, calc(100vw - 24px)); padding: 22px; color: #3a2a22; background: #fff; border: 1px solid #f1d5c7; border-radius: 14px; }
            .tp-dialog::backdrop { background: rgba(40, 20, 10, .45); }
            .tp-dialog h2 { margin: 0 0 8px; font-size: 18px; }
            .tp-dialog p { margin: 0; font-size: 13px; line-height: 1.6; color: #75665c; }
        </style>
    @endpush

    @push('scripts')
        <script>
            (() => {
                const kotak = document.getElementById('tautanProgram');
                const status = document.getElementById('tpStatus');
                const pilih = document.getElementById('tpPilih');
                const pesan = document.getElementById('tpPesan');
                const simpan = document.getElementById('tpSimpan');
                const lepas = document.getElementById('tpLepas');

                let saatIni = kotak.dataset.saatIni || '';
                let program = [];

                function tampilPesan(teks, galat = false) {
                    pesan.textContent = teks;
                    pesan.classList.toggle('galat', galat);
                    pesan.hidden = !teks;
                }

                function label(p) {
                    return `${p.nama_program} (${p.nama_bidang})`;
                }

                function gambar() {
                    const terpilih = program.find((p) => String(p.id_program_kerja) === saatIni);

                    if (!saatIni) status.textContent = 'Surat ini belum ditautkan.';
                    else if (terpilih) status.textContent = 'Tertaut ke: ' + label(terpilih);
                    else status.textContent = 'Program kerja sudah dihapus';

                    pilih.replaceChildren(new Option(
                        program.length ? 'Pilih program kerja' : 'Belum ada program kerja', ''));
                    program.forEach((p) => pilih.add(new Option(label(p), p.id_program_kerja)));
                    pilih.value = terpilih ? saatIni : '';

                    pilih.disabled = !program.length;
                    simpan.disabled = !program.length;
                    lepas.hidden = !saatIni;
                }

                async function kirim(url, method, data) {
                    tampilPesan('');
                    simpan.disabled = lepas.disabled = true;

                    try {
                        const res = await fetch(url, {
                            method,
                            credentials: 'same-origin',
                            headers: {
                                Accept: 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': kotak.dataset.token,
                            },
                            body: data ? JSON.stringify(data) : undefined,
                        });
                        const body = await res.json().catch(() => ({}));

                        if (res.ok) {
                            saatIni = body.id_program_kerja ? String(body.id_program_kerja) : '';
                            gambar();
                            tampilPesan(body.pesan || 'Berhasil.');
                        } else if (res.status === 422) {
                            tampilPesan(body.errors?.id_program_kerja?.[0] || 'Program kerja tidak tersedia', true);
                        } else if (res.status === 401 || res.status === 419) {
                            tampilPesan('Sesi berakhir. Muat ulang halaman.', true);
                        } else if (res.status === 403) {
                            tampilPesan('Anda tidak memiliki hak akses.', true);
                        } else {
                            tampilPesan('Tautan belum bisa diubah. Coba lagi.', true);
                        }
                    } catch (e) {
                        tampilPesan('Tautan belum bisa diubah. Periksa koneksi.', true);
                    } finally {
                        simpan.disabled = !program.length;
                        lepas.disabled = false;
                    }
                }

                simpan.addEventListener('click', () => {
                    if (!pilih.value) return tampilPesan('Program kerja wajib dipilih', true);
                    kirim(kotak.dataset.tautkan, 'PUT', { id_program_kerja: Number(pilih.value) });
                });

                const konfirmasi = document.getElementById('tpKonfirmasi');
                lepas.addEventListener('click', () => konfirmasi.showModal());
                document.getElementById('tpBatal').addEventListener('click', () => konfirmasi.close());
                document.getElementById('tpYa').addEventListener('click', () => {
                    konfirmasi.close();
                    kirim(kotak.dataset.lepas, 'DELETE');
                });

                fetch(kotak.dataset.pilihan, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                    .then((res) => {
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        return res.json();
                    })
                    .then((data) => {
                        program = data;
                        gambar();
                    })
                    .catch(() => {
                        status.textContent = 'Daftar program kerja gagal dimuat. Muat ulang halaman.';
                    });
            })();
        </script>
    @endpush
@endif