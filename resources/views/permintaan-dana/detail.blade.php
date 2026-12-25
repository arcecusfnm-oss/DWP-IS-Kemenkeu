@extends('layouts.bidang')

@section('title', 'Detail Permintaan Dana')

@php
    $bulanPanjang = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $bulanPendek = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $formatTanggalPanjang = function ($tgl) use ($bulanPanjang) {
        if (empty($tgl)) return '-';
        try {
            $dt = \Carbon\Carbon::parse($tgl);
            return $dt->day . ' ' . ($bulanPanjang[$dt->month] ?? $dt->format('F')) . ' ' . $dt->year;
        } catch (\Throwable $e) {
            return (string) $tgl;
        }
    };

    $formatWaktuRiwayat = function ($waktu) use ($bulanPendek) {
        if (empty($waktu)) return '-';
        try {
            $adaJam = strlen((string) $waktu) > 10;
            $dt = \Carbon\Carbon::parse($waktu);
            if ($adaJam) {
                $dt = $dt->timezone('Asia/Jakarta'); // DB menyimpan UTC
            }
            $jam = $adaJam ? ' ' . $dt->format('H.i') : '';
            return $dt->day . ' ' . ($bulanPendek[$dt->month] ?? $dt->format('M')) . ' ' . $dt->year . $jam;
        } catch (\Throwable $e) {
            return (string) $waktu;
        }
    };

    $labelStatus = function ($st) {
        $s = strtolower((string) $st);
        return match ($s) {
            'disetujui' => 'Diverifikasi',
            'dicairkan' => 'Paid',
            default     => ucfirst($s),
        };
    };

    $statusLower = strtolower((string) $permintaan->status);
    $sudahDicairkan = in_array($statusLower, ['dicairkan', 'selesai', 'paid'], true)
        || $permintaan->tanggal_pencairan !== null
        || $permintaan->jumlah_dicairkan !== null;
    $nominalCair = $permintaan->jumlah_dicairkan ?? $permintaan->nominal;
    $dapatDiubah = ($bisaUbah ?? false) && in_array($statusLower, ['diajukan', 'dikembalikan'], true);
    $dapatDibatalkan = ($bisaUbah ?? false) && $statusLower === 'diajukan';
@endphp

