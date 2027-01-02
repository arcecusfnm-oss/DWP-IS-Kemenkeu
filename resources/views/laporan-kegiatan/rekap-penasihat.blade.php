{{-- Rekap Semester mode baca (US-101, B-078, T-067) --}}
@extends(auth()->user()?->peran?->nama_peran === 'Admin' ? 'layouts.admin' : 'layouts.penasihat')

@section('title', 'Rekap Semester')

@section('content')
@php
    $periode = 'Semester '.($semester === 1 ? 'I' : 'II')." {$tahun} (".($semester === 1 ? 'Januari–Juni' : 'Juli–Desember').')';
    $baris = $tab === 'belum' ? $belum : $laporan;
    // 'Semua Bidang' yang sudah dipilih ikut dibawa ke tautan tab.
    $dasar = ['tahun' => $tahun, 'semester' => $semester, 'bidang' => $bidang ?? (request()->has('bidang') ? '' : null)];
    $no = 1;
@endphp
<div class="content rk">
    <div class="rk-kartu">
        <h1>Rekap Laporan Kegiatan per Semester</h1>
    </div>

    @if ($errors->any())
        <div role="alert" style="padding:12px 16px; margin-bottom:12px; border:1px solid #B91C1C; border-radius:10px; background:#FEF2F2; color:#B91C1C;">
            {{ $errors->first() }}
        </div>
    @endif

    <form class="rk-kartu rk-filter" method="GET" action="{{ route('laporan-kegiatan.rekap-semester') }}">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <label>Tahun
            <select name="tahun" onchange="this.form.submit()">
                @foreach (range(2100, 2000) as $t)
                    <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                @endforeach
            </select>
        </label>
        <label>Semester
            <select name="semester" onchange="this.form.submit()">
                <option value="1" @selected($semester === 1)>Semester I (Januari–Juni)</option>
                <option value="2" @selected($semester === 2)>Semester II (Juli–Desember)</option>
            </select>
        </label>
        <label>Bidang
            <select name="bidang" onchange="this.form.submit()">
                <option value="">Semua Bidang</option>
                @foreach ($daftarBidang as $b)
                    <option value="{{ $b->id_bidang }}" @selected((int) $bidang === (int) $b->id_bidang)>{{ $b->nama_bidang }}</option>
                @endforeach
            </select>
        </label>
        @if ($laporan->isNotEmpty())
            <button type="button" class="rk-pdf" id="rk-pdf-download"
                data-url="{{ route('laporan-kegiatan.rekap-semester.pdf', ['tahun' => $tahun, 'semester' => $semester, 'bidang' => $bidang]) }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3h11a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M3 7v12a2 2 0 0 0 2 2h12M9 13V8h1.5a1.5 1.5 0 0 1 0 3H9M15 13V8h3M15 10.500h2"/></svg>
                <span class="rk-pdf-label">Unduh PDF</span>
                <span class="rk-spinner" aria-hidden="true"></span>
            </button>
        @else
            <span class="rk-pdf mati" aria-disabled="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3h11a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M3 7v12a2 2 0 0 0 2 2h12M9 13V8h1.5a1.5 1.5 0 0 1 0 3H9M15 13V8h3M15 10.500h2"/></svg> Unduh PDF</span>
        @endif
    </form>

    <p id="rk-pdf-status" class="rk-pdf-status" role="status" aria-live="polite" hidden></p>

    <div class="rk-ringkas">
        <div class="rk-kartu rk-stat ">
            <div><span>Total Kegiatan</span><strong>{{ $sudah + $belum->count() }} Kegiatan</strong></div>
            <i><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="16" height="17" rx="2"/><path d="M8 2v4M16 2v4M4 9h16M8 13h8M8 17h5"/></svg></i>
        </div>
        <div class="rk-kartu rk-stat netral">
            <div><span>Sudah Dilaporkan</span><strong>{{ $sudah }} Kegiatan</strong></div>
            <i><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg></i>
        </div>
        <div class="rk-kartu rk-stat merah">
            <div><span>Belum Ada Laporan</span><strong>{{ $belum->count() }} Kegiatan</strong></div>
            <i><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 4H6a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h4M16 4h2a2 2 0 0 1 2 2v4"/><rect x="8" y="2" width="8" height="4" rx="1"/><circle cx="16.5" cy="16.5" r="5"/><path d="M16.5 14v2.5l1.8 1"/></svg></i>
        </div>
    </div>

    <div class="rk-kartu rk-isi">
        <div class="rk-tab">
            <a href="{{ route('laporan-kegiatan.rekap-semester', $dasar) }}" @class(['aktif' => $tab === 'rekap'])>Rekap Laporan <b>{{ $laporan->count() }}</b></a>
            <a href="{{ route('laporan-kegiatan.rekap-semester', $dasar + ['tab' => 'belum']) }}" @class(['aktif' => $tab === 'belum'])>Belum Ada Laporan <b>{{ $belum->count() }}</b></a>
            <span>Periode: {{ $periode }}</span>
        </div>

        @if ($baris->isEmpty())
            <div class="rk-kosong">
                <strong>Data tidak ditemukan</strong>
                <p>{{ $tab === 'belum' ? 'Tidak ada kegiatan yang belum dilaporkan.' : 'Tidak ada laporan pada semester ini.' }}</p>
            </div>
        @else
            <table>
                <thead><tr><th>No</th><th>Nama Kegiatan</th><th>Program Kerja</th><th>Tanggal</th><th>Status</th></tr></thead>
                @foreach ($baris->groupBy('nama_bidang') as $nama => $grup)
                    <tbody>
                        <tr class="grup"><th colspan="5">{{ $nama }}</th></tr>
                        @foreach ($grup as $r)
                            <tr>
                                <td class="no">{{ $no++ }}</td>
                                <td data-label="Nama Kegiatan"><strong>{{ $r->nama_kegiatan }}</strong></td>
                                <td data-label="Program Kerja">{{ $r->nama_program }}</td>
                                <td data-label="Tanggal">{{ \Carbon\Carbon::parse($r->tanggal)->locale('id')->translatedFormat('d M Y') }}</td>
                                <td data-label="Status"><span class="rk-status">{{ $r->status }}</span></td>
                            </tr>
                        @endforeach
                        <tr class="sub"><td colspan="5">Subtotal {{ $nama }}: {{ $grup->count() }} Kegiatan</td></tr>
                    </tbody>
                @endforeach
            </table>
        @endif
    </div>
