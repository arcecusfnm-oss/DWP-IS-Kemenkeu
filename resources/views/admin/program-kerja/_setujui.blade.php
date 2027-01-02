{{-- T-104 (B-051): konfirmasi persetujuan program kerja.
     Dikirim sebagai form biasa ke admin.program-kerja.setujui (POST, token CSRF).
     pk-sj: tampilan disamakan dengan Figma (kartu info, catatan, status memproses). --}}
<dialog class="sj-dialog" id="sjDialog" aria-labelledby="sjJudul">
    <div class="sj-kepala">
        <span class="sj-ikon" aria-hidden="true">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg>
        </span>
        <div>
            <h2 id="sjJudul">Setujui program kerja?</h2>
            <p class="sj-sub" id="sjSub">Status program akan berubah menjadi Disetujui.</p>
        </div>
    </div>

    <dl class="sj-kartu">
        <div class="sj-baris"><dt>Nama program</dt><dd><strong id="sjNama"></strong></dd></div>
        <div class="sj-baris"><dt>Bidang</dt><dd><span class="sj-chip" id="sjBidang"></span></dd></div>
        <div class="sj-baris"><dt>Tanggal pengajuan</dt><dd id="sjTanggal"></dd></div>
    </dl>

    <p class="sj-catatan">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
        <span id="sjCatatan">Catat hanya setelah pejabatnya menyetujui. Tanggal dan akun pencatat disimpan otomatis.</span>
    </p>

    <form method="POST" id="sjForm">
        @csrf
        <input type="hidden" name="tahap" id="sjTahap">
        <div class="sj-aksi">
            <button type="button" class="sj-batal" id="sjBatal">Batal</button>
            <button type="submit" class="sj-ya" id="sjYa">Ya, Setujui</button>
        </div>
    </form>
</dialog>