@push('styles')
<style>
    .dt-hidden {
        display: none !important;
    }
    .dt-container {
        max-width: 1280px;
        width: calc(100% - 20px);
        margin: 12px auto 16px;
        padding: 18px;
        background: #ffffff;
        border: 1px solid #f1e3dc;
        border-radius: 24px;
        box-shadow: 0 6px 24px rgba(90, 45, 28, .08);
        box-sizing: border-box;
    }
    .dt-header-card {
        background: #fdeee6;
        border: 0;
        border-radius: 16px;
        box-shadow: none;
    }
    .dt-alert {
        padding: 0.85rem 1rem;
        border-radius: 12px;
        font-size: 0.875rem;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }
    .dt-alert-sukses {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
    }
    .dt-alert-galat {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }
    .dt-breadcrumb {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.45rem;
        font-size: 0.82rem;
        color: #7c6b60;
        margin-bottom: 1rem;
    }
    .dt-breadcrumb a {
        color: #7c6b60;
        text-decoration: none;
    }
    .dt-breadcrumb a:hover {
        color: #4a200a;
        text-decoration: underline;
    }
    .dt-breadcrumb-current {
        color: #2b1d14;
        font-weight: 600;
    }
    .dt-card {
        background: #ffffff;
        border-radius: 16px;
        padding: 1.5rem 1.75rem;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
        border: 1px solid #f1e4dc;
        margin-bottom: 1.25rem;
    }
    .dt-header-card {
        background: #fdf8f4;
    }
    .dt-header-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
    }
    .dt-title {
        font-size: 1.65rem;
        font-weight: 700;
        color: #2b1d14;
        margin: 0;
    }
    .dt-subtitle {
        font-size: 0.85rem;
        color: #7c6b60;
        margin: 0.3rem 0 0;
    }
    .dt-header-actions {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-wrap: wrap;
    }
    .dt-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.32rem 0.95rem;
        border-radius: 9999px;
        font-size: 0.78rem;
        font-weight: 600;
        line-height: 1.25;
        white-space: nowrap;
    }
    .dt-badge-diajukan { background: #e0e7ff; color: #3730a3; }
    .dt-badge-diverifikasi, .dt-badge-disetujui { background: #182649; color: #ffffff; }
    .dt-badge-dicairkan, .dt-badge-selesai, .dt-badge-paid { background: #bbf7d0; color: #166534; }
    .dt-badge-ditolak { background: #fecaca; color: #991b1b; }
    .dt-badge-dikembalikan { background: #fde6d8; color: #9a3412; }
    .dt-badge-dibatalkan { background: #e5e7eb; color: #374151; }

    .dt-btn {
        padding: 0.52rem 1.05rem;
        border-radius: 10px;
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid transparent;
        transition: background 0.15s, border-color 0.15s;
    }
    .dt-btn-secondary {
        background: #ffffff;
        border-color: #e5d5cb;
        color: #2b1d14;
    }
    .dt-btn-secondary:hover {
        background: #fdf6f2;
    }
    .dt-btn-primary {
        background: #7c3512;
        color: #ffffff;
    }
    .dt-btn-primary:hover {
        background: #63290d;
    }
    .dt-btn-danger-outline {
        background: #ffffff;
        border-color: #fecaca;
        color: #b91c1c;
    }
    .dt-btn-danger-outline:hover {
        background: #fef2f2;
    }
    .dt-btn-danger {
        background: #b91c1c;
        color: #ffffff;
    }
    .dt-btn-danger:hover {
        background: #991b1b;
    }
    .dt-btn-danger:disabled {
        opacity: 0.65;
        cursor: not-allowed;
    }
    .dt-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) 360px;
        gap: 1.25rem;
        align-items: start;
    }
    .dt-left-col {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }
    .dt-section-title {
        font-size: 1.15rem;
        font-weight: 700;
        color: #2b1d14;
        margin: 0;
        padding-bottom: 0.9rem;
        border-bottom: 1px solid #f1e4dc;
    }
    .dt-info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.15rem 1.5rem;
        padding: 1.15rem 0;
    }
    .dt-info-label {
        font-size: 0.78rem;
        color: #7c6b60;
        margin-bottom: 0.25rem;
    }
    .dt-info-val {
        font-size: 0.92rem;
        font-weight: 700;
        color: #1f1712;
        word-break: break-word;
    }
    .dt-nominal-val {
        font-size: 1rem;
        font-weight: 700;
        color: #8c3f19;
    }
    .dt-keperluan-box {
        padding-top: 1rem;
        border-top: 1px solid #f1e4dc;
    }
    .dt-keperluan-text {
        font-size: 0.9rem;
        font-weight: 600;
        color: #1f1712;
        line-height: 1.55;
        margin: 0;
    }
    .dt-catatan-box {
        margin-top: 1rem;
        padding: 0.85rem 1rem;
        border-radius: 12px;
        font-size: 0.84rem;
        line-height: 1.45;
    }
    .dt-catatan-kembali {
        background: #fff8f3;
        border: 1px solid #f1d8c8;
        color: #7c3b19;
    }
    .dt-catatan-tolak {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }
    .dt-cair-card {
        background: #f0fdf4;
        border: 1px solid #86efac;
        border-radius: 16px;
        padding: 1.35rem 1.75rem;
    }
    .dt-cair-head {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        font-size: 1.05rem;
        font-weight: 700;
        color: #14532d;
        margin: 0 0 1rem;
    }
    .dt-cair-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem;
    }
    .dt-cair-amount {
        font-size: 0.95rem;
        font-weight: 700;
        color: #166534;
    }
    .dt-timeline {
        list-style: none;
        padding: 1.15rem 0 0.25rem;
        margin: 0;
    }
    .dt-tl-item {
        position: relative;
        padding-left: 1.45rem;
        padding-bottom: 1.25rem;
    }
    .dt-tl-item:last-child {
        padding-bottom: 0;
    }
    .dt-tl-item::before {
        content: "";
        position: absolute;
        left: 5px;
        top: 14px;
        bottom: -2px;
        width: 2px;
        background: #e7d8ce;
    }
    .dt-tl-item:last-child::before {
        display: none;
    }
    .dt-tl-dot {
        position: absolute;
        left: 0;
        top: 4px;
        width: 12px;
        height: 12px;
        border-radius: 9999px;
        background: #c4b5ab;
        box-sizing: border-box;
    }
    .dt-tl-item.is-active .dt-tl-dot {
        background: #182649;
        box-shadow: 0 0 0 4px #e2e8f0;
    }
    .dt-tl-item.is-active.is-paid .dt-tl-dot {
        background: #166534;
        box-shadow: 0 0 0 4px #dcfce7;
    }
    .dt-tl-box {
        border-radius: 12px;
    }
    .dt-tl-item.is-active .dt-tl-box {
        background: #fff8f3;
        border: 1px solid #ead8cc;
        padding: 0.85rem 1rem;
    }
    .dt-tl-item.is-active.is-paid .dt-tl-box {
        background: #f0fdf4;
        border: 1px solid #86efac;
        padding: 0.85rem 1rem;
    }
    .dt-tl-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }
    .dt-tl-status {
        font-size: 0.9rem;
        font-weight: 700;
        color: #1f1712;
    }
    .dt-tl-item.is-active.is-paid .dt-tl-status {
        color: #14532d;
    }
    .dt-tl-pill {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.18rem 0.6rem;
        border-radius: 9999px;
        background: #182649;
        color: #ffffff;
        white-space: nowrap;
    }
    .dt-tl-item.is-active.is-paid .dt-tl-pill {
        background: #bbf7d0;
        color: #166534;
    }
    .dt-tl-time {
        font-size: 0.78rem;
        color: #7c6b60;
        margin-top: 0.2rem;
    }
    .dt-tl-actor {
        font-size: 0.82rem;
        color: #3f281b;
        margin-top: 0.15rem;
    }
    .dt-tl-note {
        margin-top: 0.45rem;
        padding: 0.45rem 0.65rem;
        background: #ffffff;
        border: 1px solid #f1e4dc;
        border-radius: 8px;
        font-size: 0.79rem;
        color: #4a2e1f;
    }
    .dt-tl-footer {
        margin-top: 1.15rem;
        padding-top: 0.85rem;
        border-top: 1px solid #f1e4dc;
        display: flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.78rem;
        color: #7c6b60;
    }

    /* Modal Konfirmasi Batalkan (T-136 / B-087) */
    .dt-modal {
        position: fixed;
        inset: 0;
        z-index: 999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        box-sizing: border-box;
    }
    .dt-modal.is-open {
        display: flex;
    }
    .dt-modal-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(31, 23, 18, 0.48);
    }
    .dt-modal-dialog {
        position: relative;
        z-index: 1;
        width: 100%;
        max-height: calc(100vh - 2rem);
        overflow-y: auto;
        max-width: 460px;
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #f1e4dc;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.16);
        padding: 1.5rem;
        box-sizing: border-box;
    }
    .dt-modal-head {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        margin-bottom: 0.85rem;
    }
    .dt-modal-icon {
        width: 40px;
        height: 40px;
        border-radius: 9999px;
        background: #fef2f2;
        color: #b91c1c;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .dt-modal-title {
        font-size: 1.15rem;
        font-weight: 700;
        color: #2b1d14;
        margin: 0 0 0.25rem;
    }
    .dt-modal-desc {
        font-size: 0.86rem;
        color: #5c4d44;
        line-height: 1.5;
        margin: 0;
    }
    .dt-modal-summary {
        background: #fdf8f4;
        border: 1px solid #f1e4dc;
        border-radius: 12px;
        padding: 0.85rem 1rem;
        margin: 1rem 0 1.25rem;
        font-size: 0.84rem;
    }
    .dt-modal-row {
        display: flex;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.35rem;
    }
    .dt-modal-row:last-child {
        margin-bottom: 0;
    }
    .dt-modal-label {
        color: #7c6b60;
        flex-shrink: 0;
    }
    .dt-modal-val {
        color: #1f1712;
        font-weight: 600;
        text-align: right;
        word-break: break-word;
    }
    .dt-modal-actions {
        display: flex;
        justify-content: flex-end;
        gap: 0.65rem;
        flex-wrap: wrap;
    }

    @media (max-width: 920px) {
        .dt-grid {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 640px) {
        .dt-container {
            width: calc(100% - 16px);
            margin: 8px auto;
            padding: 8px;
            border-radius: 18px;
        }
        .dt-card, .dt-cair-card {
            padding: 1.05rem;
            border-radius: 12px;
        }
        .dt-title {
            font-size: 1.32rem;
        }
        .dt-info-grid, .dt-cair-grid {
            grid-template-columns: 1fr;
            gap: 0.85rem;
        }
    }
</style>
@endpush

@section('content')
<div
    class="dt-container"
    id="halamanDetailPermintaan"
    data-permintaan-id="{{ (int) $permintaan->id_permintaan_dana }}"
    data-bisa-ubah="{{ ($bisaUbah ?? false) ? '1' : '0' }}">

    @if (session('sukses'))
        <div class="dt-alert dt-alert-sukses" role="status">
            <span>{{ session('sukses') }}</span>
        </div>
    @endif

    @if (session('galat'))
        <div class="dt-alert dt-alert-galat" role="alert">
            <span>{{ session('galat') }}</span>
        </div>
    @endif

    {{-- Breadcrumb --}}
    <nav class="dt-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ url('/dasbor') }}">Dasbor</a>
        <span>›</span>
        <a href="{{ route('permintaan-dana.saya') }}">Permintaan Dana</a>
        <span>›</span>
        <span class="dt-breadcrumb-current">Detail</span>
    </nav>

    {{-- Header Card --}}
    <div class="dt-card dt-header-card">
        <div class="dt-header-row">
            <div>
                <h1 class="dt-title serif">Detail Permintaan Dana</h1>
                <p class="dt-subtitle">{{ $permintaan->nomor_nota ?? '-' }}</p>
            </div>
            <div class="dt-header-actions">
                <span id="badgeStatusUtama" class="dt-badge dt-badge-{{ $statusLower }}">
                    {{ $labelStatus($statusLower) }}
                </span>

                <a
                    id="tombolUbahDetail"
                    href="{{ route('permintaan-dana.edit', ['idPermintaan' => $permintaan->id_permintaan_dana]) }}"
                    class="dt-btn dt-btn-primary {{ $dapatDiubah ? '' : 'dt-hidden' }}">
                    Ubah
                </a>

                <button
                    type="button"
                    id="tombolBatalkanDetail"
                    class="dt-btn dt-btn-danger-outline {{ $dapatDibatalkan ? '' : 'dt-hidden' }}"
                    onclick="bukaModalBatalkanDetail()">
                    Batalkan
                </button>

                <a href="{{ route('permintaan-dana.saya') }}" class="dt-btn dt-btn-secondary">
                    Kembali
                </a>
            </div>
        </div>
    </div>

    {{-- Layout 2 Kolom --}}
    <div class="dt-grid">
        {{-- Kolom Kiri --}}
        <div class="dt-left-col">
            <div class="dt-card" style="margin-bottom: 0;">
                <h2 class="dt-section-title serif">Informasi Permintaan Dana</h2>

                <div class="dt-info-grid">
                    <div>
                        <div class="dt-info-label">Nomor Nota</div>
                        <div class="dt-info-val">{{ $permintaan->nomor_nota ?? '-' }}</div>
                    </div>

                    <div>
                        <div class="dt-info-label">Tanggal</div>
                        <div class="dt-info-val">{{ $formatTanggalPanjang($permintaan->tanggal) }}</div>
                    </div>

                    <div>
                        <div class="dt-info-label">Kegiatan</div>
                        <div class="dt-info-val">{{ $permintaan->nama_kegiatan ?? '-' }}</div>
                    </div>

                    <div>
                        <div class="dt-info-label">Mata Anggaran</div>
                        <div class="dt-info-val">{{ $permintaan->nama_kategori ?? '-' }}</div>
                    </div>

                    <div>
                        <div class="dt-info-label">Nominal</div>
                        <div class="dt-nominal-val">Rp {{ number_format((float) $permintaan->nominal, 0, ',', '.') }}</div>
                    </div>

                    <div>
                        <div class="dt-info-label">Bidang</div>
                        <div class="dt-info-val">{{ $permintaan->nama_bidang ?? '-' }}</div>
                    </div>

                    <div>
                        <div class="dt-info-label">Pengaju</div>
                        <div class="dt-info-val">{{ $permintaan->nama_pengaju ?? '-' }}</div>
                    </div>
                </div>

                <div class="dt-keperluan-box">
                    <div class="dt-info-label">Keperluan</div>
                    <p class="dt-keperluan-text">{{ $permintaan->peruntukan ?? '-' }}</p>
                </div>

                @if ($statusLower === 'dikembalikan' && !empty($permintaan->catatan_pengembalian))
                    <div class="dt-catatan-box dt-catatan-kembali">
                        <strong>Catatan Bendahara:</strong> {{ $permintaan->catatan_pengembalian }}
                    </div>
                @endif

                @if ($statusLower === 'ditolak' && !empty($permintaan->alasan_penolakan))
                    <div class="dt-catatan-box dt-catatan-tolak">
                        <strong>Alasan Penolakan:</strong> {{ $permintaan->alasan_penolakan }}
                    </div>
                @endif
            </div>

            {{-- Kartu Hijau Dana Dicairkan --}}
            <div id="kartuDanaDicairkan" class="dt-cair-card {{ $sudahDicairkan ? '' : 'dt-hidden' }}">
                <h3 class="dt-cair-head serif">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="#14532d" aria-hidden="true">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1.2 14.5l-4.2-4.2 1.4-1.4 2.8 2.8 5.8-5.8 1.4 1.4-7.2 7.2z"/>
                    </svg>
                    <span>Dana Dicairkan</span>
                </h3>

                <div class="dt-cair-grid">
                    <div>
                        <div class="dt-info-label">Rekening Asal</div>
                        <div id="cairRekening" class="dt-info-val">{{ $rekeningAsal ?? 'Rekening Operasional' }}</div>
                    </div>

                    <div>
                        <div class="dt-info-label">Jumlah</div>
                        <div id="cairJumlah" class="dt-cair-amount">Rp {{ number_format((float) $nominalCair, 0, ',', '.') }}</div>
                    </div>

                    <div>
                        <div class="dt-info-label">Tanggal Bayar</div>
                        <div id="cairTanggal" class="dt-info-val">{{ $formatTanggalPanjang($permintaan->tanggal_pencairan) }}</div>
                    </div>
                </div>
            </div>

            <x-unggah-lampiran
                :url="route('permintaan-dana.lampiran.store', $permintaan->id_permintaan_dana)"
                :daftar="\Illuminate\Support\Facades\DB::table('lampiran_permintaan_dana')
                    ->where('id_permintaan_dana', $permintaan->id_permintaan_dana)
                    ->orderBy('id_lampiran_permintaan_dana')
                    ->get()"
                :bisa-unggah="($bisaUbah ?? false) && in_array($statusLower, ['diajukan', 'dikembalikan'], true)"
            />
        </div>

        {{-- Kolom Kanan: Riwayat Status --}}
        <div class="dt-card" style="margin-bottom: 0;">
            <h2 class="dt-section-title serif">Riwayat Status</h2>

            <ul class="dt-timeline" id="daftarRiwayatStatus">
                @foreach ($riwayat as $idx => $item)
                    @php
                        $isLast = ($idx === count($riwayat) - 1);
                        $stItem = strtolower((string) ($item['status'] ?? ''));
                        $isPaidStep = in_array($stItem, ['dicairkan', 'selesai', 'paid'], true);
                        $pillTeks = $isPaidStep ? 'Selesai' : 'Saat Ini';
                        $pelakuTeks = $item['oleh'] ?? ($stItem === 'diajukan' ? ($permintaan->nama_pengaju ?? '-') : 'Bendahara');
                    @endphp
                    <li class="dt-tl-item {{ $isLast ? 'is-active' : '' }} {{ ($isLast && $isPaidStep) ? 'is-paid' : '' }}">
                        <span class="dt-tl-dot"></span>
                        <div class="dt-tl-box">
                            <div class="dt-tl-top">
                                <span class="dt-tl-status">{{ $labelStatus($stItem) }}</span>
                                @if ($isLast)
                                    <span class="dt-tl-pill">{{ $pillTeks }}</span>
                                @endif
                            </div>
                            <div class="dt-tl-time">{{ $formatWaktuRiwayat($item['waktu'] ?? null) }}</div>
                            <div class="dt-tl-actor">{{ $pelakuTeks }}</div>
                            @if (!empty($item['keterangan']))
                                <div class="dt-tl-note">{{ $item['keterangan'] }}</div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="dt-tl-footer">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="23 4 23 10 17 10"></polyline>
                    <polyline points="1 20 1 14 7 14"></polyline>
                    <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
                </svg>
                <span>Status diperbarui otomatis.</span>
            </div>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Batalkan Permintaan Dana (T-136 / B-087) --}}
<div id="modalBatalkanDetail" class="dt-modal" role="dialog" aria-modal="true" aria-labelledby="judulModalBatalkanDetail">
    <div class="dt-modal-backdrop" onclick="tutupModalBatalkanDetail()"></div>
    <div class="dt-modal-dialog">
        <div class="dt-modal-head">
            <span class="dt-modal-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </span>
            <div>
                <h3 id="judulModalBatalkanDetail" class="dt-modal-title serif">Batalkan Permintaan Dana?</h3>
                <p class="dt-modal-desc">
                    Permintaan dana yang dibatalkan tidak dapat diajukan kembali melalui pengajuan ini. Pastikan Anda yakin sebelum melanjutkan.
                </p>
            </div>
        </div>

        <div class="dt-modal-summary">
            <div class="dt-modal-row">
                <span class="dt-modal-label">Nomor Nota</span>
                <span class="dt-modal-val">{{ $permintaan->nomor_nota ?? '-' }}</span>
            </div>
            <div class="dt-modal-row">
                <span class="dt-modal-label">Keperluan</span>
                <span class="dt-modal-val">{{ $permintaan->peruntukan ?? '-' }}</span>
            </div>
            <div class="dt-modal-row">
                <span class="dt-modal-label">Nominal</span>
                <span class="dt-modal-val">Rp {{ number_format((float) $permintaan->nominal, 0, ',', '.') }}</span>
            </div>
        </div>

        <form
            id="formBatalkanDetail"
            method="POST"
            action="{{ route('permintaan-dana.batalkan', ['idPermintaan' => $permintaan->id_permintaan_dana]) }}"
            onsubmit="kunciTombolBatalkanDetail()">
            @csrf
            <div class="dt-modal-actions">
                <button type="button" class="dt-btn dt-btn-secondary" onclick="tutupModalBatalkanDetail()">
                    Tidak, Kembali
                </button>
                <button type="submit" id="btnKonfirmasiBatalkanDetail" class="dt-btn dt-btn-danger">
                    Ya, Batalkan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const BULAN_PANJANG = [
    '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
const BULAN_PENDEK = [
    '', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
];

function escapeHtml(teks) {
    if (teks === null || teks === undefined) return '';
    const peta = {
        '&': '\u0026amp;',
        '<': '\u0026lt;',
        '>': '\u0026gt;',
        '"': '\u0026quot;',
        "'": '\u0026#039;'
    };
    return String(teks).replace(/[&<>"']/g, m => peta[m]);
}

function bukaModalBatalkanDetail() {
    const btnSubmit = document.getElementById('btnKonfirmasiBatalkanDetail');
    if (btnSubmit) {
        btnSubmit.disabled = false;
        btnSubmit.textContent = 'Ya, Batalkan';
    }
    document.getElementById('modalBatalkanDetail').classList.add('is-open');
}

function tutupModalBatalkanDetail() {
    document.getElementById('modalBatalkanDetail').classList.remove('is-open');
}

function kunciTombolBatalkanDetail() {
    const btnSubmit = document.getElementById('btnKonfirmasiBatalkanDetail');
    if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.textContent = 'Membatalkan...';
    }
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        tutupModalBatalkanDetail();
    }
});

