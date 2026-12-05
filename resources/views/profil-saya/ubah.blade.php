@extends('layouts.bidang')
@section('title', 'Ubah Profil')

@section('content')
<div class="content profil-saya-page">
    <div class="ps-hero-card">
        <div class="ps-hero">
        <div>
            <h1>Ubah Profil</h1>
            <p>Perbarui data profil Anda sendiri.</p>
        </div>
        <span class="ps-badge">Formulir Profil</span>
    </div>

    @if (session('galat'))
        <div class="ps-alert ps-alert-err" role="alert">{{ session('galat') }}</div>
    @endif

    @if (! $anggota)
        <div class="ps-kartu ps-kosong" role="status">
            Data anggota belum tersedia, hubungi Admin
        </div>
    @else
        @php
            $kosong = fn ($v) => ($v === '-' || $v === null) ? '' : $v;
            $opsiPendidikan = ['SMA/SMK', 'D3', 'D4', 'S1 (Sarjana)', 'S2 (Magister)', 'S3 (Doktoral)'];
            $awal = [
                'nama_suami'         => $kosong($anggota->nama_suami),
                'nama_panggilan'     => preg_replace('/^Ny\.\s*/u', '', $kosong($anggota->nama_panggilan)),
                'email'              => $kosong($anggota->email),
                'tingkat_pendidikan' => $kosong($anggota->tingkat_pendidikan),
                'bidang_pendidikan'  => $kosong($anggota->bidang_pendidikan),
                'bidang_usaha'       => $kosong($anggota->bidang_usaha),
                'bekerja'            => $kosong($anggota->bekerja),
                'instansi_kerja'     => $kosong($anggota->instansi_tempat_bekerja),
                'alamat_lengkap'     => $kosong($anggota->alamat_lengkap),
                'keahlian'           => $kosong($anggota->keahlian),
            ];
            // [label, jenis, maksimal karakter, pilihan]
            $isian = [
                'nama_suami'         => ['Nama Suami', 'input', 255, null],
                'nama_panggilan'     => ['Nama Panggilan', 'input', 255, null],
                'email'              => ['Email', 'email', 255, null],
                'tingkat_pendidikan' => ['Tingkat Pendidikan Terakhir', 'pilih', null, $opsiPendidikan],
                'bidang_pendidikan'  => ['Bidang Pendidikan', 'input', 255, null],
                'bidang_usaha'       => ['Bidang Usaha', 'input', 255, null],
                'bekerja'            => ['Bekerja', 'pilih', null, ['Ya', 'Tidak']],
                'instansi_kerja'     => ['Instansi Tempat Bekerja', 'input', 255, null],
                'alamat_lengkap'     => ['Alamat Lengkap', 'area', 1000, null],
                'keahlian'           => ['Keahlian', 'area', 1000, null],
            ];
            $terkunci = [
                'Nama Asli'              => $anggota->nama_asli,
                'Tempat, Tanggal Lahir'  => $anggota->tempat_tanggal_lahir,
                'Unit Kerja Suami'       => $anggota->unit_kerja_suami,
                'Posisi di Kepengurusan' => $anggota->posisi_kepengurusan,
                'Bidang di Kepengurusan' => $anggota->bidang_kepengurusan,
            ];
        @endphp

        <div class="ps-info" role="note">Nama asli, tempat tanggal lahir, unit kerja suami, posisi, dan bidang tidak dapat diubah dari profil sendiri. Hubungi Admin bila perlu perubahan. Data lainnya boleh dikosongkan.</div>
        <form method="POST" action="{{ route('profil-saya.update') }}" enctype="multipart/form-data"
            id="psForm" class="ps-panel ps-form" novalidate>
            @csrf
            @method('PUT')

            <div class="ps-form-kepala"><span class="ps-pil" aria-hidden="true"></span><h3>Ubah Profil</h3></div>

            @if ($errors->any())
                <div class="ps-alert ps-alert-err ps-alert-form" role="alert">
                    Periksa kembali isian yang bertanda galat.
                </div>
            @endif

            <div class="ps-form-grid">
                @foreach ($isian as $nama => [$label, $jenis, $maks, $opsi])
                    <div class="ps-field {{ $jenis === 'area' ? 'ps-lebar' : '' }}">
                        <label for="f_{{ $nama }}">{{ $label }}</label>

                        @if ($jenis === 'area')
                            <textarea id="f_{{ $nama }}" name="{{ $nama }}" rows="3" maxlength="{{ $maks }}"
                                class="ps-input @error($nama) ps-invalid @enderror">{{ old($nama, $awal[$nama]) }}</textarea>
                        @elseif ($jenis === 'pilih')
                            <select id="f_{{ $nama }}" name="{{ $nama }}"
                                class="ps-input @error($nama) ps-invalid @enderror">
                                <option value="">Pilih</option>
                                @foreach ($opsi as $o)
                                    <option value="{{ $o }}" {{ old($nama, $awal[$nama]) === $o ? 'selected' : '' }}>{{ $o }}</option>
                                @endforeach
                            </select>
                        @else
                            @if ($nama === 'nama_panggilan')<div class="ps-awalan"><span class="ps-awalan-teks" aria-hidden="true">Ny.</span>@endif
                            <input type="{{ $jenis === 'email' ? 'email' : 'text' }}" id="f_{{ $nama }}"
                                name="{{ $nama }}" maxlength="{{ $maks }}" value="{{ old($nama, $awal[$nama]) }}"
                                class="ps-input @error($nama) ps-invalid @enderror">
                            @if ($nama === 'nama_panggilan')</div>@endif
                        @endif

                        @error($nama)
                            <div class="ps-error" role="alert">{{ $message }}</div>
                        @enderror
                    </div>
                @endforeach

                <div class="ps-field ps-lebar">
                    <label for="f_foto">Foto Close Up</label>
                    <div class="ps-file-baris">
                        <input type="file" id="f_foto" name="foto" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="ps-file-input">
                        <label for="f_foto" class="ps-file-btn @error('foto') ps-invalid @enderror">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>
                            Pilih Foto
                        </label>
                        <span class="ps-file-nama" id="psFotoNama">Belum ada berkas dipilih</span>
                    </div>
                    <small class="ps-bantu">JPG atau PNG, maksimal 2 MB. Kosongkan bila tidak ingin mengganti.</small>
                    @error('foto')
                        <div class="ps-error" role="alert">{{ $message }}</div>
                    @enderror
                    <div class="ps-error" id="psFotoError" role="alert" hidden></div>
                </div>

                <div class="ps-kunci-judul"><span class="ps-kunci-pil" aria-hidden="true"></span><div><strong>Data yang dikunci</strong><small>Hanya Admin yang dapat mengubah data ini.</small></div></div>
                @foreach ($terkunci as $label => $nilai)
                    <div class="ps-field">
                        <label for="lk_{{ $loop->index }}">{{ $label }}</label>
                        <input type="text" id="lk_{{ $loop->index }}" class="ps-input" value="{{ $nilai }}" disabled>
                    </div>
                @endforeach
            </div>

            <div class="ps-form-aksi">
                <a href="{{ route('profil-saya') }}" class="ps-btn ps-btn-batal">&larr; Batal</a>
                <button type="submit" class="ps-btn ps-btn-utama" id="psSimpan">Simpan Perubahan</button>
            </div>
        </form>
    @endif
    </div>
