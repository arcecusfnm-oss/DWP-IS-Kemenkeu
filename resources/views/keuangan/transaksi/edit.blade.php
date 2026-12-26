@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@php
    $isPemasukan = $transaksi->jenis === 'masuk';
    $jenisLabel = $isPemasukan ? 'Pemasukan' : 'Pengeluaran';
    $judul = 'Edit ' . $jenisLabel;
    $routeIndex = $isPemasukan ? 'keuangan.pemasukan.index' : 'keuangan.pengeluaran.index';

    $nominalAwal = old('nominal', $transaksi->nominal);
    $nominalTampil = $nominalAwal !== null && $nominalAwal !== ''
        ? number_format((float) $nominalAwal, 0, ',', '.')
        : '';
@endphp

@section('title', $judul)

@section('content')
    <link rel="stylesheet" href="{{ asset('css/bidang.css') }}?v={{ filemtime(public_path('css/bidang.css')) }}">

    <div class="content bidang-page pemasukan-form-page">
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div class="program-header-info">
                    <h1>{{ $judul }}</h1>
                    <span class="program-bidang-badge">Keuangan Organisasi</span>
                </div>
                <p>Perbarui informasi transaksi yang belum diposting.</p>
            </div>
        </div>

        <x-pesan-konfirmasi :sukses="false" />

        <form action="{{ route('keuangan.transaksi.update', $transaksi->id_transaksi_keuangan) }}"
              method="POST"
              class="akun-form pemasukan-form"
              novalidate>
            @csrf
            @method('PUT')

            <div class="pemasukan-form-heading">
                <div>
                    <h2>Informasi {{ $jenisLabel }}</h2>
                    <p>Lengkapi kolom wajib yang ditandai dengan tanda bintang (*).</p>
                </div>
                <span class="pemasukan-required-note">* Wajib diisi</span>
            </div>

            @if ($errors->any())
                <div class="pemasukan-alert pemasukan-alert-error" role="alert">
                    <strong>Periksa kembali data yang dimasukkan.</strong>
                    <span>Masih terdapat kolom yang belum diisi dengan benar.</span>
                </div>
            @endif

            <div class="pemasukan-grid">
                <div class="akun-field {{ $errors->has('tanggal') ? 'has-error' : '' }}">
                    <label for="tanggal">Tanggal {{ $jenisLabel }} <em>*</em></label>
                    <div class="akun-input">
                        <input type="date" id="tanggal" name="tanggal"
                               value="{{ old('tanggal', substr((string) $transaksi->tanggal, 0, 10)) }}"
                               required aria-invalid="{{ $errors->has('tanggal') ? 'true' : 'false' }}">
                    </div>
                    @error('tanggal')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="akun-field {{ $errors->has('id_rekening') ? 'has-error' : '' }}">
                    <label for="id_rekening">
                        {{ $isPemasukan ? 'Rekening Tujuan' : 'Rekening Sumber Dana' }} <em>*</em>
                    </label>
                    <div class="akun-input">
                        <select id="id_rekening" name="id_rekening" required
                                aria-invalid="{{ $errors->has('id_rekening') ? 'true' : 'false' }}">
                            <option value="">Pilih rekening</option>
                            @foreach ($daftarRekening as $rekening)
                                <option value="{{ $rekening->id_rekening }}"
                                    {{ (string) old('id_rekening', $transaksi->id_rekening) === (string) $rekening->id_rekening ? 'selected' : '' }}>
                                    {{ $rekening->nama_rekening }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('id_rekening')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="akun-field {{ $errors->has('nominal') ? 'has-error' : '' }}">
                    <label for="nominal_tampil">Nominal {{ $jenisLabel }} <em>*</em></label>
                    <div class="akun-input pemasukan-nominal-input">
                        <span class="pemasukan-rp-prefix">Rp</span>
                        <input type="text" id="nominal_tampil"
                               inputmode="numeric" autocomplete="off"
                               placeholder="Contoh: 1.250.000"
                               value="{{ $nominalTampil }}"
                               required aria-describedby="nominal_hint"
                               aria-invalid="{{ $errors->has('nominal') ? 'true' : 'false' }}">
                        <input type="hidden" id="nominal" name="nominal" value="{{ $nominalAwal }}">
                    </div>
                    <p class="akun-hint" id="nominal_hint">Masukkan angka saja. Pemisah ribuan akan ditambahkan otomatis.</p>
                    @error('nominal')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>

                @if ($isPemasukan)
                    <div class="akun-field {{ $errors->has('status_pembayaran') ? 'has-error' : '' }}">
                        <label for="status_pembayaran">Status Pembayaran <em>*</em></label>
                        <div class="akun-input">
                            <select id="status_pembayaran" name="status_pembayaran" required
                                    aria-invalid="{{ $errors->has('status_pembayaran') ? 'true' : 'false' }}">
                                <option value="">Pilih status pembayaran</option>
                                <option value="lunas"
                                    {{ old('status_pembayaran', $transaksi->status_pembayaran) === 'lunas' ? 'selected' : '' }}>
                                    Lunas
                                </option>
                                <option value="belum_lunas"
                                    {{ old('status_pembayaran', $transaksi->status_pembayaran) === 'belum_lunas' ? 'selected' : '' }}>
                                    Belum Lunas
                                </option>
                            </select>
                        </div>
                        @error('status_pembayaran')
                            <p class="akun-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="akun-field {{ $errors->has('id_bidang') ? 'has-error' : '' }}">
                    <label for="id_bidang">Bidang <span class="pemasukan-opsional">(Opsional)</span></label>
                    <div class="akun-input">
                        <select id="id_bidang" name="id_bidang"
                                aria-invalid="{{ $errors->has('id_bidang') ? 'true' : 'false' }}">
                            <option value="">Pilih bidang (jika ada)</option>
                            @foreach ($daftarBidang as $bidang)
                                <option value="{{ $bidang->id_bidang }}"
                                    {{ (string) old('id_bidang', $transaksi->id_bidang) === (string) $bidang->id_bidang ? 'selected' : '' }}>
                                    {{ $bidang->nama_bidang }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('id_bidang')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>

                @if (!$isPemasukan)
                    <div class="akun-field {{ $errors->has('id_program_kerja') ? 'has-error' : '' }}">
                        <label for="id_program_kerja">Program Kerja <span class="pemasukan-opsional">(Opsional)</span></label>
                        <div class="akun-input">
                            <select id="id_program_kerja" name="id_program_kerja"
                                    aria-invalid="{{ $errors->has('id_program_kerja') ? 'true' : 'false' }}">
                                <option value="">Pilih Program Kerja (jika ada)</option>
                                @foreach ($daftarProgramKerja as $program)
                                    <option value="{{ $program->id_program_kerja }}"
                                            data-bidang="{{ $program->id_bidang }}"
                                        {{ (string) old('id_program_kerja', $transaksi->id_program_kerja) === (string) $program->id_program_kerja ? 'selected' : '' }}>
                                        {{ $program->nama_program }} - {{ $program->nama_bidang }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('id_program_kerja')
                            <p class="akun-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <script>
                        document.addEventListener('DOMContentLoaded', function () {
                            const programSelect = document.getElementById('id_program_kerja');
                            const bidangSelect = document.getElementById('id_bidang');

                            if (!programSelect || !bidangSelect) return;

                            function sesuaikanBidang() {
                                const option = programSelect.options[programSelect.selectedIndex];

                                if (programSelect.value && option.dataset.bidang) {
                                    bidangSelect.value = option.dataset.bidang;
                                    bidangSelect.disabled = true;
                                } else {
                                    bidangSelect.disabled = false;
                                }
                            }

                            programSelect.addEventListener('change', sesuaikanBidang);
                            sesuaikanBidang();
                        });
                    </script>
                @endif

                @if (!$isPemasukan)
                    <div class="akun-field {{ $errors->has('id_vendor') ? 'has-error' : '' }}">
                        <label for="id_vendor">Vendor <span class="pemasukan-opsional">(Opsional)</span></label>
                        <div class="akun-input">
                            <select id="id_vendor" name="id_vendor"
                                    aria-invalid="{{ $errors->has('id_vendor') ? 'true' : 'false' }}">
                                <option value="">Pilih Vendor (jika ada)</option>
                                @foreach ($daftarVendor as $vendor)
                                    <option value="{{ $vendor->id_vendor }}"
                                        {{ (string) old('id_vendor', $transaksi->id_vendor) === (string) $vendor->id_vendor ? 'selected' : '' }}>
                                        {{ $vendor->nama_vendor }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('id_vendor')
                            <p class="akun-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="akun-field {{ $errors->has('id_kategori_keuangan') ? 'has-error' : '' }}">
                    <label for="id_kategori_keuangan">
                        Kategori {{ $jenisLabel }} <span class="pemasukan-opsional">(Opsional)</span>
                    </label>
                    <div class="akun-input">
                        <select id="id_kategori_keuangan" name="id_kategori_keuangan"
                                aria-invalid="{{ $errors->has('id_kategori_keuangan') ? 'true' : 'false' }}">
                            <option value="">Pilih kategori (jika ada)</option>
                            @foreach ($daftarKategori as $kategori)
                                <option value="{{ $kategori->id_kategori_keuangan }}"
                                    {{ (string) old('id_kategori_keuangan', $transaksi->id_kategori_keuangan) === (string) $kategori->id_kategori_keuangan ? 'selected' : '' }}>
                                    {{ $kategori->nama_kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('id_kategori_keuangan')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="akun-field {{ $errors->has('nomor_nota') ? 'has-error' : '' }}">
                    <label for="nomor_nota">Nomor Nota <span class="pemasukan-opsional">(Opsional)</span></label>
                    <div class="akun-input">
                        <input type="text" id="nomor_nota" name="nomor_nota"
                               maxlength="100" placeholder="Contoh: NOTA-001"
                               value="{{ old('nomor_nota', $transaksi->nomor_nota) }}"
                               aria-invalid="{{ $errors->has('nomor_nota') ? 'true' : 'false' }}">
                    </div>
                    @error('nomor_nota')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="akun-field pemasukan-keterangan-field {{ $errors->has('keterangan') ? 'has-error' : '' }}">
                    <label for="keterangan">Keterangan {{ $jenisLabel }} <em>*</em></label>
                    <div class="akun-input">
                        <textarea id="keterangan" name="keterangan" rows="4"
                                  maxlength="2000" required
                                  placeholder="Jelaskan keterangan transaksi..."
                                  aria-invalid="{{ $errors->has('keterangan') ? 'true' : 'false' }}">{{ old('keterangan', $transaksi->keterangan) }}</textarea>
                    </div>
                    @error('keterangan')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="akun-form-aksi pemasukan-form-actions">
                <a href="{{ route($routeIndex) }}" class="akun-btn-batal">
                    Batal
                </a>
                <button type="submit" class="akun-btn-simpan">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection

@push('styles')
<style>
    .pemasukan-form-page {
        max-width: 1180px;
        margin-left: auto;
        margin-right: auto;
    }

    .pemasukan-form-page .bidang-header-card {
        margin-bottom: 22px;
    }

    .pemasukan-form-page .bidang-header {
        flex-wrap: wrap;
        gap: 12px;
    }

    .pemasukan-form-page .bidang-header p {
        margin: 8px 0 0;
        color: #75645d;
        font-size: 14px;
        line-height: 1.6;
    }

    .pemasukan-form {
        display: block;
        padding: 26px;
        border: 1px solid #eee2dc;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 5px 20px rgba(65, 39, 27, .045);
    }

    .pemasukan-form-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 24px;
        padding-bottom: 18px;
        border-bottom: 1px solid #f0e6e1;
    }

    .pemasukan-form-heading h2 {
        margin: 0 0 6px;
        color: #49352d;
        font-size: 19px;
    }

    .pemasukan-form-heading p {
        margin: 0;
        color: #81716a;
        font-size: 13px;
        line-height: 1.5;
    }

    .pemasukan-required-note,
    .pemasukan-opsional {
        color: #8b7770;
        font-size: 12px;
        font-weight: 500;
    }

    .pemasukan-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px 24px;
    }

    .pemasukan-grid .akun-field {
        min-width: 0;
        margin: 0;
    }

    .pemasukan-grid .akun-field label {
        display: block;
        margin-bottom: 9px;
        color: #493a33;
        font-size: 13px;
        font-weight: 600;
    }

    .pemasukan-grid .akun-field label em {
        color: #c44c3d;
        font-style: normal;
    }

    .pemasukan-grid .akun-input input,
    .pemasukan-grid .akun-input select,
    .pemasukan-grid .akun-input textarea {
        box-sizing: border-box;
        display: block;
        width: 100%;
        min-width: 0;
        min-height: 46px;
        padding: 11px 13px;
        border: 1px solid #e4d7d0;
        border-radius: 9px;
        outline: none;
        background: #fff;
        color: #40332e;
        font: 400 14px "Inter", system-ui, sans-serif;
        transition: border-color .15s, box-shadow .15s;
    }

    .pemasukan-grid .akun-input textarea {
        min-height: 112px;
        resize: vertical;
        line-height: 1.55;
    }

    .pemasukan-grid .akun-input input:focus,
    .pemasukan-grid .akun-input select:focus,
    .pemasukan-grid .akun-input textarea:focus {
        border-color: #c47755;
        box-shadow: 0 0 0 3px rgba(196, 119, 85, .13);
    }

    .pemasukan-grid .akun-field.has-error .akun-input input,
    .pemasukan-grid .akun-field.has-error .akun-input select,
    .pemasukan-grid .akun-field.has-error .akun-input textarea {
        border-color: #c94b3b;
    }

    .pemasukan-grid .akun-error {
        display: block;
        margin: 7px 0 0;
        color: #b42318;
        font-size: 12px;
        line-height: 1.45;
    }

    .pemasukan-grid .akun-hint {
        margin: 7px 0 0;
        color: #887970;
        font-size: 11px;
        line-height: 1.45;
    }

    .pemasukan-nominal-input {
        display: flex;
        align-items: center;
        overflow: hidden;
        border: 1px solid #e4d7d0;
        border-radius: 9px;
        background: #fff;
    }

    .pemasukan-nominal-input:focus-within {
        border-color: #c47755;
        box-shadow: 0 0 0 3px rgba(196, 119, 85, .13);
    }

    .pemasukan-grid .pemasukan-nominal-input input[type="text"] {
        border: 0;
        box-shadow: none;
        border-radius: 0;
    }

    .pemasukan-rp-prefix {
        padding-left: 14px;
        color: #77645b;
        font-size: 14px;
        font-weight: 600;
    }

    .pemasukan-keterangan-field {
        grid-column: 1 / -1;
    }

    .pemasukan-form-actions {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 28px;
        padding-top: 20px;
        border-top: 1px solid #f0e6e1;
    }

    .pemasukan-alert {
        display: flex;
        flex-direction: column;
        gap: 4px;
        margin-bottom: 18px;
        padding: 13px 16px;
        border-radius: 9px;
        font-size: 13px;
        line-height: 1.5;
    }

    .pemasukan-alert-error {
        border: 1px solid #f0c9c5;
        background: #fff5f4;
        color: #a52b22;
    }

    @media (max-width: 640px) {
        .pemasukan-form {
            padding: 18px 15px;
        }

        .pemasukan-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 18px;
        }

        .pemasukan-keterangan-field {
            grid-column: auto;
        }

        .pemasukan-form-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        .pemasukan-form-actions a,
        .pemasukan-form-actions button {
            width: 100%;
            box-sizing: border-box;
            text-align: center;
        }
    }

    @media (max-width: 380px) {
        .pemasukan-form-actions {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tampilan = document.getElementById('nominal_tampil');
    const nominal = document.getElementById('nominal');
    const form = tampilan ? tampilan.closest('form') : null;

    if (!tampilan || !nominal || !form) return;

    const formatRupiah = function (angka) {
        if (!angka) return '';
        return new Intl.NumberFormat('id-ID', {
            maximumFractionDigits: 0
        }).format(Number(angka));
    };

    const ambilAngka = function (nilai) {
        return nilai.replace(/\D/g, '');
    };

    tampilan.addEventListener('input', function () {
        const angka = ambilAngka(tampilan.value);
        nominal.value = angka;
        tampilan.value = formatRupiah(angka);
    });

    form.addEventListener('submit', function () {
        nominal.value = ambilAngka(tampilan.value);
    });
});
</script>
@endpush