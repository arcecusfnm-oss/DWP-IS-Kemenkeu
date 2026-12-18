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
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        padding: 1.5rem 1.75rem 2rem;
        max-width: 1200px;
        margin: 1rem 1.25rem 2rem;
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
        border-radius: 14px;
        padding: 1.5rem 1.75rem;
        border: 1px solid #e7dad1;
        box-sizing: border-box;
        min-width: 0;
    }
    .ubah-header-card {
        background: #fcf5ef;
        border-color: #eadad0;
        padding: 1.35rem 1.65rem;
        margin-bottom: 1.05rem;
    }
    .ubah-header-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
    }
    .ubah-header-text {
        min-width: 0;
    }
    .ubah-title {
        font-size: 1.65rem;
        font-weight: 700;
        line-height: 1.2;
        color: #24140d;
        margin: 0;
    }
    .ubah-subtitle {
        font-size: 0.82rem;
        color: #7c6b60;
        margin: 0.3rem 0 0;
        overflow-wrap: anywhere;
    }
    .ubah-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.28rem 0.9rem;
        border-radius: 9999px;
        font-size: 0.78rem;
        font-weight: 600;
        white-space: nowrap;
        border: 1px solid transparent;
    }
    .ubah-badge-diajukan {
        background: #eef2ff;
        color: #3730a3;
        border-color: #c7d2fe;
    }
    .ubah-badge-dikembalikan {
        background: #fdebd9;
        color: #9a3412;
        border-color: #f0be96;
    }
    .ubah-catatan-banner {
        background: #fdf7f2;
        border: 1px solid #ecdccd;
        border-radius: 12px;
        padding: 0.8rem 1.15rem;
        margin-bottom: 1.15rem;
        display: flex;
        align-items: flex-start;
        gap: 0.65rem;
        font-size: 0.84rem;
        line-height: 1.5;
        color: #8c4a27;
        overflow-wrap: anywhere;
    }
    .ubah-catatan-icon {
        color: #c25e1e;
        flex-shrink: 0;
        margin-top: 0.1rem;
    }
    .ubah-catatan-label {
        font-weight: 700;
        color: #7c3512;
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
        grid-template-columns: minmax(0, 1fr) 295px;
        gap: 1.25rem;
        align-items: start;
    }
    .ubah-section-title {
        font-size: 1.12rem;
        font-weight: 700;
        color: #24140d;
        margin: 0 0 1.2rem;
        padding-bottom: 0.8rem;
        border-bottom: 1px solid #efe4dc;
    }
    .ubah-row-2 {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 1.1rem;
        margin-bottom: 1.05rem;
    }
    .ubah-row-2 .ubah-group {
        margin-bottom: 0;
        min-width: 0;
    }
    .ubah-group {
        margin-bottom: 1.05rem;
        min-width: 0;
    }
    .ubah-group:last-child {
        margin-bottom: 0;
    }
    .ubah-label {
        display: block;
        font-size: 0.8rem;
        font-weight: 600;
        color: #4a372c;
        margin-bottom: 0.42rem;
    }
    .ubah-required {
        color: #c2410c;
    }
    .ubah-input,
    .ubah-select,
    .ubah-textarea {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        box-sizing: border-box;
        padding: 0.65rem 0.9rem;
        border: 1px solid #dcd0c7;
        border-radius: 10px;
        font-size: 0.88rem;
        color: #1f1712;
        background: #ffffff;
        outline: none;
        font-family: inherit;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .ubah-input,
    .ubah-select {
        min-height: 44px;
    }
    .ubah-select {
        appearance: none;
        -webkit-appearance: none;
        padding-right: 2.35rem;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%235c493d' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 0.85rem center;
        background-size: 16px 16px;
    }
    .ubah-textarea {
        resize: vertical;
        line-height: 1.5;
    }
    .ubah-input:focus,
    .ubah-select:focus,
    .ubah-textarea:focus {
        border-color: #9a4c24;
        box-shadow: 0 0 0 3px rgba(154, 76, 36, 0.08);
    }
    .ubah-nominal-wrap {
        display: flex;
        align-items: center;
        min-height: 44px;
        border: 1px solid #dcd0c7;
        border-radius: 10px;
        background: #ffffff;
        overflow: hidden;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .ubah-nominal-wrap:focus-within {
        border-color: #9a4c24;
        box-shadow: 0 0 0 3px rgba(154, 76, 36, 0.08);
    }
    .ubah-nominal-prefix {
        padding: 0 0.5rem 0 0.9rem;
        font-size: 0.88rem;
        font-weight: 500;
        color: #5c493d;
        user-select: none;
        flex-shrink: 0;
    }
    .ubah-nominal-input {
        width: 100%;
        min-width: 0;
        border: none;
        background: transparent;
        padding: 0.65rem 0.9rem 0.65rem 0.25rem;
        font-size: 0.9rem;
        font-weight: 500;
        color: #1f1712;
        outline: none;
        font-family: inherit;
    }
    .ubah-help {
        font-size: 0.74rem;
        line-height: 1.4;
        color: #7c6b60;
        margin: 0.4rem 0 0;
    }
    .ubah-error {
        font-size: 0.78rem;
        color: #b91c1c;
        margin: 0.35rem 0 0;
    }
    .ubah-info-item {
        margin-bottom: 1.05rem;
    }
    .ubah-info-item:last-child {
        margin-bottom: 0;
    }
    .ubah-info-label {
        font-size: 0.76rem;
        color: #857267;
        margin-bottom: 0.22rem;
    }
    .ubah-info-val {
        font-size: 0.9rem;
        font-weight: 700;
        color: #1f1712;
        overflow-wrap: anywhere;
    }
    .ubah-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 0.75rem;
        margin-top: 1.35rem;
    }
    .ubah-btn {
        min-height: 44px;
        padding: 0.65rem 1.5rem;
        border-radius: 10px;
        font-size: 0.86rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid transparent;
        box-sizing: border-box;
        font-family: inherit;
        transition: background 0.15s, border-color 0.15s;
    }
    .ubah-btn-secondary {
        background: #ffffff;
        border-color: #dfd2c8;
        color: #2b1d14;
    }
    .ubah-btn-secondary:hover {
        background: #fdf6f2;
    }
    .ubah-btn-primary {
        background: #7c320b;
        color: #ffffff;
        padding-inline: 1.65rem;
    }
    .ubah-btn-primary:hover {
        background: #632607;
    }
    @media (max-width: 900px) {
        .ubah-grid {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 640px) {
        .ubah-container {
            margin: 0.5rem;
            padding: 1rem 1rem 1.5rem;
            border-radius: 14px;
        }
        .ubah-card,
        .ubah-header-card {
            padding: 1.1rem;
            border-radius: 12px;
        }
        .ubah-header-row {
            align-items: flex-start;
        }
        .ubah-title {
            font-size: 1.35rem;
        }
        .ubah-row-2 {
            grid-template-columns: 1fr;
            gap: 1.05rem;
            margin-bottom: 1.05rem;
        }
        .ubah-actions {
            flex-direction: column-reverse;
            width: 100%;
            margin-top: 1.15rem;
        }
        .ubah-actions .ubah-btn {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
<div class="ubah-container">
    {{-- Breadcrumb --}}
    <nav class="ubah-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ url('/dasbor') }}">Dasbor</a>
        <span aria-hidden="true">›</span>
        <a href="{{ route('permintaan-dana.saya') }}">Permintaan Dana</a>
        <span aria-hidden="true">›</span>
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
    <div class="ubah-card ubah-header-card">
        <div class="ubah-header-row">
            <div class="ubah-header-text">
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
            <div class="ubah-card">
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

            {{-- Kolom Kanan: Informasi Pengaju --}}
            <div class="ubah-card">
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
        </div>

        {{-- Tombol Aksi di Bawah Form --}}
        <div class="ubah-actions">
            <a href="{{ route('permintaan-dana.saya') }}" class="ubah-btn ubah-btn-secondary">Batal</a>
            <button type="submit" class="ubah-btn ubah-btn-primary">Simpan Perubahan</button>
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