@extends('layouts.bidang')

@section('title', 'Permintaan Dana Bidang Saya')

@push('styles')
<style>
    .pd-container {
        padding: 1.75rem 2rem;
        max-width: 1280px;
        margin: 0 auto;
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
    .pd-badge-diverifikasi, .pd-badge-disetujui { background: #1e293b; color: #ffffff; }
    .pd-badge-dicairkan, .pd-badge-selesai, .pd-badge-paid { background: #bbf7d0; color: #166534; }
    .pd-badge-ditolak { background: #fecaca; color: #991b1b; }
    .pd-badge-dikembalikan { background: #fed7aa; color: #9a3412; }
    .pd-badge-dibatalkan { background: #e5e7eb; color: #374151; }
    .pd-eye-btn {
        background: transparent;
        border: none;
        cursor: pointer;
        color: #4b5563;
        padding: 0.3rem;
        border-radius: 0.375rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .pd-eye-btn:hover {
        background: #f3f4f6;
        color: #111827;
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
    .pd-modal {
        position: fixed;
        inset: 0;
        z-index: 999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    .pd-modal-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(0, 0, 0, 0.45);
    }
    .pd-modal-dialog {
        position: relative;
        background: #ffffff;
        border-radius: 14px;
        width: 100%;
        max-width: 560px;
        max-height: 88vh;
        overflow-y: auto;
        padding: 1.5rem;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        z-index: 1;
    }
    .pd-modal-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid #f1e4dc;
    }
    .pd-modal-head h3 {
        margin: 0;
        font-size: 1.15rem;
        color: #4a200a;
    }
    .pd-btn-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        line-height: 1;
        cursor: pointer;
        color: #6b5e55;
    }
    .pd-detail-grid {
        display: grid;
        grid-template-columns: 140px 1fr;
        gap: 0.45rem 0.75rem;
        font-size: 0.875rem;
        margin-bottom: 1rem;
    }
    .pd-detail-label {
        color: #6b5e55;
    }
    .pd-detail-val {
        color: #1f1712;
        font-weight: 500;
    }
    .pd-riwayat-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #2b1d14;
        margin: 0.75rem 0 0.6rem;
    }
    .pd-riwayat-list {
        list-style: none;
        padding: 0;
        margin: 0;
        border-left: 2px solid #f1e4dc;
        margin-left: 0.4rem;
    }
    .pd-riwayat-item {
        position: relative;
        padding: 0 0 0.85rem 1rem;
        font-size: 0.85rem;
    }
    .pd-riwayat-item:last-child {
        padding-bottom: 0;
    }
    .pd-riwayat-dot {
        position: absolute;
        left: -6px;
        top: 0.3rem;
        width: 10px;
        height: 10px;
        border-radius: 9999px;
        background: #c26d3d;
    }
    .pd-riwayat-time {
        font-size: 0.78rem;
        color: #6b5e55;
    }
    .pd-riwayat-note {
        margin-top: 0.25rem;
        padding: 0.45rem 0.65rem;
        background: #fff8f3;
        border: 1px solid #f3e6de;
        border-radius: 8px;
        font-size: 0.8rem;
        color: #4a2e1f;
    }
    @media (max-width: 640px) {
        .pd-container {
            padding: 1rem;
        }
        .pd-card {
            padding: 1.1rem;
        }
        .pd-select-wrap {
            width: 100%;
        }
        .pd-detail-grid {
            grid-template-columns: 1fr;
            gap: 0.2rem;
        }
    }
</style>
@endpush

@section('content')
<div class="pd-container">
    <div class="pd-card">
        <div class="pd-header-row">
            <div class="pd-header-left">
                <h1 class="pd-title serif">Permintaan Dana Bidang Saya</h1>
                <span class="pd-bidang-pill">{{ $namaBidang ?? '-' }}</span>
            </div>
            <span class="pd-live-note" id="infoPollingStatus">Status diperbarui otomatis tiap 15 detik</span>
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
                        <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>
                            {{ ucfirst($st) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>

        <div class="pd-table-wrap">
            <table class="pd-table" id="tabelPermintaan">
                <thead>
                    <tr>
                        <th style="width: 60px;">NO</th>
                        <th>NOMOR NOTA</th>
                        <th>KEPERLUAN</th>
                        <th style="text-align: right;">NOMINAL</th>
                        <th style="text-align: center;">STATUS</th>
                        <th style="text-align: center; width: 80px;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($permintaan as $index => $item)
                        @php
                            $no = ($permintaan->firstItem() ?? 1) + $index;
                            $badgeClass = 'pd-badge-' . strtolower($item->status);
                        @endphp
                        <tr data-permintaan-id="{{ $item->id_permintaan_dana }}">
                            <td>{{ $no }}</td>
                            <td><strong>{{ $item->nomor_nota ?? '-' }}</strong></td>
                            <td>{{ $item->peruntukan }}</td>
                            <td style="text-align: right; font-weight: 600;">
                                Rp {{ number_format($item->nominal, 0, ',', '.') }}
                            </td>
                            <td style="text-align: center;">
                                <span class="pd-badge {{ $badgeClass }}" data-status-badge>
                                    {{ ucfirst($item->status) }}
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <button
                                    type="button"
                                    class="pd-eye-btn"
                                    title="Lihat detail dan riwayat status"
                                    aria-label="Lihat detail dan riwayat status"
                                    data-id="{{ $item->id_permintaan_dana }}"
                                    onclick="bukaRiwayat(this.dataset.id)">
                                    <x-icon name="eye" :size="18" />
                                </button>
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
                    Menampilkan {{ $permintaan->firstItem() ?? 0 }}-{{ $permintaan->lastItem() ?? 0 }} dari {{ $permintaan->total() }} permintaan
                </div>
                <div>
                    {{ $permintaan->links() }}
                </div>
            </div>
        @endif
    </div>
</div>

<div id="modalRiwayat" class="pd-modal" role="dialog" aria-modal="true" aria-labelledby="judulModalRiwayat">
    <div class="pd-modal-backdrop" onclick="tutupRiwayat()"></div>
    <div class="pd-modal-dialog">
        <div class="pd-modal-head">
            <h3 id="judulModalRiwayat" class="serif">Detail & Riwayat Status Permintaan Dana</h3>
            <button type="button" class="pd-btn-close" aria-label="Tutup modal" onclick="tutupRiwayat()">×</button>
        </div>
        <div id="isiRiwayat">
            <p>Memuat...</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let idRiwayatAktif = null;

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

function filterTabel() {
    const kata = document.getElementById('cariPermintaan').value.toLowerCase();
    const baris = document.querySelectorAll('#tabelPermintaan tbody tr');
    baris.forEach(tr => {
        const teks = tr.innerText.toLowerCase();
        tr.style.display = teks.includes(kata) ? '' : 'none';
    });
}

function renderDetailRiwayat(data) {
    const p = data.permintaan;
    const labelStatus = formatLabelStatus(data.statusSaatIni);
    const badgeClass = kelasBadgeStatus(data.statusSaatIni);

    let html = `
        <div class="pd-detail-grid">
            <div class="pd-detail-label">Status Saat Ini</div>
            <div class="pd-detail-val"><span class="${badgeClass}">${escapeHtml(labelStatus)}</span></div>

            <div class="pd-detail-label">Kegiatan</div>
            <div class="pd-detail-val">${escapeHtml(p.nama_kegiatan)}</div>

            <div class="pd-detail-label">Kategori</div>
            <div class="pd-detail-val">${escapeHtml(p.nama_kategori)}</div>

            <div class="pd-detail-label">Tanggal</div>
            <div class="pd-detail-val">${escapeHtml(p.tanggal ?? '-')}</div>

            <div class="pd-detail-label">Nomor Nota</div>
            <div class="pd-detail-val">${escapeHtml(p.nomor_nota ?? '-')}</div>

            <div class="pd-detail-label">Nominal</div>
            <div class="pd-detail-val">Rp ${Number(p.nominal || 0).toLocaleString('id-ID')}</div>

            <div class="pd-detail-label">Keperluan</div>
            <div class="pd-detail-val">${escapeHtml(p.peruntukan ?? '-')}</div>
        </div>
        <hr style="margin: 0.75rem 0; border: 0; border-top: 1px solid #f1e4dc;">
        <h4 class="pd-riwayat-title">Riwayat Perubahan Status</h4>
        <ul class="pd-riwayat-list">
    `;

    (data.riwayat || []).forEach(r => {
        const dicairkan = r.jumlah_dicairkan
            ? ` (Dicairkan: Rp ${Number(r.jumlah_dicairkan).toLocaleString('id-ID')})`
            : '';
        html += `
            <li class="pd-riwayat-item">
                <span class="pd-riwayat-dot"></span>
                <div>
                    <strong>${escapeHtml(formatLabelStatus(r.status))}</strong>${escapeHtml(dicairkan)}
                    ${r.oleh ? ' • oleh ' + escapeHtml(r.oleh) : ''}
                </div>
                <div class="pd-riwayat-time">${escapeHtml(r.waktu ?? '-')}</div>
                ${r.keterangan ? `<div class="pd-riwayat-note">Catatan: ${escapeHtml(r.keterangan)}</div>` : ''}
            </li>
        `;
    });

    html += '</ul>';
    return html;
}

function muatDetailRiwayat(id, tampilkanLoading) {
    const isi = document.getElementById('isiRiwayat');
    if (tampilkanLoading) {
        isi.innerHTML = '<p>Memuat...</p>';
    }

    fetch(`/permintaan-dana/${id}/riwayat`, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(res => {
        if (!res.ok) throw new Error('Gagal memuat');
        return res.json();
    })
    .then(data => {
        if (String(idRiwayatAktif) === String(id)) {
            isi.innerHTML = renderDetailRiwayat(data);
        }
    })
    .catch(() => {
        if (tampilkanLoading) {
            isi.innerHTML = '<p>Gagal memuat riwayat status.</p>';
        }
    });
}

function bukaRiwayat(id) {
    idRiwayatAktif = id;
    const modal = document.getElementById('modalRiwayat');
    modal.style.display = 'flex';
    muatDetailRiwayat(id, true);
}

function tutupRiwayat() {
    idRiwayatAktif = null;
    document.getElementById('modalRiwayat').style.display = 'none';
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
            const badge = baris.querySelector('[data-status-badge]');
            if (badge) {
                badge.className = kelasBadgeStatus(item.status);
                badge.textContent = formatLabelStatus(item.status);
            }
        });

        if (idRiwayatAktif !== null) {
            muatDetailRiwayat(idRiwayatAktif, false);
        }
    })
    .catch(() => {});
}

setInterval(muatUlangStatus, 15000);
</script>
@endpush