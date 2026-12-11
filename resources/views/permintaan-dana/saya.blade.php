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
        margin-bottom: 1.25rem;
    }
    .pd-search-wrap {
        flex: 1;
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
        max-width: 520px;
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
    }
    .pd-btn-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        line-height: 1;
        cursor: pointer;
        color: #6b5e55;
    }
</style>
@endpush

@section('content')
<div class="pd-container">
    <div class="pd-card">
        <div class="pd-header-row">
            <h1 class="pd-title serif">Permintaan Dana Bidang Saya</h1>
            <span class="pd-bidang-pill">{{ $namaBidang ?? '-' }}</span>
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
                        <tr>
                            <td>{{ $no }}</td>
                            <td><strong>{{ $item->nomor_nota ?? '-' }}</strong></td>
                            <td>{{ $item->peruntukan }}</td>
                            <td style="text-align: right; font-weight: 600;">
                                Rp {{ number_format($item->nominal, 0, ',', '.') }}
                            </td>
                            <td style="text-align: center;">
                                <span class="pd-badge {{ $badgeClass }}">
                                    {{ ucfirst($item->status) }}
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <button
                                    type="button"
                                    class="pd-eye-btn"
                                    title="Lihat riwayat status"
                                    aria-label="Lihat riwayat status"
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

<div id="modalRiwayat" class="pd-modal">
    <div class="pd-modal-backdrop" onclick="tutupRiwayat()"></div>
    <div class="pd-modal-dialog">
        <div class="pd-modal-head">
            <h3 class="serif">Riwayat Status Permintaan Dana</h3>
            <button type="button" class="pd-btn-close" onclick="tutupRiwayat()">&times;</button>
        </div>
        <div id="isiRiwayat">
            <p>Memuat...</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function filterTabel() {
    const kata = document.getElementById('cariPermintaan').value.toLowerCase();
    const baris = document.querySelectorAll('#tabelPermintaan tbody tr');
    baris.forEach(tr => {
        const teks = tr.innerText.toLowerCase();
        tr.style.display = teks.includes(kata) ? '' : 'none';
    });
}

function bukaRiwayat(id) {
    const modal = document.getElementById('modalRiwayat');
    const isi = document.getElementById('isiRiwayat');
    modal.style.display = 'flex';
    isi.innerHTML = '<p>Memuat...</p>';

    fetch(`/permintaan-dana/${id}/riwayat`, {
        headers: { 'Accept': 'application/json' }
    })
    .then(res => res.json())
    .then(data => {
        const p = data.permintaan;
        let html = `
            <p><strong>${p.nama_kegiatan}</strong> (${p.nama_kategori})</p>
            <p>Nomor Nota: <strong>${p.nomor_nota ?? '-'}</strong></p>
            <p>Nominal: Rp ${Number(p.nominal).toLocaleString('id-ID')}</p>
            <p>Status saat ini: <strong>${data.statusSaatIni}</strong></p>
            <hr style="margin: 0.75rem 0; border-color: #f1e4dc;">
            <ul style="padding-left: 1.2rem;">
        `;
        data.riwayat.forEach(r => {
            html += `<li style="margin-bottom: 0.5rem;">
                <strong>${r.status}</strong> — ${r.waktu ?? '-'}
                ${r.oleh ? ' oleh ' + r.oleh : ''}
                ${r.keterangan ? '<br><small>Catatan: ' + r.keterangan + '</small>' : ''}
            </li>`;
        });
        html += '</ul>';
        isi.innerHTML = html;
    })
    .catch(() => {
        isi.innerHTML = '<p>Gagal memuat riwayat status.</p>';
    });
}

function tutupRiwayat() {
    document.getElementById('modalRiwayat').style.display = 'none';
}
</script>
@endpush