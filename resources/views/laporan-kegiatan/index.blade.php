@extends('layouts.bidang')

@section('title', 'Laporan Kegiatan')

@section('content')
<div class="content bidang-page lk-page">

    <div class="kartu-besar">
    @include('partials.kartu-besar')
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>Laporan Kegiatan</h1>
                <p>Isi laporan kegiatan bidang Anda. Laporan dapat disimpan sebagai Draf walau belum semua kolom terisi.</p>
            </div>
        </div>
    </div>

    <div class="bidang-alert bidang-alert-sukses" id="lkSukses" role="status" @if (! session('sukses')) hidden @endif>{{ session('sukses') }}</div>
    <div class="bidang-alert" id="lkGalat" role="alert" hidden></div>

    <form class="akun-form pk-form" id="lkForm" novalidate
          data-formulir="{{ route('api.laporan-kegiatan.formulir') }}"
          data-daftar="{{ route('api.laporan-kegiatan.index') }}"
          data-simpan="{{ route('api.laporan-kegiatan.store') }}">
        @csrf

        <div class="akun-form-judul">
            <h2><i></i> Isi Laporan Kegiatan</h2>
            <span>* Kegiatan wajib untuk Draf; kolom lain wajib sebelum dikirim</span>
        </div>

        <div class="akun-field" data-field="id_kegiatan">
            <label for="id_kegiatan">Kegiatan <em>*</em></label>
            <div class="akun-input">
                <select id="id_kegiatan" name="id_kegiatan">
                    <option value="">-- Pilih Kegiatan --</option>
                </select>
            </div>
            <p class="akun-hint" id="lkKosongKegiatan" hidden>Belum ada kegiatan pada program kerja bidang Anda yang Disetujui.</p>
            <p class="akun-error" hidden></p>
        </div>

        <div class="akun-field" data-field="judul_kegiatan">
            <div class="lk-label-baris">
                <label for="judul_kegiatan"><span data-label="judul_kegiatan">Judul Kegiatan</span> <em>*</em></label>
                <span class="lk-tanda-kolom" data-tanda="judul_kegiatan">Belum diisi</span>
            </div>
            <div class="akun-input">
                <input type="text" id="judul_kegiatan" name="judul_kegiatan" maxlength="255" placeholder="Masukkan judul laporan kegiatan">
            </div>
            <p class="akun-error" hidden></p>
        </div>

        <div class="akun-field" data-field="tanggal_kegiatan">
            <div class="lk-label-baris">
                <label for="tanggal_kegiatan"><span data-label="tanggal_kegiatan">Tanggal Kegiatan</span> <em>*</em></label>
                <span class="lk-tanda-kolom" data-tanda="tanggal_kegiatan">Belum diisi</span>
            </div>
            <div class="akun-input">
                <input type="date" id="tanggal_kegiatan" name="tanggal_kegiatan">
            </div>
            <p class="akun-error" hidden></p>
        </div>

        <div class="akun-field" data-field="penjelasan_singkat">
            <div class="lk-label-baris">
                <label for="penjelasan_singkat"><span data-label="penjelasan_singkat">Penjelasan Singkat</span> <em>*</em></label>
                <span class="lk-tanda-kolom" data-tanda="penjelasan_singkat">Belum diisi</span>
            </div>
            <div class="akun-input">
                <textarea id="penjelasan_singkat" name="penjelasan_singkat" rows="5" maxlength="2000" placeholder="Tuliskan ringkasan pelaksanaan kegiatan..."></textarea>
            </div>
            <p class="akun-hint" id="lkHitung"></p>
            <p class="akun-error" hidden></p>
        </div>

        <div class="akun-field">
            <label for="lkInputFoto"><span data-label="dokumentasi">Dokumentasi</span></label>
            <div id="lkPratinjau" class="lk-antre-galeri"></div>
            <div class="lk-antre-unggah">
                <input type="file" id="lkInputFoto" accept="image/jpeg,image/png,.jpg,.jpeg,.png" multiple>
            </div>
            <p class="akun-hint">JPG atau PNG, maksimal 5 MB per foto. Foto diunggah otomatis saat Draf disimpan.</p>
            <p class="akun-error" id="lkGalatFoto" hidden></p>
        </div>

        <div class="akun-form-aksi">
            <button type="submit" class="akun-btn-simpan" id="lkSimpan" disabled>Simpan Draf</button>
        </div>
    </form>
    </div>

    <div class="bidang-card program-daftar-card">
        <div class="program-card-heading lk-daftar-head">
            <div>
                <h2>Daftar Laporan Bidang Saya</h2>
                <p>Laporan kegiatan yang sudah tersimpan.</p>
            </div>
            <div class="lk-filter-wrap">
                <select id="lkFilterStatus" class="lk-filter-select" aria-label="Filter Status">
                    <option value="">Semua Status</option>
                    <option value="Draf">Draf</option>
                    <option value="Terkirim">Terkirim</option>
                    <option value="Diperiksa">Diperiksa</option>
                    <option value="Dikembalikan">Dikembalikan</option>
                </select>
            </div>
        </div>

        <div class="bidang-table-wrapper lk-gulir">
            <table class="bidang-table program-table lk-tabel">
                <thead>
                    <tr>
                        <th>JUDUL</th>
                        <th>KEGIATAN</th>
                        <th>TANGGAL</th>
                        <th>PENJELASAN</th>
                        <th>STATUS</th>
                        <th>AKSI</th>
                    </tr>
                </thead>
                <tbody id="lkBaris">
                    <tr><td colspan="6" class="bidang-kosong">Memuat data...</td></tr>
                </tbody>
            </table>
        </div>

        <div class="lk-halaman" id="lkHalaman" hidden>
            <button type="button" id="lkSebelum">‹ Sebelumnya</button>
            <span id="lkInfo"></span>
            <button type="button" id="lkLanjut">Selanjutnya ›</button>
        </div>
    </div>
</div>

