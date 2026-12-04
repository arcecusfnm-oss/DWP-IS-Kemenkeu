{{-- T-070 (B-040): bagian "Surat terkait" per program kerja.
     Data dari api.tautan-surat-program.terkait (T-068). --}}
<dialog class="st-dialog" id="stDialog" aria-labelledby="stJudul"
    data-edit="{{ route('surat.edit', ['masuk', 0]) }}">
    <div class="st-kepala">
        <div>
            <h2 id="stJudul">Surat terkait</h2>
            <p id="stProgram"></p>
        </div>
        <button type="button" class="st-tutup" id="stTutup" aria-label="Tutup">&times;</button>
    </div>
    <p class="st-status" id="stStatus" aria-live="polite"></p>
    <div class="st-gulir" id="stGulir" hidden>
        <table class="akun-tabel st-tabel">
            <thead>
                <tr>
                    <th>No. Agenda</th>
                    <th>Nomor Surat</th>
                    <th>Tanggal</th>
                    <th>Perihal</th>
                </tr>
            </thead>
            <tbody id="stBaris"></tbody>
        </table>
    </div>
</dialog>

@push('styles')
    <style>
        .st-buka { padding: 7px 12px; font: inherit; font-size: 12px; font-weight: 600; color: #7d4328; background: #fff; border: 1px solid #e6c9ba; border-radius: 8px; cursor: pointer; }
        .st-buka:hover { background: #fdf1ea; }
        .skb-tabel { min-width: 980px !important; }
        .st-dialog { position: fixed; inset: 0; margin: auto; height: fit-content; width: min(720px, calc(100vw - 24px)); max-height: 85vh; padding: 20px; color: #3a2a22; border: 1px solid #f1d5c7; border-radius: 14px; }
        .st-dialog::backdrop { background: rgba(40, 20, 10, .45); }
        .st-kepala { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 14px; }
        .st-kepala h2 { margin: 0; font-size: 18px; }
        .st-kepala p { margin: 4px 0 0; font-size: 13px; color: #75665c; overflow-wrap: anywhere; }
        .st-tutup { width: 36px; height: 36px; flex: none; font-size: 22px; background: #fff1ea; border: 0; border-radius: 8px; cursor: pointer; }
        .st-status { margin: 0; padding: 20px 0; text-align: center; color: #75665c; }
        .st-gulir { overflow-x: auto; }
        .st-tabel { width: 100%; min-width: 560px; }
        .st-tabel a { color: #8d3812; font-weight: 600; }
    </style>
@endpush

@push('scripts')
    <script>
        (() => {
            const dialog = document.getElementById('stDialog');
            const program = document.getElementById('stProgram');
            const status = document.getElementById('stStatus');
            const gulir = document.getElementById('stGulir');
            const tbody = document.getElementById('stBaris');
            let urutan = 0; // abaikan jawaban lama kalau tombol lain sudah diklik

            function tampilStatus(teks) {
                status.textContent = teks;
                status.hidden = !teks;
            }

            function formatTanggal(t) {
                const [y, m, d] = String(t || '').slice(0, 10).split('-');
                return d ? `${d}/${m}/${y}` : '-';
            }

            async function buka(url, nama) {
                const ini = ++urutan;
                program.textContent = nama;
                tbody.replaceChildren();
                gulir.hidden = true;
                tampilStatus('Memuat...');
                dialog.showModal();

                try {
                    const res = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();
                    if (ini !== urutan) return;
                    if (!data.length) return tampilStatus('Belum ada surat terkait.');

                    data.forEach((s) => {
                        const tr = document.createElement('tr');
                        const tautan = document.createElement('a');
                        tautan.href = dialog.dataset.edit.replace('/0/', `/${s.id_surat_masuk}/`);
                        tautan.textContent = s.nomor_surat || '-';

                        [s.nomor_agenda || '-', tautan, formatTanggal(s.tanggal_surat), s.perihal || '-']
                        .forEach((isi) => {
                            const td = document.createElement('td');
                            td.append(isi);
                            tr.append(td);
                        });
                        tbody.append(tr);
                    });
                    tampilStatus('');
                    gulir.hidden = false;
                } catch (e) {
                    if (ini === urutan) tampilStatus('Surat terkait gagal dimuat. Coba lagi.');
                }
            }

            document.querySelectorAll('.st-buka').forEach((tombol) => {
                tombol.addEventListener('click', () => buka(tombol.dataset.url, tombol.dataset.nama));
            });
            document.getElementById('stTutup').addEventListener('click', () => dialog.close());
        })();
    </script>
@endpush