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
                       max="{{ now()->toDateString() }}"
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
        <div class="akun-field">
            <div class="lk-label-baris">
                <label for="inputFoto">Dokumentasi</label>
            </div>

            <div id="lkGaleri" class="lk-galeri">
                @foreach ($foto as $f)
                    <a href="{{ $f['url'] }}" target="_blank" rel="noopener" class="lk-foto" title="{{ $f['nama_file_asli'] }}">
                        <img src="{{ $f['url'] }}" alt="{{ $f['nama_file_asli'] }}" loading="lazy">
                    </a>
                @endforeach
            </div>
            <p class="akun-hint" id="lkPesanFoto"></p>

            @if ($laporan->status === 'Draf')
                <div class="lk-unggah">
                    <input type="file" id="inputFoto" accept="image/jpeg,image/png">
                    <button type="button" id="tombolUnggahFoto" class="lk-btn-unggah">Unggah Foto</button>
                </div>
                <p class="akun-hint">JPG atau PNG, maksimal 5 MB.</p>
                <p class="akun-error" id="lkGalatFoto" hidden></p>
            @else
                <p class="akun-hint">Foto hanya dapat ditambah pada laporan berstatus Draf.</p>
            @endif
        </div>

        <div class="akun-form-aksi">
            <a href="{{ route('laporan-kegiatan.index') }}" class="lk-btn-batal">Batal</a>
            <button type="submit" class="akun-btn-simpan">Simpan Perubahan</button>
        </div>
    </form>
    </div>
</div>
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
    .lk-foto { display: block; aspect-ratio: 1 / 1; overflow: hidden; border: 1px solid #f1e4dc; border-radius: 10px; background: #fdf8f4; }
    .lk-foto img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .lk-unggah { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 12px 14px; background: #ffffff; border: 1px solid #f1e4dc; border-radius: 12px; }
    .lk-unggah input[type="file"] { width: auto; max-width: 100%; flex: 1 1 200px; padding: 0; border: 0; background: transparent; font-size: 14px; }
    .lk-btn-unggah { padding: 12px 28px; font-size: 14px; font-weight: 700; color: #3b1f10; background: #f5b898; border: 0; border-radius: 12px; cursor: pointer; }
    .lk-btn-unggah:hover { background: #f0a47d; }
    .lk-btn-unggah:disabled { opacity: .6; cursor: not-allowed; }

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
    // Unggah dokumentasi (endpoint terpisah, hanya laporan Draf)
    const inputFoto = document.getElementById('inputFoto');
    const tombolUnggah = document.getElementById('tombolUnggahFoto');
    if (inputFoto && tombolUnggah) {
        const galeriFoto = document.getElementById('lkGaleri');
        const pesanFoto = document.getElementById('lkPesanFoto');
        const galatFoto = document.getElementById('lkGalatFoto');
        const urlUnggah = @json(route('api.laporan-kegiatan.dokumentasi.store', $laporan->id_laporan_kegiatan, false));
        const tokenCsrf = document.querySelector('input[name="_token"]').value;

        const perbaruiJumlahFoto = () => {
            const n = galeriFoto.children.length;
            pesanFoto.textContent = n === 0 ? 'Belum ada dokumentasi foto.' : n + ' foto dokumentasi';
        };

        const tampilkanGalat = (teks) => {
            galatFoto.textContent = teks || '';
            galatFoto.hidden = !teks;
        };

        tombolUnggah.addEventListener('click', async () => {
            const berkas = inputFoto.files[0];
            tampilkanGalat('');

            if (!berkas) {
                tampilkanGalat('Foto wajib dipilih.');
                return;
            }
            if (berkas.size > 5 * 1024 * 1024) {
                tampilkanGalat('Ukuran foto maksimal 5 MB.');
                return;
            }

            const data = new FormData();
            data.append('foto', berkas);
            tombolUnggah.disabled = true;
            tombolUnggah.textContent = 'Mengunggah...';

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
                    tampilkanGalat(
                        res.status === 419 ? 'Sesi habis. Muat ulang halaman lalu coba lagi.'
                        : (hasil.errors?.foto?.[0] || hasil.pesan || 'Foto gagal diunggah.')
                    );
                } else {
                    const a = document.createElement('a');
                    a.href = hasil.foto.url;
                    a.target = '_blank';
                    a.rel = 'noopener';
                    a.className = 'lk-foto';
                    a.title = hasil.foto.nama_file_asli || '';
                    const img = document.createElement('img');
                    img.src = hasil.foto.url;
                    img.alt = hasil.foto.nama_file_asli || 'Foto dokumentasi';
                    a.appendChild(img);
                    galeriFoto.appendChild(a);
                    inputFoto.value = '';
                }
            } catch (e) {
                tampilkanGalat('Foto gagal diunggah. Periksa koneksi lalu coba lagi.');
            } finally {
                tombolUnggah.disabled = false;
                tombolUnggah.textContent = 'Unggah Foto';
                perbaruiJumlahFoto();
            }
        });

        perbaruiJumlahFoto();
    }
</script>
@endpush