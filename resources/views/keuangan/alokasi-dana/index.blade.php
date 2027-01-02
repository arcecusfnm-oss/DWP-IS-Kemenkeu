{{-- T-121 (B-103, US-184): rekap alokasi dana per bidang. Data dari route keuangan.alokasi-dana.rekap. --}}
@extends(\App\Support\PeranPemantau::adalah(auth()->user()->peran?->nama_peran) ? 'layouts.penasihat' : 'layouts.bendahara')

@section('title', 'Alokasi Dana')

@section('content')
<div class="content al-page">
    <header class="al-kepala">
        <div>
            <h1>Alokasi Dana ke Bidang</h1>
            <p>Rekap dana yang dialokasikan untuk setiap bidang.</p>
        </div>
        @if (auth()->user()->peran?->nama_peran === 'Bendahara')
            <a class="al-tombol" href="{{ route('keuangan.alokasi-dana.create') }}">+ Catat Alokasi Dana</a>
        @endif
    </header>

    @if (session('sukses_alokasi'))
        <p class="al-sukses" role="status">{{ session('sukses_alokasi') }}</p>
    @endif

    <section class="al-kartu">
        <div class="al-tabel">
            <table>
                <thead><tr><th>NO</th><th>BIDANG</th><th>NOMINAL ALOKASI</th></tr></thead>
                <tbody id="alBaris"><tr><td colspan="3" role="status">Memuat alokasi…</td></tr></tbody>
                <tfoot><tr><td colspan="2">Total Alokasi</td><td id="alTotal">-</td></tr></tfoot>
            </table>
        </div>
    </section>
</div>
@endsection

@push('styles')
<style>
    .al-page, .al-page :is(input, select, textarea, button) { font-family: 'Inter', system-ui, sans-serif; }
    .al-page.content { max-width: none; width: auto; margin: 0; padding: 28px; }
    .al-kepala, .al-kartu { background: #fff; border: 1px solid #EEE2DC; border-radius: 20px; }
    .al-kepala { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; box-sizing: border-box; min-height: 118px; padding: 30px 34px; margin-bottom: 16px; }
    .al-page .al-kepala h1 { margin: 0; font-family: 'Gelasio', Georgia, serif !important; font-size: 32px; font-weight: 700; line-height: 1.2; color: #5A2A1A; }
    .al-kepala p { margin: 6px 0 0; color: #6B574D; }
    .al-tombol { display: inline-flex; align-items: center; min-height: 54px; padding: 0 26px; border-radius: 10px; background: #8D3812; color: #fff; font-weight: 600; text-decoration: none; }
    .al-sukses { padding: 12px 16px; border-radius: 8px; background: #BCF0B0; color: #1F4A1C; }
    .al-kartu { padding: 16px; }

    /* Kotak tabel */
    .al-tabel { overflow-x: auto; border: 1px solid #F5CDB8; border-radius: 12px; }
    .al-page .al-tabel table { width: 100%; margin: 0; border-collapse: collapse; font-size: 14px; color: #3D2B25; }
    .al-page .al-tabel th, .al-page .al-tabel td { padding: 18px 24px; text-align: left; font-weight: 600; border: 0; border-bottom: 1px solid #F8E1D6; }
    .al-page .al-tabel th { background: #FFE5D6; font-size: 12px; font-weight: 700; }
    .al-page .al-tabel tbody tr:nth-child(even) { background: #FFF8F6; }
    .al-page .al-tabel tr > :first-child { width: 80px; text-align: center; }
    .al-page .al-tabel tr > :last-child { text-align: right; white-space: nowrap; }
    .al-page .al-tabel tbody td:first-child { font-weight: 400; }
    .al-page .al-tabel tfoot td { background: #FFDCC8; border-top: 2px solid #C4917A; border-bottom: 0; font-size: 15px; font-weight: 700; }
    .al-page .al-tabel tfoot td:first-child { text-align: left; white-space: nowrap; }

    @media (max-width: 640px) {
        .al-page.content { padding: 14px; }
        .al-kepala { padding: 18px; }
        .al-kartu { padding: 10px; }
        .al-page .al-tabel th, .al-page .al-tabel td { padding: 12px 8px; }
        .al-page .al-tabel tr > :first-child { width: 36px; }
    }
</style>
@endpush

@push('scripts')
<script>
    (async () => {
        const badan = document.getElementById('alBaris');
        const rupiah = n => 'Rp ' + Number(n).toLocaleString('id-ID');
        try {
            const res = await fetch("{{ route('keuangan.alokasi-dana.rekap', [], false) }}", { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error();
            const hasil = await res.json();
            badan.replaceChildren(...hasil.data.sort((a, b) => a.id_bidang - b.id_bidang).map((b, i) => {
                const tr = document.createElement('tr');
                [i + 1, b.nama_bidang, rupiah(b.total_nominal)].forEach(isi => {
                    tr.insertCell().textContent = isi;
                });
                return tr;
            }));
            document.getElementById('alTotal').textContent = rupiah(hasil.total_seluruh_bidang);
        } catch {
            badan.innerHTML = '<tr><td colspan="3" role="alert">Alokasi dana belum bisa dimuat. Muat ulang halaman.</td></tr>';
        }
    })();
</script>
@endpush