@push('styles')
    <style>
        .sj-buka, .sj-ya { padding: 8px 14px; font: inherit; font-size: 13px; font-weight: 600; color: #fff; background: #1b4a15; border: 1px solid #1b4a15; border-radius: 8px; cursor: pointer; white-space: nowrap; }
        .skb-tabel { min-width: 980px !important; }
        .sj-dialog { position: fixed; inset: 0; margin: auto; height: fit-content; width: min(500px, calc(100vw - 24px)); box-sizing: border-box; padding: 28px; color: #3a2a22; background: #fff; border: 1px solid #f1d5c7; border-radius: 18px; box-shadow: 0 18px 48px rgba(60, 30, 15, .22); }
        .sj-dialog::backdrop { background: rgba(40, 20, 10, .45); }
        .sj-kepala { display: flex; align-items: center; gap: 14px; margin-bottom: 18px; }
        .sj-ikon { flex: 0 0 auto; display: grid; place-items: center; width: 48px; height: 48px; border-radius: 50%; background: #dff0e3; color: #1b4a15; }
        .sj-dialog h2 { margin: 0; font-size: 18px; line-height: 1.3; } /* pk-sj-judul: sama dengan dialog Revisi */
        .sj-dialog .sj-sub { margin: 4px 0 0; font-size: 13px; color: #877368; }
        .sj-kartu { margin: 0 0 16px; padding: 4px 18px; background: #fff6f1; border: 1px solid #f1d5c7; border-radius: 12px; }
        .sj-baris { display: grid; grid-template-columns: 132px minmax(0, 1fr); align-items: center; gap: 12px; padding: 12px 0; font-size: 14px; }
        .sj-baris + .sj-baris { border-top: 1px solid #f1d5c7; }
        .sj-baris dt { color: #877368; }
        .sj-baris dd { margin: 0; overflow-wrap: anywhere; }
        .sj-chip { display: inline-block; padding: 2px 12px; font-size: 12px; font-weight: 600; color: #8d3812; background: #fde3d6; border: 1px solid #f4b9a0; border-radius: 999px; }
        .sj-dialog .sj-catatan { display: flex; align-items: flex-start; gap: 10px; margin: 0; font-size: 13px; line-height: 1.5; color: #5a4a42; }
        .sj-catatan svg { flex: 0 0 auto; margin-top: 1px; color: #c0392b; }
        .sj-aksi { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; margin-top: 22px; }
        html body .sj-dialog .sj-batal { padding: 10px 22px; font: inherit; font-size: 14px; font-weight: 600; color: #8d3812; background: #fbe3d6; border: 1px solid #fbe3d6; border-radius: 10px; cursor: pointer; }
        html body .sj-dialog .sj-batal:hover { background: #f8d6c4; border-color: #f8d6c4; }
        html body .sj-dialog .sj-batal:disabled { opacity: .5; cursor: not-allowed; }
        html body .sj-dialog .sj-ya { display: inline-flex; align-items: center; gap: 8px; padding: 10px 22px; font-size: 14px; border-radius: 10px; }
        html body .sj-dialog .sj-ya:disabled,
        html body .sj-dialog .sj-ya:disabled:hover { background: #6f9a68 !important; border-color: #6f9a68 !important; opacity: 1; cursor: wait; }
        .sj-putar { width: 14px; height: 14px; border: 2px solid rgba(255, 255, 255, .45); border-top-color: #fff; border-radius: 50%; animation: sj-putar .8s linear infinite; }
        @keyframes sj-putar { to { transform: rotate(360deg); } }
        @media (max-width: 480px) {
            .sj-dialog { padding: 20px; }
            .sj-baris { grid-template-columns: minmax(0, 1fr); gap: 4px; }
            .sj-aksi .sj-batal, .sj-aksi .sj-ya { flex: 1; justify-content: center; }
        }
    </style>
@endpush

@push('scripts')
    <script>
        (() => {
            const dialog = document.getElementById('sjDialog');
            const form = document.getElementById('sjForm');
            const nama = document.getElementById('sjNama');
            const bidang = document.getElementById('sjBidang');
            const tanggal = document.getElementById('sjTanggal');
            const ya = document.getElementById('sjYa');
            const batal = document.getElementById('sjBatal');

            document.querySelectorAll('.sj-buka').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    form.action = tombol.dataset.url;
                    const tahap = Number(tombol.dataset.tahap || 1);
                    const total = {{ count(\App\Support\PersetujuanProker::TAHAP) }};
                    document.getElementById('sjTahap').value = tahap;
                    document.getElementById('sjJudul').textContent = tahap === 1
                        ? 'Verifikasi program kerja ini?'
                        : 'Catat persetujuan ' + (tombol.dataset.penyetuju || '') + '?';
                    document.getElementById('sjCatatan').textContent = (tahap === 1
                        ? 'Periksa isian program sebelum diteruskan ke Ketua Bidang.'
                        : 'Catat hanya setelah pejabatnya menyetujui.') + ' Tanggal dan akun pencatat disimpan otomatis.';
                    document.getElementById('sjSub').textContent = tahap >= total
                        ? 'Tahap terakhir. Status program akan berubah menjadi Disetujui.'
                        : 'Tahap ' + tahap + ' dari ' + total + '. Status tetap Diajukan sampai semua tahap selesai.';
                    nama.textContent = tombol.dataset.nama || '-';
                    bidang.textContent = tombol.dataset.bidang || '-';
                    tanggal.textContent = tombol.dataset.tanggal || '-';
                    ya.disabled = false;
                    ya.textContent = 'Ya, Setujui';
                    batal.disabled = false;
                    dialog.showModal();
                });
            });

            batal.addEventListener('click', () => dialog.close());
            dialog.addEventListener('cancel', (e) => { if (ya.disabled) e.preventDefault(); });

            form.addEventListener('submit', () => {
                ya.disabled = true;
                batal.disabled = true;
                ya.innerHTML = '<span class="sj-putar" aria-hidden="true"></span>Memproses...';
            });
        })();
    </script>
@endpush