@extends('layouts.bidang')

@section('title', 'Laporan Realisasi')

@push('styles')
<style>
    .lr-pil { background: #d7f0cf; color: #2f5d2a; border-radius: 99px; padding: 4px 12px; font-size: 12px; font-weight: 600; }
    .lr-penuh { grid-column: 1 / -1; }
    .lr-error { display: block; color: #9A421F; font-size: 13px; margin-top: 6px; }
    .lr-drop { border: 2px dashed #d9ccc4; border-radius: 10px; background: #fff9f6; text-align: center; padding: 24px; font-size: 14px; }
    .lr-drop.seret { border-color: #9A421F; background: #fdf0ea; }
    .lr-drop small { display: block; margin-top: 10px; color: #7A6A62; }
    .lr-btn { border-radius: 8px; padding: 10px 18px; font: inherit; font-weight: 600; cursor: pointer; border: 1px solid #2f5d2a; background: #fff; color: #2f5d2a; }
    .lr-btn:disabled { opacity: .6; cursor: wait; }
    .lr-berkas { display: flex; justify-content: space-between; gap: 10px; align-items: center; margin-top: 8px; padding: 10px 14px; border-radius: 8px; background: #f6f1ee; font-size: 13px; overflow-wrap: anywhere; }
    .lr-berkas.gagal { background: #ffdccd; color: #7d2c12; }
    .lr-berkas button { border: 0; background: none; font-size: 20px; cursor: pointer; color: inherit; }
    .lr-sukses { background: #d7f0cf; color: #2f5d2a; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; font-weight: 600; }
    .lr table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .lr-lihat { border: 0; background: none; color: #2f5d2a; font-weight: 700; cursor: pointer; padding: 0; }
    .lr dialog { margin: auto; border: 0; border-radius: 12px; padding: 20px; width: min(560px, calc(100% - 32px)); max-height: calc(100vh - 32px); box-sizing: border-box; }
    .lr dialog::backdrop { background: rgba(60, 40, 30, .45); }
    .lr-foto { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; margin: 8px 0 16px; }
    .lr-foto img { width: 100%; height: 100px; object-fit: cover; border-radius: 8px; }

    .lr .hanya-galat { display: none; } .lr.galat .hanya-galat { display: inline-block; } .lr.galat .hanya-normal { display: none; }
    .lr-kunci { position: relative; }
    .lr-kunci svg { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); }
    .lr svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; flex: none; vertical-align: middle; }
    .lr-awan { display: inline-flex; width: 40px; height: 40px; border-radius: 50%; background: #ffdccd; color: #9A421F; align-items: center; justify-content: center; }
    .lr-drop p { margin: 10px 0; }
    .lr-error:not(:empty)::before { content: "ⓘ "; }
    .lr-berkas { justify-content: flex-start; border: 1px solid #f4b89a; }
    .lr-berkas span { flex: 1; }
    .lr-sukses:not([hidden]) { display: flex; gap: 10px; align-items: center; border: 1px solid #9fd090; }
    .lr dialog { padding: 0; overflow: auto; border-top: 5px solid; border-image: repeating-linear-gradient(90deg,#2f5d2a 0 14px,#f4b89a 14px 22px,#9A421F 22px 36px) 5; }
    .lr .d-kepala { padding: 16px 20px; border-bottom: 1px solid #eaded6; }
    .lr .d-badan { padding: 16px 20px; font-size: 14px; line-height: 1.6; }
    .lr .d-info { display: grid; grid-template-columns: repeat(3,1fr); gap: 10px; background: #fdf0ea; border: 1px solid #f0d9cd; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; }
    .lr .d-info small { display: block; text-transform: uppercase; font-size: 11px; color: #7A6A62; }
    .lr .d-kaki { background: #fdf0ea; padding: 12px 20px; text-align: right; margin: 0; }
    .lr h2 { font-family: 'Gelasio', serif; }
    .lr .akun-form-judul h2 { font-family: inherit; }
    .lr .akun-input input, .lr .akun-input textarea { width: 100%; box-sizing: border-box; }
    .lr .akun-input textarea { min-height: 107px; resize: vertical; }
    .lr .akun-input .salah { border-color: #9A421F; }
    .lr-btn.utama { background: #9A421F; border-color: #9A421F; color: #fff; }
    /* isi form dan tabel persis Figma */
    .lr #lrForm .lr-dua { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .lr #lrForm .akun-field label { font-size: 12px; }
    .lr #lrForm .akun-input input { height: 44px; padding: 0 14px; border-radius: 10px; border: 1px solid #d5c8c0; background-color: #fff; }
    .lr #lrForm .akun-input input#bidang { background-color: #fff0ea; padding-right: 42px; }
    .lr #lrForm .akun-input .salah { border-color: #9A421F; }
    .lr #lrForm .akun-form-aksi { border-top: 0; padding-top: 0; justify-content: flex-end; }
    .lr #lrForm #lrSimpan { background: #9A421F !important; border-color: #9A421F !important; color: #fff !important; }
    .lr table.program-table th { background: #fff0ea; text-transform: uppercase; font-size: 12px; padding: 14px 16px; }
    .lr table.program-table td { padding: 18px 16px !important; font-size: 14px !important; border-bottom: 1px solid #eaded6 !important; text-align: left; }
    .lr table.program-table th:last-child, .lr table.program-table td:last-child { text-align: right !important; }
    .lr table.program-table td svg { color: #2f5d2a; margin-right: 4px; }
    .lr .lr-lihat { font-weight: 500; font-size: 14px; }
    .lr table.program-table td:nth-child(2), .lr table.program-table td:nth-child(5) { white-space: nowrap; }
    .lr table.program-table th:nth-child(3) { width: 40% !important; }
    .lr table.program-table th:last-child { width: 60px !important; min-width: 0 !important; }
    .lr table.program-table td.lr-kosong { text-align: center !important; padding: 32px 16px !important; color: #7A6A62; }
    @media (max-width: 640px) {
        .lr #lrForm .lr-dua { grid-template-columns: 1fr; }
        .lr thead { display: none; }
        .lr tr, .lr td { display: block; }
        .lr td { border: 0; padding: 4px 20px; }
        .lr tr { padding: 10px 0; border-bottom: 1px solid #eaded6; }
        .lr td[data-label]::before { content: attr(data-label) ": "; color: #7A6A62; }
    }
</style>
@endpush

@section('content')
<div class="content bidang-page lr">
    <div class="kartu-besar">
    @include('partials.kartu-besar')
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>Laporan Realisasi</h1>
                <p>Formulir ini sama untuk semua bidang.</p>
            </div>
        </div>
    </div>

    <div class="lr-sukses" id="lrSukses" role="status" hidden></div>

    <form class="akun-form pk-form" id="lrForm" novalidate>
        <div class="akun-form-judul">
            <h2><i></i> Isi Laporan Realisasi</h2>
            <span class="lr-pil hanya-galat">Bidang: {{ $namaBidang }}</span>
        </div>
        <div class="lr-dua">
        <div class="akun-field">
                <label for="bidang">Bidang</label>
                <div class="akun-input lr-kunci"><input type="text" id="bidang" value="{{ $namaBidang }}" readonly><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></div>
            </div>
        <div class="akun-field">
                <label for="tanggal">{{ $templat->label_tanggal_kegiatan ?? 'Tanggal' }} <em>*</em></label>
                <div class="akun-input"><input type="date" id="tanggal" name="tanggal"></div>
                <span class="lr-error" data-error="tanggal"></span>
            </div>
        </div>
        <div class="akun-field">
                <label for="penjelasan_singkat">{{ $templat->label_penjelasan_singkat ?? 'Penjelasan Singkat' }} <em>*</em></label>
                <div class="akun-input"><textarea id="penjelasan_singkat" name="penjelasan_singkat" placeholder="Tuliskan ringkasan pelaksanaan kegiatan, jumlah peserta, serta hasil yang dicapai..."></textarea></div>
                <span class="lr-error" data-error="penjelasan_singkat"></span>
            </div>
        <div class="akun-field">
                <label>{{ $templat->label_dokumentasi ?? 'Dokumentasi' }}</label>
                <div class="lr-drop" id="lrDrop">
                    <span class="lr-awan"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 18a4 4 0 0 1-.5-8A6 6 0 0 1 18 9a4.5 4.5 0 0 1-.5 9M12 19v-7m-3 3 3-3 3 3"/></svg></span>
                    <p>Seret foto ke sini atau</p>
                    <button type="button" class="lr-btn" id="lrPilih">Pilih foto</button>
                    <input type="file" id="lrInput" accept=".jpg,.jpeg,.png" multiple hidden>
                    <small>JPG atau PNG, maksimal 5 MB per foto.</small>
                </div>
                <div id="lrBerkas" aria-live="polite"></div>
            </div>
        <div class="akun-form-aksi">
            <button type="submit" class="akun-btn-simpan" id="lrSimpan">Simpan Laporan</button>
        </div>
    </form>
    </div>

    <div class="bidang-card program-daftar-card">
        <div class="program-card-heading lr-kepala">
            <div><h2>Daftar Laporan Realisasi Bidang Saya</h2>
                <p>Laporan realisasi yang sudah tersimpan.</p>
            </div>
            <span class="lr-pil hanya-normal">Bidang {{ $namaBidang }}</span><span class="hanya-galat">{{ $daftar->count() }} Laporan</span></div>
        <div class="bidang-table-wrapper">
        <table class="bidang-table program-table">
            <thead><tr><th>No</th><th>Tanggal</th><th>Penjelasan Singkat</th><th>Dokumentasi</th><th>Diisi Oleh</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($daftar as $item)
                    <tr>
                        <td data-label="No">{{ $loop->iteration }}</td>
                        <td data-label="Tanggal">{{ \Carbon\Carbon::parse($item->tanggal)->locale('id')->translatedFormat('j F Y') }}</td>
                        <td data-label="Penjelasan">{{ \Illuminate\Support\Str::limit($item->penjelasan_singkat, 60) }}</td>
                        <td data-label="Dokumentasi"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="7" y="3" width="14" height="14" rx="2"/><path d="M3 7v12a2 2 0 0 0 2 2h12M9 14l3-4 2 2.500 1.500-2L19 14"/></svg> {{ $item->jumlah_foto }} foto</td>
                        <td data-label="Diisi oleh">{{ $item->pengisi ?? '-' }}</td>
                        <td><button type="button" class="lr-lihat" data-id="{{ $item->id_laporan_realisasi }}" data-pengisi="{{ $item->pengisi ?? '-' }}">Lihat</button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="lr-kosong">Belum ada laporan realisasi. Isi formulir di atas untuk menambahkan.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>

    <dialog id="lrDetail">
        <div class="d-kepala"><h2>Laporan Realisasi</h2></div>
        <div class="d-badan">
            <div class="d-info">
                <div><small>Bidang</small><strong>{{ $namaBidang }}</strong></div>
                <div><small>Tanggal</small><strong id="dTanggal"></strong></div>
                <div><small>Diisi oleh</small><strong id="dPengisi"></strong></div>
            </div>
            <strong>Penjelasan Singkat</strong>
            <p id="dIsi" style="white-space:pre-line"></p>
            <strong>Dokumentasi Kegiatan</strong>
            <div class="lr-foto" id="dFoto"></div>
        </div>
        <form method="dialog" class="d-kaki"><button class="lr-btn utama">Tutup</button></form>
    </dialog>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const api = @json(route('api.laporan-realisasi.index'));
    const token = @json(csrf_token());
    const $ = (id) => document.getElementById(id);
    const form = $('lrForm'), tombol = $('lrSimpan');
    const wajib = { tanggal: 'Tanggal wajib diisi.', penjelasan_singkat: 'Penjelasan singkat wajib diisi.' };
    let berkas = [], idTersimpan = null;

    const tandai = () => document.querySelector('.lr').classList.toggle('galat', !!(form.querySelector('.salah') || berkas.some((b) => b.galat)));

    const pesan = (nama, teks) => {
        form.querySelector(`[data-error="${nama}"]`).textContent = teks;
        $(nama).classList.toggle('salah', !!teks);
        tandai();
    };

    function gambarBerkas() {
        $('lrBerkas').replaceChildren(...berkas.map((b, i) => {
            const baris = document.createElement('div');
            baris.className = 'lr-berkas' + (b.galat ? ' gagal' : '');
            const teks = document.createElement('span');
            teks.textContent = b.file.name + (b.galat ? ' - ' + b.galat : '');
            const hapus = document.createElement('button');
            hapus.type = 'button';
            hapus.textContent = '×';
            hapus.setAttribute('aria-label', 'Hapus ' + b.file.name);
            hapus.onclick = () => { berkas.splice(i, 1); gambarBerkas(); };
            baris.append(teks, hapus);
            const ikon = b.galat
                ? '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/>'
                : '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="1.5"/><path d="m21 15-5-5L5 21"/>';
            baris.insertAdjacentHTML('afterbegin', `<svg viewBox="0 0 24 24" aria-hidden="true">${ikon}</svg>`);
            return baris;
        }));
        tandai();
    }

    function tambah(daftar) {
        for (const file of daftar) {
            let galat = '';
            if (!/\.(jpe?g|png)$/i.test(file.name)) galat = 'Hanya foto JPG atau PNG yang diterima.';
            else if (file.size > 5 * 1024 * 1024) galat = 'Ukuran foto melebihi 5 MB.';
            berkas.push({ file, galat });
        }
        gambarBerkas();
    }

    $('lrPilih').onclick = () => $('lrInput').click();
    $('lrInput').onchange = (e) => { tambah(e.target.files); e.target.value = ''; };
    ['dragover', 'dragleave', 'drop'].forEach((jenis) => $('lrDrop').addEventListener(jenis, (e) => {
        e.preventDefault();
        $('lrDrop').classList.toggle('seret', jenis === 'dragover');
        if (jenis === 'drop') tambah(e.dataTransfer.files);
    }));

    const kirim = (url, body) => fetch(url, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token }, body });

    function selesai() {
        sessionStorage.setItem('lrSukses', 'Laporan realisasi berhasil disimpan.');
        location.reload();
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        let sah = true;
        for (const [nama, teks] of Object.entries(wajib)) {
            const kosong = !$(nama).value.trim();
            pesan(nama, kosong ? teks : '');
            if (kosong) sah = false;
        }
        if (!sah) return;

        tombol.disabled = true;
        try {
            if (!idTersimpan) {
                const isian = new FormData(form);
                // Figma tidak punya kolom judul, tetapi backend mewajibkannya
                isian.append('judul_kegiatan', $('penjelasan_singkat').value.trim().split('\n')[0].slice(0, 100));
                const res = await kirim(api, isian);
                const json = await res.json();
                if (!res.ok) {
                    if (json.errors) Object.entries(json.errors).forEach(([n, t]) => wajib[n] && pesan(n, t[0]));
                    else alert(json.message || 'Laporan gagal disimpan.');
                    return;
                }
                idTersimpan = json.data.id_laporan_realisasi;
                Object.keys(wajib).forEach((n) => $(n).readOnly = true);
            }

            const gagal = berkas.filter((b) => b.galat);
            for (const b of berkas.filter((x) => !x.galat)) {
                const data = new FormData();
                data.append('foto', b.file);
                const res = await kirim(`${api}/${idTersimpan}/dokumentasi`, data);
                if (!res.ok) {
                    b.galat = res.status === 422 ? 'Isi berkas bukan foto yang sah.' : 'Gagal diunggah, coba lagi.';
                    gagal.push(b);
                }
            }
            if (!gagal.length) return selesai();

            berkas = gagal;
            gambarBerkas();
            $('lrSukses').textContent = 'Laporan tersimpan, tetapi ada foto yang gagal. Hapus atau ganti foto tersebut, lalu klik tombol di bawah.';
            $('lrSukses').hidden = false;
            tombol.textContent = 'Lanjutkan unggah foto';
        } catch (err) {
            alert('Koneksi bermasalah. Coba lagi.');
        } finally {
            tombol.disabled = false;
        }
    });

    document.querySelectorAll('.lr-lihat').forEach((t) => t.onclick = async () => {
        const res = await fetch(`${api}/${t.dataset.id}`, { headers: { Accept: 'application/json' } });
        if (!res.ok) return alert('Detail tidak dapat dibuka.');
        const { data, dokumentasi } = await res.json();
        $('dTanggal').textContent = new Date(data.tanggal).toLocaleDateString('id-ID', { dateStyle: 'long' });
        $('dPengisi').textContent = t.dataset.pengisi;
        $('dIsi').textContent = data.penjelasan_singkat;
        $('dFoto').replaceChildren(...dokumentasi.map((f) => {
            const img = document.createElement('img');
            img.src = `${api}/${data.id_laporan_realisasi}/dokumentasi/${f.id_dokumentasi_realisasi}`;
            img.alt = f.nama_file_asli;
            return img;
        }));
        $('lrDetail').showModal();
    });

    const sukses = sessionStorage.getItem('lrSukses');
    if (sukses) {
        $('lrSukses').textContent = sukses;
        $('lrSukses').hidden = false;
        sessionStorage.removeItem('lrSukses');
    }
})();
</script>
@endpush