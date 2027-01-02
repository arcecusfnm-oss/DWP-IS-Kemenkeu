@extends($layout)

@section('title', 'Struktur Organisasi')

@section('content')
<link rel="stylesheet" href="{{ asset('css/struktur-organisasi.css') }}?v={{ filemtime(public_path('css/struktur-organisasi.css')) }}">
<link rel="stylesheet" href="{{ asset('css/struktur-pohon.css') }}?v={{ filemtime(public_path('css/struktur-pohon.css')) }}">

<div class="content bidang-page struktur-content">
    <section class="struktur-page">
        <div class="sp-panel">
        <header class="bidang-header-card struktur-header-card">
            <div class="bidang-header struktur-header">
                <div>
                    <h1>Struktur Organisasi</h1>
                    <p>DWP Kemenkeu - Masa Bakti 2026/2027</p>
                </div>
            </div>
        </header>

        <div id="struktur-status" class="struktur-status" role="status" aria-live="polite">
            Memuat struktur organisasi...
        </div>

        <h2 class="sp-sr-only">Bidang Organisasi</h2>

        <div class="sp-scroll">
            <div id="struktur-bagan" class="sp-tree" hidden>
                <section id="struktur-penasihat" class="sp-row-top"></section>
                <div class="sp-vline" aria-hidden="true"></div>
                <section id="struktur-ketua" class="sp-row-top"></section>
                <div class="sp-vline" aria-hidden="true"></div>
                <section id="struktur-wakil" class="sp-wakil-row"></section>
                <section id="struktur-tanpa-wakil" class="sp-col" style="width:100%;margin-top:28px;" hidden></section>
            </div>
        </div>
        </div>

        <noscript>
            <p class="struktur-status struktur-error">Halaman ini memerlukan JavaScript untuk menampilkan bagan organisasi.</p>
        </noscript>
    </section>
</div>

<div class="sp-overlay" id="struktur-overlay" hidden></div>

<aside class="sp-drawer" id="struktur-drawer"
       role="dialog" aria-modal="true" aria-labelledby="struktur-detail-title"
       aria-hidden="true" inert hidden>
    <div class="sp-d-header">
        <div>
            <h2 id="struktur-detail-title">Detail Jabatan</h2>
            <p id="struktur-detail-sub">Informasi jabatan dan kepengurusan</p>
        </div>
        <button type="button" class="sp-d-close" id="struktur-drawer-close" aria-label="Tutup detail">&times;</button>
    </div>
    <div class="sp-d-body" id="struktur-detail-body"></div>
    <div class="sp-d-footer">
        <button type="button" class="sp-d-done" id="struktur-drawer-done">Selesai</button>
    </div>
</aside>
@endsection

