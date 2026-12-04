{{-- T-104 (B-051): konfirmasi persetujuan program kerja.
     Dikirim sebagai form biasa ke admin.program-kerja.setujui (POST, token CSRF). --}}
<dialog class="sj-dialog" id="sjDialog" aria-labelledby="sjJudul">
    <h2 id="sjJudul">Setujui program kerja?</h2>
    <p><strong id="sjNama"></strong></p>
    <p>Status akan berubah menjadi Disetujui.</p>
    <form method="POST" id="sjForm">
        @csrf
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
        .sj-dialog { position: fixed; inset: 0; margin: auto; height: fit-content; width: min(420px, calc(100vw - 24px)); padding: 22px; color: #3a2a22; border: 1px solid #f1d5c7; border-radius: 14px; }
        .sj-dialog::backdrop { background: rgba(40, 20, 10, .45); }
        .sj-dialog h2 { margin: 0 0 10px; font-size: 18px; }
        .sj-dialog p { margin: 0 0 6px; font-size: 14px; overflow-wrap: anywhere; }
        .sj-aksi { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin-top: 16px; }
        .sj-batal { padding: 8px 14px; font: inherit; font-size: 13px; font-weight: 600; color: #8d3812; background: #fff; border: 1px solid #e6c9ba; border-radius: 8px; cursor: pointer; }
        .sj-ya:disabled { opacity: .6; cursor: wait; }
    </style>
@endpush

@push('scripts')
    <script>
        (() => {
            const dialog = document.getElementById('sjDialog');
            const form = document.getElementById('sjForm');
            const nama = document.getElementById('sjNama');
            const ya = document.getElementById('sjYa');

            document.querySelectorAll('.sj-buka').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    form.action = tombol.dataset.url;
                    nama.textContent = tombol.dataset.nama;
                    ya.disabled = false;
                    dialog.showModal();
                });
            });
            document.getElementById('sjBatal').addEventListener('click', () => dialog.close());
            form.addEventListener('submit', () => { ya.disabled = true; });
        })();
    </script>
@endpush
