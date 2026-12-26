@extends('layouts.bidang')

@section('title', 'Ubah Laporan Kegiatan')

@php
    $kolomKurang = [];
    if (trim((string) old('judul_kegiatan', $laporan->judul_kegiatan)) === '') {
        $kolomKurang[] = 'Judul Kegiatan';
    }
    if (trim((string) old('tanggal_kegiatan', $laporan->tanggal_kegiatan)) === '') {
        $kolomKurang[] = 'Tanggal Kegiatan';
    }
    if (trim((string) old('penjelasan_singkat', $laporan->penjelasan_singkat)) === '') {
        $kolomKurang[] = 'Penjelasan Singkat';
    }
@endphp

@section('content')
<div class="content bidang-page lk-page">

    <div class="kartu-besar">
    @include('partials.kartu-besar')
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>Ubah Laporan Kegiatan</h1>
                <p>
                    {{ $laporan->status === 'Dikembalikan'
                        ? 'Perbaiki laporan sesuai catatan Sekretariat sebelum dikirim ulang.'
                        : 'Ubah isi laporan yang masih berstatus Draf.' }}
                </p>
            </div>
        </div>
    </div>

    {{-- Pesan sukses / gagal --}}
    @if (session('sukses'))
        <div class="bidang-alert bidang-alert-sukses" role="status">{{ session('sukses') }}</div>
    @endif
    @if (session('galat'))
        <div class="bidang-alert" role="alert">{{ session('galat') }}</div>
    @endif
    @if ($errors->any())
        <div class="bidang-alert" role="alert">Periksa kembali isian Anda.</div>
    @endif
    <div class="bidang-alert" id="lkUbahGalat" role="alert" hidden></div>

    <form class="akun-form pk-form" method="POST" novalidate
          action="{{ route('api.laporan-kegiatan.update', $laporan->id_laporan_kegiatan) }}">
        @csrf
        @method('PUT')

        <div class="akun-form-judul">
            <h2><i></i> {{ $laporan->status === 'Dikembalikan' ? 'Revisi Laporan Dikembalikan' : 'Ubah Laporan Draf' }}</h2>
            <span>* Kolom wajib diisi sebelum laporan dikirim</span>
        </div>

        @if ($laporan->status === 'Dikembalikan' && trim((string) $laporan->catatan) !== '')
            <div class="lk-peringatan-draf">
                <strong>Catatan Sekretariat:</strong>
                <p style="margin: 6px 0 0; white-space: pre-wrap;">{{ $laporan->catatan }}</p>
            </div>
        @endif

        @if ($kolomKurang)
            <div class="lk-peringatan-draf" id="lkUbahKurang">
                Kolom yang belum lengkap: <strong>{{ implode(', ', $kolomKurang) }}</strong>. Lengkapi sebelum mengirim ke Sekretariat.
            </div>
        @endif

        {{-- Kegiatan --}}
        <div class="akun-field {{ $errors->has('id_kegiatan') ? 'has-error' : '' }}">
            <label for="id_kegiatan">Kegiatan <em>*</em></label>
            <div class="akun-input">
                <select id="id_kegiatan" name="id_kegiatan">
                    <option value="">-- Pilih Kegiatan --</option>
                    @foreach ($kegiatan as $k)
                        <option value="{{ $k->id_kegiatan }}"
                            @selected(old('id_kegiatan', $laporan->id_kegiatan) == $k->id_kegiatan)>
                            {{ $k->nama_kegiatan }} ({{ $k->nama_program }})
                        </option>
                    @endforeach
                </select>
            </div>
            @error('id_kegiatan')
                <p class="akun-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Judul --}}
        <div class="akun-field {{ $errors->has('judul_kegiatan') ? 'has-error' : '' }}">
            <div class="lk-label-baris">
                <label for="judul_kegiatan">Judul Kegiatan <em>*</em></label>
                <span class="lk-tanda-kolom" data-tanda="judul_kegiatan">Belum diisi</span>
            </div>
            <div class="akun-input">
                <input type="text" id="judul_kegiatan" name="judul_kegiatan" maxlength="255"
                       value="{{ old('judul_kegiatan', $laporan->judul_kegiatan) }}">
            </div>
            @error('judul_kegiatan')
                <p class="akun-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Tanggal --}}
        <div class="akun-field {{ $errors->has('tanggal_kegiatan') ? 'has-error' : '' }}">
            <div class="lk-label-baris">
                <label for="tanggal_kegiatan">Tanggal Kegiatan <em>*</em></label>
                <span class="lk-tanda-kolom" data-tanda="tanggal_kegiatan">Belum diisi</span>
            </div>
            <div class="akun-input">
                <input type="date" id="tanggal_kegiatan" name="tanggal_kegiatan"
                       max="{{ now('Asia/Jakarta')->toDateString() }}"
                       value="{{ old('tanggal_kegiatan', substr((string) $laporan->tanggal_kegiatan, 0, 10)) }}">
            </div>
            @error('tanggal_kegiatan')
                <p class="akun-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Penjelasan --}}
        <div class="akun-field {{ $errors->has('penjelasan_singkat') ? 'has-error' : '' }}">
            <div class="lk-label-baris">
                <label for="penjelasan_singkat">Penjelasan Singkat <em>*</em></label>
                <span class="lk-tanda-kolom" data-tanda="penjelasan_singkat">Belum diisi</span>
            </div>
            <div class="akun-input">
                <textarea id="penjelasan_singkat" name="penjelasan_singkat" rows="5"
                          maxlength="2000">{{ old('penjelasan_singkat', $laporan->penjelasan_singkat) }}</textarea>
            </div>
            <p class="akun-hint" id="lkHitung"></p>
            @error('penjelasan_singkat')
                <p class="akun-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Dokumentasi --}}
        {{-- T-097: tautan laporan realisasi --}}
        <div class="akun-field" id="lkRealisasiUbah"></div>

        <div class="akun-field">
            <div class="lk-label-baris">
                <label for="inputFoto">Dokumentasi</label>
            </div>

            <div id="lkGaleri" class="lk-galeri">
                @foreach ($foto as $f)
                    <div class="lk-antre-item lk-tersimpan">
                        <a href="{{ $f['url'] }}" target="_blank" rel="noopener" title="{{ $f['nama_file_asli'] }}">
                            <img src="{{ $f['url'] }}" alt="{{ $f['nama_file_asli'] }}" loading="lazy">
                        </a>
                        @if ($laporan->status === 'Draf')
                            <button type="button" class="lk-antre-hapus" data-hapus="{{ $f['id_dokumentasi_laporan'] }}" aria-label="Hapus foto {{ $f['nama_file_asli'] }}">×</button>
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="akun-hint" id="lkPesanFoto"></p>

            @if ($laporan->status === 'Draf')
                <div class="lk-unggah">
                    <input type="file" id="inputFoto" accept="image/jpeg,image/png" multiple>
                </div>
                <p class="akun-hint">JPG atau PNG, maksimal 5 MB per foto. Foto baru diunggah saat klik Simpan Perubahan. Tombol × pada foto lama menghapusnya langsung.</p>
                <p class="akun-error" id="lkGalatFoto" hidden></p>
            @else
                <p class="akun-hint">Foto hanya dapat ditambah atau dihapus pada laporan berstatus Draf.</p>
            @endif
        </div>

        <div class="akun-form-aksi">
            <a href="{{ route('laporan-kegiatan.index') }}" class="lk-btn-batal">Batal</a>
            <button type="submit" class="akun-btn-simpan">Simpan Perubahan</button>
        </div>
    </form>
    </div>
