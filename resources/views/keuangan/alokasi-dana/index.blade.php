{{-- T-121 (B-103, US-184): tabel alokasi dana per bidang dengan baris total di akhir.
     Data dari GET /keuangan/alokasi-dana/rekap (T-120). Akses: Bendahara dan Penasihat.
     Formulir Catat Alokasi Dana (T-116) dapat ditambahkan di atas tabel. --}}
@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Alokasi Dana')

@push('styles')
    <style>
        .alo-kartu { background: #fff; border: 1px solid #f1dfd5; border-radius: 16px; padding: 24px; }
        .alo-kepala h1 { margin: 0; color: var(--coklat-tua); font-family: "Gelasio", serif; font-size: 28px; }
        .alo-kepala p { margin: 8px 0 0; color: var(--coklat); font-size: 14px; line-height: 1.6; }
        .alo-kartu h2 { margin: 0 0 4px; font-size: 18px; color: var(--ink); }
        .alo-sub { margin: 0 0 16px; color: var(--coklat); font-size: 13px; line-height: 1.5; }

        .alo-pesan { padding: 12px 14px; border-radius: 8px; background: #fdecea; color: #8f1d18; font-size: 14px; }
        .alo-pesan button { margin-left: 8px; font-weight: 600; text-decoration: underline; }
        .alo-pesan button:focus-visible { outline: 3px solid #9a3f1d; outline-offset: 1px; }

        .alo-tabel { width: 100%; border-collapse: collapse; font-size: 14px; }
        .alo-tabel :is(th, td) { padding: 14px 12px; text-align: left; overflow-wrap: anywhere; }
        .alo-tabel thead th { background: #fbd9c8; font-size: 12px; }
        .alo-tabel tbody :is(th, td) { border-bottom: 1px solid #f1dfd5; font-weight: 400; }
        .alo-tabel tbody th { font-weight: 600; }
        .alo-tabel .alo-angka { text-align: right; font-variant-numeric: tabular-nums; }
        .alo-tabel td:last-child { white-space: nowrap; overflow-wrap: normal; } /* nominal tidak boleh terpotong */
        .alo-tabel tfoot :is(th, td) { background: #fdf1ea; border-top: 2px solid #e3b9a3; font-weight: 700; }

        @media (max-width: 640px) {
            .content.alo-halaman { padding: 12px; gap: 12px; }
            .alo-kartu { padding: 16px; }
            .alo-kepala h1 { font-size: 23px; }
            .alo-tabel { font-size: 13px; }
            .alo-tabel :is(th, td) { padding: 12px 6px; }
        }
    </style>
@endpush

@section('content')
    <div class="content alo-halaman">
        <div class="alo-kartu alo-kepala">
            <h1>Alokasi Dana</h1>
            <p>Dana yang dialokasikan ke setiap bidang.</p>
        </div>

        <section class="alo-kartu" aria-labelledby="aloJudul">
            <h2 id="aloJudul">Alokasi per Bidang</h2>
            <p class="alo-sub" id="aloKeterangan" role="status">Memuat alokasi…</p>

            <div class="alo-pesan" id="aloPesan" role="alert" hidden></div>

            <table class="alo-tabel" id="aloTabel" hidden>
                <thead>
                    <tr>
                        <th scope="col">Bidang</th>
                        <th scope="col" class="alo-angka">Jumlah alokasi</th>
                        <th scope="col" class="alo-angka">Total nominal</th>
                    </tr>
                </thead>
                <tbody id="aloIsi"></tbody>
                <tfoot>
                    <tr>
                        <th scope="row">Total seluruh bidang</th>
                        <td class="alo-angka" id="aloTotalJumlah"></td>
                        <td class="alo-angka" id="aloTotalNominal"></td>
                    </tr>
                </tfoot>
            </table>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const URL_REKAP = "{{ route('keuangan.alokasi-dana.rekap', [], false) }}";
            const URL_MASUK = "{{ route('login', [], false) }}";

            const el = (id) => document.getElementById(id);
            const buat = (tag, kelas, teks) => {
                const e = document.createElement(tag);
                if (kelas) e.className = kelas;
                e.textContent = teks; // textContent: data tidak pernah menjadi HTML
                return e;
            };

            // Sen hanya ditampilkan bila ada: Rp 1.500.000 atau Rp 1.500.000,75.
            const rupiah = (n) => new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: Number(n) % 1 ? 2 : 0,
                maximumFractionDigits: 2,
            }).format(Number(n));

            const baris = (b) => {
                const tr = document.createElement('tr');
                const bidang = buat('th', '', b.nama_bidang);
                bidang.scope = 'row';
                tr.append(bidang, buat('td', 'alo-angka', b.jumlah_alokasi), buat('td', 'alo-angka', rupiah(b.total_nominal)));
                return tr;
            };

            const muat = async () => {
                el('aloPesan').hidden = true;

                try {
                    const r = await fetch(URL_REKAP, { headers: { Accept: 'application/json' } });
                    if (r.status === 401) {
                        location.href = URL_MASUK;
                        return;
                    }
                    if (!r.ok) throw new Error(String(r.status));
                    const hasil = await r.json();
                    const jumlah = hasil.data.reduce((n, b) => n + b.jumlah_alokasi, 0);

                    el('aloIsi').replaceChildren(...hasil.data.map(baris));
                    el('aloTotalJumlah').textContent = jumlah;
                    el('aloTotalNominal').textContent = rupiah(hasil.total_seluruh_bidang);
                    el('aloKeterangan').textContent = jumlah === 0
                        ? 'Belum ada alokasi dana yang dicatat.'
                        : 'Jumlah seluruh alokasi yang sudah dicatat.';
                    el('aloTabel').hidden = false;
                } catch {
                    el('aloKeterangan').textContent = '';
                    el('aloTabel').hidden = true;
                    el('aloPesan').textContent = 'Alokasi dana belum bisa dimuat.';
                    el('aloPesan').hidden = false;
                    const ulang = buat('button', '', 'Coba lagi');
                    ulang.type = 'button';
                    ulang.addEventListener('click', muat);
                    el('aloPesan').append(ulang);
                }
            };

            muat();
        })();
    </script>
@endpush