function labelStatusDetail(status) {
    const s = String(status || '').toLowerCase();
    if (s === 'disetujui') return 'Diverifikasi';
    if (s === 'dicairkan') return 'Paid';
    if (!s) return '-';
    return s.charAt(0).toUpperCase() + s.slice(1);
}

function formatTanggalPanjangJs(tgl) {
    if (!tgl) return '-';
    const bagian = String(tgl).slice(0, 10).split('-');
    if (bagian.length !== 3) return String(tgl);
    const thn = Number(bagian[0]);
    const bln = Number(bagian[1]);
    const hr = Number(bagian[2]);
    return `${hr} ${BULAN_PANJANG[bln] || bagian[1]} ${thn}`;
}

function formatWaktuRiwayatJs(waktu) {
    if (!waktu) return '-';
    const str = String(waktu);
    const [tglPart, jamPart] = str.split(' ');
    const bagian = (tglPart || '').split('-');
    if (bagian.length !== 3) return str;
    if (!jamPart) { // hanya tanggal: tampil apa adanya
        return `${Number(bagian[2])} ${BULAN_PENDEK[Number(bagian[1])] || bagian[1]} ${Number(bagian[0])}`;
    }
    // DB menyimpan UTC, tampilkan dalam WIB
    const d = new Date(str.replace(' ', 'T') + 'Z');
    if (isNaN(d)) return str;
    const o = {};
    new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Jakarta', year: 'numeric', month: 'numeric', day: 'numeric',
        hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
    }).formatToParts(d).forEach(x => { o[x.type] = x.value; });
    return `${Number(o.day)} ${BULAN_PENDEK[Number(o.month)] || o.month} ${o.year} ${o.hour}.${o.minute}`;
}

