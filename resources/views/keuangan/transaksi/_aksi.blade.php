{{-- T-151 (B-091 / US-176): dialog konfirmasi hapus (batalkan) transaksi sebelum diposting.
     Dipakai bersama oleh daftar pemasukan dan pengeluaran.
     Form biasa: DELETE ke keuangan.transaksi.destroy (token CSRF). --}}
<dialog class="trx-dialog" id="trxHapusDialog" aria-labelledby="trxHapusJudul">
    <h2 id="trxHapusJudul">Hapus transaksi?</h2>
    <p>Transaksi akan berstatus Batal dan tidak masuk laporan keuangan.</p>

    <form method="POST" id="trxHapusForm">
        @csrf
        @method('DELETE')
        <div class="trx-dialog-aksi">
            <button type="button" class="trx-dialog-batal" id="trxHapusBatal">Batal</button>
            <button type="submit" class="trx-dialog-hapus" id="trxHapusYa">Hapus</button>
        </div>
    </form>
</dialog>

{{-- T-093: dialog konfirmasi posting transaksi. --}}
<dialog class="trx-dialog" id="trxPostingDialog" aria-labelledby="trxPostingJudul">
    <h2 id="trxPostingJudul">Posting transaksi?</h2>
    <p>Transaksi akan dikunci sebagai transaksi yang sudah diposting ke laporan keuangan.</p>

    <form method="POST" id="trxPostingForm">
        @csrf
        <div class="trx-dialog-aksi">
            <button type="button" class="trx-dialog-batal" id="trxPostingBatal">Batal</button>
            <button type="submit" class="trx-dialog-posting" id="trxPostingYa">Ya, Posting</button>
        </div>
    </form>
</dialog>

<style>
   .trx-header-aksi { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; }
.trx-header-aksi form { margin: 0; }

