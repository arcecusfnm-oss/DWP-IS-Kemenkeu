@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Tambah Program Kerja Sekretariat')

@section('content')
    @php
        $layoutBidang = \App\Support\PeranProgramKerja::layoutHalaman(auth()->user()) === 'layouts.bidang';
    @endphp

    @unless ($layoutBidang)
        <link rel="stylesheet" href="{{ asset('css/bidang.css') }}?v={{ filemtime(public_path('css/bidang.css')) }}">
    @endunless

    <div class="content bidang-page">
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div class="program-header-info">
                    <h1>Tambah Program Kerja {{ $namaBidang }}</h1>
                    <span class="program-bidang-badge">{{ $namaBidang }}</span>
                </div>
            </div>
        </div>

        @if (session('galat'))
            <div class="akun-info-box kecil" role="alert">{{ session('galat') }}</div>
        @endif

        <div class="bidang-card">
            <form action="{{ route('program-kerja.sekretariat.store') }}" method="POST" class="pk-form-sekretariat">
                @csrf

                <div class="form-group">
                    <label for="nama_program">Nama Program *</label>
                    <input type="text" id="nama_program" name="nama_program" value="{{ old('nama_program') }}" maxlength="255" required>
                    @error('nama_program') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="form-group">
                    <label for="tujuan">Tujuan *</label>
                    <textarea id="tujuan" name="tujuan" rows="3" maxlength="5000" required>{{ old('tujuan') }}</textarea>
                    @error('tujuan') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="form-group">
                    <label for="sasaran_peserta">Sasaran Peserta *</label>
                    <input type="text" id="sasaran_peserta" name="sasaran_peserta" value="{{ old('sasaran_peserta') }}" maxlength="255" required>
                    @error('sasaran_peserta') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="form-group">
                    <label for="metode">Metode *</label>
                    <input type="text" id="metode" name="metode" value="{{ old('metode') }}" maxlength="255" required>
                    @error('metode') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="form-group">
                    <label for="tanggal_mulai">Tanggal Mulai *</label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" required>
                    @error('tanggal_mulai') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="form-group">
                    <label for="tanggal_selesai">Tanggal Selesai *</label>
                    <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" required>
                    @error('tanggal_selesai') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="form-group">
                    <label for="tempat">Tempat *</label>
                    <input type="text" id="tempat" name="tempat" value="{{ old('tempat') }}" maxlength="255" required>
                    @error('tempat') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="form-group">
                    <label for="anggaran">Anggaran (Rp) *</label>
                    <input type="number" id="anggaran" name="anggaran" value="{{ old('anggaran') }}" min="0" step="1" required>
                    @error('anggaran') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="form-group">
                    <label for="keterangan">Keterangan (Opsional)</label>
                    <textarea id="keterangan" name="keterangan" rows="2" maxlength="2000">{{ old('keterangan') }}</textarea>
                    @error('keterangan') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 16px;">
                    <button type="submit" class="btn-primary">Simpan Program Kerja</button>
                    <a href="{{ route('program-kerja.sekretariat.index') }}" class="btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection