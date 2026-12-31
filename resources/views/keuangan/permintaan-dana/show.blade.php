@extends('layouts.bendahara')
@section('title', 'Detail Permintaan Dana')
@include('keuangan.permintaan-dana._gaya')

@php
    $p = $permintaan;
    $label = ['diajukan' => 'Menunggu Verifikasi', 'disetujui' => 'Diverifikasi', 'dicairkan' => 'Dicairkan'];
    $tanggalAju = substr((string) $p->tanggal, 0, 10);
@endphp

@push('styles')
<style>
    .pd.pdd { margin: 12px 10px; padding: 12px 18px 80px; background: #fff; border-radius: 20px; }
    .pdd .pdd-judul { background: #fdf0ea; border: 0; border-radius: 6px; padding: 12px 24px 12px 14px; margin-bottom: 10px; }
    .pdd .pdd-kiri { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
    .pdd h1 { font-size: 30px; color: #24140d; }
    .pdd .pd-badge { padding: 2px 6px; font-size: 9px; border: 1px solid #ddd; }
    .pdd .pd-diajukan { background: #fef3c4; border-color: #f7df86; color: #8a5a00; }
    .pdd .pd-disetujui { background: #c6efbd; border-color: #9edb92; color: #1f5c1a; }
    .pdd .pd-dicairkan { background: #e0f1fc; border-color: #b5ddf5; color: #14608c; }
    .pdd .pd-dikembalikan { background: #fdebd8; border-color: #f7cfa6; color: #9a4a12; }
    .pdd .pd-ditolak { background: #fbdcd3; border-color: #f3b5a5; color: #9b2c17; }
    .pdd .pdd-isi { border-color: #ecd5c6; border-radius: 10px; padding: 6px 20px 20px; }
    .pdd .pdd-f { padding: 14px 0 12px; border-bottom: 1px solid #ecd5c6; font-size: 12px; }
    .pdd .pdd-f:last-of-type { border-bottom: 0; }
    .pdd .pdd-f .pd-label { margin: 0 0 6px; font-size: 9px; font-weight: 600; }
    .pdd .pdd-nominal { display: inline-block; padding: 5px 10px; font-size: 14px; font-weight: 700; color: #8c3214; background: #fdeee4; border: 1px solid #f0c9b0; border-radius: 6px; }
    .pdd .pd-badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 11px; font-size: 10px; }
    .pdd .pd-badge svg, .pdd .pd-aksi svg { width: 11px; height: 11px; fill: none; stroke: currentColor; stroke-width: 2.4; }
    .pdd .pd-aksi .pd-btn { display: inline-flex; align-items: center; gap: 6px; padding: 7px 15px; font-size: 11px; }
    .pdd .pdd-tolak { color: #9b2c17; border-color: #b4533a; }
    .pdd .pdd-tolak-utama { background: #b42318; border-color: #b42318; color: #fff; }
    .pdd .pdd-revisi { color: #9a4a12; border-color: #e8a23c; }
    .pdd .pdd-kotak-tolak { margin-top: 4px; padding: 10px 12px; background: #fef2f2; border: 1px solid #f3b5a5; border-radius: 8px; color: #7f1d1d; line-height: 1.5; white-space: pre-line; }
    .pdd dialog { position: fixed; inset: 0; margin: auto; height: fit-content; width: min(390px, 92vw); padding: 24px 21px; box-sizing: border-box; }
    .pdd dialog::backdrop { background: rgba(60, 35, 20, .45); backdrop-filter: blur(2px); }
    .pdd dialog h3 { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin: 0 0 14px; padding-bottom: 14px; font-size: 14px; border-bottom: 1px solid #ecd5c6; }
    .pdd dialog label { display: block; margin: 12px 0 6px; font-size: 11px; font-weight: 600; color: #24140d; }
    .pdd dialog label em, .pdd .pdd-form em { color: #b91c1c; font-style: normal; }
    .pdd dialog textarea { font-size: 11px; background: #fffaf7; border-color: #f0cdb8; }
    .pdd dialog p { margin: 0 0 12px; font-size: 12px; line-height: 1.5; color: #3b2f2a; }
    .pdd .pdd-ringkasan { background: #fffaf7; border: 1px solid #f0cdb8; border-radius: 8px; padding: 10px 12px; font-size: 11px; }
    .pdd .pdd-ringkasan div { display: flex; justify-content: space-between; gap: 12px; padding: 3px 0; }
    .pdd .pdd-ringkasan span { color: #7c6b60; }
    .pdd .pdd-tutup { border: 0; background: none; cursor: pointer; font-size: 16px; }
    .pdd .pdd-form h3 { margin: 0 0 6px; padding: 8px 0 12px; font-size: 13px; border-bottom: 1px solid #ecd5c6; }
    .pdd .pdd-form .pd-label { margin-bottom: 5px; font-size: 10px; font-weight: 600; text-transform: none; color: #24140d; }
    .pdd .pdd-form input, .pdd .pdd-form select { font-size: 11px; border-color: #ecd5c6; }
    .pdd .pdd-form .pd-aksi { border-top: 1px solid #ecd5c6; padding-top: 10px; }
    .pdd .pdd-berkas { display: inline-block; padding: 7px 12px; font-size: 11px; color: #7c6b60; border: 1px solid #ecd5c6; border-radius: 6px; }
    .pdd .pdd-unggah { padding: 22px; text-align: center; font-size: 11px; color: #7c6b60; border: 1px dashed #e0b39a; border-radius: 8px; background: #fffaf7; }
    .pdd .pdd-unggah p { margin: 0 0 8px; }
    .pdd .pdd-unggah button { cursor: not-allowed; opacity: .6; }
    .pdd .pd-aksi .pdd-cair { padding: 9px 18px; font-size: 12px; color: #2b1208; background: #c8643b; border-color: #c8643b; border-radius: 6px; }
    .pdd .pd-aksi .pdd-cair svg { width: 14px; height: 14px; stroke-width: 2.6; }
    .pdd .ul-card { padding: 14px 0 12px; border: 0; border-radius: 0; }
    .pdd .ul-card:not(:last-child) { border-bottom: 1px solid #ecd5c6; }
    .pdd .ul-heading { margin-bottom: 6px; }
    .pdd .ul-title { font-family: inherit; font-size: 9px; font-weight: 600; text-transform: uppercase; color: #7c6b60; }
    .pdd .ul-optional { display: none; }
    .pdd .ul-card .ul-list { margin: 0; padding: 0; border: 0; }
    .pdd .ul-list-item { padding: 2px 0; }
    .pdd .ul-empty { padding: 0; border: 0; text-align: left; font-size: 12px; }

    @media (max-width: 640px) {
        .pd.pdd { margin: 8px; padding: 12px 12px 48px; border-radius: 14px; }
        .pdd .pdd-judul { padding: 12px; }
        .pdd h1 { font-size: 22px; }
        .pdd .pdd-isi { padding: 6px 14px 16px; }
        .pdd .pd-aksi { flex-direction: column-reverse; align-items: stretch; }
        .pdd .pd-aksi .pd-btn { justify-content: center; width: 100%; box-sizing: border-box; }
    }
</style>
@endpush

@section('content')
<div class="pd pdd">
    @if (session(\App\Support\PesanHasilSimpan::KUNCI_SUKSES))
        <div class="pd-sukses">{{ session(\App\Support\PesanHasilSimpan::KUNCI_SUKSES) }}</div>
    @endif
    @if (session(\App\Support\PesanHasilSimpan::KUNCI_GALAT))
        <div class="pd-galat">{{ session(\App\Support\PesanHasilSimpan::KUNCI_GALAT) }}</div>
    @endif
    @if ($errors->any())
        <div class="pd-galat">@foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach</div>
    @endif

    <div class="pd-card pd-head pdd-judul">
        <div class="pdd-kiri">
            <h1 class="serif">Detail Permintaan Dana</h1>
            <span class="pd-badge pd-{{ $p->status }}">
                @if ($p->status === 'diajukan')
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12M6 21h12M8 3v3l4 6-4 6v3M16 3v3l-4 6 4 6v3"/></svg>
                @elseif ($p->status === 'disetujui')
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
                @endif
                {{ $label[$p->status] ?? ucfirst($p->status) }}</span>
        </div>
        <a class="pd-btn" href="{{ route('permintaan-dana.index') }}">← Kembali</a>
    </div>

    <div class="pd-card pdd-isi">
        <div class="pdd-f"><div class="pd-label">Bidang Pengaju</div><strong>{{ $p->nama_bidang }}</strong></div>
        <div class="pdd-f"><div class="pd-label">Nama Kegiatan</div><strong>{{ $p->nama_kegiatan }}</strong></div>
        @if ($p->status !== 'disetujui')
        <div class="pdd-f"><div class="pd-label">Mata Anggaran</div>{{ $p->nama_kategori }}</div>
        @endif
        @if ($p->status !== 'disetujui')
        <div class="pdd-f"><div class="pd-label">Tanggal Pengajuan</div>{{ \Carbon\Carbon::parse($p->tanggal)->locale('id')->translatedFormat('d F Y') }}</div>
        @endif
        <div class="pdd-f"><div class="pd-label">{{ $p->status === 'disetujui' ? 'Nominal Diverifikasi' : 'Nominal Diajukan' }}</div><span class="pdd-nominal serif">Rp {{ number_format((float) $p->nominal, 0, ',', '.') }}</span></div>

        @if ($p->diverifikasi_pada)
            <div class="pdd-f">
                <div class="pd-label">Diverifikasi Oleh</div>
                <strong>{{ $p->nama_pemverifikasi ?? 'Bendahara' }}</strong>
            </div>
            <div class="pdd-f">
                <div class="pd-label">Waktu Verifikasi</div>
                {{ \Carbon\Carbon::parse($p->diverifikasi_pada)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') }} WIB
            </div>
        @endif

        @if ($p->alasan_penolakan)
            <div class="pdd-f">
                <div class="pd-label">Alasan Penolakan</div>
                <div class="pdd-kotak-tolak">{{ $p->alasan_penolakan }}</div>
            </div>
        @endif

        @if ($p->status === 'dikembalikan' && $p->catatan_pengembalian)
            <div class="pdd-f">
                <div class="pd-label">Catatan Pengembalian untuk Revisi</div>
                <div class="pdd-kotak-tolak">{{ $p->catatan_pengembalian }}</div>
            </div>
        @endif

        @if ($p->status !== 'disetujui')
        <div class="pdd-f"><div class="pd-label">Keterangan / Rincian Penggunaan</div>{{ $p->peruntukan }}</div>
        @endif

        <x-unggah-lampiran
            :url="route('permintaan-dana.lampiran.store', $p->id_permintaan_dana)"
            :daftar="\Illuminate\Support\Facades\DB::table('lampiran_permintaan_dana')->where('id_permintaan_dana', $p->id_permintaan_dana)->orderBy('id_lampiran_permintaan_dana')->get()"
            judul="Lampiran Proposal / RAB"
        />

        @if ($p->status === 'diajukan')
            <div class="pd-aksi">
                <button type="button" class="pd-btn pdd-tolak" onclick="dlgTolak.showModal()">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/></svg>Tolak Permintaan</button>
                <button type="button" class="pd-btn pdd-revisi" onclick="dlgKembali.showModal()">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5 4 10l5 5M4 10h10a6 6 0 0 1 6 6v3"/></svg>Kembalikan untuk Revisi</button>
                <button type="button" class="pd-btn pd-hijau" onclick="dlgVerifikasi.showModal()">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>Verifikasi Permintaan</button>
            </div>

            <dialog id="dlgVerifikasi">
                <form method="POST" action="{{ route('permintaan-dana.verifikasi', $p->id_permintaan_dana) }}">
                    @csrf
                    <h3 class="serif">Konfirmasi Verifikasi
                        <button type="button" class="pdd-tutup" aria-label="Tutup" onclick="this.closest('dialog').close()">×</button>
                    </h3>
                    <p>Pastikan rincian pengajuan sudah sesuai. Setelah diverifikasi, status berubah menjadi <strong>Diverifikasi</strong> dan dapat dilanjutkan ke pencairan.</p>
                    <div class="pdd-ringkasan">
                        <div><span>Bidang</span><strong>{{ $p->nama_bidang }}</strong></div>
                        <div><span>Kegiatan</span><strong>{{ $p->nama_kegiatan }}</strong></div>
                        <div><span>Nominal</span><strong>Rp {{ number_format((float) $p->nominal, 0, ',', '.') }}</strong></div>
                    </div>
                    <div class="pd-aksi">
                        <button type="button" class="pd-btn" onclick="this.closest('dialog').close()">Batal</button>
                        <button type="submit" class="pd-btn pd-hijau">Ya, Verifikasi</button>
                    </div>
                </form>
            </dialog>

            <dialog id="dlgTolak">
                <form method="POST" action="{{ route('permintaan-dana.tolak', $p->id_permintaan_dana) }}" class="form-wajib-isi">
                    @csrf
                    <h3 class="serif">Tolak Permintaan Dana
                        <button type="button" class="pdd-tutup" aria-label="Tutup" onclick="this.closest('dialog').close()">×</button>
                    </h3>
                    <p>Permintaan dana yang ditolak tidak dapat diproses lebih lanjut. Tuliskan alasan penolakan agar dapat dilihat oleh bidang pengaju.</p>
                    <div class="pdd-ringkasan">
                        <div><span>Bidang</span><strong>{{ $p->nama_bidang }}</strong></div>
                        <div><span>Kegiatan</span><strong>{{ $p->nama_kegiatan }}</strong></div>
                        <div><span>Nominal</span><strong>Rp {{ number_format((float) $p->nominal, 0, ',', '.') }}</strong></div>
                    </div>
                    <label for="alasanPenolakan">Alasan Penolakan <em>*</em></label>
                    <textarea id="alasanPenolakan" name="alasan_penolakan" rows="4" maxlength="2000" placeholder="Tuliskan alasan penolakan permintaan dana..." data-pesan="Alasan penolakan wajib diisi." oninput="this.setCustomValidity('')" required>{{ old('alasan_penolakan') }}</textarea>
                    <div class="pd-aksi">
                        <button type="button" class="pd-btn" onclick="this.closest('dialog').close()">Batal</button>
                        <button type="submit" class="pd-btn pdd-tolak-utama">Tolak Permintaan</button>
                    </div>
                </form>
            </dialog>

            <dialog id="dlgKembali">
                <form method="POST" action="{{ route('permintaan-dana.kembalikan', $p->id_permintaan_dana) }}" class="form-wajib-isi">
                    @csrf
                    <h3 class="serif">Alasan Pengembalian
                        <button type="button" class="pdd-tutup" aria-label="Tutup" onclick="this.closest('dialog').close()">×</button>
                    </h3>
                    <label for="catatanPengembalian">Catatan untuk Bidang <em>*</em></label>
                    <textarea id="catatanPengembalian" name="catatan" rows="4" maxlength="2000" placeholder="Tuliskan bagian yang perlu diperbaiki..." data-pesan="Catatan pengembalian wajib diisi." oninput="this.setCustomValidity('')" required>{{ old('catatan') }}</textarea>
                    <div class="pd-aksi">
                        <button type="button" class="pd-btn" onclick="this.closest('dialog').close()">Batal</button>
                        <button type="submit" class="pd-btn pd-utama">Kirim Keputusan</button>
                    </div>
                </form>
            </dialog>
        @endif
    </div>

    @if ($p->status === 'disetujui')
        <form class="pd-card pdd-isi pdd-form" method="POST" action="{{ route('permintaan-dana.cairkan', $p->id_permintaan_dana) }}">
            @csrf
            <h3 class="serif">Form Pencairan Dana</h3>
            <div class="pd-label">Tanggal Pencairan <em>*</em></div>
            <input type="date" name="tanggal_pencairan" min="{{ $tanggalAju }}" value="{{ old('tanggal_pencairan') }}" required>
            <div class="pd-label">Rekening Asal <em>*</em></div>
            <select name="id_rekening_asal" required>
                <option value="">-- Pilih Rekening --</option>
                @foreach ($daftarRekening as $r)
                    <option value="{{ $r->id_rekening }}" @selected(old('id_rekening_asal') == $r->id_rekening)>{{ $r->nama_rekening }}</option>
                @endforeach
            </select>
            <div class="pd-label">Nominal Dicairkan <em>*</em></div>
            <input type="number" name="jumlah_dicairkan" step="0.01" min="0.01" max="{{ $p->nominal }}"
                   value="{{ old('jumlah_dicairkan', $p->nominal) }}" required>
            <div class="pd-label">Bukti Transfer / Kwitansi</div>
            <div class="pdd-unggah">
                <p><strong>Unggah bukti pencairan belum tersedia</strong></p>
                <p>Format JPG, PNG, atau PDF maksimal 5 MB</p>
                <button type="button" class="pd-btn" disabled>Pilih Berkas</button>
            </div>
            <div class="pd-aksi"><button class="pd-btn pd-utama pdd-cair">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="5" width="16" height="11" rx="2"/><circle cx="14" cy="10.500" r="2.500"/><path d="M2 9v8a2 2 0 0 0 2 2h13"/></svg>
                    Konfirmasi Pencairan Dana
                </button></div>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.form-wajib-isi').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        const ta = form.querySelector('textarea[required]');
        if (!ta.value.trim()) {
            e.preventDefault();
            ta.setCustomValidity(ta.dataset.pesan);
            ta.reportValidity();
        }
    });
});
</script>
@endpush