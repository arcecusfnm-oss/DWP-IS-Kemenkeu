@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Catat Pengeluaran')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/bidang.css') }}?v={{ filemtime(public_path('css/bidang.css')) }}">

    <div class="content bidang-page pengeluaran-form-page">
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div class="program-header-info">
                    <h1>Catat Pengeluaran</h1>
                    <span class="program-bidang-badge">Keuangan Organisasi</span>
                </div>
                <p>Catat penggunaan dana organisasi dengan melengkapi informasi transaksi berikut.</p>
            </div>
        </div>

        <x-pesan-konfirmasi :sukses="false" />

        <form action="{{ route('keuangan.pengeluaran.store') }}"
              method="POST"
              class="akun-form pengeluaran-form"
              novalidate>
            @csrf

            <div class="pengeluaran-form-heading">
                <div>
                    <h2>Informasi Pengeluaran</h2>
                    <p>Lengkapi kolom wajib yang ditandai dengan tanda bintang (*).</p>
                </div>
                <span class="pengeluaran-required-note">* Wajib diisi</span>
            </div>

            @if ($errors->any())
                <div class="pengeluaran-alert pengeluaran-alert-error" role="alert">
                    <strong>Periksa kembali data yang dimasukkan.</strong>
                    <span>Masih terdapat kolom yang belum diisi dengan benar.</span>
                </div>
            @endif

            <div class="pengeluaran-grid">
                <div class="akun-field {{ $errors->has('tanggal') ? 'has-error' : '' }}">
                    <label for="tanggal">Tanggal Pengeluaran <em>*</em></label>
                    <div class="akun-input">
                        <input type="date" id="tanggal" name="tanggal"
                               value="{{ old('tanggal') }}"
                               required aria-invalid="{{ $errors->has('tanggal') ? 'true' : 'false' }}">
                    </div>
                    @error('tanggal')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="akun-field {{ $errors->has('id_rekening') ? 'has-error' : '' }}">
                    <label for="id_rekening">Rekening Sumber Dana <em>*</em></label>
                    <div class="akun-input">
                        <select id="id_rekening" name="id_rekening" required
                                aria-invalid="{{ $errors->has('id_rekening') ? 'true' : 'false' }}">
                            <option value="">Pilih rekening</option>
                            @foreach ($daftarRekening as $rekening)
                                <option value="{{ $rekening->id_rekening }}"
                                    {{ (string) old('id_rekening') === (string) $rekening->id_rekening ? 'selected' : '' }}>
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
                    <label for="nominal_tampil">Nominal Pengeluaran <em>*</em></label>
                    <div class="akun-input pengeluaran-nominal-input">
                        <span class="pengeluaran-rp-prefix">Rp</span>
                        <input type="text" id="nominal_tampil"
                               inputmode="numeric" autocomplete="off"
                               placeholder="Contoh: 1.250.000"
                               value="{{ old('nominal') !== null && old('nominal') !== '' ? number_format((float) old('nominal'), 0, ',', '.') : '' }}"
                               required aria-describedby="nominal_hint"
                               aria-invalid="{{ $errors->has('nominal') ? 'true' : 'false' }}">
                        <input type="hidden" id="nominal" name="nominal" value="{{ old('nominal') }}">
                    </div>
                    <p class="akun-hint" id="nominal_hint">Masukkan angka saja. Pemisah ribuan akan ditambahkan otomatis.</p>
                    @error('nominal')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="akun-field {{ $errors->has('id_bidang') ? 'has-error' : '' }}">
                    <label for="id_bidang">Bidang <span class="pengeluaran-opsional">(Opsional)</span></label>
                    <div class="akun-input">
                        <select id="id_bidang" name="id_bidang"
                                aria-invalid="{{ $errors->has('id_bidang') ? 'true' : 'false' }}">
                            <option value="">Pilih bidang (jika ada)</option>
                            @foreach ($daftarBidang as $bidang)
                                <option value="{{ $bidang->id_bidang }}"
                                    {{ (string) old('id_bidang') === (string) $bidang->id_bidang ? 'selected' : '' }}>
                                    {{ $bidang->nama_bidang }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('id_bidang')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="akun-field {{ $errors->has('id_program_kerja') ? 'has-error' : '' }}">
                    <label for="id_program_kerja">Program Kerja <span class="pengeluaran-opsional">(Opsional)</span></label>
                    <div class="akun-input">
                        <select id="id_program_kerja" name="id_program_kerja"
                                aria-invalid="{{ $errors->has('id_program_kerja') ? 'true' : 'false' }}">
                            <option value="">Pilih Program Kerja (jika ada)</option>
                            @foreach ($daftarProgramKerja as $program)
                                <option value="{{ $program->id_program_kerja }}"
                                        data-bidang="{{ $program->id_bidang }}"
                                    {{ (string) old('id_program_kerja') === (string) $program->id_program_kerja ? 'selected' : '' }}>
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

                <div class="akun-field {{ $errors->has('id_kategori_keuangan') ? 'has-error' : '' }}">
                    <label for="id_kategori_keuangan">Kategori Pengeluaran <span class="pengeluaran-opsional">(Opsional)</span></label>
                    <div class="akun-input">
                        <select id="id_kategori_keuangan" name="id_kategori_keuangan"
                                aria-invalid="{{ $errors->has('id_kategori_keuangan') ? 'true' : 'false' }}">
                            <option value="">Pilih kategori (jika ada)</option>
                            @foreach ($daftarKategori as $kategori)
                                <option value="{{ $kategori->id_kategori_keuangan }}"
                                    {{ (string) old('id_kategori_keuangan', $idKategoriAwal) === (string) $kategori->id_kategori_keuangan ? 'selected' : '' }}>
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
                    <label for="nomor_nota">Nomor Nota <span class="pengeluaran-opsional">(Opsional)</span></label>
                    <div class="akun-input">
                        <input type="text" id="nomor_nota" name="nomor_nota"
                               maxlength="100" placeholder="Contoh: NOTA-001"
                               value="{{ old('nomor_nota') }}"
                               aria-invalid="{{ $errors->has('nomor_nota') ? 'true' : 'false' }}">
                    </div>
                    @error('nomor_nota')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="akun-field {{ $errors->has('id_vendor') ? 'has-error' : '' }}">
                    <label for="id_vendor">Vendor <span class="pengeluaran-opsional">(Opsional)</span></label>
                    <div class="akun-input">
                        <select id="id_vendor" name="id_vendor" aria-describedby="vendor_hint"
                                aria-invalid="{{ $errors->has('id_vendor') ? 'true' : 'false' }}">
                            <option value="">Pilih vendor (jika ada)</option>
                            @foreach ($daftarVendor as $vendor)
                                <option value="{{ $vendor->id_vendor }}"
                                    {{ (string) old('id_vendor') === (string) $vendor->id_vendor ? 'selected' : '' }}>
                                    {{ $vendor->nama_vendor }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <p class="akun-hint" id="vendor_hint">Vendor baru ditambahkan lewat menu Data Vendor.</p>
                    @error('id_vendor')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="akun-field pengeluaran-keterangan-field {{ $errors->has('keterangan') ? 'has-error' : '' }}">
                    <label for="keterangan">Keterangan Pengeluaran <em>*</em></label>
                    <div class="akun-input">
                        <textarea id="keterangan" name="keterangan" rows="4"
                                  maxlength="2000" required
                                  placeholder="Jelaskan tujuan atau keterangan pengeluaran..."
                                  aria-invalid="{{ $errors->has('keterangan') ? 'true' : 'false' }}">{{ old('keterangan') }}</textarea>
                    </div>
                    @error('keterangan')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="akun-form-aksi pengeluaran-form-actions">
                <a href="{{ route('keuangan.pengeluaran.index') }}" class="akun-btn-batal">
                    Batal
                </a>
                <button type="submit" class="akun-btn-simpan">
                    Simpan Pengeluaran
                </button>
            </div>
        </form>
    </div>
@endsection

@push('styles')
<style>
    .pengeluaran-form-page {
        max-width: 1180px;
        margin-left: auto;
        margin-right: auto;
    }

    .pengeluaran-form-page .bidang-header-card {
        margin-bottom: 22px;
    }

    .pengeluaran-form-page .bidang-header {
        flex-wrap: wrap;
        gap: 12px;
    }

    .pengeluaran-form-page .bidang-header p {
        margin: 8px 0 0;
        color: #75645d;
        font-size: 14px;
        line-height: 1.6;
    }

    .pengeluaran-form {
        display: block;
        padding: 26px;
        border: 1px solid #eee2dc;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 5px 20px rgba(65, 39, 27, .045);
    }

    .pengeluaran-form-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 24px;
        padding-bottom: 18px;
        border-bottom: 1px solid #f0e6e1;
    }

    .pengeluaran-form-heading h2 {
        margin: 0 0 6px;
        color: #49352d;
        font-size: 19px;
    }

    .pengeluaran-form-heading p {
        margin: 0;
        color: #81716a;
        font-size: 13px;
        line-height: 1.5;
    }

    .pengeluaran-required-note,
    .pengeluaran-opsional {
        color: #8b7770;
        font-size: 12px;
        font-weight: 500;
    }

    .pengeluaran-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px 24px;
    }

    .pengeluaran-grid .akun-field {
        min-width: 0;
        margin: 0;
    }

    .pengeluaran-grid .akun-field label {
        display: block;
        margin-bottom: 9px;
        color: #493a33;
        font-size: 13px;
        font-weight: 600;
    }

    .pengeluaran-grid .akun-field label em {
        color: #c44c3d;
        font-style: normal;
    }

    .pengeluaran-grid .akun-input input,
    .pengeluaran-grid .akun-input select,
    .pengeluaran-grid .akun-input textarea {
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

    .pengeluaran-grid .akun-input textarea {
        min-height: 112px;
        resize: vertical;
        line-height: 1.55;
    }

    .pengeluaran-grid .akun-input input:focus,
    .pengeluaran-grid .akun-input select:focus,
    .pengeluaran-grid .akun-input textarea:focus {
        border-color: #c47755;
        box-shadow: 0 0 0 3px rgba(196, 119, 85, .13);
    }

    .pengeluaran-grid .akun-field.has-error .akun-input input,
    .pengeluaran-grid .akun-field.has-error .akun-input select,
    .pengeluaran-grid .akun-field.has-error .akun-input textarea {
        border-color: #c94b3b;
    }

    .pengeluaran-grid .akun-error {
        display: block;
        margin: 7px 0 0;
        color: #b42318;
        font-size: 12px;
        line-height: 1.45;
    }

    .pengeluaran-grid .akun-hint {
        margin: 7px 0 0;
        color: #887970;
        font-size: 11px;
        line-height: 1.45;
    }

    .pengeluaran-nominal-input {
        display: flex;
        align-items: center;
        overflow: hidden;
        border: 1px solid #e4d7d0;
        border-radius: 9px;
        background: #fff;
    }

    .pengeluaran-nominal-input:focus-within {
        border-color: #c47755;
        box-shadow: 0 0 0 3px rgba(196, 119, 85, .13);
    }

    .pengeluaran-grid .pengeluaran-nominal-input input[type="text"] {
        border: 0;
        box-shadow: none;
        border-radius: 0;
    }

    .pengeluaran-rp-prefix {
        padding-left: 14px;
        color: #77645b;
        font-size: 14px;
        font-weight: 600;
    }

    .pengeluaran-keterangan-field {
        grid-column: 1 / -1;
    }

    .pengeluaran-form-actions {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 28px;
        padding-top: 20px;
        border-top: 1px solid #f0e6e1;
    }

    .pengeluaran-alert {
        display: flex;
        flex-direction: column;
        gap: 4px;
        margin-bottom: 18px;
        padding: 13px 16px;
        border-radius: 9px;
        font-size: 13px;
        line-height: 1.5;
    }

    .pengeluaran-alert-error {
        border: 1px solid #f0c9c5;
        background: #fff5f4;
        color: #a52b22;
    }

    @media (max-width: 640px) {
        .pengeluaran-form {
            padding: 18px 15px;
        }

        .pengeluaran-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 18px;
        }

        .pengeluaran-keterangan-field {
            grid-column: auto;
        }

        .pengeluaran-form-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        .pengeluaran-form-actions a,
        .pengeluaran-form-actions button {
            width: 100%;
            box-sizing: border-box;
            text-align: center;
        }
    }

    @media (max-width: 380px) {
        .pengeluaran-form-actions {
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
