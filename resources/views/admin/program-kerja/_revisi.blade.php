{{-- T-109 (B-123): dialog "Kembalikan untuk revisi" dengan catatan revisi wajib.
     Dikirim lewat fetch ke admin.program-kerja.revisi dengan token CSRF dari form ini.
     Hanya dimuat pada mode antrean persetujuan. --}}
<dialog class="rv-dialog" id="rvDialog" aria-labelledby="rvJudul">
    <h2 id="rvJudul">Kembalikan program untuk revisi?</h2>
    <p class="rv-nama"><strong id="rvNama"></strong></p>
    <p class="rv-info"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg><span id="rvInfo">Status akan berubah menjadi <strong>Perlu Revisi</strong> dan catatan di bawah ini tampil di bidang pemilik program.</span></p>
    <form method="POST" id="rvForm" novalidate>
        @csrf
        <label for="rvCatatan" class="rv-label"><span id="rvLabel">Catatan revisi</span> <span class="rv-wajib" aria-hidden="true">*</span></label>
        <textarea id="rvCatatan" name="catatan_revisi" rows="5" class="rv-input"
            aria-describedby="rvError rvHitung" aria-invalid="false"
            placeholder="Jelaskan bagian program yang perlu diperbaiki bidang"></textarea>
        <div class="rv-bawah">
            <p class="rv-error" id="rvError" role="alert" hidden></p>
            <small class="rv-hitung" id="rvHitung">0 / 1000</small>
        </div>
        <p class="rv-galat" id="rvGalat" role="alert" hidden></p>
        <div class="rv-aksi">
            <button type="button" class="rv-batal" id="rvBatal">Batal</button>
            <button type="submit" class="rv-ya" id="rvYa">Kembalikan untuk Revisi</button>
        </div>
    </form>
</dialog>

