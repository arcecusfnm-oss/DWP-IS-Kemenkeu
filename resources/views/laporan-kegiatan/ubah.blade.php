@extends('layouts.bidang')

@section('title', 'Ubah Laporan Kegiatan')

@section('content')
<div class="content bidang-page lk-page">

    <div class="kartu-besar">
    @include('partials.kartu-besar')
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>Ubah Laporan Kegiatan</h1>
                <p>Ubah isi laporan yang masih berstatus Draf.</p>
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

    <form class="akun-form pk-form" method="POST" novalidate
          action="{{ route('api.laporan-kegiatan.update', $laporan->id_laporan_kegiatan) }}">
        @csrf
        @method('PUT')

        <div class="akun-form-judul">
            <h2><i></i> Ubah Laporan Draf</h2>
            <span>* Kolom wajib diisi saat laporan dikirim</span>
        </div>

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
            <label for="judul_kegiatan">Judul Kegiatan <em>*</em></label>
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
            <label for="tanggal_kegiatan">Tanggal Kegiatan <em>*</em></label>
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
            <label for="penjelasan_singkat">Penjelasan Singkat <em>*</em></label>
            <div class="akun-input">
                <textarea id="penjelasan_singkat" name="penjelasan_singkat" rows="5"
                          maxlength="2000">{{ old('penjelasan_singkat', $laporan->penjelasan_singkat) }}</textarea>
            </div>
            <p class="akun-hint" id="lkHitung"></p>
            @error('penjelasan_singkat')
                <p class="akun-error">{{ $message }}</p>
            @enderror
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
    .lk-btn-batal { display: inline-block; padding: 10px 18px; margin-right: 8px; font-size: 14px; font-weight: 600; color: #7d4328; background: #fdf1ea; border: 1px solid #f4b997; border-radius: 8px; text-decoration: none; }
    .lk-btn-batal:hover { background: #fbe3d5; }
    .akun-form-aksi { display: flex; flex-wrap: wrap; justify-content: flex-end; align-items: center; gap: 8px; }
    .akun-input input, .akun-input select, .akun-input textarea { max-width: 100%; box-sizing: border-box; }
</style>
@endpush

@push('scripts')
<script>
    // Hitung karakter penjelasan
    const penjelasan = document.getElementById('penjelasan_singkat');
    const hitung = document.getElementById('lkHitung');

    function perbaruiHitung() {
        hitung.textContent = penjelasan.value.length + ' / ' + penjelasan.maxLength + ' karakter';
    }

    penjelasan.addEventListener('input', perbaruiHitung);
    perbaruiHitung();
</script>
@endpush