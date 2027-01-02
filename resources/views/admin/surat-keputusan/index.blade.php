{{-- T-076 (B-128): formulir pencatatan SK dan daftar SK.
     Data dari SuratKeputusanController (T-075):
     GET  api.surat-keputusan.index -> { data: [{ id_surat_keputusan, nomor_sk, tanggal, perihal, status_penetapan }] }
     POST api.surat-keputusan.store -> 201 { pesan } | 422 { errors } --}}
@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Surat Keputusan')

@push('styles')
<style>
    /* pk-sk-rapi: samakan dengan Ubah Templat Laporan */
    .sk-page [hidden] { display: none !important; }
    .sk-page .bidang-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
    .sk-page .sk-kembali { display: inline-flex; align-items: center; width: auto; white-space: nowrap; text-decoration: none; } /* pk-sk-kembali */
    .sk-page .akun-form + .akun-form { margin-top: 16px; }
    .sk-page .akun-form-judul { flex-wrap: wrap; align-items: center; gap: 10px; }
    .sk-page .pk-judul-wrap .akun-hint { margin: 4px 0 0 24px; }
    .sk-page .akun-input input[type="text"] { padding-left: 16px; }
    .sk-page .akun-input select,
    .sk-page .akun-input input[type="date"] { width: 100%; box-sizing: border-box; min-height: 52px; padding: 0 16px; font: inherit; color: inherit; background: #fff; border: 1px solid #e6d6cc; border-radius: 10px; }
    .sk-page .akun-input [aria-invalid="true"] { border-color: #b42318; }
    .sk-page .sk-galat { margin: 6px 0 0; font-size: 13px; color: #b42318; }
    .sk-page .akun-form-aksi { justify-content: flex-end; }
    .sk-page .sk-pesan { margin: 0 0 14px; padding: 12px 16px; color: #20491a; background: #e8f3e5; border: 1px solid #b9d9b2; border-radius: 10px; }
    .sk-page .sk-pesan.galat { color: #8d3812; background: #fdf1ea; border-color: #f1d5c7; }
    .sk-page .sk-cari { width: 280px; max-width: 100%; height: 42px; padding: 0 14px; box-sizing: border-box; font: inherit; color: inherit; background: #fff; border: 1px solid #e6d6cc; border-radius: 10px; }
    .sk-page .sk-cari:focus { outline: 2px solid #c2653d; outline-offset: 1px; }
    .sk-page .sk-tabel-wrap { overflow-x: auto; }
    .sk-page .sk-tabel { width: 100%; min-width: 640px; }
    .sk-page .sk-kosong { padding: 28px 12px; text-align: center; color: #75665c; }
    @media (max-width: 640px) {
        .sk-page .sk-cari { width: 100%; }
        .sk-page .akun-form-aksi .akun-btn-simpan { width: 100%; }
    }
</style>
@endpush

@section('content')
    @php($bolehCatat = auth()->user()->peran?->nama_peran === 'Admin')
    <div class="content akun-page sk-page">
        <div class="kartu-besar">
            @include('partials.kartu-besar')
            <div class="bidang-header-card">
                <div class="bidang-header">
                    <div>
                        <h1>Surat Keputusan</h1>
                        <p>{{ $bolehCatat ? 'Catat surat keputusan (SK) dan lihat daftar pencatatannya.' : 'Lihat dan cari surat keputusan (SK) organisasi.' }}</p>
                    </div>
                    @if (\App\Http\Middleware\AksesPersuratan::boleh(auth()->user()))
                        <a href="{{ route('surat.index') }}" class="akun-btn-simpan sk-kembali">&larr; Kembali ke Daftar Surat</a>
                    @endif
                </div>
            </div>

            <div class="sk-pesan" id="skPesan" role="status" hidden></div>

            @if ($bolehCatat)
            <form id="skForm" method="POST" action="{{ route('api.surat-keputusan.store') }}" class="akun-form pk-form" novalidate>
                @csrf
                <div class="akun-form-judul">
                    <div class="pk-judul-wrap">
                        <h2><i></i> Catat SK Baru</h2>
                        <p class="akun-hint">Isi nomor, tanggal, perihal, dan penetapan SK.</p>
                    </div>
                    <span>* Kolom wajib diisi</span>
                </div>

                <div class="akun-baris">
                    <div class="akun-field">
                        <label for="nomor_sk">Nomor SK <em>*</em></label>
                        <div class="akun-input">
                            <input type="text" id="nomor_sk" name="nomor_sk" maxlength="100" required>
                        </div>
                        <p class="sk-galat" data-galat="nomor_sk" hidden></p>
                    </div>
                    <div class="akun-field">
                        <label for="tanggal">Tanggal <em>*</em></label>
                        <div class="akun-input">
                            <input type="date" id="tanggal" name="tanggal" required>
                        </div>
                        <p class="sk-galat" data-galat="tanggal" hidden></p>
                    </div>
                </div>

                <div class="akun-baris">
                    <div class="akun-field">
                        <label for="perihal">Perihal <em>*</em></label>
                        <div class="akun-input">
                            <input type="text" id="perihal" name="perihal" maxlength="255" required>
                        </div>
                        <p class="sk-galat" data-galat="perihal" hidden></p>
                    </div>
                    <div class="akun-field">
                        <label for="status_penetapan">Penetapan <em>*</em></label>
                        <div class="akun-input">
                            <select id="status_penetapan" name="status_penetapan" required>
                                <option value="">Pilih penetapan</option>
                                <option value="sudah">Sudah</option>
                                <option value="belum">Belum</option>
                                <option value="batal">Batal</option>
                            </select>
                        </div>
                        <p class="sk-galat" data-galat="status_penetapan" hidden></p>
                    </div>
                </div>

                <div class="akun-form-aksi">
                    <button type="submit" class="akun-btn-simpan" id="skSimpan">Simpan SK</button>
                </div>
            </form>
            @endif

            <div class="akun-form pk-form sk-daftar">
                <div class="akun-form-judul">
                    <div class="pk-judul-wrap">
                        <h2><i></i> Daftar SK</h2>
                    </div>
                    <input type="search" class="sk-cari" id="skCari" maxlength="100"
                        placeholder="Cari nomor atau perihal..." aria-label="Cari nomor atau perihal SK">
                </div>
                <div class="sk-tabel-wrap">
                    <table class="akun-tabel sk-tabel">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nomor SK</th>
                                <th>Tanggal</th>
                                <th>Perihal</th>
                                <th>Penetapan</th>
                            </tr>
                        </thead>
                        <tbody id="skBaris" data-sumber="{{ route('api.surat-keputusan.index') }}"></tbody>
                    </table>
                </div>
                <p class="sk-kosong" id="skKosong" aria-live="polite">Memuat data...</p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const LABEL = { sudah: 'Sudah', belum: 'Belum', batal: 'Batal' };

            const form = document.getElementById('skForm');
            const tombol = document.getElementById('skSimpan');
            const pesan = document.getElementById('skPesan');
            const cari = document.getElementById('skCari');
            const tbody = document.getElementById('skBaris');
            const kosong = document.getElementById('skKosong');

            let daftar = [];
            let gagalMuat = false;

                        function tampilPesan(teks, galat = false) {
                pesan.textContent = teks;
                pesan.classList.toggle('galat', galat);
                pesan.setAttribute('role', galat ? 'alert' : 'status');
                pesan.hidden = false;
                pesan.scrollIntoView({ block: 'nearest' });
                clearTimeout(pesan._timer);
                if (!galat) {
                    pesan._timer = setTimeout(() => { pesan.hidden = true; }, 8000);
                }
            }

            function setGalat(nama, teks) {
                const p = form.querySelector(`[data-galat="${nama}"]`);
                if (!p) return;
                p.textContent = teks;
                p.hidden = !teks;
                form.elements[nama].setAttribute('aria-invalid', teks ? 'true' : 'false');
            }

            function bersihkanGalat() {
                ['nomor_sk', 'tanggal', 'perihal', 'status_penetapan'].forEach((n) => setGalat(n, ''));
                pesan.hidden = true;
            }

            function formatTanggal(t) {
                const [y, m, d] = String(t || '').slice(0, 10).split('-');
                return d ? `${d}/${m}/${y}` : '-';
            }

            function gambar() {
                if (gagalMuat) return;

                const kata = cari.value.trim().toLowerCase();
                const hasil = daftar.filter((s) =>
                    `${s.nomor_sk}\n${s.perihal}`.toLowerCase().includes(kata));

                tbody.replaceChildren();
                hasil.forEach((s, i) => {
                    const tr = document.createElement('tr');
                    [i + 1, s.nomor_sk, formatTanggal(s.tanggal), s.perihal,
                        LABEL[s.status_penetapan] || s.status_penetapan]
                    .forEach((isi) => {
                        const td = document.createElement('td');
                        td.textContent = isi;
                        tr.append(td);
                    });
                    tbody.append(tr);
                });

                kosong.textContent = daftar.length ? 'Data tidak ditemukan' : 'Belum ada SK tercatat.';
                kosong.hidden = hasil.length > 0;
            }

            async function muat() {
                try {
                    const res = await fetch(tbody.dataset.sumber, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    daftar = (await res.json()).data || [];
                    gagalMuat = false;
                    gambar();
                } catch (e) {
                    gagalMuat = true;
                    tbody.replaceChildren();
                    kosong.textContent = 'Daftar SK gagal dimuat. Muat ulang halaman.';
                    kosong.hidden = false;
                }
            }

            // Form hanya ada untuk Admin.
            form?.addEventListener('submit', async (e) => {
                e.preventDefault();
                bersihkanGalat();
                tombol.disabled = true;
                tombol.textContent = 'Menyimpan...';

                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                        body: new FormData(form),
                    });
                    const body = await res.json().catch(() => ({}));

                    if (res.status === 201) {
                        form.reset();
                        cari.value = '';
                        tampilPesan(body.pesan || 'SK berhasil disimpan.');
                        await muat();
                    } else if (res.status === 422) {
                        Object.entries(body.errors || {}).forEach(([nama, isi]) => setGalat(nama, isi[0]));
                        form.querySelector('[aria-invalid="true"]')?.focus();
                    } else if (res.status === 401 || res.status === 419) {
                        tampilPesan('Sesi berakhir. Muat ulang halaman lalu coba lagi.', true);
                    } else if (res.status === 403) {
                        tampilPesan('Anda tidak memiliki akses untuk mencatat SK.', true);
                    } else {
                        tampilPesan(body.pesan || 'Data gagal disimpan. Coba lagi.', true);
                    }
                } catch (err) {
                    tampilPesan('Data gagal disimpan. Periksa koneksi lalu coba lagi.', true);
                } finally {
                    tombol.disabled = false;
                    tombol.textContent = 'Simpan SK';
                }
            });

            cari.addEventListener('input', gambar);
            muat();
        })();
    </script>
@endpush