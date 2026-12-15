@extends('layouts.bidang')

@section('title', 'Ubah Permintaan Dana')

@php
    $statusLower = strtolower((string) $permintaan->status);
    $badgeClass = 'ubah-badge-' . $statusLower;

    $nominalAwal = old('nominal', $permintaan->nominal);
    $nominalAngka = is_numeric($nominalAwal) ? (float) $nominalAwal : 0;
    $nominalTampil = fmod($nominalAngka, 1.0) === 0.0
        ? number_format($nominalAngka, 0, ',', '.')
        : number_format($nominalAngka, 2, ',', '.');
    $nominalBersih = fmod($nominalAngka, 1.0) === 0.0
        ? (string) (int) round($nominalAngka)
        : number_format($nominalAngka, 2, '.', '');
@endphp

@push('styles')
<style>
    .ubah-container {
        padding: 1.5rem 2rem 2.25rem;
        max-width: 1280px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    .ubah-breadcrumb {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.45rem;
        font-size: 0.82rem;
        color: #7c6b60;
        margin-bottom: 1rem;
    }
    .ubah-breadcrumb a {
        color: #7c6b60;
        text-decoration: none;
    }
    .ubah-breadcrumb a:hover {
        color: #4a200a;
        text-decoration: underline;
    }
    .ubah-breadcrumb-current {
        color: #2b1d14;
        font-weight: 600;
    }
    .ubah-card {
        background: #ffffff;
        border-radius: 16px;
        padding: 1.45rem 1.75rem;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
        border: 1px solid #f1e4dc;
        margin-bottom: 1.15rem;
    }
    .ubah-header-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
    }
    .ubah-title {
        font-size: 1.6rem;
        font-weight: 700;
        color: #2b1d14;
        margin: 0;
    }
    .ubah-subtitle {
        font-size: 0.84rem;
        color: #7c6b60;
        margin: 0.3rem 0 0;
    }
    .ubah-badge {
        display: inline-block;
        padding: 0.3rem 0.9rem;
        border-radius: 9999px;
        font-size: 0.78rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .ubah-badge-diajukan { background: #e0e7ff; color: #3730a3; }
    .ubah-badge-dikembalikan { background: #fde6d8; color: #9a3412; }
    .ubah-catatan-banner {
        background: #fff8f3;
        border: 1px solid #f1d8c8;
        border-radius: 14px;
        padding: 0.9rem 1.25rem;
        margin-bottom: 1.15rem;
        display: flex;
        align-items: flex-start;
        gap: 0.65rem;
        font-size: 0.86rem;
        color: #4a2e1f;
    }
    .ubah-catatan-icon {
        color: #b45309;
        flex-shrink: 0;
        margin-top: 0.08rem;
    }
    .ubah-catatan-label {
        font-weight: 700;
        color: #9a3412;
    }
    .ubah-alert {
        padding: 0.9rem 1.15rem;
        border-radius: 12px;
        font-size: 0.875rem;
        margin-bottom: 1.15rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
    }
    .ubah-alert-sukses {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
    }
    .ubah-alert-galat {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }
    .ubah-alert-link {
        color: #065f46;
        font-weight: 600;
        text-decoration: underline;
    }
    .ubah-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 310px;
        gap: 1.25rem;
        align-items: start;
    }
    .ubah-section-title {
        font-size: 1.12rem;
        font-weight: 700;
        color: #2b1d14;
        margin: 0 0 1.2rem;
    }
    .ubah-row-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    .ubah-group {
        margin-bottom: 1.05rem;
    }
    .ubah-group:last-child {
        margin-bottom: 0;
    }
    .ubah-label {
        display: block;
        font-size: 0.83rem;
        font-weight: 600;
        color: #3f281b;
        margin-bottom: 0.4rem;
    }
    .ubah-required {
        color: #c2410c;
    }
    .ubah-input, .ubah-select, .ubah-textarea {
        width: 100%;
        box-sizing: border-box;
        padding: 0.68rem 0.9rem;
        border: 1px solid #e5d5cb;
        border-radius: 10px;
        font-size: 0.88rem;
        color: #1f1712;
        background: #ffffff;
        outline: none;
        font-family: inherit;
        transition: border-color 0.15s;
    }
    .ubah-input:focus, .ubah-select:focus, .ubah-textarea:focus {
        border-color: #9a4c24;
    }
    .ubah-nominal-wrap {
        display: flex;
        align-items: center;
        border: 1px solid #e5d5cb;
        border-radius: 10px;
        background: #faf6f3;
        overflow: hidden;
    }
    .ubah-nominal-wrap:focus-within {
        border-color: #9a4c24;
        background: #ffffff;
    }
    .ubah-nominal-prefix {
        padding: 0.68rem 0.75rem 0.68rem 0.95rem;
        font-size: 0.88rem;
        font-weight: 600;
        color: #5c493d;
        user-select: none;
    }
    .ubah-nominal-input {
        width: 100%;
        border: none;
        background: transparent;
        padding: 0.68rem 0.9rem 0.68rem 0.25rem;
        font-size: 0.88rem;
        color: #1f1712;
        outline: none;
        font-family: inherit;
    }
    .ubah-help {
        font-size: 0.76rem;
        color: #7c6b60;
        margin: 0.35rem 0 0;
    }
    .ubah-error {
        font-size: 0.78rem;
        color: #b91c1c;
        margin: 0.3rem 0 0;
    }
    .ubah-info-item {
        margin-bottom: 0.95rem;
    }
    .ubah-info-item:last-child {
        margin-bottom: 0;
    }
    .ubah-info-label {
        font-size: 0.78rem;
        color: #7c6b60;
        margin-bottom: 0.2rem;
    }
    .ubah-info-val {
        font-size: 0.92rem;
        font-weight: 700;
        color: #1f1712;
    }
    .ubah-side-col {
        display: flex;
        flex-direction: column;
        gap: 1.15rem;
    }
    .ubah-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 0.75rem;
    }
    .ubah-btn {
        padding: 0.68rem 1.25rem;
        border-radius: 10px;
        font-size: 0.86rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid transparent;
        transition: background 0.15s, border-color 0.15s;
    }
    .ubah-btn-secondary {
        background: #ffffff;
        border-color: #e5d5cb;
        color: #2b1d14;
    }
    .ubah-btn-secondary:hover {
        background: #fdf6f2;
    }
    .ubah-btn-primary {
        background: #7c3512;
        color: #ffffff;
    }
    .ubah-btn-primary:hover {
        background: #63290d;
    }
    @media (max-width: 860px) {
        .ubah-grid {
            grid-template-columns: 1fr;
        }
        .ubah-actions {
            justify-content: flex-end;
        }
    }
    @media (max-width: 640px) {
        .ubah-container {
            padding: 0.9rem;
        }
        .ubah-card {
            padding: 1.05rem;
            border-radius: 12px;
        }
        .ubah-title {
            font-size: 1.32rem;
        }
        .ubah-row-2 {
            grid-template-columns: 1fr;
            gap: 0;
        }
        .ubah-actions {
            flex-direction: column-reverse;
            width: 100%;
        }
        .ubah-actions .ubah-btn {
            width: 100%;
            box-sizing: border-box;
        }
    }
</style>
@endpush

@section('content')
<div class="ubah-container">
    {{-- Breadcrumb --}}
    <nav class="ubah-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ url('/dasbor') }}">Dasbor</a>
        <span>›</span>
        <a href="{{ route('permintaan-dana.saya') }}">Permintaan Dana</a>
        <span>›</span>
        <span class="ubah-breadcrumb-current">Ubah</span>
    </nav>

    @if (session('sukses'))
        <div class="ubah-alert ubah-alert-sukses" role="status">
            <span>{{ session('sukses') }}</span>
            <a href="{{ route('permintaan-dana.saya') }}" class="ubah-alert-link">Kembali ke Daftar Permintaan Dana</a>
        </div>
    @endif

    @if (session('galat'))
        <div class="ubah-alert ubah-alert-galat" role="alert">
            <span>{{ session('galat') }}</span>
        </div>
    @endif

    {{-- Header Kartu --}}
    <div class="ubah-card">
        <div class="ubah-header-row">
            <div>
                <h1 class="ubah-title serif">Ubah Permintaan Dana</h1>
                <p class="ubah-subtitle">{{ $permintaan->nomor_nota ?? '-' }}</p>
            </div>
            <span class="ubah-badge {{ $badgeClass }}">
                {{ ucfirst($permintaan->status) }}
            </span>
        </div>
    </div>

    {{-- Banner Catatan Bendahara (jika status Dikembalikan) --}}
    @if ($statusLower === 'dikembalikan' && !empty($permintaan->catatan_pengembalian))
        <div class="ubah-catatan-banner" role="note">
            <svg class="ubah-catatan-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
            <div>
                <span class="ubah-catatan-label">Catatan Bendahara:</span>
                <span>{{ $permintaan->catatan_pengembalian }}</span>
            </div>
        </div>
    @endif

    {{-- Form 2 Kolom sesuai Layar 3 --}}
    <form method="POST" action="{{ route('permintaan-dana.update', ['idPermintaan' => $permintaan->id_permintaan_dana]) }}">
        @csrf
        @method('PUT')

        <div class="ubah-grid">
            {{-- Kolom Kiri: Informasi Permintaan Dana --}}
            <div class="ubah-card" style="margin-bottom: 0;">
                <h2 class="ubah-section-title serif">Informasi Permintaan Dana</h2>

                <div class="ubah-row-2">
                    <div class="ubah-group">
                        <label for="nomor_nota" class="ubah-label">
                            Nomor Nota <span class="ubah-required">*</span>
                        </label>
                        <input
                            type="text"
                            id="nomor_nota"
                            name="nomor_nota"
                            maxlength="100"
                            class="ubah-input"
                            value="{{ old('nomor_nota', $permintaan->nomor_nota) }}"
                            required
                        >
                        @error('nomor_nota')
                            <p class="ubah-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="ubah-group">
                        <label for="tanggal" class="ubah-label">
                            Tanggal <span class="ubah-required">*</span>
                        </label>
                        <input
                            type="date"
                            id="tanggal"
                            name="tanggal"
                            class="ubah-input"
                            value="{{ old('tanggal', $permintaan->tanggal) }}"
                            required
                        >
                        @error('tanggal')
                            <p class="ubah-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="ubah-row-2">
                    <div class="ubah-group">
                        <label for="id_kegiatan" class="ubah-label">
                            Kegiatan <span class="ubah-required">*</span>
                        </label>
                        <select id="id_kegiatan" name="id_kegiatan" class="ubah-select" required>
                            <option value="">-- Pilih Kegiatan --</option>
                            @foreach ($daftarKegiatan as $keg)
                                <option value="{{ $keg->id_kegiatan }}" {{ (string) old('id_kegiatan', $permintaan->id_kegiatan) === (string) $keg->id_kegiatan ? 'selected' : '' }}>
                                    {{ $keg->nama_kegiatan }}
                                </option>
                            @endforeach
                        </select>
                        <p class="ubah-help">Hanya kegiatan Bidang {{ $namaBidang ?? '-' }} yang sudah disetujui.</p>
                        @error('id_kegiatan')
                            <p class="ubah-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="ubah-group">
                        <label for="id_kategori_keuangan" class="ubah-label">
                            Mata Anggaran <span class="ubah-required">*</span>
                        </label>
                        <select id="id_kategori_keuangan" name="id_kategori_keuangan" class="ubah-select" required>
                            <option value="">-- Pilih Mata Anggaran --</option>
                            @foreach ($daftarKategori as $kat)
                                <option value="{{ $kat->id_kategori_keuangan }}" {{ (string) old('id_kategori_keuangan', $permintaan->id_kategori_keuangan) === (string) $kat->id_kategori_keuangan ? 'selected' : '' }}>
                                    {{ $kat->nama_kategori }}
                                </option>
                            @endforeach
                        </select>
                        @error('id_kategori_keuangan')
                            <p class="ubah-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="ubah-group">
                    <label for="nominal_tampil" class="ubah-label">
                        Nominal <span class="ubah-required">*</span>
                    </label>
                    <div class="ubah-nominal-wrap">
                        <span class="ubah-nominal-prefix">Rp</span>
                        <input
                            type="text"
                            id="nominal_tampil"
                            inputmode="decimal"
                            class="ubah-nominal-input"
                            value="{{ $nominalTampil }}"
                            oninput="sinkronNominal(this)"
                            required
                        >
                    </div>
                    <input type="hidden" id="nominal" name="nominal" value="{{ $nominalBersih }}">
                    @error('nominal')
                        <p class="ubah-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ubah-group">
                    <label for="peruntukan" class="ubah-label">
                        Keperluan <span class="ubah-required">*</span>
                    </label>
                    <textarea
                        id="peruntukan"
                        name="peruntukan"
                        rows="4"
                        maxlength="2000"
                        class="ubah-textarea"
                        required
                    >{{ old('peruntukan', $permintaan->peruntukan) }}</textarea>
                    @error('peruntukan')
                        <p class="ubah-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Kolom Kanan: Informasi Pengaju & Tombol Aksi --}}
            <div class="ubah-side-col">
                <div class="ubah-card" style="margin-bottom: 0;">
                    <h2 class="ubah-section-title serif">Informasi Pengaju</h2>

                    <div class="ubah-info-item">
                        <div class="ubah-info-label">Bidang</div>
                        <div class="ubah-info-val">{{ $namaBidang ?? '-' }}</div>
                    </div>

                    <div class="ubah-info-item">
                        <div class="ubah-info-label">Pengaju</div>
                        <div class="ubah-info-val">{{ $permintaan->nama_pengaju ?? '-' }}</div>
                    </div>
                </div>

                <div class="ubah-actions">
                    <a href="{{ route('permintaan-dana.saya') }}" class="ubah-btn ubah-btn-secondary">Batal</a>
                    <button type="submit" class="ubah-btn ubah-btn-primary">Simpan Perubahan</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function sinkronNominal(inputEl) {
    let raw = String(inputEl.value || '').replace(/[^0-9,]/g, '');
    const bagian = raw.split(',');
    let bulat = bagian[0].replace(/^0+(?=\d)/, '');
    let desimal = bagian.length > 1 ? bagian[1].slice(0, 2) : null;

    const terformat = bulat ? Number(bulat).toLocaleString('id-ID') : '';
    inputEl.value = desimal !== null ? `${terformat},${desimal}` : terformat;

    const nilaiServer = bulat
        ? (desimal !== null && desimal.length > 0 ? `${bulat}.${desimal}` : bulat)
        : '';
    document.getElementById('nominal').value = nilaiServer;
}
</script>
@endpush