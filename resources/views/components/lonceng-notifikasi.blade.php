{{-- T-009/T-019 (B-114, B-116, US-014): lonceng dan panel notifikasi di header semua peran. --}}
<style>
    .ntf { position: relative; color: var(--ink); }
    .ntf [hidden] { display: none !important; }
    .ntf button { font: inherit; cursor: pointer; }
    .ntf-lonceng { position: relative; display: flex; align-items: center; justify-content: center; width: 44px; height: 44px;
        border: 0; border-radius: 50%; background: transparent; color: var(--coklat-tua); }
    .ntf-lonceng:hover, .ntf-lonceng[aria-expanded="true"] { background: #ffe0d0; }
    .ntf-lonceng:focus-visible { outline: 2px solid #8e3714; outline-offset: 1px; }
    .ntf-angka { position: absolute; top: 3px; right: 1px; min-width: 18px; height: 18px; padding: 0 4px; border-radius: 999px;
        background: #b91c1c; color: #fff; font-size: 10px; font-weight: 700; line-height: 18px; text-align: center; }
    .ntf-panel { position: absolute; top: calc(100% + 12px); right: 0; z-index: 60; width: 400px; overflow: hidden;
        border: 1px solid #f1dfd5; border-radius: 14px; background: #fff; box-shadow: 0 12px 32px rgba(59, 32, 21, .18); text-align: left; }
    .ntf-kepala { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 8px 20px; }
    .ntf-kepala h2 { margin: 0; font-size: 16px; }
    .ntf-teks { min-height: 44px; padding: 0; border: 0; background: none; color: #9a3f1d; font-size: 12px !important; font-weight: 600; }
    .ntf-teks:disabled { color: #9b8b84; cursor: default !important; }
    .ntf-tab { display: flex; padding: 0 20px; border-bottom: 1px solid #f1dfd5; }
    .ntf-tab button { flex: 1; min-height: 40px; border: 0; border-bottom: 2px solid transparent; background: none;
        color: var(--coklat); font-size: 13px !important; font-weight: 600; }
    .ntf-tab button[aria-pressed="true"] { border-bottom-color: #8e3714; color: #8e3714; }
    .ntf-isi { max-height: min(420px, calc(100vh - 220px)); overflow-y: auto; }
    .ntf-item { display: grid; grid-template-columns: 8px 34px minmax(0, 1fr); gap: 0 10px; padding: 12px 18px 6px 14px;
        border-bottom: 1px solid #f6e8e0; }
    .ntf-item.baru { background: #ffe8dd; }
    .ntf-titik { width: 7px; height: 7px; margin-top: 13px; border-radius: 50%; }
    .baru .ntf-titik { background: #a4431c; }
    .ntf-ikon { display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%; background: #f6f2f0; }
    .baru .ntf-ikon { background: #fff; }
    .ntf-ikon svg { width: 17px; height: 17px; }
    .ntf-item p { margin: 0; font-size: 13px; line-height: 1.45; overflow-wrap: anywhere; }
    .ntf-bawah { display: flex; align-items: center; justify-content: space-between; min-height: 36px; color: var(--coklat); font-size: 11px; }
    .ntf-bawah .ntf-teks { min-height: 36px; }
    .ntf-kosong { padding: 44px 20px; color: var(--coklat); font-size: 13px; text-align: center; }
    .ntf-kosong svg { display: block; width: 44px; height: 44px; margin: 0 auto 14px; padding: 11px; border-radius: 50%; background: #f6f2f0; }
    .ntf-lagi { display: block; width: 100%; }
    .ntf-lihat-semua { display: block; padding: 10px 14px; border-top: 1px solid #f1dfd5; color: var(--coklat); text-align: center; text-decoration: none; font-size: 12px; font-weight: 700; }
    .ntf-lihat-semua:hover { background: #fff4ed; text-decoration: underline; }
    @media (max-width: 600px) { .ntf-panel { position: fixed; top: 84px; left: 8px; right: 8px; width: auto; } }
</style>

<div class="ntf" id="ntf">
    <button type="button" class="ntf-lonceng" id="ntfTombol" aria-label="Notifikasi" aria-expanded="false" aria-controls="ntfPanel">
        <x-icon name="bell" :size="24" />
        <span class="ntf-angka" id="ntfAngka" hidden></span>
    </button>

    <div class="ntf-panel" id="ntfPanel" role="dialog" aria-label="Notifikasi" hidden>
        <div class="ntf-kepala">
            <h2>Notifikasi</h2>
            <button type="button" class="ntf-teks" id="ntfSemua" disabled>Tandai semua dibaca</button>
        </div>
        <div class="ntf-tab">
            <button type="button" data-status="belum-dibaca" aria-pressed="true">Belum Dibaca</button>
            <button type="button" data-status="sudah-dibaca" aria-pressed="false">Sudah Dibaca</button>
        </div>
        <a class="ntf-lihat-semua" href="{{ route('notifikasi.halaman') }}">Lihat Semua Notifikasi</a>
        <div class="ntf-isi">
            <div id="ntfDaftar"></div>
            <div class="ntf-kosong" id="ntfKosong" hidden>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M8.5 4.5A6 6 0 0 1 18 9c0 3 .5 5 1.5 6.5M6 8v1c0 4-2 6-2 7h12M10 20h4M3 3l18 18"/></svg>
                <span id="ntfKosongTeks"></span>
            </div>
            <button type="button" class="ntf-teks ntf-lagi" id="ntfLagi" hidden>Muat lagi</button>
        </div>
    </div>
</div>

<script>
    (() => {
        const URL_DAFTAR = "{{ route('notifikasi.index', [], false) }}";
        const URL_JUMLAH = "{{ route('notifikasi.unread-count', [], false) }}";
        const URL_BACA = "{{ route('notifikasi.tandai-dibaca', ['idNotifikasi' => 0], false) }}";
        const TOKEN = "{{ csrf_token() }}";
        const IKON = {
            acara: '<path d="M5 5h14v15H5zM5 10h14M8 3v4M16 3v4"/>',
            laporan: '<path d="M12 4 2.5 20h19zM12 10v4M12 17h.01"/>',
        };
        const el = (id) => document.getElementById(id);
        let status = 'belum-dibaca';
        let halaman = 1;
        let urutan = 0;
        let sibuk = false;

        const ambil = async (url, opsi = {}) => {
            const r = await fetch(url, { ...opsi, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': TOKEN } });
            if (!r.ok) throw new Error(String(r.status));
            return r.json();
        };

        const lalu = (t) => {
            const detik = Math.max(0, (Date.now() - new Date(t)) / 1000);
            if (detik < 60) return 'Baru saja';
            const [n, satuan] = detik < 3600 ? [detik / 60, 'menit'] : detik < 86400 ? [detik / 3600, 'jam'] : [detik / 86400, 'hari'];
            return `${Math.floor(n)} ${satuan} lalu`;
        };

        const tandai = (id) => ambil(URL_BACA.replace('/0/', `/${id}/`), { method: 'PATCH' });

        const jumlah = async () => {
            try {
                const n = (await ambil(URL_JUMLAH)).jumlah_belum_dibaca;
                el('ntfAngka').hidden = n === 0;
                el('ntfAngka').textContent = n > 9 ? '9+' : n;
                el('ntfTombol').setAttribute('aria-label', n ? `Notifikasi, ${n} belum dibaca` : 'Notifikasi');
                el('ntfSemua').disabled = n === 0 || sibuk;
            } catch { /* angka lama dibiarkan */ }
        };

        const item = (d) => {
            const baru = !d.dibaca_pada;
            const kotak = document.createElement('div');
            kotak.className = baru ? 'ntf-item baru' : 'ntf-item';
            const ikon = d.jenis.startsWith('pengingat_laporan') ? IKON.laporan : IKON.acara;
            kotak.innerHTML = `<span class="ntf-titik"></span><span class="ntf-ikon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">${ikon}</svg></span><div><p></p><div class="ntf-bawah"><span></span></div></div>`;
            kotak.querySelector('p').textContent = d.judul; // textContent: data tidak menjadi HTML
            kotak.querySelector('.ntf-bawah span').textContent = lalu(d.dibuat_pada);
            if (baru) {
                const tombol = document.createElement('button');
                tombol.type = 'button';
                tombol.className = 'ntf-teks';
                tombol.textContent = 'Tandai dibaca';
                tombol.addEventListener('click', async () => {
                    tombol.disabled = true;
                    try {
                        await tandai(d.id_notifikasi);
                        await Promise.all([muat(), jumlah()]);
                    } catch {
                        tombol.disabled = false;
                        tombol.textContent = 'Gagal, coba lagi';
                    }
                });
                kotak.querySelector('.ntf-bawah').append(tombol);
            }
            return kotak;
        };

        const kosong = (teks) => {
            el('ntfKosong').hidden = !teks;
            el('ntfKosongTeks').textContent = teks;
        };

        const muat = async () => {
            const nomor = ++urutan;
            try {
                let data = [];
                let total = 0;
                for (let h = 1; h <= halaman; h++) {
                    const hasil = await ambil(`${URL_DAFTAR}?status=${status}&page=${h}`);
                    data = data.concat(hasil.data);
                    total = hasil.total;
                }
                if (nomor !== urutan) return;
                el('ntfDaftar').replaceChildren(...data.map(item));
                el('ntfLagi').hidden = data.length >= total;
                kosong(data.length ? '' : status === 'belum-dibaca' ? 'Belum ada notifikasi' : 'Belum ada notifikasi yang dibaca');
            } catch {
                if (nomor !== urutan) return;
                el('ntfDaftar').replaceChildren();
                el('ntfLagi').hidden = true;
                kosong('Notifikasi belum bisa dimuat.');
            }
        };

        const buka = (ya) => {
            el('ntfPanel').hidden = !ya;
            el('ntfTombol').setAttribute('aria-expanded', String(ya));
            if (ya) { halaman = 1; muat(); jumlah(); }
        };

        el('ntfTombol').addEventListener('click', () => buka(el('ntfPanel').hidden));
        // composedPath tetap benar walau tombol yang diklik sudah dihapus dari daftar.
        document.addEventListener('click', (e) => { if (!e.composedPath().includes(el('ntf'))) buka(false); });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !el('ntfPanel').hidden) { buka(false); el('ntfTombol').focus(); }
        });
        el('ntf').querySelectorAll('[data-status]').forEach((t) => t.addEventListener('click', () => {
            status = t.dataset.status;
            halaman = 1;
            el('ntf').querySelectorAll('[data-status]').forEach((b) => b.setAttribute('aria-pressed', String(b === t)));
            el('ntfDaftar').replaceChildren();
            kosong('');
            muat();
        }));
        el('ntfLagi').addEventListener('click', () => { halaman++; muat(); });

        // Belum ada endpoint "tandai semua", jadi ditandai satu per satu.
        el('ntfSemua').addEventListener('click', async () => {
            sibuk = true;
            el('ntfSemua').disabled = true;
            try {
                for (let putaran = 0; putaran < 20; putaran++) {
                    const { data } = await ambil(`${URL_DAFTAR}?status=belum-dibaca`);
                    if (!data.length) break;
                    for (const d of data) await tandai(d.id_notifikasi);
                }
            } catch { /* daftar di bawah menampilkan yang masih belum dibaca */ }
            sibuk = false;
            halaman = 1;
            await Promise.all([muat(), jumlah()]);
        });

        jumlah();
        setInterval(jumlah, 30000);
    })();
</script>