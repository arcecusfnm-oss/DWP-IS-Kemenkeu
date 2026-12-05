{{-- Konfirmasi keluar: muncul saat user yang sudah login menekan Back ke halaman login --}}
@if (session('konfirmasi_keluar'))
    <div class="reset-overlay" id="modalKeluarBack" role="dialog" aria-modal="true"
        aria-labelledby="judulKeluarBack">
        <div class="reset-dialog">
            <div class="reset-ikon">
                <x-icon name="logout" :size="26" />
            </div>
            <h3 id="judulKeluarBack">Yakin ingin keluar?</h3>
            <p>Kembali ke halaman sebelumnya akan mengeluarkan Anda dari sistem dan membawa Anda ke beranda.</p>
            <div class="reset-aksi">
                <button type="button" class="reset-batal" id="keluarBackBatal">Batal</button>
                <button type="button" class="reset-ya" id="keluarBackYa">Ya, keluar</button>
            </div>
        </div>
    </div>

    <form id="formKeluarBack" method="POST" action="{{ route('logout') }}" hidden>
        @csrf
        <input type="hidden" name="tujuan" value="beranda">
    </form>

    <script>
        (function () {
            // Batal: maju ke entri dasbor asli, supaya Back berikutnya memicu modal lagi
            function batal() { history.forward(); }

            document.getElementById('keluarBackBatal').addEventListener('click', batal);
            document.getElementById('modalKeluarBack').addEventListener('click', function (e) {
                if (e.target === this) batal();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') batal();
            });
            document.getElementById('keluarBackYa').addEventListener('click', function () {
                document.getElementById('formKeluarBack').submit();
            });
        })();
    </script>
@endif