</div>
@endsection

@push('styles')
<style>
    .profil-saya-page { gap: 0 !important; row-gap: 0 !important; }
    .profil-saya-page .bidang-header-card { margin-bottom: 0 !important; }
    .profil-saya-page .ps-kartu { margin-top: 12px; background: #fff; border-radius: 16px; padding: 20px 24px; box-shadow: 0 2px 10px rgba(80,50,30,.08); }
    .profil-saya-page .ps-header-baris { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; }
    .ps-badge { display: inline-block; padding: 3px 12px; border-radius: 999px; background: #FDEDE8; color: #8C3B22; font-size: .8rem; font-weight: 600; }
    .ps-kosong { color: #65615c; }

    .ps-alert { margin-top: 12px; padding: 12px 16px; border-radius: 10px; font-size: .92rem; }
    .ps-alert-err { background: #FDEDE8; color: #8C3B22; border: 1px solid #f3c9bb; }
    .ps-alert-form { margin: 16px 32px 0; }

    .ps-form { margin-top: 12px; position: relative; background: #fff; border: 1px solid #f1e3dc; border-radius: 14px; overflow: hidden; box-shadow: 0 2px 10px rgba(80,50,30,.08); }
    .ps-form::before { content: ""; display: block; height: 4px; background: linear-gradient(90deg, #f3d5c6, #c2653d, #f3d5c6); }
    .ps-form-kepala { display: flex; align-items: center; gap: 12px; margin: 28px 32px 0; padding-bottom: 16px; border-bottom: 1px solid #f1e3dc; }
    .ps-form-kepala h3 { margin: 0; font: 600 20px "Inter", sans-serif; color: var(--ink, #3b2a25); }
    .ps-pil { width: 12px; height: 28px; border-radius: 6px; background: #a2461f; flex-shrink: 0; }
    .ps-info { margin: 20px 32px 0; padding: 14px 18px; border-radius: 12px; background: #fdeee6; color: var(--ink, #3b2a25); font-size: 13px; line-height: 1.5; }

    .ps-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px 24px; padding: 24px 32px; }
    .ps-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
    .ps-lebar, .ps-kunci-judul { grid-column: 1 / -1; }
    .ps-field label { color: var(--ink, #3b2a25); font-size: 14px; font-weight: 600; }
    .ps-input { width: 100%; box-sizing: border-box; height: 52px; padding: 0 16px; border: 1px solid #eadbd3; border-radius: 8px; background: #fff; color: var(--ink, #3b2a25); font: inherit; }
    textarea.ps-input { height: auto; min-height: 96px; padding: 14px 16px; resize: vertical; }
    .ps-input:focus { outline: none; border-color: #C8643B; box-shadow: 0 0 0 3px rgba(200, 100, 59, .16); }
    .ps-input:disabled { background: #f6efea; color: #8a6f64; -webkit-text-fill-color: #8a6f64; opacity: 1; cursor: not-allowed; }
    .ps-invalid { border-color: #d4351c; background: #fff5f2; }
    .ps-error { color: #b42318; font-size: .8rem; font-weight: 600; }
    .ps-bantu { color: #8a7f78; font-size: .78rem; }
    .ps-kunci-judul { display: flex; align-items: center; gap: 10px; margin-top: 10px; padding-top: 22px; border-top: 1px solid #f1e3dc; }

    .ps-file-baris { position: relative; display: flex; align-items: center; flex-wrap: wrap; gap: 14px; }
    .ps-file-input { position: absolute; width: 1px; height: 1px; opacity: 0; overflow: hidden; clip: rect(0 0 0 0); }
    .ps-file-btn { display: inline-flex; align-items: center; gap: 10px; padding: 13px 22px; border: 1px solid transparent; border-radius: 12px; background: #fde8dc; color: #5a2d1c; font: 600 14px "Inter", sans-serif; cursor: pointer; }
    .ps-file-btn:hover { background: #fbdccb; }
    .ps-file-input:focus-visible + .ps-file-btn { outline: 3px solid rgba(194, 101, 61, .35); outline-offset: 2px; }
    .ps-file-btn.ps-invalid { border-color: #d4351c; }
    .ps-file-nama { min-width: 0; color: #78665d; font-size: 13px; overflow-wrap: anywhere; }

    .ps-form-aksi { display: flex; justify-content: flex-end; gap: 8px; margin: 0 32px; padding: 24px 0 28px; border-top: 1px solid #f1e3dc; }
    .ps-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 52px; padding: 0 28px; border-radius: 8px; border: 1px solid transparent; font: 600 15px "Inter", sans-serif; text-decoration: none; cursor: pointer; }
    .ps-btn-utama { background: #eaa380; border-color: #eaa380; color: #3b2a25; }
    .ps-btn-utama:hover:not(:disabled) { background: #e39570; border-color: #e39570; }
    .ps-btn-utama:disabled { opacity: .5; cursor: not-allowed; }
    .ps-btn-batal { background: #fff; border-color: #eadbd3; color: var(--coklat-tua, #5a2d1c); }

    @media (max-width: 768px) {
        .profil-saya-page .ps-kartu { padding: 18px 14px; }
        .ps-form-kepala { margin: 20px 16px 0; }
        .ps-info { margin: 16px 16px 0; }
        .ps-alert-form { margin: 14px 16px 0; }
        .ps-form-grid { grid-template-columns: minmax(0, 1fr); padding: 18px 16px; }
        .ps-form-aksi { margin: 0 16px; padding: 18px 0 20px; }
        .ps-form-aksi .ps-btn { flex: 1; }
    }
    .ps-hero { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin: 0 0 14px; padding: 22px 28px; border-radius: 16px; background: #fdeee6; }
    .ps-hero-card { margin: 0 0 16px; padding: 18px; border-radius: 24px; background: #fff; border: 1px solid #f1e3dc; box-shadow: 0 6px 24px rgba(90, 45, 28, .08); }
    @media (max-width: 600px) { .ps-hero-card { padding: 8px; border-radius: 18px; } }
    .ps-hero h1 { margin: 0; font: 700 clamp(28px, 4vw, 38px)/1.15 "Gelasio", Georgia, serif; color: #1a1210; }
    .ps-hero p { margin: 6px 0 0; color: #8a6a5e; font-size: 15px; }
    .ps-hero .ps-badge { flex-shrink: 0; white-space: nowrap; background: #f9d5c3; color: #7a2f17; }
    .ps-kunci-pil { width: 8px; height: 22px; border-radius: 4px; background: #a2461f; flex-shrink: 0; }
    .ps-kunci-judul strong { display: block; font: 700 17px "Inter", sans-serif; color: #1a1210; }
    .ps-kunci-judul small { display: block; margin-top: 2px; font-size: 12.5px; font-weight: 400; color: #8a6a5e; }
    @media (max-width: 600px) { .ps-hero { flex-direction: column-reverse; align-items: flex-start; padding: 18px 16px; } }
    .ps-hero-card .ps-info { margin: 0 0 14px; }
    .ps-hero-card .ps-form { margin-top: 0; }
    .ps-awalan { position: relative; }
    .ps-awalan .ps-input { padding-left: 52px; }
    .ps-awalan-teks { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #8a6f64; font-weight: 600; pointer-events: none; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var form = document.getElementById('psForm');
    if (!form) return;

    var simpan = document.getElementById('psSimpan');
    var bekerja = document.getElementById('f_bekerja');
    var instansi = document.getElementById('f_instansi_kerja');
    var foto = document.getElementById('f_foto');
    var galatFoto = document.getElementById('psFotoError');
    var namaFoto = document.getElementById('psFotoNama');
    var teksAwal = 'Belum ada berkas dipilih';

    // Tidak bekerja: kolom instansi dinonaktifkan (server juga mengosongkannya)
    function aturInstansi() {
        instansi.disabled = bekerja.value === 'Tidak';
    }
    bekerja.addEventListener('change', aturInstansi);
    aturInstansi();

    foto.addEventListener('change', function () {
        var berkas = foto.files[0];
        galatFoto.hidden = true;
        namaFoto.textContent = teksAwal;
        if (!berkas) return;

        if (['image/jpeg', 'image/png'].indexOf(berkas.type) === -1) {
            galatFoto.textContent = 'Foto harus berformat JPG atau PNG.';
        } else if (berkas.size > 2 * 1024 * 1024) {
            galatFoto.textContent = 'Ukuran foto maksimal 2 MB.';
        } else {
            namaFoto.textContent = berkas.name;
            return;
        }
        galatFoto.hidden = false;
        foto.value = '';
    });

    form.addEventListener('submit', function () { simpan.disabled = true; });
})();
</script>
@endpush