{{-- Modal Detail Laporan Mode Baca --}}
<div class="lk-modal-backdrop" id="lkModal" hidden role="dialog" aria-modal="true" aria-labelledby="lkModalJudul">
    <div class="lk-modal-box">
        <div class="lk-modal-header">
            <div>
                <h3 id="lkModalJudul">Detail Laporan Kegiatan</h3>
                <span class="lk-status" id="lkModalStatus"></span>
            </div>
            <button type="button" class="lk-modal-tutup" id="lkModalTutup" aria-label="Tutup">×</button>
        </div>

        <div class="lk-modal-body" id="lkModalBody">
            <p class="bidang-kosong">Memuat detail laporan...</p>
        </div>

        <div class="lk-modal-footer">
            <a href="#" class="lk-btn-ubah" id="lkModalUbah"
               data-dasar="{{ url('/laporan-kegiatan') }}" hidden>Ubah</a>
            <button type="button" class="lk-btn-kirim" id="lkModalBtnKirim" hidden>Kirim ke Sekretariat</button>
            <button type="button" class="lk-btn-kirim" id="lkModalBtnKirimUlang" hidden>Kirim Ulang</button>
            <button type="button" class="lk-btn-tutup" id="lkModalBtnTutup">Tutup</button>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Kirim ke Sekretariat --}}