function renderTimelineDetail(riwayat, namaPengaju) {
    const daftar = Array.isArray(riwayat) ? riwayat : [];
    return daftar.map((item, idx) => {
        const isLast = idx === daftar.length - 1;
        const stItem = String(item.status || '').toLowerCase();
        const isPaid = ['dicairkan', 'selesai', 'paid'].includes(stItem);
        const pillTeks = isPaid ? 'Selesai' : 'Saat Ini';
        const aktor = item.oleh || (stItem === 'diajukan' ? (namaPengaju || '-') : 'Bendahara');
        const liClass = `dt-tl-item${isLast ? ' is-active' : ''}${isLast && isPaid ? ' is-paid' : ''}`;

        return `
            <li class="${liClass}">
                <span class="dt-tl-dot"></span>
                <div class="dt-tl-box">
                    <div class="dt-tl-top">
                        <span class="dt-tl-status">${escapeHtml(labelStatusDetail(stItem))}</span>
                        ${isLast ? `<span class="dt-tl-pill">${escapeHtml(pillTeks)}</span>` : ''}
                    </div>
                    <div class="dt-tl-time">${escapeHtml(formatWaktuRiwayatJs(item.waktu))}</div>
                    <div class="dt-tl-actor">${escapeHtml(aktor)}</div>
                    ${item.keterangan ? `<div class="dt-tl-note">${escapeHtml(item.keterangan)}</div>` : ''}
                </div>
            </li>
        `;
    }).join('');
}