@push('scripts')
<script>
(() => {
    const endpoint = @json(route('api.struktur-organisasi'));

    // Ubah di sini kalau masa bakti berganti.
    const MASA_BAKTI = '2026-2027';

    const IKON = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9zm0 2c-4 0-8 2-8 5v2h16v-2c0-3-4-5-8-5z"/></svg>';

    const statusEl = document.getElementById('struktur-status');
    const baganEl = document.getElementById('struktur-bagan');
    const drawer = document.getElementById('struktur-drawer');
    const overlay = document.getElementById('struktur-overlay');
    const closeButton = document.getElementById('struktur-drawer-close');
    const doneButton = document.getElementById('struktur-drawer-done');
    const titleEl = document.getElementById('struktur-detail-title');
    const subEl = document.getElementById('struktur-detail-sub');
    const bodyEl = document.getElementById('struktur-detail-body');
    let pemicuDrawer = null;

    function elemen(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = text;
        return node;
    }

    function inisial(nama) {
        if (!nama) return '—';
        const semua = nama.trim().split(/\s+/);
        const inti = semua.filter(k => !/^(ny|bu|dr|hj)\.?$/i.test(k));
        return (inti.length ? inti : semua).slice(0, 2).map(k => k[0]).join('').toUpperCase();
    }

    function pill(teks, warna, sub) {
        const wrap = elemen('span', 'sp-pill-wrap');
        const p = elemen('span', 'sp-pill sp-pill--' + warna, teks);
        if (sub) p.append(elemen('small', '', sub));
        wrap.append(p);
        return wrap;
    }

    function bukaDetail(d, pemicu) {
        pemicuDrawer = pemicu;
        titleEl.textContent = d.judul;
        subEl.textContent = d.sub || 'Informasi jabatan dan kepengurusan';
        bodyEl.replaceChildren();

        const profil = elemen('div', 'sp-d-profile');
        profil.append(elemen('span', 'sp-d-initial', inisial(d.nama)));
        const who = elemen('div', 'sp-d-who');
        who.append(
            elemen('strong', 'sp-d-name' + (d.nama ? '' : ' is-vacant'), d.nama || 'Belum ditetapkan'),
            elemen('span', 'sp-pill sp-pill--' + d.pillWarna, d.pill)
        );
        profil.append(who);
        bodyEl.append(profil);

        d.rows.forEach(([label, nilai]) => {
            const f = elemen('div', 'sp-d-field');
            f.append(elemen('span', 'sp-d-label', label), elemen('strong', 'sp-d-value', nilai));
            bodyEl.append(f);
        });

        if (d.total !== undefined && d.total !== null) {
            const t = elemen('div', 'sp-d-total');
            t.append(elemen('span', 'sp-d-label', 'Total Anggota'),
                     elemen('span', 'sp-d-badge', d.total + ' anggota'));
            bodyEl.append(t);
        }

        bodyEl.append(elemen('div', 'sp-d-note', 'Data pribadi anggota tidak ditampilkan pada halaman ini.'));

        overlay.hidden = false;
        drawer.hidden = false;
        drawer.inert = false;
        drawer.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(() => {
            overlay.classList.add('is-visible');
            drawer.classList.add('is-open');
            closeButton.focus();
        });
        document.body.classList.add('sp-lock');
    }

    function tutupDetail() {
        drawer.classList.remove('is-open');
        overlay.classList.remove('is-visible');
        drawer.setAttribute('aria-hidden', 'true');
        drawer.inert = true;
        document.body.classList.remove('sp-lock');
        window.setTimeout(() => {
            drawer.hidden = true;
            overlay.hidden = true;
            if (pemicuDrawer && document.contains(pemicuDrawer)) pemicuDrawer.focus();
        }, 230);
    }

    closeButton.addEventListener('click', tutupDetail);
    doneButton.addEventListener('click', tutupDetail);
    overlay.addEventListener('click', tutupDetail);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && drawer.classList.contains('is-open')) tutupDetail();
    });

    function baris(terisi, jabatan, tambahan = []) {
        return [['Jabatan', jabatan], ...(terisi ? [['Masa Bakti', MASA_BAKTI]] : []), ...tambahan];
    }

    function kartu(o) {
        const terisi = Boolean(o.nama);
        const tombol = elemen('button', 'sp-card ' + (o.kelas || ''));
        tombol.type = 'button';

        if (o.label) tombol.append(elemen('span', 'sp-card-label', o.label));
        if (o.pill) tombol.append(pill(o.pill, o.pillWarna, o.sub === undefined ? 'DWP Kemenkeu' : o.sub));

        const orang = elemen('span', 'sp-person');
        const av = elemen('span', 'sp-avatar sp-avatar--' + o.avatar);
        av.innerHTML = IKON;
        orang.append(av, elemen('strong', 'sp-name' + (terisi ? '' : ' is-vacant'), o.nama || 'Belum ditetapkan'));
        tombol.append(orang);

        const foot = elemen('span', 'sp-foot');
        if (terisi) foot.append(elemen('span', '', 'Masa Bakti: ' + MASA_BAKTI));
        foot.append(elemen('span', 'sp-lihat', 'Lihat'));
        tombol.append(foot);

        tombol.addEventListener('click', () => bukaDetail({
            judul: o.detail.judul,
            nama: o.nama || null,
            pill: o.detail.pill,
            pillWarna: o.detail.pillWarna,
            rows: o.detail.rows,
            total: o.detail.total
        }, tombol));

        return tombol;
    }

    function buatBidang(g, wakil) {
        const box = elemen('section', 'sp-bidang');
        box.append(pill(g.nama, 'purple', 'DWP Kemenkeu'));

        if (g.punyaKetua) {
            const terisi = Boolean(g.ketua);
            box.append(kartu({
                label: 'Ketua Bidang', avatar: 'purple', nama: g.ketua,
                detail: {
                    judul: 'Detail Ketua Bidang', pill: 'Ketua Bidang', pillWarna: 'purple',
                    rows: terisi
                        ? [['Nama Bidang', g.nama], ['Ketua Bidang', g.ketua],
                           ['Wakil Ketua', wakil.jabatan || 'Wakil Ketua'], ['Masa Bakti', MASA_BAKTI]]
                        : [['Jabatan', 'Ketua Bidang'], ['Nama Bidang', g.nama]],
                    total: terisi ? g.total : null
                }
            }));
        }

        g.wakilBidang.forEach(nama => {
            box.append(kartu({
                label: 'Wakil Ketua Bidang', avatar: 'purple', nama,
                detail: {
                    judul: 'Detail Wakil Ketua Bidang', pill: 'Wakil Ketua Bidang', pillWarna: 'purple',
                    rows: baris(Boolean(nama), 'Wakil Ketua Bidang', [['Bidang', g.nama]])
                }
            }));
        });

        box.append(pill('Anggota', 'purple', null));

        if (g.anggota.length) {
            const list = elemen('div', 'sp-list');
            g.anggota.forEach(nama => {
                list.append(kartu({
                    avatar: 'purple', nama,
                    detail: {
                        judul: 'Detail Anggota', pill: g.nama, pillWarna: 'purple',
                        rows: [['Bidang', g.nama], ['Masa Bakti', MASA_BAKTI]]
                    }
                }));
            });
            box.append(list);
        } else {
            box.append(elemen('div', 'sp-empty', 'Belum ada anggota'));
        }

        return box;
    }

    // Ketua dan wakil bidang sudah punya kartu sendiri, jadi tidak diulang di daftar anggota.
    function namaAnggota(daftar) {
        return (daftar || [])
            .filter(item => !['Ketua Bidang', 'Wakil Ketua Bidang'].includes(item.jabatan))
            .map(item => item.nama);
    }

    function kelompokTetap(nama, sumber) {
        const s = sumber || {};
        return {
            nama,
            punyaKetua: 'ketua' in s,
            ketua: s.ketua?.nama || null,
            wakilBidang: (s.wakil_ketua || []).map(item => item.nama),
            anggota: namaAnggota(s.anggota),
            total: s.jumlah_anggota ?? 0
        };
    }

    async function muatStruktur() {
        try {
            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin'
            });
            if (!response.ok) throw new Error('Gagal mengambil data struktur organisasi.');

            const result = await response.json();
            const data = result.data || {};

            // Penasihat
            const penasihatEl = document.getElementById('struktur-penasihat');
            (data.penasihat || []).forEach(item => {
                const jabatan = item.jabatan || 'Penasihat';
                penasihatEl.append(kartu({
                    pill: jabatan, pillWarna: 'rose', avatar: 'rose', nama: item.nama,
                    detail: { judul: 'Detail Penasihat', pill: 'Penasihat', pillWarna: 'rose',
                              rows: baris(Boolean(item.nama), jabatan) }
                }));
            });
            if (!penasihatEl.children.length) {
                penasihatEl.append(kartu({
                    pill: 'Penasihat', pillWarna: 'rose', avatar: 'rose', nama: null,
                    detail: { judul: 'Detail Penasihat', pill: 'Penasihat', pillWarna: 'rose',
                              rows: [['Jabatan', 'Penasihat']] }
                }));
            }

            // Ketua DWP
            const ketua = data.ketua_dwp || {};
            const jabatanKetua = ketua.jabatan || 'Ketua DWP';
            document.getElementById('struktur-ketua').append(kartu({
                pill: jabatanKetua, pillWarna: 'rose', avatar: 'rose', nama: ketua.nama,
                detail: { judul: 'Detail Ketua DWP', pill: 'Ketua DWP', pillWarna: 'rose',
                          rows: baris(Boolean(ketua.nama), jabatanKetua) }
            }));

            // Wakil Ketua + bidang di bawahnya
            const wakilList = (data.wakil_ketua_dwp || []).length
                ? data.wakil_ketua_dwp
                : [{ jabatan: 'Wakil Ketua', nama: null }];
            const target = wakilList.map(() => []);

            // Bidang hanya ditaruh di bawah Wakil Ketua yang memang memegangnya.
            // Yang belum dipegang siapa pun dikumpulkan di kolom tersendiri.
            const pilihanWakil = idWakil => wakilList.findIndex(w => idWakil && Number(w.id) === Number(idWakil));
            const tanpaWakil = [];
            const tetap = [['Bendahara', data.bendahara], ['Sekretariat', data.sekretariat]];

            tetap.forEach(([nama, sumber]) => {
                const dipilih = pilihanWakil(sumber?.id_wakil);
                (dipilih >= 0 ? target[dipilih] : tanpaWakil).push(kelompokTetap(nama, sumber));
            });

            (data.bidang || []).forEach(b => {
                const dipilih = pilihanWakil(b.id_wakil);

                (dipilih >= 0 ? target[dipilih] : tanpaWakil).push({
                    nama: b.nama || 'Bidang',
                    punyaKetua: true,
                    ketua: b.ketua?.nama || null,
                    wakilBidang: (b.wakil_ketua || []).map(item => item.nama),
                    anggota: namaAnggota(b.anggota),
                    total: b.jumlah_anggota ?? 0
                });
            });

            const wakilEl = document.getElementById('struktur-wakil');
            wakilList.forEach((w, i) => {
                const jabatan = w.jabatan || 'Wakil Ketua';
                const unit = target[i].map(g => g.nama);
                const col = elemen('div', 'sp-item sp-col');

                col.append(kartu({
                    pill: jabatan, pillWarna: 'yellow', avatar: 'lime', nama: w.nama,
                    detail: {
                        judul: 'Detail Wakil Ketua', pill: jabatan, pillWarna: 'yellow',
                        rows: baris(Boolean(w.nama), jabatan,
                                    unit.length ? [['Unit di Bawah', unit.join(', ')]] : [])
                    }
                }));

                if (target[i].length) {
                    col.append(elemen('div', 'sp-vline sp-vline--sm'));
                    const cabang = elemen('div', 'sp-branch');
                    target[i].forEach(g => {
                        const item = elemen('div', 'sp-item');
                        item.append(buatBidang(g, w));
                        cabang.append(item);
                    });
                    col.append(cabang);
                }
                wakilEl.append(col);
            });

            if (tanpaWakil.length) {
                // Baris sendiri di bawah, supaya bagan tidak melebar.
                const blok = document.getElementById('struktur-tanpa-wakil');
                const cabang = elemen('div', 'sp-branch');
                cabang.style.maxWidth = (tanpaWakil.length * 230) + 'px';
                tanpaWakil.forEach(g => {
                    const item = elemen('div', 'sp-item');
                    item.append(buatBidang(g, { jabatan: 'Belum ada' }));
                    cabang.append(item);
                });
                blok.replaceChildren(
                    pill('Belum ada Wakil Ketua', 'yellow', null),
                    elemen('div', 'sp-vline sp-vline--sm'),
                    cabang
                );
                blok.hidden = false;
            }

            wakilEl.style.gridTemplateColumns =
                target.map(t => 'minmax(0, ' + Math.max(1, t.length) + 'fr)').join(' ');
            const totalKolom = target.reduce((n, t) => n + Math.max(1, t.length), 0);
            baganEl.style.minWidth = Math.max(900, totalKolom * 215, tanpaWakil.length * 215) + 'px';

            statusEl.hidden = true;
            baganEl.hidden = false;
        } catch (error) {
            console.error(error);
            statusEl.textContent = 'Struktur organisasi belum dapat dimuat. Silakan muat ulang halaman.';
            statusEl.classList.add('struktur-error');
        }
    }

    muatStruktur();
})();
</script>
@endpush