@push('styles')
    <style>
        .rv-buka { padding: 8px 14px; font: inherit; font-size: 13px; font-weight: 600; color: #8d3812; background: #fff; border: 1px solid #e6c9ba; border-radius: 8px; cursor: pointer; white-space: nowrap; }
        .sj-buka + .rv-buka, .rv-buka + .rv-buka { margin-left: 6px; }
        .rv-buka.rv-tolak { color: #b3261e; border-color: #efc4c0; }
        .rv-dialog { position: fixed; inset: 0; margin: auto; height: fit-content; max-height: calc(100vh - 24px); overflow-y: auto; width: min(520px, calc(100vw - 24px)); box-sizing: border-box; padding: 24px; color: #3a2a22; border: 1px solid #f1d5c7; border-radius: 16px; }
        .rv-dialog::backdrop { background: rgba(40, 20, 10, .45); }
        .rv-dialog h2 { margin: 0 0 14px; font-size: 18px; line-height: 1.3; }
        .rv-dialog p { margin: 0 0 12px; font-size: 14px; line-height: 1.5; color: #5a4a42; overflow-wrap: anywhere; } .rv-dialog .rv-nama { padding: 10px 12px; color: #63351f; background: #fdf4ee; border: 1px solid #f1d5c7; border-radius: 8px; }
        .rv-label { display: block; margin: 16px 0 6px; font-size: 14px; font-weight: 600; }
        .rv-dialog .rv-info { display: flex; align-items: flex-start; gap: 10px; margin: 0 0 4px; padding: 10px 12px; color: #6b4e00; background: #fff8e1; border: 1px solid #f0dca8; border-left: 4px solid #d9a21b; border-radius: 8px; font-size: 13px; line-height: 1.5; }
        .rv-info svg { flex-shrink: 0; margin-top: 1px; color: #b8860b; }
        .rv-wajib { color: #b3261e; }
        .rv-input { display: block; width: 100%; box-sizing: border-box; min-height: 120px; padding: 10px 12px; font: inherit; font-size: 14px; color: inherit; border: 1px solid #eadbd3; border-radius: 8px; resize: vertical; }
        .rv-input:focus { outline: none; border-color: #8d3812; box-shadow: 0 0 0 3px rgba(141, 56, 18, .12); }
        .rv-input.rv-invalid, .rv-input.rv-invalid:focus { border-color: #b3261e; } .rv-input.rv-invalid:focus { box-shadow: 0 0 0 3px rgba(179, 38, 30, .14); }
        .rv-bawah { display: flex; justify-content: space-between; gap: 12px; margin-top: 6px; }
        .rv-dialog .rv-error { margin: 0; color: #b3261e; font-size: 13px; }
        .rv-hitung { margin-left: auto; color: #8a7f78; font-size: 12px; white-space: nowrap; }
        .rv-hitung.rv-lebih { color: #b3261e; font-weight: 600; }
        .rv-dialog .rv-galat { margin: 10px 0 0; padding: 8px 12px; color: #8d1f17; background: #fdeceb; border-radius: 8px; font-size: 13px; }
        .rv-aksi { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin-top: 20px; }
        .rv-batal { padding: 8px 14px; font: inherit; font-size: 13px; font-weight: 600; color: #8d3812; background: #fff; border: 1px solid #e6c9ba; border-radius: 8px; cursor: pointer; }
        .rv-ya { padding: 8px 14px; font: inherit; font-size: 13px; font-weight: 600; color: #fff; background: #8d3812; border: 1px solid #8d3812; border-radius: 8px; cursor: pointer; }
        .rv-ya:disabled { opacity: .6; cursor: wait; }
        .rv-sukses { margin: 0 0 16px; } .rv-sukses-tetap { position: fixed; top: 96px; left: 50%; transform: translateX(-50%); z-index: 9999; max-width: calc(100vw - 24px); box-sizing: border-box; }
        @media (max-width: 480px) { .rv-aksi .rv-batal, .rv-aksi .rv-ya { flex: 1; } }
    </style>
@endpush

@push('scripts')
    <script>
        (() => {
            const MAKS = 1000;
            const dialog = document.getElementById('rvDialog');
            const form = document.getElementById('rvForm');
            const nama = document.getElementById('rvNama');
            const catatan = document.getElementById('rvCatatan');
            const hitung = document.getElementById('rvHitung');
            const errKolom = document.getElementById('rvError');
            const galat = document.getElementById('rvGalat');
            const ya = document.getElementById('rvYa');
            let url = '';
            let tolak = false;
            const teks = {
                revisi: {
                    judul: 'Kembalikan program untuk revisi?',
                    info: 'Status akan berubah menjadi Perlu Revisi dan catatan di bawah ini tampil di bidang pemilik program.',
                    label: 'Catatan revisi', tombol: 'Kembalikan untuk Revisi',
                    isian: 'Jelaskan bagian program yang perlu diperbaiki bidang',
                },
                tolak: {
                    judul: 'Tolak program kerja?',
                    info: 'Status akan berubah menjadi Ditolak. Program tidak bisa diubah atau diajukan lagi.',
                    label: 'Alasan penolakan', tombol: 'Tolak Program',
                    isian: 'Jelaskan alasan program ditolak',
                },
            };

            const panjang = () => Array.from(catatan.value).length;

            const tampilKolom = (pesan) => {
                errKolom.textContent = pesan || '';
                errKolom.hidden = !pesan;
                catatan.classList.toggle('rv-invalid', !!pesan);
                catatan.setAttribute('aria-invalid', pesan ? 'true' : 'false');
            };
            const tampilGalat = (pesan) => {
                galat.textContent = pesan || '';
                galat.hidden = !pesan;
            };
            const perbaruiHitung = () => {
                const n = panjang();
                hitung.textContent = n + ' / ' + MAKS;
                hitung.classList.toggle('rv-lebih', n > MAKS);
            };

            document.querySelectorAll('.rv-buka').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    url = tombol.dataset.url;
                    tolak = tombol.dataset.aksi === 'tolak';
                    const isi = teks[tolak ? 'tolak' : 'revisi'];
                    document.getElementById('rvJudul').textContent = isi.judul;
                    document.getElementById('rvInfo').textContent = isi.info;
                    document.getElementById('rvLabel').textContent = isi.label;
                    ya.textContent = isi.tombol;
                    catatan.placeholder = isi.isian;
                    nama.textContent = tombol.dataset.nama;
                    catatan.value = '';
                    tampilKolom('');
                    tampilGalat('');
                    perbaruiHitung();
                    ya.disabled = false;
                    dialog.showModal();
                    catatan.focus();
                });
            });

            document.getElementById('rvBatal').addEventListener('click', () => dialog.close());

            catatan.addEventListener('input', () => {
                perbaruiHitung();
                if (!errKolom.hidden) tampilKolom('');
            });

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                tampilGalat('');

                if (catatan.value.trim() === '') {
                    tampilKolom(tolak ? 'Alasan penolakan wajib diisi.' : 'Catatan revisi wajib diisi.');
                    catatan.focus();
                    return;
                }
                if (panjang() > MAKS) {
                    tampilKolom((tolak ? 'Alasan penolakan' : 'Catatan revisi') + ' maksimal 1000 karakter.');
                    catatan.focus();
                    return;
                }
                tampilKolom('');
                ya.disabled = true;

                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    let data = {};
                    try { data = await res.json(); } catch (_) { data = {}; }

                    if (res.ok) {
                        try { sessionStorage.setItem('rvSukses', data.pesan || 'Program kerja berhasil dikembalikan ke bidang untuk direvisi.'); } catch (_) {}
                        window.location.reload();
                        return;
                    }
                    if (res.status === 422 && data.errors && data.errors.catatan_revisi) {
                        tampilKolom(data.errors.catatan_revisi[0]);
                        catatan.focus();
                    } else if (res.status === 419) {
                        tampilGalat('Sesi sudah habis. Muat ulang halaman lalu coba lagi.');
                    } else {
                        tampilGalat(data.pesan || 'Program kerja belum bisa dikembalikan. Silakan coba lagi.');
                    }
                } catch (_) {
                    tampilGalat('Koneksi bermasalah. Silakan coba lagi.');
                }
                ya.disabled = false;
            });

            // Notifikasi sukses setelah halaman dimuat ulang
            let pesanSukses = null;
            try {
                pesanSukses = sessionStorage.getItem('rvSukses');
                if (pesanSukses) sessionStorage.removeItem('rvSukses');
            } catch (_) {}
            if (pesanSukses) {
                const notif = document.createElement('div');
                notif.className = 'skb-pesan rv-sukses';
                notif.setAttribute('role', 'status');
                notif.textContent = pesanSukses;
                const panel = document.querySelector('.akun-panel');
                if (panel && panel.parentNode) {
                    panel.parentNode.insertBefore(notif, panel);
                } else {
                    notif.classList.add('rv-sukses-tetap');
                    document.body.appendChild(notif);
                }
                window.scrollTo({ top: 0 });
                setTimeout(() => notif.remove(), 6000);
            }
        })();
    </script>
@endpush