</div>
    @include('laporan-kegiatan._tautan-realisasi')
@endsection

@push('styles')
<style>
    .lk-page, .lk-page .kartu-besar { max-width: 100%; box-sizing: border-box; }
    .lk-label-baris { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 6px; margin-bottom: 6px; }
    .lk-label-baris label { margin-bottom: 0; }
    .lk-tanda-kolom { display: inline-flex; align-items: center; padding: 2px 9px; font-size: 11px; font-weight: 600; border-radius: 999px; background: #fef3c4; border: 1px solid #f7df86; color: #8a5a00; white-space: nowrap; }
    .lk-tanda-kolom.is-terisi { background: #e6f4ea; border-color: #b7dfc2; color: #1f5c1a; }
    .lk-peringatan-draf { margin-bottom: 14px; padding: 10px 12px; font-size: 13px; line-height: 1.5; color: #8a5a00; background: #fef9e6; border: 1px solid #f7df86; border-radius: 10px; }
    .lk-btn-batal { display: inline-block; padding: 10px 18px; font-size: 14px; font-weight: 600; color: #7d4328; background: #fdf1ea; border: 1px solid #f4b997; border-radius: 8px; text-decoration: none; text-align: center; }
    .lk-btn-batal:hover { background: #fbe3d5; }
    .akun-form-aksi { display: flex; flex-wrap: wrap; justify-content: flex-end; align-items: center; gap: 8px; }
    .akun-input input, .akun-input select, .akun-input textarea { width: 100%; max-width: 100%; box-sizing: border-box; }
    .akun-input select { text-overflow: ellipsis; }
    .lk-galeri { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 10px; margin-bottom: 8px; }
    .lk-tersimpan a { display: block; width: 100%; height: 100%; }
    .lk-antre-item.is-menghapus { opacity: .4; pointer-events: none; }
    .lk-unggah { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 12px 14px; background: #ffffff; border: 1px solid #f1e4dc; border-radius: 12px; }
    .lk-unggah input[type="file"] { width: auto; max-width: 100%; flex: 1 1 200px; padding: 0; border: 0; background: transparent; font-size: 14px; }
    .lk-btn-unggah { padding: 12px 28px; font-size: 14px; font-weight: 700; color: #3b1f10; background: #f5b898; border: 0; border-radius: 12px; cursor: pointer; }
    .lk-btn-unggah:hover { background: #f0a47d; }
    .lk-btn-unggah:disabled { opacity: .6; cursor: not-allowed; }
    .lk-antre-galeri { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 10px; margin: 6px 0 10px; }
    .lk-antre-galeri:empty { display: none; }
    .lk-antre-item { position: relative; aspect-ratio: 1 / 1; overflow: hidden; border: 1px solid #f1e4dc; border-radius: 10px; background: #fdf8f4; }
    .lk-antre-item img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .lk-antre-hapus { position: absolute; top: 4px; right: 4px; width: 24px; height: 24px; padding: 0; font-size: 16px; line-height: 1; color: #7d4328; background: #fff; border: 1px solid #f4b997; border-radius: 999px; cursor: pointer; }
    .lk-antre-hapus:hover { background: #fbe3d5; }

    @media (max-width: 640px) {
        .lk-page .akun-form-judul { flex-direction: column; align-items: flex-start; gap: 4px; }
        .akun-form-aksi { flex-direction: column-reverse; align-items: stretch; }
        .akun-form-aksi > * { width: 100%; box-sizing: border-box; }
    }
</style>
@endpush

@push('scripts')
<script>
    const judulInput = document.getElementById('judul_kegiatan');
    const tanggalInput = document.getElementById('tanggal_kegiatan');
    const penjelasan = document.getElementById('penjelasan_singkat');
    const hitung = document.getElementById('lkHitung');

    function perbaruiHitung() {
        hitung.textContent = penjelasan.value.length + ' / ' + penjelasan.maxLength + ' karakter';
    }

    function perbaruiPenanda() {
        [
            ['judul_kegiatan', judulInput.value],
            ['tanggal_kegiatan', tanggalInput.value],
            ['penjelasan_singkat', penjelasan.value],
        ].forEach(([kunci, nilai]) => {
            const tanda = document.querySelector(`[data-tanda="${kunci}"]`);
            if (!tanda) return;
            const terisi = String(nilai || '').trim() !== '';
            tanda.textContent = terisi ? 'Terisi' : 'Belum diisi';
            tanda.classList.toggle('is-terisi', terisi);
        });
    }

    judulInput.addEventListener('input', perbaruiPenanda);
    tanggalInput.addEventListener('input', perbaruiPenanda);
    tanggalInput.addEventListener('change', perbaruiPenanda);
    penjelasan.addEventListener('input', () => {
        perbaruiHitung();
        perbaruiPenanda();
    });

    perbaruiHitung();
    perbaruiPenanda();

    const pesanKirimGagal = sessionStorage.getItem('lk_galat_ubah');
    if (pesanKirimGagal) {
        sessionStorage.removeItem('lk_galat_ubah');
        const kotakGalat = document.getElementById('lkUbahGalat');
        if (kotakGalat) {
            kotakGalat.textContent = pesanKirimGagal;
            kotakGalat.hidden = false;
        }
    }
    // Unggah dan hapus dokumentasi (endpoint terpisah, hanya laporan Draf)
    const inputFoto = document.getElementById('inputFoto');
    if (inputFoto) {
        const formUbah = inputFoto.closest('form');
        const galeriFoto = document.getElementById('lkGaleri');
        const pesanFoto = document.getElementById('lkPesanFoto');
        const galatFoto = document.getElementById('lkGalatFoto');
        const urlUnggah = @json(route('api.laporan-kegiatan.dokumentasi.store', $laporan->id_laporan_kegiatan, false));
        const tokenCsrf = document.querySelector('input[name="_token"]').value;
        let antrean = []; // { berkas, url }

        const perbaruiJumlahFoto = () => {
            const n = galeriFoto.querySelectorAll('.lk-tersimpan').length;
            pesanFoto.textContent = n === 0 ? 'Belum ada dokumentasi foto.' : n + ' foto dokumentasi';
        };

        const tampilkanGalat = (teks) => {
            galatFoto.textContent = teks || '';
            galatFoto.hidden = !teks;
        };

        function buatItem(src, nama, tautan) {
            const kotak = document.createElement('div');
            kotak.className = 'lk-antre-item';
            kotak.title = nama;
            const img = document.createElement('img');
            img.src = src;
            img.alt = nama;
            if (tautan) {
                const a = document.createElement('a');
                a.href = tautan;
                a.target = '_blank';
                a.rel = 'noopener';
                a.appendChild(img);
                kotak.appendChild(a);
            } else {
                kotak.appendChild(img);
            }
            return kotak;
        }

        function buatTersimpan(foto) {
            const kotak = buatItem(foto.url, foto.nama_file_asli || 'Foto dokumentasi', foto.url);
            kotak.classList.add('lk-tersimpan');
            const hapus = document.createElement('button');
            hapus.type = 'button';
            hapus.className = 'lk-antre-hapus';
            hapus.dataset.hapus = foto.id_dokumentasi_laporan;
            hapus.setAttribute('aria-label', 'Hapus foto ' + (foto.nama_file_asli || ''));
            hapus.textContent = '×';
            kotak.appendChild(hapus);
            return kotak;
        }

        // Pratinjau foto baru ditaruh di grid yang sama, setelah foto lama.
        function gambarAntrean() {
            galeriFoto.querySelectorAll('.lk-antrean').forEach((el) => el.remove());
            antrean.forEach((item) => {
                const kotak = buatItem(item.url, item.berkas.name, null);
                kotak.classList.add('lk-antrean');
                const hapus = document.createElement('button');
                hapus.type = 'button';
                hapus.className = 'lk-antre-hapus';
                hapus.setAttribute('aria-label', 'Batal pilih foto ' + item.berkas.name);
                hapus.textContent = '×';
                hapus.addEventListener('click', () => {
                    URL.revokeObjectURL(item.url);
                    antrean = antrean.filter((x) => x !== item);
                    gambarAntrean();
                });
                kotak.appendChild(hapus);
                galeriFoto.appendChild(kotak);
            });
        }

        inputFoto.addEventListener('change', () => {
            const ditolak = [];
            Array.from(inputFoto.files).forEach((berkas) => {
                if (!['image/jpeg', 'image/png'].includes(berkas.type)) {
                    ditolak.push(`${berkas.name} (harus JPG atau PNG)`);
                } else if (berkas.size > 5 * 1024 * 1024) {
                    ditolak.push(`${berkas.name} (lebih dari 5 MB)`);
                } else {
                    antrean.push({ berkas, url: URL.createObjectURL(berkas) });
                }
            });
            inputFoto.value = '';
            gambarAntrean();
            tampilkanGalat(ditolak.length ? 'Foto tidak dipakai: ' + ditolak.join(', ') + '.' : '');
        });

        // Hapus foto yang sudah tersimpan (langsung ke server).
        galeriFoto.addEventListener('click', async (e) => {
            const tombol = e.target.closest('[data-hapus]');
            if (!tombol) return;
            if (!confirm('Hapus foto ini? Tindakan ini tidak dapat dibatalkan.')) return;

            const kotak = tombol.closest('.lk-antre-item');
            kotak.classList.add('is-menghapus');
            tampilkanGalat('');

            try {
                const res = await fetch(urlUnggah + '/' + tombol.dataset.hapus, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': tokenCsrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const hasil = await res.json().catch(() => ({}));

                if (!res.ok) {
                    kotak.classList.remove('is-menghapus');
                    tampilkanGalat(
                        res.status === 419 ? 'Sesi habis. Muat ulang halaman lalu coba lagi.'
                        : (hasil.pesan || 'Foto gagal dihapus.')
                    );
                    return;
                }
                kotak.remove();
                perbaruiJumlahFoto();
            } catch (err) {
                kotak.classList.remove('is-menghapus');
                tampilkanGalat('Foto gagal dihapus. Periksa koneksi lalu coba lagi.');
            }
        });

        // true kalau semua berhasil (atau antrean kosong).
        async function unggahAntrean() {
            tampilkanGalat('');
            if (!antrean.length) return true;

            inputFoto.disabled = true;
            pesanFoto.textContent = 'Mengunggah...';
            const gagal = [];

            for (const item of [...antrean]) {
                const data = new FormData();
                data.append('foto', item.berkas);
                try {
                    const res = await fetch(urlUnggah, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': tokenCsrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: data,
                    });
                    const hasil = await res.json().catch(() => ({}));

                    if (!res.ok) {
                        gagal.push(`${item.berkas.name} (${
                            res.status === 419 ? 'sesi habis, muat ulang halaman'
                            : (hasil.errors?.foto?.[0] || hasil.pesan || 'gagal diunggah')
                        })`);
                        continue;
                    }

                    URL.revokeObjectURL(item.url);
                    antrean = antrean.filter((x) => x !== item);
                    galeriFoto.insertBefore(
                        buatTersimpan(hasil.foto),
                        galeriFoto.querySelector('.lk-antrean')
                    );
                } catch (e) {
                    gagal.push(`${item.berkas.name} (koneksi bermasalah)`);
                }
            }

            inputFoto.disabled = false;
            gambarAntrean();
            perbaruiJumlahFoto();
            if (gagal.length) {
                tampilkanGalat('Foto gagal diunggah: ' + gagal.join('; ') + '.');
                return false;
            }
            return true;
        }

        // Ada foto di antrean: unggah dulu, baru simpan form.
        let formSiap = false;
        formUbah.addEventListener('submit', async (e) => {
            if (formSiap || !antrean.length) return;
            e.preventDefault();
            const ok = await unggahAntrean();
            if (ok) {
                formSiap = true;
                formUbah.requestSubmit();
            }
        });

        perbaruiJumlahFoto();
    }
</script>
@endpush
@push('scripts')
    <script>
        document.getElementById('lkRealisasiUbah').append(kotakTautanRealisasi({{ (int) $laporan->id_laporan_kegiatan }}, { diFormulir: true }));
    </script>
@endpush