.trx-header-aksi .btn-primary {
    display: inline-flex; align-items: center; justify-content: center;
    box-sizing: border-box; height: 48px; padding: 0 22px;
    border-radius: 12px; white-space: nowrap;
    background: #c8603a; border: 1px solid #c8603a;
    color: #fff; font-size: 14px; font-weight: 700; text-decoration: none;
}
.trx-header-aksi .btn-primary:hover { background: #b3532f; border-color: #b3532f; }

.trx-filter-batal {
    display: inline-flex; align-items: center; gap: 10px;
    box-sizing: border-box; height: 48px; padding: 0 18px;
    font-size: 14px; font-weight: 700; color: #3a2a22;
    background: #fff; border: 1px solid #f1d5c7; border-radius: 12px;
    cursor: pointer; white-space: nowrap; user-select: none;
}
.trx-filter-batal input[type="checkbox"] {
    appearance: none; -webkit-appearance: none;
    flex: 0 0 auto; width: 22px; height: 22px; margin: 0;
    display: grid; place-items: center;
    background: #fff; border: 2px solid #c8603a; border-radius: 6px;
    cursor: pointer;
}
.trx-filter-batal input[type="checkbox"]:checked { background: #c8603a; }
.trx-filter-batal input[type="checkbox"]:checked::after {
    content: ""; width: 5px; height: 10px; margin-top: -2px;
    border: solid #fff; border-width: 0 2.5px 2.5px 0; transform: rotate(45deg);
}
.trx-filter-batal input[type="checkbox"]:focus-visible { outline: 2px solid #8d3812; outline-offset: 2px; }

@media (max-width: 480px) {
    .trx-header-aksi { width: 100%; }
    .trx-header-aksi form,
    .trx-filter-batal,
    .trx-header-aksi .btn-primary { width: 100%; }
}

    .trx-status { display: inline-block; padding: 2px 10px; font-size: 12px; font-weight: 600; border: 1px solid; border-radius: 999px; white-space: nowrap; }
    .trx-status[data-status="belum_diposting"] { background: #fde3d6; border-color: #f4b9a0; color: #8d3812; }
    .trx-status[data-status="diposting"] { background: #c6efbd; border-color: #9edb92; color: #1f5c1a; }
    .trx-status[data-status="batal"] { background: #ececec; border-color: #d0d0d0; color: #5f5f5f; }

    .trx-baris-batal td { color: #8a8a8a; }
    .trx-baris-batal .trx-nominal { text-decoration: line-through; }

    .trx-aksi { display: flex; flex-wrap: wrap; gap: 6px; }
    .trx-btn { padding: 6px 12px; font: inherit; font-size: 12px; font-weight: 600; border-radius: 8px; cursor: pointer; white-space: nowrap; }
    .trx-btn-hapus { color: #fff; background: #8d3812; border: 1px solid #8d3812; }
    .trx-btn-hapus:hover { background: #762d0d; border-color: #762d0d; }

    .trx-btn-posting { color: #fff; background: #256b36; border: 1px solid #256b36; }
    .trx-btn-posting:hover { background: #1d542a; border-color: #1d542a; }
    .trx-tanpa-aksi { color: #8a8a8a; }

    .trx-dialog { position: fixed; inset: 0; margin: auto; height: fit-content; width: min(420px, calc(100vw - 24px)); box-sizing: border-box; padding: 24px; color: #3a2a22; background: #fff; border: 1px solid #f1d5c7; border-radius: 16px; box-shadow: 0 18px 48px rgba(60, 30, 15, .22); }
    .trx-dialog::backdrop { background: rgba(40, 20, 10, .45); }
    .trx-dialog h2 { margin: 0 0 6px; font-size: 18px; }
    .trx-dialog p { margin: 0; font-size: 13px; line-height: 1.5; color: #877368; }
    .trx-dialog-aksi { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; margin-top: 20px; }
    .trx-dialog-batal, .trx-dialog-hapus { padding: 10px 22px; font: inherit; font-size: 14px; font-weight: 600; border-radius: 10px; cursor: pointer; }
    .trx-dialog-batal { color: #8d3812; background: #fff; border: 1px solid #8d3812; }
    .trx-dialog-hapus { color: #fff; background: #8d3812; border: 1px solid #8d3812; }
    .trx-dialog-posting { padding: 10px 22px; font: inherit; font-size: 14px; font-weight: 600; border-radius: 10px; cursor: pointer; color: #fff; background: #256b36; border: 1px solid #256b36; }
    .trx-dialog-batal:disabled, .trx-dialog-hapus:disabled, .trx-dialog-posting:disabled { opacity: .6; cursor: not-allowed; }
    @media (max-width: 480px) {
        .trx-dialog { padding: 18px; }
        .trx-dialog-aksi .trx-dialog-batal, .trx-dialog-aksi .trx-dialog-hapus { flex: 1; }
    }
</style>

<script>
    (() => {
        const postingDialog = document.getElementById('trxPostingDialog');
        const postingForm = document.getElementById('trxPostingForm');
        const postingYa = document.getElementById('trxPostingYa');
        const postingBatal = document.getElementById('trxPostingBatal');

        document.querySelectorAll('button.trx-btn-posting[data-url]').forEach((tombol) => {
            tombol.addEventListener('click', () => {
                postingForm.action = tombol.dataset.url;
                postingYa.disabled = false;
                postingYa.textContent = 'Ya, Posting';
                postingBatal.disabled = false;
                postingDialog.showModal();
            });
        });

        postingBatal.addEventListener('click', () => postingDialog.close());
        postingDialog.addEventListener('cancel', (e) => {
            if (postingYa.disabled) e.preventDefault();
        });

        postingForm.addEventListener('submit', () => {
            postingYa.disabled = true;
            postingBatal.disabled = true;
            postingYa.textContent = 'Memproses...';
        });

        const dialog = document.getElementById('trxHapusDialog');
        const form = document.getElementById('trxHapusForm');
        const ya = document.getElementById('trxHapusYa');
        const batal = document.getElementById('trxHapusBatal');

        document.querySelectorAll('.trx-btn-hapus').forEach((tombol) => {
            tombol.addEventListener('click', () => {
                form.action = tombol.dataset.url;
                ya.disabled = false;
                ya.textContent = 'Hapus';
                batal.disabled = false;
                dialog.showModal();
            });
        });

        batal.addEventListener('click', () => dialog.close());
        dialog.addEventListener('cancel', (e) => { if (ya.disabled) e.preventDefault(); });

        form.addEventListener('submit', () => {
            ya.disabled = true;
            batal.disabled = true;
            ya.textContent = 'Memproses...';
        });
    })();
</script>