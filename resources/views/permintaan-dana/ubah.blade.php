```blade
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

    $daftarLampiran = \Illuminate\Support\Facades\DB::table('lampiran_permintaan_dana')
        ->where('id_permintaan_dana', $permintaan->id_permintaan_dana)
        ->orderBy('created_at')
        ->get();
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

    /* LAMPIRAN */
    .ubah-lampiran {
        margin-top: 1.2rem;
        padding-top: 1.2rem;
    }

    .ubah-lampiran > .ubah-label {
        margin-bottom: 0.42rem;
    }

    .ubah-upload-area {
        display: block;
        width: 100%;
        padding: 1.2rem;
        border: 1px dashed #e5bca6;
        border-radius: 10px;
        background: #fffaf7;
        text-align: center;
        cursor: pointer;
        box-sizing: border-box;
        transition: .2s;
    }

    .ubah-upload-area:hover,
    .ubah-upload-area.dragging {
        background: #fff1e9;
        border-color: #a34f26;
    }

    .ubah-upload-area svg {
        width: 25px;
        height: 25px;
        color: #a34f26;
        margin-bottom: 6px;
    }

    .ubah-upload-title {
        font-size: .82rem;
        font-weight: 600;
        color: #633b28;
    }

    .ubah-upload-desc {
        font-size: .73rem;
        color: #927f73;
        margin-top: 5px;
    }

    .ubah-file-input {
        display: none;
    }

    .ubah-file-preview {
        display: none;
        align-items: center;
        gap: 10px;
        padding: 10px;
        margin-top: 10px;
        border: 1px solid #ead4c9;
        border-radius: 9px;
        background: #fff;
    }

    .ubah-file-preview.show {
        display: flex;
    }

    .ubah-file-icon {
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fbe8dc;
        color: #9a4c24;
        border-radius: 7px;
        font-size: .7rem;
        font-weight: 700;
    }

    .ubah-file-details {
        flex: 1;
        min-width: 0;
    }

    .ubah-file-name {
        color: #493326;
        font-size: .78rem;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .ubah-file-size {
        color: #927f73;
        font-size: .7rem;
        margin-top: 3px;
    }

    .ubah-file-remove {
        border: none;
        background: transparent;
        color: #9b5140;
        font-size: 1.3rem;
        cursor: pointer;
    }

    .ubah-upload-actions {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        margin-top: 10px;
    }

    .ubah-upload-btn {
        border: none;
        border-radius: 7px;
        padding: 8px 14px;
        background: #963f16;
        color: #fff;
        font-size: .76rem;
        font-weight: 600;
        cursor: pointer;
    }

    .ubah-upload-btn:disabled {
        opacity: .55;
        cursor: not-allowed;
    }

    .ubah-lampiran-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-top: 12px;
    }

    .ubah-lampiran-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px;
        border: 1px solid #eadfd7;
        border-radius: 9px;
        background: #fff;
    }

    .ubah-lampiran-link {
        flex: 1;
        min-width: 0;
        color: #633b28;
        font-size: .78rem;
        font-weight: 600;
        text-decoration: none;
        overflow-wrap: anywhere;
    }

    .ubah-lampiran-link:hover {
        color: #963f16;
        text-decoration: underline;
    }

    .ubah-lampiran-meta {
        color: #927f73;
        font-size: .68rem;
        margin-top: 3px;
    }

    .ubah-lampiran-empty {
        color: #927f73;
        font-size: .75rem;
        padding: 10px;
        background: #fffaf7;
        border-radius: 7px;
    }

    .ubah-upload-error {
        display: none;
        color: #b91c1c;
        font-size: .76rem;
        margin-top: 7px;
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
            <a href="{{ route('permintaan-dana.saya') }}" class="ubah-alert-link">
                Kembali ke Daftar Permintaan Dana
            </a>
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

    {{-- Banner Catatan Bendahara --}}
    @if ($statusLower === 'dikembalikan' && !empty($permintaan->catatan_pengembalian))
        <div class="ubah-catatan-banner" role="note">
            <svg class="ubah-catatan-icon" width="18" height="18" viewBox="0 0 24 24"
                fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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

    <form method="POST" id="formUbah"
        action="{{ route('permintaan-dana.update', ['idPermintaan' => $permintaan->id_permintaan_dana]) }}">
        @csrf
        @method('PUT')

        <div class="ubah-grid">

            {{-- KOLOM KIRI: INFORMASI PERMINTAAN + LAMPIRAN --}}
            <div class="ubah-card">
                <h2 class="ubah-section-title serif">Informasi Permintaan Dana</h2>

                <div class="ubah-row-2">
                    <div class="ubah-group">
                        <label for="nomor_nota" class="ubah-label">
                            Nomor Nota <span class="ubah-required">*</span>
                        </label>

                        <input type="text" id="nomor_nota" name="nomor_nota"
                            maxlength="100" class="ubah-input"
                            value="{{ old('nomor_nota', $permintaan->nomor_nota) }}"
                            required>

                        @error('nomor_nota')
                            <p class="ubah-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="ubah-group">
                        <label for="tanggal" class="ubah-label">
                            Tanggal <span class="ubah-required">*</span>
                        </label>

                        <input type="date" id="tanggal" name="tanggal"
                            class="ubah-input"
                            value="{{ old('tanggal', $permintaan->tanggal) }}"
                            required>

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

                        <select id="id_kegiatan" name="id_kegiatan"
                            class="ubah-select" required>
                            <option value="">-- Pilih Kegiatan --</option>

                            @foreach ($daftarKegiatan as $keg)
                                <option value="{{ $keg->id_kegiatan }}"
                                    {{ (string) old('id_kegiatan', $permintaan->id_kegiatan) === (string) $keg->id_kegiatan ? 'selected' : '' }}>
                                    {{ $keg->nama_kegiatan }}
                                </option>
                            @endforeach
                        </select>

                        <p class="ubah-help">
                            Hanya kegiatan Bidang {{ $namaBidang ?? '-' }} yang sudah disetujui.
                        </p>

                        @error('id_kegiatan')
                            <p class="ubah-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="ubah-group">
                        <label for="id_kategori_keuangan" class="ubah-label">
                            Mata Anggaran <span class="ubah-required">*</span>
                        </label>

                        <select id="id_kategori_keuangan" name="id_kategori_keuangan"
                            class="ubah-select" required>
                            <option value="">-- Pilih Mata Anggaran --</option>

                            @foreach ($daftarKategori as $kat)
                                <option value="{{ $kat->id_kategori_keuangan }}"
                                    {{ (string) old('id_kategori_keuangan', $permintaan->id_kategori_keuangan) === (string) $kat->id_kategori_keuangan ? 'selected' : '' }}>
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

                        <input type="text" id="nominal_tampil"
                            inputmode="decimal"
                            class="ubah-nominal-input"
                            value="{{ $nominalTampil }}"
                            oninput="sinkronNominal(this)"
                            required>
                    </div>

                    <input type="hidden" id="nominal" name="nominal"
                        value="{{ $nominalBersih }}">

                    @error('nominal')
                        <p class="ubah-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ubah-group">
                    <label for="peruntukan" class="ubah-label">
                        Keperluan <span class="ubah-required">*</span>
                    </label>

                    <textarea id="peruntukan" name="peruntukan"
                        rows="4" maxlength="2000"
                        class="ubah-textarea" required>{{ old('peruntukan', $permintaan->peruntukan) }}</textarea>

                    @error('peruntukan')
                        <p class="ubah-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- LAMPIRAN BERADA DI DALAM CARD KIRI --}}
                <div class="ubah-lampiran">
                   <label class="ubah-label">Lampiran</label>

                    <label class="ubah-upload-area" id="ubahUploadArea" for="ubahLampiran">
                        <svg viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 16V4m0 0L7 9m5-5 5 5"/>
                            <path d="M20 16.5v2A1.5 1.5 0 0 1 18.5 20h-13A1.5 1.5 0 0 1 4 18.5v-2"/>
                        </svg>

                        <div class="ubah-upload-title">Seret berkas ke sini atau klik untuk memilih</div>

                        <div class="ubah-upload-desc">Format PDF, JPG, atau PNG. PDF maksimal 5 MB, foto maksimal 2 MB.</div>
                    </label>

                    <input type="file" id="ubahLampiran" class="ubah-file-input" multiple accept=".pdf,.jpg,.jpeg,.png">

                    <div id="ubahAntrean"></div>
                    <div class="ubah-upload-error" id="ubahUploadError" style="white-space:pre-line;"></div>

                    {{-- DAFTAR LAMPIRAN YANG SUDAH DIUNGGAH --}}
                    <div class="ubah-lampiran-list" id="ubahLampiranList">
                        @forelse ($daftarLampiran as $item)
                            <div class="ubah-lampiran-item">
                                <div class="ubah-file-icon">
                                    {{ $item->mime_type === 'application/pdf' ? 'PDF' : 'IMG' }}
                                </div>

                                <div class="ubah-file-details">
                                    <a class="ubah-lampiran-link"
                                        href="{{ route('permintaan-dana.lampiran.show', [
                                            'idPermintaan' => $permintaan->id_permintaan_dana,
                                            'idLampiran' => $item->id_lampiran_permintaan_dana
                                        ]) }}"
                                        target="_blank">
                                        {{ $item->nama_asli }}
                                    </a>

                                    <div class="ubah-lampiran-meta">
                                        {{ number_format($item->ukuran_byte / 1024, 1, ',', '.') }} KB
                                    </div>
                                </div>
                                <button type="button" class="ubah-btn ubah-btn-secondary ubah-hapus"
                                    data-id="{{ $item->id_lampiran_permintaan_dana }}">Hapus</button>
                            </div>
                        @empty
                            <div class="ubah-lampiran-empty" id="ubahLampiranEmpty">
                                Belum ada lampiran.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN: INFORMASI PENGAJU --}}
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

        {{-- TOMBOL AKSI --}}
        <div class="ubah-actions">
            <a href="{{ route('permintaan-dana.saya') }}"
                class="ubah-btn ubah-btn-secondary">
                Batal
            </a>

            <button type="submit" class="ubah-btn ubah-btn-primary">
                Simpan Perubahan
            </button>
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

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formUbah');
    const input = document.getElementById('ubahLampiran');
    const area = document.getElementById('ubahUploadArea');
    const box = document.getElementById('ubahAntrean');
    const error = document.getElementById('ubahUploadError');
    const save = form.querySelector('button[type="submit"]');
    const url = "{{ route('permintaan-dana.lampiran.store', $permintaan->id_permintaan_dana) }}";
    const headers = { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' };
    const deleted = new Set();
    let queue = [];
    let busy = false;

    function showError(text) {
        error.textContent = text;
        error.style.display = text ? 'block' : 'none';
    }

    function render() {
        box.replaceChildren(...queue.map(function (file) {
            const row = document.createElement('div');
            row.className = 'ubah-file-preview show';
            const name = document.createElement('div');
            name.className = 'ubah-file-details ubah-file-name';
            name.textContent = file.name;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'ubah-file-remove';
            remove.textContent = '×';
            remove.onclick = function () {
                if (busy) return;
                queue = queue.filter((f) => f !== file);
                render();
            };
            row.append(name, remove);
            return row;
        }));
    }

    function addFiles(files) {
        if (busy) return;
        const errors = [];
        Array.from(files).forEach(function (file) {
            const ext = file.name.split('.').pop().toLowerCase();
            const max = ext === 'pdf' ? 5 : 2;
            if (!['pdf', 'jpg', 'jpeg', 'png'].includes(ext)) errors.push(file.name + ': format tidak didukung.');
            else if (file.size > max * 1048576) errors.push(file.name + ': melebihi ' + max + ' MB.');
            else queue.push(file);
        });
        input.value = '';
        showError(errors.join('\n'));
        render();
    }

    input.addEventListener('change', () => addFiles(input.files));
    area.addEventListener('dragover', function (e) {
        e.preventDefault();
        area.classList.add('dragging');
    });
    area.addEventListener('dragleave', () => area.classList.remove('dragging'));
    area.addEventListener('drop', function (e) {
        e.preventDefault();
        area.classList.remove('dragging');
        addFiles(e.dataTransfer.files);
    });

    document.querySelectorAll('.ubah-hapus').forEach(function (button) {
        button.addEventListener('click', function () {
            if (busy) return;
            const id = button.dataset.id;
            const marked = !deleted.has(id);
            marked ? deleted.add(id) : deleted.delete(id);
            button.textContent = marked ? 'Batal hapus' : 'Hapus';
            button.closest('.ubah-lampiran-item').style.opacity = marked ? '.55' : '1';
        });
    });

    async function send(target, options, label, errors) {
        try {
            const res = await fetch(target, options);
            const result = await res.json().catch(() => ({}));
            if (res.ok) return true;
            errors.push(label + ': ' + (result.pesan || result.message || 'gagal.'));
        } catch (err) {
            errors.push(label + ': koneksi bermasalah.');
        }
        return false;
    }

    form.addEventListener('submit', async function (e) {
        if (!queue.length && !deleted.size) return;
        e.preventDefault();
        if (busy) return;
        busy = true;
        save.disabled = true;
        save.textContent = 'Menyimpan...';
        showError('');
        const errors = [];

        for (const id of [...deleted]) {
            if (await send(url + '/' + id, { method: 'DELETE', headers }, 'Hapus lampiran', errors)) {
                deleted.delete(id);
                document.querySelector('.ubah-hapus[data-id="' + id + '"]')
                    .closest('.ubah-lampiran-item').remove();
            }
        }

        for (const file of [...queue]) {
            const body = new FormData();
            body.append('lampiran', file);
            if (await send(url, { method: 'POST', headers, body }, file.name, errors)) {
                queue = queue.filter((f) => f !== file);
            }
        }

        if (!errors.length) return form.submit();

        busy = false;
        save.disabled = false;
        save.textContent = 'Simpan Perubahan';
        render();
        showError(errors.join('\n') + '\nYang berhasil sudah tersimpan.');
    });
});
</script>
@endpush