<div class="lk-modal-backdrop" id="lkModalKirim" hidden role="dialog" aria-modal="true" aria-labelledby="lkKirimJudul">
    <div class="lk-modal-box lk-modal-kirim-box">
        <div class="lk-modal-header">
            <div>
                <h3 id="lkKirimJudul">Kirim Laporan ke Sekretariat</h3>
                <span class="lk-kirim-sub" id="lkKirimSub">Konfirmasi pengiriman laporan kegiatan</span>
            </div>
            <button type="button" class="lk-modal-tutup" id="lkKirimTutup" aria-label="Tutup">×</button>
        </div>

        <div class="lk-modal-body">
            <p class="lk-kirim-teks" id="lkKirimTeks">
                Setelah dikirim, status laporan berubah menjadi <strong>Terkirim</strong> dan tidak dapat diubah kembali kecuali dikembalikan oleh Sekretariat.
            </p>
            <div class="lk-kirim-ringkasan">
                <div><span>Judul Laporan</span><strong id="lkKirimNamaJudul">-</strong></div>
                <div><span>Kegiatan</span><strong id="lkKirimNamaKegiatan">-</strong></div>
                <div><span>Tanggal</span><strong id="lkKirimTanggal">-</strong></div>
            </div>
        </div>

        <div class="lk-modal-footer">
            <button type="button" class="lk-btn-ubah" id="lkKirimBatal">Batal</button>
            <button type="button" class="lk-btn-kirim" id="lkKirimKonfirmasi">Ya, Kirim ke Sekretariat</button>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    #lkFilterStatus {
        appearance: none;
        -webkit-appearance: none;
        background-color: #FCE5D8;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%233B2F2A' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        color: #3B2F2A;
        font: inherit;
        font-size: 14px;
        font-weight: 500;
        padding: 10px 40px 10px 16px;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        min-width: 190px;
        outline: none;
        transition: background-color 0.15s;
    }

    #lkFilterStatus:hover,
    #lkFilterStatus:focus {
        background-color: #FAD8C5;
    }

    .lk-page, .lk-page .kartu-besar, .lk-page .bidang-card { max-width: 100%; box-sizing: border-box; }
    .lk-page .akun-input input,
    .lk-page .akun-input select,
    .lk-page .akun-input textarea { width: 100%; max-width: 100%; box-sizing: border-box; }
    .lk-page .akun-input select { text-overflow: ellipsis; }

    /* Penanda Kolom Belum Lengkap pada Form */
    .lk-label-baris {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 6px;
    }
    .lk-label-baris label { margin-bottom: 0; }
    .lk-tanda-kolom {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        font-size: 11px;
        font-weight: 600;
        border-radius: 999px;
        background: #fef3c4;
        border: 1px solid #f7df86;
        color: #8a5a00;
        white-space: nowrap;
    }
    .lk-tanda-kolom.is-terisi {
        background: #e6f4ea;
        border-color: #b7dfc2;
        color: #1f5c1a;
    }

    /* Penanda Sel & Status Belum Lengkap pada Tabel */
    .lk-gulir { width: 100%; max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .lk-aksi-grup { display: inline-flex; align-items: center; gap: 6px; flex-wrap: nowrap; }
    .lk-sel-kosong {
        display: inline-block;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 600;
        color: #9a4a12;
        background: #fdebd8;
        border: 1px dashed #e8a23c;
        border-radius: 6px;
        white-space: nowrap;
    }
    .lk-status-kolom { display: flex; flex-direction: column; align-items: flex-start; gap: 4px; }
    .lk-status-baris { display: inline-flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    .lk-badge-baru {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.02em;
        color: #fff;
        background: #C8643B;
        border-radius: 999px;
        white-space: nowrap;
    }
    .lk-kurang-tag {
        display: inline-block;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 600;
        color: #9a4a12;
        background: #fff5eb;
        border: 1px solid #f7cfa6;
        border-radius: 6px;
        line-height: 1.35;
    }
    .lk-peringatan-draf {
        padding: 10px 12px;
        font-size: 12px;
        line-height: 1.5;
        color: #8a5a00;
        background: #fef9e6;
        border: 1px solid #f7df86;
        border-radius: 10px;
    }

    /* Label Status */
    .lk-status {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 600;
        border-radius: 999px;
        border: 1px solid #d9c8bc;
        background: #f6efe9;
        color: #5b463c;
        white-space: nowrap;
    }
    .lk-status[data-status="Draf"] { background: #fef3c4; border-color: #f7df86; color: #8a5a00; }
    .lk-status[data-status="Terkirim"] { background: #e0f1fc; border-color: #b5ddf5; color: #14608c; }
    .lk-status[data-status="Diperiksa"] { background: #c6efbd; border-color: #9edb92; color: #1f5c1a; }
    .lk-status[data-status="Dikembalikan"] { background: #fdebd8; border-color: #f7cfa6; color: #9a4a12; }

    .lk-btn-detail { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; font: inherit; font-size: 12px; font-weight: 600; color: #7d4328; background: #fdf1ea; border: 1px solid #f4b997; border-radius: 8px; cursor: pointer; white-space: nowrap; transition: background .15s; }
    .lk-btn-detail:hover { background: #fbe3d5; }
    .lk-btn-detail svg { width: 15px; height: 15px; flex-shrink: 0; }

    .lk-btn-kirim-tabel {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 12px;
        font: inherit;
        font-size: 12px;
        font-weight: 600;
        color: #fff;
        background: #2e6f40;
        border: 1px solid #2e6f40;
        border-radius: 8px;
        cursor: pointer;
        white-space: nowrap;
        transition: background .15s;
    }
    .lk-btn-kirim-tabel:hover { background: #245832; }
    .lk-btn-kirim-tabel svg { width: 14px; height: 14px; flex-shrink: 0; }

    .lk-halaman { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 10px; padding: 14px; font-size: 13px; }
    .lk-halaman button { padding: 8px 12px; font: inherit; background: #fff; border: 1px solid #D9C8BC; border-radius: 8px; cursor: pointer; }
    .lk-halaman button:disabled { opacity: .5; cursor: default; }

    /* Modal Detail & Konfirmasi Kirim (Aksen Peach DWP-IS) */
    .lk-modal-backdrop { position: fixed; inset: 0; z-index: 1000; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(34, 24, 19, 0.52); }
    .lk-modal-backdrop[hidden] { display: none; }
    .lk-modal-box { width: 100%; max-width: 640px; max-height: 90vh; display: flex; flex-direction: column; background: #fff; border: 2px solid #F4B997; border-radius: 16px; box-shadow: 0 18px 40px rgba(0,0,0,0.18); overflow: hidden; }
    .lk-modal-kirim-box { max-width: 460px; }
    .lk-modal-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 18px 20px; border-bottom: 1px solid #F4B997; background: linear-gradient(135deg, #FDF1EA 0%, #FCE5D8 100%); }
    .lk-modal-header h3 { margin: 0 0 6px; font-size: 17px; color: #2D221D; overflow-wrap: anywhere; }
    .lk-kirim-sub { font-size: 12px; color: #7d4328; }
    .lk-modal-tutup { background: #fff; border: 1px solid #F4B997; border-radius: 8px; font-size: 20px; line-height: 1; color: #C8643B; cursor: pointer; padding: 2px 8px; flex-shrink: 0; }
    .lk-modal-tutup:hover { background: #FDF1EA; }
    .lk-modal-body { padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px; font-size: 14px; color: #3B2F2A; background: #FFFCFA; }
    .lk-kirim-teks { margin: 0; line-height: 1.55; font-size: 13px; color: #3B2F2A; }
    .lk-kirim-ringkasan { background: #FDF1EA; border: 1px solid #F4B997; border-radius: 10px; padding: 12px 14px; display: flex; flex-direction: column; gap: 8px; font-size: 13px; }
    .lk-kirim-ringkasan div { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
    .lk-kirim-ringkasan span { color: #7d4328; flex-shrink: 0; }
    .lk-kirim-ringkasan strong { text-align: right; overflow-wrap: anywhere; }
    .lk-detail-item { display: flex; flex-direction: column; gap: 4px; padding-bottom: 10px; border-bottom: 1px dashed #F3DFD3; }
    .lk-detail-item:last-child { border-bottom: none; padding-bottom: 0; }
    .lk-detail-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #C8643B; }
    .lk-detail-nilai { line-height: 1.55; white-space: pre-wrap; overflow-wrap: anywhere; }
    .lk-catatan-box { padding: 12px 14px; background: #FDF1EA; border: 1px solid #F4B997; border-radius: 10px; }
    .lk-catatan-item { padding: 8px 0; border-bottom: 1px dashed #E8C5B0; font-size: 13px; overflow-wrap: anywhere; }
    .lk-catatan-item:last-child { border-bottom: none; padding-bottom: 0; }
    .lk-catatan-meta { font-size: 11px; color: #7d4328; margin-bottom: 3px; }
    .lk-catatan-isi { line-height: 1.5; white-space: pre-wrap; overflow-wrap: anywhere; }
    .lk-catatan-kosong { font-size: 13px; color: #7d4328; font-style: italic; }
    .lk-modal-footer { padding: 14px 20px; border-top: 1px solid #F4B997; display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 8px; background: #FDF1EA; }
    .lk-btn-tutup { padding: 8px 18px; font: inherit; font-size: 13px; font-weight: 600; color: #fff; background: #C8643B; border: none; border-radius: 8px; cursor: pointer; }
    .lk-btn-tutup:hover { background: #b15430; }
    .lk-btn-kirim { padding: 8px 18px; font: inherit; font-size: 13px; font-weight: 600; color: #fff; background: #2e6f40; border: none; border-radius: 8px; cursor: pointer; }
    .lk-btn-kirim:hover { background: #245832; }
    .lk-btn-kirim:disabled { opacity: .6; cursor: default; }
    .lk-btn-kirim[hidden] { display: none; }
    .lk-btn-ubah { padding: 8px 18px; font: inherit; font-size: 13px; font-weight: 600; color: #7d4328; background: #fdf1ea; border: 1px solid #f4b997; border-radius: 8px; text-decoration: none; cursor: pointer; }
    .lk-btn-ubah:hover { background: #fbe3d5; }
    .lk-btn-ubah[hidden] { display: none; }
        .lk-antre-unggah { padding: 12px 14px; background: #ffffff; border: 1px solid #f1e4dc; border-radius: 12px; }
    .lk-antre-unggah input[type="file"] { width: 100%; padding: 0; border: 0; background: transparent; font-size: 14px; }
    .lk-antre-galeri { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 10px; margin-top: 10px; }
    .lk-antre-galeri:empty { display: none; }
    .lk-antre-item { position: relative; aspect-ratio: 1 / 1; overflow: hidden; border: 1px solid #f1e4dc; border-radius: 10px; background: #fdf8f4; }
    .lk-antre-item img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .lk-antre-hapus { position: absolute; top: 4px; right: 4px; width: 24px; height: 24px; padding: 0; font-size: 16px; line-height: 1; color: #7d4328; background: #fff; border: 1px solid #f4b997; border-radius: 999px; cursor: pointer; }
    .lk-antre-hapus:hover { background: #fbe3d5; }

    @media (max-width: 640px) {
        .lk-page .akun-form-judul { flex-direction: column; align-items: flex-start; gap: 4px; }
        .lk-page .akun-form-aksi { display: flex; flex-direction: column; align-items: stretch; }
        .lk-page .akun-form-aksi .akun-btn-simpan { width: 100%; text-align: center; box-sizing: border-box; }
        .lk-daftar-head { flex-direction: column; align-items: stretch; gap: 10px; }
        .lk-filter-wrap, #lkFilterStatus { width: 100%; min-width: 0; box-sizing: border-box; }
        .lk-modal-backdrop { padding: 10px; }
        .lk-modal-header, .lk-modal-body, .lk-modal-footer { padding: 14px; }
        .lk-modal-footer { flex-direction: column-reverse; align-items: stretch; }
        .lk-modal-footer > * { width: 100%; text-align: center; box-sizing: border-box; }
    }
</style>
@endpush

@push('scripts')
<script>
(() => {
    const form = document.getElementById('lkForm');
    const simpan = document.getElementById('lkSimpan');
    const sukses = document.getElementById('lkSukses');
    const galat = document.getElementById('lkGalat');
    const pilih = document.getElementById('id_kegiatan');
    const judulInput = document.getElementById('judul_kegiatan');
    const tanggalInput = document.getElementById('tanggal_kegiatan');
    const penjelasan = document.getElementById('penjelasan_singkat');
    const baris = document.getElementById('lkBaris');
    const halaman = document.getElementById('lkHalaman');
    const sebelum = document.getElementById('lkSebelum');
    const lanjut = document.getElementById('lkLanjut');
    const filterStatus = document.getElementById('lkFilterStatus');

    const modal = document.getElementById('lkModal');
    const modalJudul = document.getElementById('lkModalJudul');
    const modalStatus = document.getElementById('lkModalStatus');
    const modalBody = document.getElementById('lkModalBody');
    const modalTutup = document.getElementById('lkModalTutup');
    const modalBtnTutup = document.getElementById('lkModalBtnTutup');
    const modalBtnKirim = document.getElementById('lkModalBtnKirim');
    const modalBtnKirimUlang = document.getElementById('lkModalBtnKirimUlang');
    const modalUbah = document.getElementById('lkModalUbah');

    const modalKirim = document.getElementById('lkModalKirim');
    const kirimJudul = document.getElementById('lkKirimJudul');
    const kirimSub = document.getElementById('lkKirimSub');
    const kirimTeks = document.getElementById('lkKirimTeks');
    const kirimTutup = document.getElementById('lkKirimTutup');
    const kirimBatal = document.getElementById('lkKirimBatal');
    const kirimKonfirmasi = document.getElementById('lkKirimKonfirmasi');
    const kirimNamaJudul = document.getElementById('lkKirimNamaJudul');
    const kirimNamaKegiatan = document.getElementById('lkKirimNamaKegiatan');
    const kirimTanggal = document.getElementById('lkKirimTanggal');

    let halamanKini = 1;
    let timerSukses;
    let laporanDipilihKirim = null;
    let modeKirim = 'draf';

    const kolomWajibKirim = [
        { kunci: 'judul_kegiatan', label: 'Judul Kegiatan' },
        { kunci: 'tanggal_kegiatan', label: 'Tanggal Kegiatan' },
        { kunci: 'penjelasan_singkat', label: 'Penjelasan Singkat' },
    ];

    const daftarKolomKurang = (data) => kolomWajibKirim
        .filter((k) => String(data[k.kunci] ?? '').trim() === '')
        .map((k) => k.label);

    const punyaCatatanBaru = (item) => {
        const jumlah = Number(
            item.catatan_belum_dibaca_count ??
            item.catatan_belum_dibaca ??
            item.jumlah_catatan_belum_dibaca ??
            item.jumlah_catatan_baru ??
            0
        );
        return jumlah > 0 || Boolean(item.ada_catatan_baru || item.catatan_baru);
    };

    const tanggal = (t) => {
        const [y, m, d] = String(t || '').slice(0, 10).split('-');
        return d ? `${d}-${m}-${y}` : '';
    };

    const waktu = (w) => {
        if (!w) return '-';

        let nilai = String(w).trim().replace(' ', 'T');

        // Timestamp tanpa zona waktu diasumsikan UTC.
        if (!/(Z|[+-]\d{2}:?\d{2})$/i.test(nilai)) {
            nilai += 'Z';
        }

        const d = new Date(nilai);
        if (Number.isNaN(d.getTime())) return String(w);

        return d.toLocaleString('id-ID', {
            timeZone: 'Asia/Jakarta',
            dateStyle: 'medium',
            timeStyle: 'short',
        });
    };

    const pesan = (el, teks) => {
        el.textContent = teks;
        el.hidden = !teks;
    };

    const aturBadgeStatus = (el, status) => {
        el.textContent = status || '-';
        if (status) {
            el.dataset.status = status;
        } else {
            delete el.dataset.status;
        }
    };

    function perbaruiPenandaForm() {
        [
            ['judul_kegiatan', judulInput.value],
            ['tanggal_kegiatan', tanggalInput.value],
            ['penjelasan_singkat', penjelasan.value],
        ].forEach(([kunci, nilai]) => {
            const tanda = form.querySelector(`[data-tanda="${kunci}"]`);
            if (!tanda) return;
            const terisi = String(nilai || '').trim() !== '';
            tanda.textContent = terisi ? 'Terisi' : 'Belum diisi';
            tanda.classList.toggle('is-terisi', terisi);
        });
    }

    async function ambil(url, opsi = {}) {
        const res = await fetch(url, { credentials: 'same-origin', ...opsi, headers: { Accept: 'application/json', ...(opsi.headers || {}) } });
        const data = await res.json().catch(() => ({}));
        return { res, data };
    }

    function hitung() {
        document.getElementById('lkHitung').textContent = `${penjelasan.value.length} / ${penjelasan.maxLength} karakter`;
    }

    function bersihkanGalat() {
        form.querySelectorAll('[data-field]').forEach((f) => {
            f.classList.remove('has-error');
            pesan(f.querySelector('.akun-error'), '');
        });
    }

    function tampilGalatKolom(errors) {
        Object.entries(errors).forEach(([kunci, daftar]) => {
            const f = form.querySelector(`[data-field="${kunci}"]`);
            if (!f) return;
            f.classList.add('has-error');
            pesan(f.querySelector('.akun-error'), daftar[0]);
        });
    }

    async function muatFormulir() {
        try {
            const { res, data } = await ambil(form.dataset.formulir);
            if (!res.ok) throw new Error(data.pesan || 'Formulir belum bisa dimuat.');

            data.kolom.forEach((k) => {
                const label = form.querySelector(`[data-label="${k.kunci}"]`);
                if (label) label.textContent = k.label;
                const def = kolomWajibKirim.find((item) => item.kunci === k.kunci);
                if (def && k.label) def.label = k.label;
            });
            data.kegiatan.forEach((k) => {
                pilih.add(new Option(`${k.nama_kegiatan} (${k.nama_program}, ${tanggal(k.tanggal_mulai)})`, k.id_kegiatan));
            });
            penjelasan.maxLength = data.batas_penjelasan;
            tanggalInput.max = data.tanggal_maks;
            document.getElementById('lkKosongKegiatan').hidden = data.kegiatan.length > 0;
            simpan.disabled = data.kegiatan.length === 0;
            hitung();
            perbaruiPenandaForm();
        } catch (e) {
            pesan(galat, e.message || 'Formulir belum bisa dimuat.');
        }
    }

    function barisKosong(teks) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 6;
        td.className = 'bidang-kosong';
        td.textContent = teks;
        tr.append(td);
        baris.replaceChildren(tr);
    }

    function buatSelNilai(nilai, tandaKosong = false) {
        const td = document.createElement('td');
        const bersih = String(nilai ?? '').trim();
        if (bersih !== '') {
            td.textContent = bersih;
        } else if (tandaKosong) {
            const badge = document.createElement('span');
            badge.className = 'lk-sel-kosong';
            badge.textContent = 'Belum diisi';
            td.append(badge);
        } else {
            td.textContent = '-';
        }
        return td;
    }

    function buatDetailItem(label, nilai, tandaKosong = false) {
        const wrap = document.createElement('div');
        wrap.className = 'lk-detail-item';
        const lbl = document.createElement('div');
        lbl.className = 'lk-detail-label';
        lbl.textContent = label;
        const val = document.createElement('div');
        val.className = 'lk-detail-nilai';
        const bersih = String(nilai ?? '').trim();
        if (bersih !== '') {
            val.textContent = bersih;
        } else if (tandaKosong) {
            const badge = document.createElement('span');
            badge.className = 'lk-sel-kosong';
            badge.textContent = 'Belum diisi';
            val.append(badge);
        } else {
            val.textContent = '-';
        }
        wrap.append(lbl, val);
        return wrap;
    }

    function bukaKonfirmasiKirim(laporan, mode = 'draf') {
        laporanDipilihKirim = laporan;
        modeKirim = mode;

        const kirimUlang = mode === 'ulang';
        kirimJudul.textContent = kirimUlang
            ? 'Kirim Ulang Laporan ke Sekretariat'
            : 'Kirim Laporan ke Sekretariat';
        kirimSub.textContent = kirimUlang
            ? 'Konfirmasi pengiriman ulang laporan yang telah direvisi'
            : 'Konfirmasi pengiriman laporan kegiatan';
        kirimTeks.textContent = kirimUlang
            ? 'Setelah dikirim ulang, status laporan berubah menjadi Terkirim dan laporan akan diperiksa kembali oleh Sekretariat.'
            : 'Setelah dikirim, status laporan berubah menjadi Terkirim dan tidak dapat diubah kembali kecuali dikembalikan oleh Sekretariat.';
        kirimKonfirmasi.textContent = kirimUlang
            ? 'Ya, Kirim Ulang'
            : 'Ya, Kirim ke Sekretariat';

        kirimNamaJudul.textContent = laporan.judul_kegiatan || '(Tanpa judul)';
        kirimNamaKegiatan.textContent = laporan.nama_kegiatan || '-';
        kirimTanggal.textContent = tanggal(laporan.tanggal_kegiatan) || '-';
        kirimKonfirmasi.disabled = false;
        modalKirim.hidden = false;
    }

    function tutupKonfirmasiKirim() {
        modalKirim.hidden = true;
        laporanDipilihKirim = null;
    }

    async function kirimLaporan() {
        if (!laporanDipilihKirim) return;
        const target = laporanDipilihKirim;
        clearTimeout(timerSukses);
        pesan(sukses, '');
        pesan(galat, '');
        kirimKonfirmasi.disabled = true;

        try {
            const token = form.querySelector('[name="_token"]').value;
            const endpointKirim = modeKirim === 'ulang' ? 'kirim-ulang' : 'kirim';
            const { res, data } = await ambil(`${form.dataset.daftar}/${target.id_laporan_kegiatan}/${endpointKirim}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
            });

            tutupKonfirmasiKirim();

            if (res.status === 419 || res.status === 401) {
                tutupModal();
                pesan(galat, 'Sesi berakhir. Muat ulang halaman lalu coba kembali.');
                galat.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else if (res.status === 422) {
                if (data.galat) {
                    sessionStorage.setItem('lk_galat_ubah', data.pesan || 'Lengkapi kolom wajib sebelum mengirim laporan.');
                    window.location.href = `${modalUbah.dataset.dasar}/${target.id_laporan_kegiatan}/ubah`;
                    return;
                }

                tutupModal();
                pesan(galat, data.pesan || 'Laporan tidak dapat dikirim ulang karena statusnya sudah berubah.');
                galat.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else if (!res.ok) {
                tutupModal();
                pesan(galat, data.pesan || 'Laporan belum bisa dikirim.');
                galat.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                tutupModal();
                pesan(sukses, modeKirim === 'ulang'
                    ? 'Laporan kegiatan berhasil dikirim ulang ke Sekretariat.'
                    : 'Laporan kegiatan berhasil dikirim ke Sekretariat.');
                sukses.scrollIntoView({ behavior: 'smooth', block: 'center' });
                timerSukses = setTimeout(() => pesan(sukses, ''), 8000);
                await muatDaftar(halamanKini);
            }
        } catch (e) {
            tutupKonfirmasiKirim();
            tutupModal();
            pesan(galat, 'Laporan belum bisa dikirim. Periksa koneksi Anda.');
            galat.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } finally {
            kirimKonfirmasi.disabled = false;
        }
    }

    async function bukaDetail(id) {
        modalUbah.hidden = true;
        modalBtnKirim.hidden = true;
        modalBtnKirim.onclick = null;
        modalBtnKirimUlang.hidden = true;
        modalBtnKirimUlang.onclick = null;
        modalJudul.textContent = 'Detail Laporan Kegiatan';
        aturBadgeStatus(modalStatus, '');
        modalBody.innerHTML = '<p class="bidang-kosong">Memuat detail laporan...</p>';
        modal.hidden = false;

        try {
            const { res, data } = await ambil(`${form.dataset.daftar}/${id}`);
            if (!res.ok) throw new Error(data.pesan || 'Detail laporan belum bisa dimuat.');

            const l = data.laporan || data;
            const catatan = Array.isArray(data.catatan) ? data.catatan : [];
            const isDraf = l.status === 'Draf';
            const isDikembalikan = l.status === 'Dikembalikan';
            const kurang = isDraf ? daftarKolomKurang(l) : [];

            modalJudul.textContent = l.judul_kegiatan || '(Laporan Tanpa Judul)';
            aturBadgeStatus(modalStatus, l.status);

            if (isDraf || isDikembalikan) {
                modalUbah.href = `${modalUbah.dataset.dasar}/${l.id_laporan_kegiatan}/ubah`;
                modalUbah.hidden = false;
            }

            if (isDraf) {
                modalBtnKirim.hidden = false;
                modalBtnKirim.onclick = () => bukaKonfirmasiKirim(l, 'draf');
            }

            if (isDikembalikan) {
                modalBtnKirimUlang.hidden = false;
                modalBtnKirimUlang.onclick = () => bukaKonfirmasiKirim(l, 'ulang');
            }

            const frag = document.createDocumentFragment();

            if (kurang.length) {
                const infoKurang = document.createElement('div');
                infoKurang.className = 'lk-peringatan-draf';
                infoKurang.textContent = `Draf belum lengkap. Lengkapi dulu kolom berikut sebelum dikirim ke Sekretariat: ${kurang.join(', ')}.`;
                frag.append(infoKurang);
            }

            frag.append(
                buatDetailItem('Kegiatan Program Kerja', l.nama_kegiatan),
                buatDetailItem('Tanggal Kegiatan', tanggal(l.tanggal_kegiatan), isDraf),
                buatDetailItem('Penjelasan Singkat', l.penjelasan_singkat, isDraf),
                buatDetailItem('Dikirim Pada', waktu(l.dikirim_pada)),
                buatDetailItem('Diperiksa Pada', waktu(l.diperiksa_pada))
            );

            // Bagian Catatan Sekretariat (selalu tampil sesuai AC 1 & AC 4)
            const box = document.createElement('div');
            box.className = 'lk-catatan-box';
            const judulCat = document.createElement('div');
            judulCat.className = 'lk-detail-label';
            judulCat.style.marginBottom = '6px';
            judulCat.textContent = 'Catatan Sekretariat';
            box.append(judulCat);

            if (catatan.length) {
                catatan.forEach((c) => {
                    const item = document.createElement('div');
                    item.className = 'lk-catatan-item';
                    const meta = document.createElement('div');
                    meta.className = 'lk-catatan-meta';
                    meta.textContent = `${c.nama_pembuat || 'Sekretariat'} • ${waktu(c.created_at)}`;
                    const isi = document.createElement('div');
                    isi.className = 'lk-catatan-isi';
                    isi.textContent = c.isi;
                    item.append(meta, isi);
                    box.append(item);
                });
            } else if (l.catatan_terakhir) {
                const item = document.createElement('div');
                item.className = 'lk-catatan-item';
                if (l.dikembalikan_pada) {
                    const meta = document.createElement('div');
                    meta.className = 'lk-catatan-meta';
                    meta.textContent = `Sekretariat • ${waktu(l.dikembalikan_pada)}`;
                    item.append(meta);
                }
                const isi = document.createElement('div');
                isi.className = 'lk-catatan-isi';
                isi.textContent = l.catatan_terakhir;
                item.append(isi);
                box.append(item);
            } else {
                const kosong = document.createElement('div');
                kosong.className = 'lk-catatan-kosong';
                kosong.textContent = 'Belum ada catatan';
                box.append(kosong);
            }

            // Galeri dokumentasi foto laporan (B-058 / T-018)
            const fotoLaporan = Array.isArray(data.foto) ? data.foto : [];
            const galeriBox = document.createElement('div');
            galeriBox.className = 'lk-catatan-box';
            galeriBox.style.marginBottom = '12px';

            const judulGaleri = document.createElement('div');
            judulGaleri.className = 'lk-detail-label';
            judulGaleri.style.marginBottom = '10px';
            judulGaleri.textContent = 'Dokumentasi Foto';
            galeriBox.append(judulGaleri);

            const pesanGaleri = document.createElement('p');
            pesanGaleri.className = 'lk-catatan-kosong';
            pesanGaleri.style.marginBottom = '10px';
            galeriBox.append(pesanGaleri);

            const daftarFoto = document.createElement('div');
            daftarFoto.style.display = 'grid';
            daftarFoto.style.gridTemplateColumns = 'repeat(auto-fill, minmax(110px, 1fr))';
            daftarFoto.style.gap = '10px';
            galeriBox.append(daftarFoto);

            function tampilkanFoto(fotoList) {
                daftarFoto.replaceChildren();

                if (!fotoList.length) {
                    pesanGaleri.textContent = 'Belum ada dokumentasi foto.';
                } else {
                    pesanGaleri.textContent = `${fotoList.length} foto dokumentasi`;
                }

                fotoList.forEach((foto) => {
                    const tautan = document.createElement('a');
                    tautan.href = foto.url;
                    tautan.target = '_blank';
                    tautan.rel = 'noopener noreferrer';
                    tautan.title = foto.nama_file_asli || 'Buka foto dokumentasi';

                    const gambar = document.createElement('img');
                    gambar.src = foto.url;
                    gambar.alt = foto.nama_file_asli || 'Foto dokumentasi laporan';
                    gambar.loading = 'lazy';
                    gambar.style.width = '100%';
                    gambar.style.height = '110px';
                    gambar.style.objectFit = 'cover';
                    gambar.style.borderRadius = '8px';
                    gambar.style.border = '1px solid #F4B997';

                    tautan.append(gambar);
                    daftarFoto.append(tautan);
                });
            }

            tampilkanFoto(fotoLaporan);

            if (isDraf) {
                const formUnggah = document.createElement('div');
                formUnggah.style.display = 'flex';
                formUnggah.style.flexWrap = 'wrap';
                formUnggah.style.gap = '8px';
                formUnggah.style.alignItems = 'center';
                formUnggah.style.marginTop = '12px';

                const inputFoto = document.createElement('input');
                inputFoto.type = 'file';
                inputFoto.name = 'foto';
                inputFoto.accept = 'image/jpeg,image/png,.jpg,.jpeg,.png';
                inputFoto.setAttribute('aria-label', 'Pilih foto dokumentasi JPG atau PNG');
                inputFoto.style.maxWidth = '100%';

                const tombolUnggah = document.createElement('button');
                tombolUnggah.type = 'button';
                tombolUnggah.className = 'akun-btn-simpan';
                tombolUnggah.textContent = 'Unggah Foto';

                const statusUnggah = document.createElement('p');
                statusUnggah.setAttribute('role', 'status');
                statusUnggah.style.width = '100%';
                statusUnggah.style.margin = '0';
                statusUnggah.style.fontSize = '13px';

                tombolUnggah.addEventListener('click', async () => {
                    const berkas = inputFoto.files?.[0];

                    if (!berkas) {
                        statusUnggah.textContent = 'Pilih foto terlebih dahulu.';
                        return;
                    }

                    if (berkas.size > 5 * 1024 * 1024) {
                        statusUnggah.textContent = 'Ukuran foto maksimal 5 MB.';
                        return;
                    }

                    if (!['image/jpeg', 'image/png'].includes(berkas.type)) {
                        statusUnggah.textContent = 'Foto harus berformat JPG atau PNG.';
                        return;
                    }

                    const token = form.querySelector('[name="_token"]')?.value;
                    if (!token) {
                        statusUnggah.textContent = 'Token keamanan tidak ditemukan. Muat ulang halaman.';
                        return;
                    }

                    const dataFoto = new FormData();
                    dataFoto.append('foto', berkas);

                    tombolUnggah.disabled = true;
                    inputFoto.disabled = true;
                    statusUnggah.textContent = 'Sedang mengunggah foto...';

                    try {
                        const { res, data } = await ambil(
                            `${form.dataset.daftar}/${id}/dokumentasi`,
                            {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': token },
                                body: dataFoto,
                            }
                        );

                        if (res.status === 422) {
                            const errors = data.errors || {};
                            statusUnggah.textContent =
                                errors.foto?.[0] || data.pesan || 'Foto tidak memenuhi ketentuan.';
                        } else if (res.status === 419 || res.status === 401) {
                            statusUnggah.textContent = 'Sesi berakhir. Muat ulang halaman lalu coba lagi.';
                        } else if (!res.ok) {
                            statusUnggah.textContent = data.pesan || 'Foto gagal diunggah.';
                        } else if (data.foto) {
                            fotoLaporan.push(data.foto);
                            tampilkanFoto(fotoLaporan);
                            inputFoto.value = '';
                            statusUnggah.textContent = data.pesan || 'Foto berhasil diunggah.';
                        } else {
                            statusUnggah.textContent = 'Unggahan berhasil, tetapi data foto tidak ditemukan.';
                        }
                    } catch (e) {
                        statusUnggah.textContent = 'Foto gagal diunggah. Periksa koneksi Anda.';
                    } finally {
                        tombolUnggah.disabled = false;
                        inputFoto.disabled = false;
                    }
                });

                formUnggah.append(inputFoto, tombolUnggah, statusUnggah);
                galeriBox.append(formUnggah);
            }

            frag.append(galeriBox);
            frag.append(box);
            modalBody.replaceChildren(frag);

            // Segarkan daftar laporan agar penanda 'Baru' langsung hilang setelah laporan dibuka (AC 3)
            muatDaftar(halamanKini);
        } catch (e) {
            const err = document.createElement('p');
            err.className = 'bidang-kosong';
            err.textContent = e.message || 'Detail laporan belum bisa dimuat.';
            modalBody.replaceChildren(err);
        }
    }

    function tutupModal() {
        modal.hidden = true;
    }

    async function muatDaftar(nomor = 1) {
        try {
            const params = new URLSearchParams({ page: String(nomor) });
            if (filterStatus.value) params.set('status', filterStatus.value);

            const { res, data } = await ambil(`${form.dataset.daftar}?${params.toString()}`);
            if (!res.ok) throw new Error(data.pesan || 'Daftar laporan belum bisa dimuat.');

            halamanKini = data.current_page;
            halaman.hidden = data.last_page <= 1;
            sebelum.disabled = data.current_page <= 1;
            lanjut.disabled = data.current_page >= data.last_page;
            document.getElementById('lkInfo').textContent = `Halaman ${data.current_page} dari ${data.last_page}`;

            if (!data.data.length) return barisKosong('Belum ada laporan');

            baris.replaceChildren(...data.data.map((l) => {
                const tr = document.createElement('tr');
                const isDraf = l.status === 'Draf';
                const kurang = isDraf ? daftarKolomKurang(l) : [];

                tr.append(
                    buatSelNilai(l.judul_kegiatan, isDraf),
                    buatSelNilai(l.nama_kegiatan, false),
                    buatSelNilai(tanggal(l.tanggal_kegiatan), isDraf),
                    buatSelNilai(l.penjelasan_singkat, isDraf)
                );

                const tdStatus = document.createElement('td');
                const statusWrap = document.createElement('div');
                statusWrap.className = 'lk-status-kolom';

                const statusBaris = document.createElement('div');
                statusBaris.className = 'lk-status-baris';

                const label = document.createElement('span');
                label.className = 'lk-status';
                aturBadgeStatus(label, l.status);
                statusBaris.append(label);

                if (punyaCatatanBaru(l)) {
                    const badgeBaru = document.createElement('span');
                    badgeBaru.className = 'lk-badge-baru';
                    badgeBaru.textContent = 'Baru';
                    statusBaris.append(badgeBaru);
                }

                statusWrap.append(statusBaris);

                if (kurang.length) {
                    const tagKurang = document.createElement('span');
                    tagKurang.className = 'lk-kurang-tag';
                    tagKurang.textContent = `Belum lengkap: ${kurang.join(', ')}`;
                    statusWrap.append(tagKurang);
                }

                tdStatus.append(statusWrap);
                tr.append(tdStatus);

                const tdAksi = document.createElement('td');
                const aksiGrup = document.createElement('div');
                aksiGrup.className = 'lk-aksi-grup';

                const btnDetail = document.createElement('button');
                btnDetail.type = 'button';
                btnDetail.className = 'lk-btn-detail';
                btnDetail.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg><span>Detail</span>`;
                btnDetail.addEventListener('click', () => bukaDetail(l.id_laporan_kegiatan));
                aksiGrup.append(btnDetail);

                if (isDraf || l.status === 'Dikembalikan') {
                    const btnKirim = document.createElement('button');
                    btnKirim.type = 'button';
                    btnKirim.className = 'lk-btn-kirim-tabel';
                    btnKirim.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg><span>${l.status === 'Dikembalikan' ? 'Kirim Ulang' : 'Kirim'}</span>`;
                    btnKirim.title = l.status === 'Dikembalikan'
                        ? 'Kirim ulang ke Sekretariat'
                        : 'Kirim ke Sekretariat';
                    btnKirim.addEventListener('click', () => bukaKonfirmasiKirim(
                        l,
                        l.status === 'Dikembalikan' ? 'ulang' : 'draf'
                    ));
                    aksiGrup.append(btnKirim);
                }

                tdAksi.append(aksiGrup);
                tr.append(tdAksi);

                return tr;
            }));
        } catch (e) {
            barisKosong(e.message || 'Daftar laporan belum bisa dimuat.');
        }
    }

        // ---- Antrean foto dokumentasi (diunggah setelah Draf tersimpan) ----
    const inputFotoBaru = document.getElementById('lkInputFoto');
    const pratinjauFoto = document.getElementById('lkPratinjau');
    const galatFotoBaru = document.getElementById('lkGalatFoto');
    let antreanFoto = []; // { berkas, url }

    function tampilGalatFoto(teks) {
        galatFotoBaru.textContent = teks || '';
        galatFotoBaru.hidden = !teks;
    }

    function gambarAntrean() {
        pratinjauFoto.innerHTML = '';
        antreanFoto.forEach((item, idx) => {
            const kotak = document.createElement('div');
            kotak.className = 'lk-antre-item';
            kotak.title = item.berkas.name;

            const img = document.createElement('img');
            img.src = item.url;
            img.alt = item.berkas.name;

            const hapus = document.createElement('button');
            hapus.type = 'button';
            hapus.className = 'lk-antre-hapus';
            hapus.setAttribute('aria-label', 'Hapus foto ' + item.berkas.name);
            hapus.textContent = '×';
            hapus.addEventListener('click', () => {
                URL.revokeObjectURL(item.url);
                antreanFoto.splice(idx, 1);
                gambarAntrean();
            });

            kotak.append(img, hapus);
            pratinjauFoto.appendChild(kotak);
        });
    }

    function kosongkanAntrean() {
        antreanFoto.forEach((item) => URL.revokeObjectURL(item.url));
        antreanFoto = [];
        inputFotoBaru.value = '';
        gambarAntrean();
        tampilGalatFoto('');
    }

    inputFotoBaru.addEventListener('change', () => {
        const ditolak = [];
        Array.from(inputFotoBaru.files).forEach((berkas) => {
            if (!['image/jpeg', 'image/png'].includes(berkas.type)) {
                ditolak.push(`${berkas.name} (harus JPG atau PNG)`);
            } else if (berkas.size > 5 * 1024 * 1024) {
                ditolak.push(`${berkas.name} (lebih dari 5 MB)`);
            } else {
                antreanFoto.push({ berkas, url: URL.createObjectURL(berkas) });
            }
        });
        inputFotoBaru.value = '';
        gambarAntrean();
        tampilGalatFoto(ditolak.length ? 'Foto tidak dipakai: ' + ditolak.join(', ') + '.' : '');
    });

    async function unggahAntrean(idLaporan, token) {
        const hasil = { berhasil: 0, gagal: [] };
        for (const item of antreanFoto) {
            const dataFoto = new FormData();
            dataFoto.append('foto', item.berkas);
            try {
                const { res, data } = await ambil(`${form.dataset.daftar}/${idLaporan}/dokumentasi`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token },
                    body: dataFoto,
                });
                if (res.ok) {
                    hasil.berhasil++;
                } else {
                    hasil.gagal.push(`${item.berkas.name} (${data.errors?.foto?.[0] || data.pesan || 'gagal diunggah'})`);
                }
            } catch (e) {
                hasil.gagal.push(`${item.berkas.name} (koneksi bermasalah)`);
            }
        }
        return hasil;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        bersihkanGalat();
        clearTimeout(timerSukses);
        pesan(sukses, '');
        pesan(galat, '');
        simpan.disabled = true;

        try {
            const token = form.querySelector('[name="_token"]').value;
            const isian = Object.fromEntries(new FormData(form));
            const kurangSebelumSimpan = daftarKolomKurang(isian);
            delete isian._token;

            const { res, data } = await ambil(form.dataset.simpan, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify(isian),
            });

            if (res.status === 422) {
                tampilGalatKolom(data.errors || {});
                pesan(galat, 'Periksa kembali isian Anda.');
            } else if (res.status === 419 || res.status === 401) {
                pesan(galat, 'Sesi berakhir. Salin isian Anda, lalu muat ulang halaman.');
            } else if (!res.ok) {
                pesan(galat, data.pesan || 'Laporan belum bisa disimpan.');
                        } else {
                const hasilFoto = await unggahAntrean(data.id_laporan_kegiatan, token);

                form.reset();
                kosongkanAntrean();
                hitung();
                perbaruiPenandaForm();

                let pesanSukses = kurangSebelumSimpan.length
                    ? `Draf berhasil disimpan. Kolom yang masih perlu dilengkapi sebelum dikirim: ${kurangSebelumSimpan.join(', ')}.`
                    : (data.pesan || 'Draf berhasil disimpan.');
                if (hasilFoto.berhasil) {
                    pesanSukses += ` ${hasilFoto.berhasil} foto dokumentasi terunggah.`;
                }
                pesan(sukses, pesanSukses);
                if (hasilFoto.gagal.length) {
                    pesan(galat, `Draf tersimpan, tetapi foto berikut gagal diunggah: ${hasilFoto.gagal.join('; ')}. Coba unggah lagi dari halaman ubah.`);
                }
                sukses.scrollIntoView({ behavior: 'smooth', block: 'center' });
                clearTimeout(timerSukses);
                timerSukses = setTimeout(() => pesan(sukses, ''), 8000);
                await muatDaftar(1);
            }   
        } catch (e) {
            pesan(galat, 'Laporan belum bisa disimpan. Periksa koneksi Anda.');
        } finally {
            simpan.disabled = false;
        }
    });

    judulInput.addEventListener('input', perbaruiPenandaForm);
    tanggalInput.addEventListener('input', perbaruiPenandaForm);
    tanggalInput.addEventListener('change', perbaruiPenandaForm);
    penjelasan.addEventListener('input', () => {
        hitung();
        perbaruiPenandaForm();
    });
    filterStatus.addEventListener('change', () => muatDaftar(1));
    sebelum.addEventListener('click', () => muatDaftar(halamanKini - 1));
    lanjut.addEventListener('click', () => muatDaftar(halamanKini + 1));
    modalTutup.addEventListener('click', tutupModal);
    modalBtnTutup.addEventListener('click', tutupModal);
    modalBtnKirimUlang.addEventListener('click', () => {
        if (modalBtnKirimUlang.onclick) modalBtnKirimUlang.onclick();
    });
    modal.addEventListener('click', (e) => {
        if (e.target === modal) tutupModal();
    });

    kirimTutup.addEventListener('click', tutupKonfirmasiKirim);
    kirimBatal.addEventListener('click', tutupKonfirmasiKirim);
    kirimKonfirmasi.addEventListener('click', kirimLaporan);
    modalKirim.addEventListener('click', (e) => {
        if (e.target === modalKirim) tutupKonfirmasiKirim();
    });

    muatFormulir();
    muatDaftar();
})();
</script>
@endpush