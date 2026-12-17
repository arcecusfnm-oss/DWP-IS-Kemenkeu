@extends('layouts.bidang')

@section('title', 'Ajukan Permintaan Dana')

@push('styles')
<style>
    .pd-form-container {
        width: 100%;
        max-width: 900px;
        margin: 0 auto;
        padding: 1.5rem;
        box-sizing: border-box;
    }
    .pd-form-card {
        background: #fff;
        border: 1px solid #f1e4dc;
        border-radius: 16px;
        padding: 1.5rem;
        box-shadow: 0 2px 10px rgba(0,0,0,.04);
        box-sizing: border-box;
    }
    .pd-form-title {
        color: #4a200a;
        font-size: 1.5rem;
        font-weight: 700;
        margin: 0 0 .4rem;
    }
    .pd-form-subtitle {
        color: #7c6b60;
        font-size: .9rem;
        margin: 0 0 1.5rem;
    }
    .pd-form-grid {
        display: grid;
        grid-template-columns: minmax(0,1fr) minmax(0,1fr);
        gap: 1rem;
    }
    .pd-form-group {
        min-width: 0;
        margin-bottom: 1rem;
    }
    .pd-form-group-full { grid-column: 1 / -1; }
    .pd-form-label {
        display: block;
        font-size: .875rem;
        font-weight: 600;
        color: #3f281b;
        margin-bottom: .4rem;
    }
    .pd-form-control {
        display: block;
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
        border: 1px solid #e5d5cb;
        border-radius: 10px;
        padding: .7rem .85rem;
        background: #fff;
        color: #1f1712;
        font: inherit;
    }
    .pd-form-control:focus {
        outline: 2px solid #f3d4c0;
        border-color: #9a4c24;
    }
    .pd-form-error {
        color: #b91c1c;
        font-size: .8rem;
        margin-top: .35rem;
    }
    .pd-form-alert {
        border: 1px solid #fecaca;
        border-radius: 10px;
        background: #fef2f2;
        color: #991b1b;
        padding: .85rem 1rem;
        margin-bottom: 1rem;
    }
    .pd-form-actions {
        display: flex;
        justify-content: flex-end;
        gap: .75rem;
        flex-wrap: wrap;
        margin-top: 1rem;
    }
    .pd-form-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 42px;
        padding: .65rem 1rem;
        border-radius: 10px;
        border: 1px solid transparent;
        text-decoration: none;
        font: inherit;
        font-size: .875rem;
        font-weight: 600;
        cursor: pointer;
        box-sizing: border-box;
    }
    .pd-form-btn-primary { background: #9a4c24; color: #fff; }
    .pd-form-btn-secondary { background: #fff; color: #5c493d; border-color: #e5d5cb; }
    @media (max-width: 640px) {
        .pd-form-container { padding: .75rem; }
        .pd-form-card { padding: 1rem; border-radius: 12px; }
        .pd-form-grid { grid-template-columns: minmax(0,1fr); gap: 0; }
        .pd-form-group-full { grid-column: auto; }
        .pd-form-title { font-size: 1.25rem; }
        .pd-form-actions { flex-direction: column-reverse; }
        .pd-form-btn { width: 100%; }
    }
</style>
@endpush

@section('content')
<div class="pd-form-container">
    <div class="pd-form-card">
        <h1 class="pd-form-title">Ajukan Permintaan Dana</h1>
        <p class="pd-form-subtitle">Bidang: {{ $namaBidang ?? '-' }}. Isi informasi permintaan dana di bawah ini.</p>

        @if ($errors->any())
            <div class="pd-form-alert" role="alert">
                <strong>Pengajuan belum dapat disimpan.</strong>
                <ul style="margin:.5rem 0 0;padding-left:1.25rem;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($daftarKegiatan->isEmpty())
            <div class="pd-form-alert" role="status">
                Belum ada kegiatan dari program kerja bidang Anda yang berstatus Disetujui.
            </div>
        @endif

        <form method="POST" action="{{ route('permintaan-dana.store') }}">
            @csrf

            <div class="pd-form-grid">
                <div class="pd-form-group pd-form-group-full">
                    <label class="pd-form-label" for="id_kegiatan">Kegiatan <span style="color:#b91c1c">*</span></label>
                    <select class="pd-form-control" id="id_kegiatan" name="id_kegiatan" required>
                        <option value="">Pilih kegiatan dari program Disetujui</option>
                        @foreach ($daftarKegiatan as $kegiatan)
                            <option value="{{ $kegiatan->id_kegiatan }}" {{ (string) old('id_kegiatan') === (string) $kegiatan->id_kegiatan ? 'selected' : '' }}>
                                {{ $kegiatan->nama_program }} — {{ $kegiatan->nama_kegiatan }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_kegiatan') <div class="pd-form-error">{{ $message }}</div> @enderror
                </div>

                <div class="pd-form-group">
                    <label class="pd-form-label" for="tanggal">Tanggal <span style="color:#b91c1c">*</span></label>
                    <input class="pd-form-control" type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->format('Y-m-d')) }}" required>
                    @error('tanggal') <div class="pd-form-error">{{ $message }}</div> @enderror
                </div>

                <div class="pd-form-group">
                    <label class="pd-form-label" for="nomor_nota">Nomor Nota <span style="color:#b91c1c">*</span></label>
                    <input class="pd-form-control" type="text" id="nomor_nota" name="nomor_nota" maxlength="100" value="{{ old('nomor_nota') }}" required>
                    @error('nomor_nota') <div class="pd-form-error">{{ $message }}</div> @enderror
                </div>

                <div class="pd-form-group">
                    <label class="pd-form-label" for="nominal">Nominal (Rp) <span style="color:#b91c1c">*</span></label>
                    <input class="pd-form-control" type="number" id="nominal" name="nominal" min="0.01" step="0.01" value="{{ old('nominal') }}" required>
                    @error('nominal') <div class="pd-form-error">{{ $message }}</div> @enderror
                </div>

                <div class="pd-form-group">
                    <label class="pd-form-label" for="id_kategori_keuangan">Kategori Keuangan <span style="color:#b91c1c">*</span></label>
                    <select class="pd-form-control" id="id_kategori_keuangan" name="id_kategori_keuangan" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($daftarKategori as $kategori)
                            <option value="{{ $kategori->id_kategori_keuangan }}" {{ (string) old('id_kategori_keuangan') === (string) $kategori->id_kategori_keuangan ? 'selected' : '' }}>
                                {{ $kategori->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_kategori_keuangan') <div class="pd-form-error">{{ $message }}</div> @enderror
                </div>

                <div class="pd-form-group pd-form-group-full">
                    <label class="pd-form-label" for="peruntukan">Peruntukan <span style="color:#b91c1c">*</span></label>
                    <textarea class="pd-form-control" id="peruntukan" name="peruntukan" rows="4" maxlength="2000" required>{{ old('peruntukan') }}</textarea>
                    @error('peruntukan') <div class="pd-form-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="pd-form-actions">
                <a class="pd-form-btn pd-form-btn-secondary" href="{{ route('permintaan-dana.saya') }}">Kembali</a>
                <button class="pd-form-btn pd-form-btn-primary" type="submit" {{ $daftarKegiatan->isEmpty() || $daftarKategori->isEmpty() ? 'disabled' : '' }}>
                    Kirim Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
