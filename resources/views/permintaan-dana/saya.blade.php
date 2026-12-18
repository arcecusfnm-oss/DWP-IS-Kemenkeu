@extends('layouts.bidang')

@section('title', 'Permintaan Dana Bidang Saya')

@php
    $bisaUbah =$bisaUbah ?? true;
@endphp

@push('styles')
<style>
    .pd-hidden {
        display: none !important;
    }
    .pd-container {
        padding: 1.75rem 2rem;
        max-width: 1280px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    .pd-card {
        background: #ffffff;
        border-radius: 16px;
        padding: 1.5rem 1.75rem;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
        border: 1px solid #f1e4dc;
        margin-bottom: 1.25rem;
    }
    .pd-header-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
    }
    .pd-header-left {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
    }
    .pd-title {
        font-size: 1.65rem;
        font-weight: 700;
        color: #4a200a;
        margin: 0;
    }
    .pd-bidang-pill {
        background: #fdf0e8;
        color: #7c3b19;
        font-size: 0.8rem;
        font-weight: 600;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
    }
    .pd-live-note {
        font-size: 0.78rem;
        color: #6b5e55;
    }
    .pd-alert {
        padding: 0.85rem 1rem;
        border-radius: 12px;
        font-size: 0.875rem;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }
    .pd-alert-sukses {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
    }
    .pd-alert-galat {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }
    .pd-section-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: #2b1d14;
        margin: 0 0 1rem 0;
    }
    .pd-filter-bar {
        display: flex;
        gap: 0.85rem;
        align-items: center;
        flex-wrap: wrap;
        margin-bottom: 1.25rem;
    }
    .pd-search-wrap {
        flex: 1;
        min-width: 220px;
        position: relative;
        display: flex;
        align-items: center;
    }
    .pd-search-icon {
        position: absolute;
        left: 0.9rem;
        color: #8c7b70;
        pointer-events: none;
        display: flex;
    }
    .pd-input, .pd-select {
        width: 100%;
        box-sizing: border-box;
        padding: 0.65rem 0.9rem;
        border: 1px solid #e5d5cb;
        border-radius: 10px;
        font-size: 0.875rem;
        color: #1f1712;
        background: #ffffff;
        outline: none;
    }
    .pd-input {
        padding-left: 2.4rem;
    }
    .pd-input:focus, .pd-select:focus {
        border-color: #c26d3d;
    }
    .pd-select-wrap {
        width: 220px;
        flex-shrink: 0;
    }
    .pd-table-wrap {
        overflow-x: auto;
        border-radius: 12px;
        border: 1px solid #f3e6de;
    }
    .pd-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.875rem;
        text-align: left;
    }
    .pd-table thead tr {
        background: #fde8dc;
        color: #4a2e1f;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
    .pd-table th, .pd-table td {
        padding: 0.9rem 1rem;
        border-bottom: 1px solid #f5ebe4;
    }
    .pd-table tbody tr:nth-child(even) {
        background: #fffaf7;
    }
    .pd-table tbody tr:last-child td {
        border-bottom: none;
    }
    .pd-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.25;
        white-space: nowrap;
    }
    .pd-badge-diajukan { background: #e0e7ff; color: #3730a3; }
    .pd-badge-diverifikasi, .pd-badge-disetujui { background: #182649; color: #ffffff; }
    .pd-badge-dicairkan, .pd-badge-selesai, .pd-badge-paid { background: #bbf7d0; color: #166534; }
    .pd-badge-ditolak { background: #fecaca; color: #991b1b; }
    .pd-badge-dikembalikan { background: #fed7aa; color: #9a3412; }
    .pd-badge-dibatalkan { background: #e5e7eb; color: #374151; }
    .pd-aksi-group {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.3rem;
    }
    .pd-icon-btn {
        background: transparent;
        border: 1px solid transparent;
        cursor: pointer;
        color: #4b5563;
        padding: 0.35rem;
        border-radius: 0.45rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: background 0.15s, color 0.15s, border-color 0.15s;
    }
    .pd-icon-btn:hover {
        background: #f3f4f6;
        color: #111827;
    }
    .pd-edit-btn {
        color: #9a3412;
    }
    .pd-edit-btn:hover {
        background: #fff1e8;
        color: #7c2d12;
        border-color: #fed7aa;
    }
    .pd-cancel-btn {
        color: #b91c1c;
    }
    .pd-cancel-btn:hover {
        background: #fef2f2;
        color: #991b1b;
        border-color: #fecaca;
    }
    .pd-table-foot {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
        margin-top: 1rem;
        font-size: 0.85rem;
        color: #6b5e55;
    }
    .pd-empty {
        text-align: center;
        padding: 2.5rem 1rem;
        color: #6b5e55;
        font-size: 0.9rem;
    }

    /* Modal Konfirmasi Batalkan (T-136) */
    .pd-modal {
        position: fixed;
        inset: 0;
        z-index: 999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        box-sizing: border-box;
    }
    .pd-modal.is-open {
        display: flex;
    }
    .pd-modal-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(31, 23, 18, 0.48);
    }
    .pd-modal-dialog {
        position: relative;
        z-index: 1;
        width: 100%;
        max-width: 460px;
        max-height: calc(100vh - 2rem);
        overflow-y: auto;
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #f1e4dc;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.16);
        padding: 1.5rem;
        box-sizing: border-box;
    }
    .pd-modal-head {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        margin-bottom: 0.85rem;
    }
    .pd-modal-icon {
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
    .pd-modal-title {
        font-size: 1.15rem;
        font-weight: 700;
        color: #2b1d14;
        margin: 0 0 0.25rem;
    }
    .pd-modal-desc {
        font-size: 0.86rem;
        color: #5c4d44;
        line-height: 1.5;
        margin: 0;
    }
    .pd-modal-summary {
        background: #fdf8f4;
        border: 1px solid #f1e4dc;
        border-radius: 12px;
        padding: 0.85rem 1rem;
        margin: 1rem 0 1.25rem;
        font-size: 0.84rem;
    }
    .pd-modal-row {
        display: flex;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.35rem;
    }
    .pd-modal-row:last-child {
        margin-bottom: 0;
    }
    .pd-modal-label {
        color: #7c6b60;
        flex-shrink: 0;
    }
    .pd-modal-val {
        color: #1f1712;
        font-weight: 600;
        text-align: right;
        word-break: break-word;
    }
    .pd-modal-actions {
        display: flex;
        justify-content: flex-end;
        gap: 0.65rem;
        flex-wrap: wrap;
    }
    .pd-btn {
        padding: 0.58rem 1.05rem;
        border-radius: 10px;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        border: 1px solid transparent;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background 0.15s, border-color 0.15s;
    }
    .pd-btn-secondary {
        background: #ffffff;
        border-color: #e5d5cb;
        color: #2b1d14;
    }
    .pd-btn-secondary:hover {
        background: #fdf6f2;
    }
    .pd-btn-danger {
        background: #b91c1c;
        color: #ffffff;
    }
    .pd-btn-danger:hover {
        background: #991b1b;
    }
    .pd-btn-danger:disabled {
        opacity: 0.65;
        cursor: not-allowed;
    }
    @media (max-width: 640px) {
        .pd-container {
            padding: 0.85rem;
        }
        .pd-card {
            padding: 1rem;
            border-radius: 12px;
        }
        .pd-title {
            font-size: 1.3rem;
        }
        .pd-select-wrap {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
<div class="pd-container">
    @if (session('sukses'))
        <div class="pd-alert pd-alert-sukses" role="status">
            <span>{{ session('sukses') }}</span>
        </div>
    @endif

    @if (session('galat'))
        <div class="pd-alert pd-alert-galat" role="alert">
            <span>{{ session('galat') }}</span>
        </div>
    @endif

    <div class="pd-card">
        <div class="pd-header-row">
            <div class="pd-header-left">
                <h1 class="pd-title serif">Permintaan Dana Bidang Saya</h1>
                <span class="pd-bidang-pill">{{ $namaBidang ?? '-' }}</span>
            </div>
            <div class="pd-header-actions" style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;">
                <span class="pd-live-note" id="infoPollingStatus">Status diperbarui otomatis tiap 15 detik</span>
                @if ($bisaUbah)
                    <a href="{{ route('permintaan-dana.create') }}"
                       style="display:inline-flex;align-items:center;justify-content:center;padding:.65rem 1rem;border-radius:10px;background:#9a4c24;color:#fff;text-decoration:none;font-size:.875rem;font-weight:600;">
                        + Ajukan Permintaan Dana
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="pd-card">
        <h2 class="pd-section-title serif">Daftar Permintaan Dana</h2>

        <form method="GET" action="{{ route('permintaan-dana.saya') }}" class="pd-filter-bar">
            <div class="pd-search-wrap">
                <span class="pd-search-icon">
                    <x-icon name="search" :size="16" />
                </span>
                <input
                    type="text"
                    id="cariPermintaan"
                    class="pd-input"
                    placeholder="Cari nomor nota atau keperluan..."
                    oninput="filterTabel()"
                >
            </div>
            <div class="pd-select-wrap">
                <select name="status" id="status" class="pd-select" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    @foreach ($daftarStatus as $st)
                        <option value="{{ $st }}" {{ $status ===$st ? 'selected' : '' }}>
                            {{ ucfirst($st) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>

        <div class="pd-table-wrap">
            <table class="pd-table" id="tabelPermintaan" data-bisa-ubah="{{ $bisaUbah ? '1' : '0' }}">
                <thead>
                    <tr>
                        <th style="width: 60px;">NO</th>
                        <th>NOMOR NOTA</th>
                        <th>KEPERLUAN</th>
                        <th style="text-align: right;">NOMINAL</th>
                        <th style="text-align: center;">STATUS</th>
                        <th style="text-align: center; width: 135px;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($permintaan as $index =>$item)
                        @php
                            $no = ($permintaan->firstItem() ?? 1) +$index;
                            $statusLower = strtolower($item->status);
                            $badgeClass = 'pd-badge-' .$statusLower;
                            $dapatDiubah =$bisaUbah && in_array($statusLower, ['diajukan', 'dikembalikan'], true);$dapatDibatalkan = $bisaUbah &&$statusLower === 'diajukan';
                            $nominalFormatted = 'Rp ' . number_format($item->nominal, 0, ',', '.');
                        @endphp
                        <tr
                            data-permintaan-id="{{ $item->id_permintaan_dana }}"
                            data-status="{{ $statusLower }}"
                            data-nota="{{ $item->nomor_nota ?? '-' }}"
                            data-peruntukan="{{ $item->peruntukan }}"
                            data-nominal="{{ $nominalFormatted }}">
                            <td>{{ $no }}</td>
                            <td data-col-nota><strong>{{ $item->nomor_nota ?? '-' }}</strong></td>
                            <td data-col-peruntukan>{{ $item->peruntukan }}</td>
                            <td data-col-nominal style="text-align: right; font-weight: 600;">
                                {{ $nominalFormatted }}
                            </td>
                            <td style="text-align: center;">
                                <span class="pd-badge {{ $badgeClass }}" data-status-badge>
                                    {{ ucfirst($item->status) }}
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <div class="pd-aksi-group">
                                    <a
                                        href="{{ route('permintaan-dana.detail', ['idPermintaan' => $item->id_permintaan_dana]) }}"
                                        class="pd-icon-btn"
                                        title="Lihat detail dan riwayat status"
                                        aria-label="Lihat detail dan riwayat status">
                                        <x-icon name="eye" :size="18" />
                                    </a>

                                    @if ($bisaUbah)
                                        <a
                                            href="{{ route('permintaan-dana.edit', ['idPermintaan' => $item->id_permintaan_dana]) }}"
                                            class="pd-icon-btn pd-edit-btn {{ $dapatDiubah ? '' : 'pd-hidden' }}"
                                            data-btn-ubah
                                            title="Ubah permintaan dana"
                                            aria-label="Ubah permintaan dana">
                                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 20h9"></path>
                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                            </svg>
                                        </a>

                                        <button
                                            type="button"
                                            class="pd-icon-btn pd-cancel-btn {{ $dapatDibatalkan ? '' : 'pd-hidden' }}"
                                            data-btn-batalkan
                                            title="Batalkan permintaan dana"
                                            aria-label="Batalkan permintaan dana"
                                            onclick="bukaModalBatalkan(this)">
                                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="12" cy="12" r="10"></circle>
                                                <line x1="15" y1="9" x2="9" y2="15"></line>
                                                <line x1="9" y1="9" x2="15" y2="15"></line>
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="pd-empty">
                                {{ $pesan ?? 'Belum ada permintaan dana untuk bidang Anda.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($permintaan->total() > 0)
            <div class="pd-table-foot">
                <div>
                    Menampilkan {{ $permintaan->firstItem() ?? 0 }}-{{ $permintaan->lastItem() ?? 0 }} dari {{$permintaan->total() }} permintaan
                </div>
                <div>
                    {{ $permintaan->links() }}
                </div>
            </div>
        @endif
    </div>
</div>

{{-- Modal Konfirmasi Batalkan Permintaan Dana (T-136 / B-087) --}}
<div id="modalBatalkan" class="pd-modal" role="dialog" aria-modal="true" aria-labelledby="judulModalBatalkan">
    <div class="pd-modal-backdrop" onclick="tutupModalBatalkan()"></div>
    <div class="pd-modal-dialog">
        <div class="pd-modal-head">
            <span class="pd-modal-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </span>
            <div>
                <h3 id="judulModalBatalkan" class="pd-modal-title serif">Batalkan Permintaan Dana?</h3>
                <p class="pd-modal-desc">
                    Permintaan dana yang dibatalkan tidak dapat diajukan kembali melalui pengajuan ini. Pastikan Anda yakin sebelum melanjutkan.
                </p>
            </div>
        </div>

        <div class="pd-modal-summary">
            <div class="pd-modal-row">
                <span class="pd-modal-label">Nomor Nota</span>
                <span id="konfirmasiNota" class="pd-modal-val">-</span>
            </div>
            <div class="pd-modal-row">
                <span class="pd-modal-label">Keperluan</span>
                <span id="konfirmasiPeruntukan" class="pd-modal-val">-</span>
            </div>
            <div class="pd-modal-row">
                <span class="pd-modal-label">Nominal</span>
                <span id="konfirmasiNominal" class="pd-modal-val">-</span>
            </div>
        </div>

        <form id="formBatalkanPermintaan" method="POST" action="" onsubmit="kunciTombolBatalkan()">
            @csrf
            <div class="pd-modal-actions">
                <button type="button" class="pd-btn pd-btn-secondary" onclick="tutupModalBatalkan()">
                    Tidak, Kembali
                </button>
                <button type="submit" id="btnKonfirmasiBatalkan" class="pd-btn pd-btn-danger">
                    Ya, Batalkan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const BISA_UBAH_PERMINTAAN = document.getElementById('tabelPermintaan')?.dataset.bisaUbah === '1';
const STATUS_BOLEH_DIUBAH = ['diajukan', 'dikembalikan'];
const STATUS_BOLEH_DIBATALKAN = ['diajukan'];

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

function formatLabelStatus(status) {
    if (!status) return '-';
    const s = String(status).toLowerCase();
    return s.charAt(0).toUpperCase() + s.slice(1);
}

function kelasBadgeStatus(status) {
    return 'pd-badge pd-badge-' + String(status || '').toLowerCase();
}

function statusBolehDiubah(status) {
    return BISA_UBAH_PERMINTAAN && STATUS_BOLEH_DIUBAH.includes(String(status || '').toLowerCase());
}

function statusBolehDibatalkan(status) {
    return BISA_UBAH_PERMINTAAN && STATUS_BOLEH_DIBATALKAN.includes(String(status || '').toLowerCase());
}

function bukaModalBatalkan(tombol) {
    const baris = tombol.closest('tr');
    if (!baris) return;

    const id = baris.dataset.permintaanId;
    document.getElementById('konfirmasiNota').textContent = baris.dataset.nota || '-';
    document.getElementById('konfirmasiPeruntukan').textContent = baris.dataset.peruntukan || '-';
    document.getElementById('konfirmasiNominal').textContent = baris.dataset.nominal || '-';

    const form = document.getElementById('formBatalkanPermintaan');
    form.action = `/permintaan-dana/${id}/batalkan`;

    const btnSubmit = document.getElementById('btnKonfirmasiBatalkan');
    btnSubmit.disabled = false;
    btnSubmit.textContent = 'Ya, Batalkan';

    document.getElementById('modalBatalkan').classList.add('is-open');
}

function tutupModalBatalkan() {
    document.getElementById('modalBatalkan').classList.remove('is-open');
}

function kunciTombolBatalkan() {
    const btnSubmit = document.getElementById('btnKonfirmasiBatalkan');
    if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.textContent = 'Membatalkan...';
    }
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        tutupModalBatalkan();
    }
});

function filterTabel() {
    const kata = document.getElementById('cariPermintaan').value.toLowerCase();
    const baris = document.querySelectorAll('#tabelPermintaan tbody tr');
    baris.forEach(tr => {
        const teks = tr.innerText.toLowerCase();
        tr.style.display = teks.includes(kata) ? '' : 'none';
    });
}

function muatUlangStatus() {
    fetch(window.location.href, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(res => {
        if (!res.ok) throw new Error('Gagal memperbarui status');
        return res.json();
    })
    .then(payload => {
        const daftar = payload.data || [];
        daftar.forEach(item => {
            const baris = document.querySelector(`#tabelPermintaan tbody tr[data-permintaan-id="${item.id_permintaan_dana}"]`);
            if (!baris) return;

            const statusLower = String(item.status || '').toLowerCase();
            const nominalStr = 'Rp ' + Number(item.nominal || 0).toLocaleString('id-ID');

            baris.dataset.status = statusLower;
            baris.dataset.nota = item.nomor_nota ?? '-';
            baris.dataset.peruntukan = item.peruntukan ?? '';
            baris.dataset.nominal = nominalStr;

            const colNota = baris.querySelector('[data-col-nota]');
            if (colNota) {
                colNota.innerHTML = `<strong>${escapeHtml(item.nomor_nota ?? '-')}</strong>`;
            }

            const colPeruntukan = baris.querySelector('[data-col-peruntukan]');
            if (colPeruntukan) {
                colPeruntukan.textContent = item.peruntukan ?? '';
            }

            const colNominal = baris.querySelector('[data-col-nominal]');
            if (colNominal) {
                colNominal.textContent = nominalStr;
            }

            const badge = baris.querySelector('[data-status-badge]');
            if (badge) {
                badge.className = kelasBadgeStatus(statusLower);
                badge.textContent = formatLabelStatus(statusLower);
            }

            const btnUbah = baris.querySelector('[data-btn-ubah]');
            if (btnUbah) {
                btnUbah.classList.toggle('pd-hidden', !statusBolehDiubah(statusLower));
            }

            const btnBatalkan = baris.querySelector('[data-btn-batalkan]');
            if (btnBatalkan) {
                btnBatalkan.classList.toggle('pd-hidden', !statusBolehDibatalkan(statusLower));
            }
        });
    })
    .catch(() => {});
}

setInterval(muatUlangStatus, 15000);
</script>
@endpush