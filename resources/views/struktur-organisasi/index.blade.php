@extends($layout)

@section('title', 'Struktur Organisasi')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/struktur-organisasi.css') }}?v={{ filemtime(public_path('css/struktur-organisasi.css')) }}">

    <section class="struktur-page">
        <header class="struktur-header">
            <div>
                <span class="struktur-eyebrow">DWP Kementerian Keuangan</span>
                <h1>Struktur Organisasi</h1>
                <p>Hierarki kepengurusan dan bidang organisasi</p>
            </div>
        </header>

        <div id="struktur-status" class="struktur-status" role="status" aria-live="polite">
            Memuat struktur organisasi...
        </div>

        <div id="struktur-bagan" class="struktur-bagan" hidden>
            <section class="struktur-level struktur-level-utama">
                <article class="struktur-node struktur-node-ketua" id="struktur-ketua"></article>
            </section>

            <div class="struktur-connector" aria-hidden="true"></div>

            <section class="struktur-level struktur-level-wakil" id="struktur-wakil"></section>

            <div class="struktur-connector" aria-hidden="true"></div>

            <section class="struktur-level struktur-level-tetap" id="struktur-tetap"></section>

            <div class="struktur-connector" aria-hidden="true"></div>

            <section class="struktur-level struktur-level-bidang">
                <div class="struktur-section-heading">
                    <h2>Bidang Organisasi</h2>
                    <p>Bidang yang mendukung program dan kegiatan organisasi</p>
                </div>
                <div class="struktur-grid" id="struktur-bidang"></div>
            </section>
        </div>

        <noscript>
            <p class="struktur-status struktur-error">Halaman ini memerlukan JavaScript untuk menampilkan bagan organisasi.</p>
        </noscript>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const endpoint = @json(route('api.struktur-organisasi'));
    const statusEl = document.getElementById('struktur-status');
    const baganEl = document.getElementById('struktur-bagan');

    function buatNode(jabatan, nama, kelas = '') {
        const article = document.createElement('article');
        article.className = `struktur-node ${kelas}`.trim();

        const jabatanEl = document.createElement('span');
        jabatanEl.className = 'struktur-node-jabatan';
        jabatanEl.textContent = jabatan || 'Jabatan';

        const namaEl = document.createElement('strong');
        namaEl.className = 'struktur-node-nama';
        namaEl.textContent = nama || 'Belum diisi';

        article.append(jabatanEl, namaEl);
        return article;
    }

    function buatBidang(nama) {
        const card = document.createElement('article');
        card.className = 'struktur-node struktur-node-bidang';
        const title = document.createElement('strong');
        title.className = 'struktur-node-nama';
        title.textContent = nama || 'Bidang';
        card.append(title);
        return card;
    }

    async function muatStruktur() {
        try {
            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin'
            });

            if (!response.ok) throw new Error('Gagal mengambil data struktur organisasi.');

            const result = await response.json();
            const data = result.data;

            document.getElementById('struktur-ketua').replaceWith(
                buatNode(data.ketua_dwp?.jabatan, data.ketua_dwp?.nama, 'struktur-node-ketua')
            );

            const wakilEl = document.getElementById('struktur-wakil');
            (data.wakil_ketua_dwp || []).forEach(wakil => {
                wakilEl.append(buatNode(wakil.jabatan, wakil.nama, 'struktur-node-wakil'));
            });
            if (!wakilEl.children.length) {
                wakilEl.append(buatNode('Wakil Ketua', null, 'struktur-node-wakil'));
            }

            const tetapEl = document.getElementById('struktur-tetap');
            tetapEl.append(
                buatNode('Sekretariat', data.sekretariat?.nama, 'struktur-node-tetap'),
                buatNode('Bendahara', data.bendahara?.nama, 'struktur-node-tetap')
            );

            const bidangEl = document.getElementById('struktur-bidang');
            (data.bidang || []).forEach(bidang => bidangEl.append(buatBidang(bidang.nama)));

            statusEl.hidden = true;
            baganEl.hidden = false;
        } catch (error) {
            statusEl.textContent = 'Struktur organisasi belum dapat dimuat. Silakan muat ulang halaman.';
            statusEl.classList.add('struktur-error');
        }
    }

    muatStruktur();
})();
</script>
@endpush