function segarkanDetailPermintaan() {
    const root = document.getElementById('halamanDetailPermintaan');
    const id = root ? root.dataset.permintaanId : null;
    const bisaUbah = root ? root.dataset.bisaUbah === '1' : false;
    if (!id) return;

    fetch(`/permintaan-dana/${id}/riwayat`, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(res => {
        if (!res.ok) throw new Error('Gagal memuat detail');
        return res.json();
    })
    .then(data => {
        const p = data.permintaan || {};
        const statusLower = String(data.statusSaatIni || '').toLowerCase();

        const badge = document.getElementById('badgeStatusUtama');
        if (badge) {
            badge.className = `dt-badge dt-badge-${statusLower}`;
            badge.textContent = labelStatusDetail(statusLower);
        }

        const btnUbah = document.getElementById('tombolUbahDetail');
        if (btnUbah) {
            const bolehUbah = bisaUbah && ['diajukan', 'dikembalikan'].includes(statusLower);
            btnUbah.classList.toggle('dt-hidden', !bolehUbah);
        }

        const btnBatalkan = document.getElementById('tombolBatalkanDetail');
        if (btnBatalkan) {
            const bolehBatal = bisaUbah && statusLower === 'diajukan';
            btnBatalkan.classList.toggle('dt-hidden', !bolehBatal);
        }

        const sudahCair = ['dicairkan', 'selesai', 'paid'].includes(statusLower)
            || Boolean(p.tanggal_pencairan)
            || p.jumlah_dicairkan !== null;
        const kartuCair = document.getElementById('kartuDanaDicairkan');
        if (kartuCair) {
            kartuCair.classList.toggle('dt-hidden', !sudahCair);
            if (sudahCair) {
                const nominal = p.jumlah_dicairkan !== null && p.jumlah_dicairkan !== undefined
                    ? p.jumlah_dicairkan
                    : p.nominal;
                document.getElementById('cairRekening').textContent = p.rekening_asal || 'Rekening Operasional';
                document.getElementById('cairJumlah').textContent = 'Rp ' + Number(nominal || 0).toLocaleString('id-ID');
                document.getElementById('cairTanggal').textContent = formatTanggalPanjangJs(p.tanggal_pencairan);
            }
        }

        const tl = document.getElementById('daftarRiwayatStatus');
        if (tl) {
            tl.innerHTML = renderTimelineDetail(data.riwayat, p.nama_pengaju);
        }
    })
    .catch(() => {});
}

setInterval(segarkanDetailPermintaan, 15000);
</script>
@endpush