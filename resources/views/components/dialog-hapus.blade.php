@props([
    'id' => 'dialogHapus',
    'pemicu' => 'data-hapus',
    'judul' => 'Hapus data?',
    'awalan' => 'Data',
    'akhiran' => 'akan dihapus.',
])

@once
    @push('styles')
        <style>
            .dialog-hapus-overlay {
                position: fixed;
                inset: 0;
                z-index: 1000;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 16px;
                background: rgba(73, 49, 38, .45);
            }
            .dialog-hapus-overlay[hidden] { display: none; }
            .dialog-hapus {
                width: 100%;
                max-width: 420px;
                padding: 24px;
                border-radius: 16px;
                background: #fff;
                box-shadow: 0 12px 40px rgba(73, 49, 38, .25);
                text-align: center;
            }
            .dialog-hapus h3 { margin: 0 0 10px; font-size: 20px; color: #493126; }
            .dialog-hapus p { margin: 0 0 20px; color: #75645A; font-size: 14px; line-height: 1.6; }
            .dialog-hapus b { color: #493126; overflow-wrap: anywhere; }
            .dialog-hapus-aksi { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
            .dialog-hapus-btn {
                flex: 1 1 140px;
                padding: 11px 18px;
                border-radius: 8px;
                border: 1px solid transparent;
                font-size: 14px;
                font-weight: 600;
                cursor: pointer;
            }
            .dialog-hapus-batal { background: #fff; border-color: #D9C8BC; color: #493126; }
            .dialog-hapus-ya { background: #7d3115; color: #fff; }
            .dialog-hapus-ya:disabled { opacity: .6; cursor: not-allowed; }
        </style>
    @endpush
@endonce

<div class="dialog-hapus-overlay" id="{{ $id }}" hidden>
    <div class="dialog-hapus" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}Judul">
        <h3 id="{{ $id }}Judul">{{ $judul }}</h3>
        <p>{{ $awalan }} <b data-dialog-nama></b> {{ $akhiran }}</p>

        <form method="POST" action="" data-dialog-form>
            @csrf
            @method('DELETE')
            <input type="hidden" name="konfirmasi" value="1">

            <div class="dialog-hapus-aksi">
                <button type="button" class="dialog-hapus-btn dialog-hapus-batal" data-dialog-batal>Batal</button>
                <button type="submit" class="dialog-hapus-btn dialog-hapus-ya" data-dialog-ya>Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        (function () {
            const overlay = document.getElementById(@js($id));
            if (!overlay) return;

            const form = overlay.querySelector('[data-dialog-form]');
            const nama = overlay.querySelector('[data-dialog-nama]');
            const tombolBatal = overlay.querySelector('[data-dialog-batal]');
            const tombolYa = overlay.querySelector('[data-dialog-ya]');
            const pemicu = @js($pemicu);
            let pemicuAktif = null;

            function buka(btn) {
                pemicuAktif = btn;
                form.action = btn.getAttribute('data-url');
                nama.textContent = btn.getAttribute('data-nama');
                tombolYa.disabled = false;
                overlay.hidden = false;
                tombolBatal.focus();
            }

            function tutup() {
                overlay.hidden = true;
                form.action = '';
                if (pemicuAktif) pemicuAktif.focus();
            }

            document.querySelectorAll('[' + pemicu + ']').forEach(function (btn) {
                btn.addEventListener('click', function () { buka(btn); });
            });

            tombolBatal.addEventListener('click', tutup);
            overlay.addEventListener('click', function (e) { if (e.target === overlay) tutup(); });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !overlay.hidden) tutup();
            });
            form.addEventListener('submit', function () { tombolYa.disabled = true; });
        })();
    </script>
@endpush