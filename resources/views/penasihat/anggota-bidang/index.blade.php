@extends('layouts.penasihat')
@section('title', 'Anggota Bidang')

@section('content')
<div class="content akun-page">
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>Anggota Bidang</h1>
                <p>Ringkasan jumlah anggota aktif pada setiap bidang.</p>
            </div>
        </div>
    </div>

    <section class="pa-statistik" aria-label="Jumlah anggota per bidang">
        <div id="pa-status" role="status" aria-live="polite">Memuat data bidang...</div>
        <div id="pa-daftar" class="pa-grid" hidden></div>
    </section>
</div>
@endsection

@push('styles')
<style>
    .pa-statistik { margin-top: 22px; }
    .pa-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 230px), 1fr)); gap: 18px; }
    .pa-card { background: #fff; border: 1px solid #e8e5e1; border-radius: 16px; padding: 22px; box-shadow: 0 4px 14px rgba(30,35,30,.04); }
    .pa-card h3 { margin: 0; font-size: 1rem; font-weight: 600; }
    .pa-count { margin-top: 14px; font-size: 2rem; line-height: 1.15; font-weight: 700; color: #a45b36; }
    .pa-label { margin-top: 5px; color: #777; font-size: .9rem; }
    #pa-status { padding: 20px; border-radius: 12px; background: #f8f6f3; color: #65615c; }
    #pa-status.error { background: #fff0ef; color: #9b2c2c; }
</style>
@endpush

@push('scripts')
<script>
(() => {
    const status = document.getElementById('pa-status');
    const daftar = document.getElementById('pa-daftar');

    fetch(@json(route('api.statistik.anggota-per-bidang')), {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin'
    })
    .then(response => {
        if (!response.ok) throw new Error('Gagal mengambil data');
        return response.json();
    })
    .then(payload => {
        const statistik = Array.isArray(payload.statistik) ? payload.statistik : [];
        daftar.replaceChildren();

        statistik.forEach(item => {
            const card = document.createElement('article');
            card.className = 'pa-card';

            const nama = document.createElement('h3');
            nama.textContent = item.nama_bidang ?? 'Bidang tanpa nama';

            const jumlah = document.createElement('div');
            jumlah.className = 'pa-count';
            jumlah.textContent = Number(item.jumlah_anggota ?? 0).toLocaleString('id-ID');

            const label = document.createElement('div');
            label.className = 'pa-label';
            label.textContent = 'Anggota aktif';

            card.append(nama, jumlah, label);
            daftar.append(card);
        });

        daftar.hidden = statistik.length === 0;
        status.hidden = statistik.length > 0;
        status.textContent = statistik.length ? '' : 'Belum ada data bidang.';
    })
    .catch(() => {
        status.textContent = 'Data gagal dimuat. Silakan muat ulang halaman.';
        status.classList.add('error');
    });
})();
</script>
@endpush