</div>
@endsection

@push('styles')
<style>
    .rk { display: flex; flex-direction: column; gap: 16px; font-family: 'Inter', sans-serif; }
    .rk h1 { margin: 0; font-family: 'Gelasio', serif; font-size: 28px; font-weight: 700; color: #5C280E; }
    .rk-kartu { background: #fff; border: 1px solid #EBDAD0; border-radius: 14px; padding: 18px; }
    .rk-filter { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px; }
    .rk-filter label { flex: 1 1 160px; font-size: 12px; font-weight: 600; }
    .rk-filter select { display: block; width: 100%; margin-top: 6px; padding: 10px; border: 1px solid #F0D6C6; border-radius: 10px; background: #fff; font: inherit; }
    .rk-pdf { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border: 1px solid #8C3B14; border-radius: 10px; color: #8C3B14; font-weight: 600; text-decoration: none; }
    .rk-pdf.mati { opacity: .45; }
    button.rk-pdf {
        background: #fff;
        font: inherit;
        cursor: pointer;
    }
    button.rk-pdf:disabled {
        opacity: .65;
        cursor: wait;
    }
    .rk-spinner {
        display: none;
        width: 15px;
        height: 15px;
        border: 2px solid currentColor;
        border-right-color: transparent;
        border-radius: 50%;
        animation: rk-pdf-spin .7s linear infinite;
    }
    .rk-pdf.loading .rk-spinner { display: inline-block; }
    .rk-pdf-status {
        margin: -8px 0 0;
        font-size: 13px;
        font-weight: 600;
        color: #8C3B14;
    }
    .rk-pdf-status.error { color: #B42318; }
    @keyframes rk-pdf-spin {
        to { transform: rotate(360deg); }
    }
    .rk-ringkas { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; }
    .rk-stat { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 20px; }
    .rk-stat span { display: block; font-size: 13px; font-weight: 500; color: #4a3f39; }
    .rk-stat strong { display: block; margin-top: 8px; font-size: 24px; font-weight: 700; line-height: 1.2; color: #1f1a17; }
    .rk-stat i { display: flex; flex-shrink: 0; align-items: center; justify-content: center; width: 46px; height: 46px; border-radius: 10px; background: #FDE8DC; color: #5C280E; }
    .rk-stat.netral i { background: #F5EEEA; }
    .rk-stat.merah strong, .rk-stat.merah i { color: #8C3B14; }
    .rk-isi { padding: 0; overflow: hidden; }
    .rk-tab { display: flex; flex-wrap: wrap; align-items: center; gap: 20px; padding: 0 18px; font-size: 13px; }
    .rk-tab a { padding: 16px 0 12px; border-bottom: 2px solid transparent; color: inherit; font-weight: 600; text-decoration: none; }
    .rk-tab a.aktif { border-color: #8C3B14; color: #8C3B14; }
    .rk-tab span { margin-left: auto; padding: 10px 0; color: #7A6A62; }
    .rk table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    .rk th, .rk td { padding: 13px 18px; text-align: left; border-bottom: 1px solid #F4EAE4; overflow-wrap: anywhere; }
    .rk thead th { background: #FCEAE0; font-size: 12px; }
    .rk .grup th, .rk .sub td { background: #FBF6F3; }
    .rk .sub td { text-align: right; font-size: 12px; font-weight: 600; }
    .rk-status { display: inline-block; padding: 3px 12px; border-radius: 999px; background: #FBE6D9; font-size: 12px; font-weight: 600; }
    .rk-kosong { padding: 40px 16px; text-align: center; }
    @media (max-width: 640px) {
        .rk table, .rk tbody, .rk tr, .rk th, .rk td { display: block; }
        .rk thead, .rk td.no { display: none; }
        .rk tr { padding: 6px 0; border-bottom: 1px solid #F4EAE4; }
        .rk th, .rk td { border: 0; padding: 3px 14px; }
        .rk td:not(.no) {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            padding: 6px 14px;
        }
        .rk td:not(.no)::before {
            content: attr(data-label);
            flex: 0 0 105px;
            font-weight: 600;
            color: #7A6A62;
        }
        .rk .sub td { text-align: left; }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const button = document.getElementById('rk-pdf-download');
    const status = document.getElementById('rk-pdf-status');

    if (!button || !status) return;

    const label = button.querySelector('.rk-pdf-label');
    const labelAwal = label.textContent;

    button.addEventListener('click', async function () {
        if (button.disabled) return;

        button.disabled = true;
        button.classList.add('loading');
        label.textContent = 'Sedang menyiapkan PDF...';
        status.hidden = true;
        status.classList.remove('error');
        status.textContent = '';

        try {
            const response = await fetch(button.dataset.url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/pdf' }
            });

            if (!response.ok) {
                let pesan = 'Unduhan PDF gagal. Silakan coba lagi.';
                try {
                    const data = await response.json();
                    if (data.message) pesan = data.message;
                } catch (_) {}
                throw new Error(pesan);
            }

            const blob = await response.blob();
            if (!blob.size) {
                throw new Error('File PDF kosong. Silakan coba lagi.');
            }

            const disposition = response.headers.get('Content-Disposition') || '';
            const match = disposition.match(/filename\*?=(?:UTF-8''|")?([^";]+)/i);
            const namaFile = match
                ? decodeURIComponent(match[1].replace(/"/g, '').trim())
                : 'rekap-laporan-kegiatan.pdf';

            const urlBlob = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = urlBlob;
            link.download = namaFile;
            document.body.appendChild(link);
            link.click();
            link.remove();

            setTimeout(() => URL.revokeObjectURL(urlBlob), 1000);

            status.textContent = 'PDF berhasil diunduh.';
            status.hidden = false;
        } catch (error) {
            status.textContent = error.message || 'Unduhan PDF gagal. Silakan coba lagi.';
            status.classList.add('error');
            status.hidden = false;
        } finally {
            button.disabled = false;
            button.classList.remove('loading');
            label.textContent = labelAwal;
        }
    });
});
</script>
@endpush
