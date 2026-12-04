{{-- T-091 (B-049): form ubah kegiatan. Dikirim ke kegiatan.update (PUT, token CSRF).
     Kalau ditolak server, dialog terbuka lagi dengan isian dan pesan per kolom. --}}
@php
    $idUbah = ctype_digit((string) old('ubah_id')) ? (int) old('ubah_id') : null;
    $kolomUbah = ['nama_kegiatan', 'tanggal_mulai', 'tanggal_selesai', 'deskripsi'];
@endphp

<dialog class="ubah-keg" id="ubahKeg" aria-labelledby="ubahKegJudul" data-buka="{{ $idUbah ? '1' : '' }}">
    <h3 id="ubahKegJudul">Ubah Kegiatan</h3>

    @if ($idUbah)
        <div class="ubah-keg-pesan" role="alert">
            {{ session('galat') ?: 'Periksa kembali isian Anda.' }}
        </div>
    @endif

    <form method="POST" id="ubahKegForm" novalidate
          action="{{ $idUbah ? route('kegiatan.update', $idUbah) : '' }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="ubah_id" id="ubah_id" value="{{ $idUbah }}">

        @foreach ($kolomUbah as $kolom)
            <div class="ubah-keg-field">
                <label for="ubah_{{ $kolom }}">{{ ucwords(str_replace('_', ' ', $kolom)) }} *</label>

                @if ($kolom === 'deskripsi')
                    <textarea id="ubah_{{ $kolom }}" name="{{ $kolom }}" rows="4" maxlength="5000">{{ $idUbah ? old($kolom) : '' }}</textarea>
                @else
                    <input id="ubah_{{ $kolom }}" name="{{ $kolom }}"
                           type="{{ $kolom === 'nama_kegiatan' ? 'text' : 'date' }}"
                           @if ($kolom === 'nama_kegiatan') maxlength="255" @endif
                           value="{{ $idUbah ? old($kolom) : '' }}">
                @endif

                @if ($idUbah && $errors->has($kolom))
                    <p class="ubah-keg-galat">{{ $errors->first($kolom) }}</p>
                @endif
            </div>
        @endforeach

        <div class="ubah-keg-aksi">
            <button type="button" id="ubahKegBatal" class="ubah-keg-btn">Batal</button>
            <button type="submit" id="ubahKegSimpan" class="ubah-keg-btn utama">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

<style>
    .ubah-keg { position: fixed; inset: 0; margin: auto; height: fit-content; width: min(480px, calc(100vw - 24px)); max-height: 90vh; overflow-y: auto; box-sizing: border-box; padding: 22px; color: #493126; border: 1px solid #D9C8BC; border-radius: 16px; text-align: left; }
    .ubah-keg::backdrop { background: rgba(73, 49, 38, .45); }
    .ubah-keg h3 { margin: 0 0 14px; font-size: 20px; }
    .ubah-keg-pesan { margin-bottom: 12px; padding: 10px 12px; font-size: 13px; color: #8d3812; background: #fdf1ea; border: 1px solid #f1d5c7; border-radius: 8px; }
    .ubah-keg-field { margin-bottom: 12px; }
    .ubah-keg-field label { display: block; margin-bottom: 5px; font-size: 13px; font-weight: 600; }
    .ubah-keg-field input, .ubah-keg-field textarea { width: 100%; box-sizing: border-box; padding: 10px 12px; font: inherit; font-size: 14px; border: 1px solid #D9C8BC; border-radius: 8px; }
    .ubah-keg-field textarea { resize: vertical; }
    .ubah-keg-galat { margin: 5px 0 0; font-size: 12px; color: #b3261e; }
    .ubah-keg-aksi { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin-top: 16px; }
    .ubah-keg-btn { padding: 10px 16px; font: inherit; font-size: 14px; font-weight: 600; color: #493126; background: #fff; border: 1px solid #D9C8BC; border-radius: 8px; cursor: pointer; }
    .ubah-keg-btn.utama { color: #fff; background: #b5532a; border-color: #b5532a; }
    .ubah-keg-btn:disabled { opacity: .6; cursor: wait; }
</style>

<script>
    (function () {
        const dialog = document.getElementById('ubahKeg');
        const form = document.getElementById('ubahKegForm');
        const simpan = document.getElementById('ubahKegSimpan');
        const isi = function (nama, nilai) {
            document.getElementById('ubah_' + nama).value = nilai || '';
        };

        document.querySelectorAll('[data-ubah-kegiatan]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const d = btn.dataset;
                form.action = d.url;
                document.getElementById('ubah_id').value = d.id;
                isi('nama_kegiatan', d.nama);
                isi('tanggal_mulai', d.mulai);
                isi('tanggal_selesai', d.selesai);
                isi('deskripsi', d.deskripsi);
                dialog.querySelectorAll('.ubah-keg-galat, .ubah-keg-pesan').forEach(function (el) { el.remove(); });
                simpan.disabled = false;
                dialog.showModal();
            });
        });

        document.getElementById('ubahKegBatal').addEventListener('click', function () { dialog.close(); });
        form.addEventListener('submit', function () { simpan.disabled = true; });

        if (dialog.dataset.buka) dialog.showModal();
    })();
</script>
