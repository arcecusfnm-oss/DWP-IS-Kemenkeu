{{-- T-030 (B-028): halaman unggah data anggota.
     Form dikirim ke admin.anggota.impor (ImporAnggotaController@store, T-029).
     Hasil impor tampil di halaman Kelola Anggota lewat partial hasil-impor. --}}
@extends('layouts.admin')

@section('title', 'Unggah Data Anggota')

@section('content')
    @php
        // Nilai pilihan yang diterima layanan impor (sama dengan ImporAnggotaService).
        $daftarPosisi = [
            'Penasihat/Wakil Penasihat',
            'Ketua',
            'Wakil Ketua (Penanggungjawab Bidang)',
            'Ketua Bidang',
            'Anggota Bidang',
        ];
        $daftarBidang = \Illuminate\Support\Facades\DB::table('bidang')
            ->orderBy('nama_bidang')
            ->pluck('nama_bidang');
        $daftarUnit = \Illuminate\Support\Facades\DB::table('unit_kerja')
            ->orderBy('id_unit_kerja')
            ->pluck('nama_unit_kerja');
    @endphp

    <div class="content impor-page">

        {{-- Header --}}
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div>
                    <h1>Unggah Data Anggota</h1>
                    <p>Tambahkan banyak data anggota sekaligus dari berkas XLSX atau CSV.</p>
                </div>
                <a href="{{ route('admin.anggota.index') }}" class="akun-btn-ghost impor-kembali">
                    ‹ Kembali ke Kelola Anggota
                </a>
            </div>
        </div>

        {{-- Galat dari server (format salah, kolom wajib tidak ada, file kosong, dll.) --}}
        @if ($errors->has('file'))
            <div class="akun-alert akun-alert-galat" id="imporGalat" role="alert">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10" />
                    <path d="M12 8v4M12 16h.01" />
                </svg>
                <strong>{{ $errors->first('file') }}</strong>
                <button type="button" class="akun-alert-tutup" onclick="document.getElementById('imporGalat').remove()"
                    aria-label="Tutup">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round">
                        <path d="M18 6 6 18M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endif

        <div class="impor-grid">

            {{-- Panduan + template --}}
            <div class="akun-panel impor-kartu">
                <h2 class="serif">1. Siapkan berkas</h2>
                <p class="impor-teks">
                    Gunakan kolom sesuai Template Database Pengurus. Baris pertama harus berisi judul kolom.
                    Kolom <b>Nama Asli</b> dan <b>Bidang di Kepengurusan</b> wajib diisi.
                    Kolom <b>Nomor Telepon</b> boleh ditambahkan (opsional).
                </p>

                <div class="impor-akun">
                    <strong>Akun login dibuat otomatis</strong>
                    <p>Anggota yang belum punya akun dibuatkan akun berperan Anggota Bidang.</p>
                    <p>Kata sandi awal: <b>Dwp@ + tanggal lahir</b> (tanggal, bulan, 2 angka tahun).
                        Contoh lahir 17-08-1985: <b class="impor-sandi">Dwp@170885</b></p>
                    <p>Wajib diganti saat pertama masuk. Tanpa tanggal lahir, akun tidak dibuat.</p>
                    <p>Baris berposisi Penasihat tidak dimasukkan. Buat akunnya di Kelola Akun.</p>
                </div>

                <a href="{{ asset('contoh/template-impor-anggota.xlsx') }}" download="template-impor-anggota.xlsx"
                    class="akun-btn-ghost impor-unduh">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <path d="m7 10 5 5 5-5" />
                        <path d="M12 15V3" />
                    </svg>
                    Unduh Template
                </a>

                <details class="impor-nilai">
                    <summary>Nilai yang diterima</summary>
                    <dl>
                        <dt>Bidang di Kepengurusan</dt>
                        <dd>{{ $daftarBidang->isEmpty() ? 'Belum ada bidang.' : $daftarBidang->implode(', ') }}</dd>

                        <dt>Posisi di Kepengurusan</dt>
                        <dd>{{ implode(', ', $daftarPosisi) }} (boleh kosong)</dd>

                        <dt>Unit Kerja Suami</dt>
                        <dd>{{ $daftarUnit->isEmpty() ? '-' : $daftarUnit->implode(', ') }} (boleh kosong)</dd>

                        <dt>Bekerja</dt>
                        <dd>Ya atau Tidak (boleh kosong)</dd>

                        <dt>Tempat, Tanggal Lahir</dt>
                        <dd>Contoh: Jakarta, 12 Maret 1985</dd>
                    </dl>
                </details>

                <p class="impor-catatan">
                    Baris yang valid langsung disimpan. Kalau anggota dengan Nama Asli dan Bidang yang sama sudah ada,
                    hanya kolom yang masih kosong yang dilengkapi, data lama tidak ditimpa. Baris yang tidak valid
                    ditampilkan beserta nomor baris dan alasannya.
                </p>
            </div>

            {{-- Kartu unggah --}}
            <div class="akun-panel impor-kartu">
                <h2 class="serif">2. Unggah berkas</h2>

                <form method="POST" action="{{ route('admin.anggota.impor') }}" enctype="multipart/form-data"
                    id="imporForm" novalidate>
                    @csrf

                    <label for="imporFile" class="impor-drop" id="imporDrop">
                        <span class="impor-drop-ikon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                <path d="m17 8-5-5-5 5" />
                                <path d="M12 3v12" />
                            </svg>
                        </span>
                        <strong id="imporNama">Klik untuk memilih berkas atau seret ke sini</strong>
                        <small id="imporInfo">Format XLSX atau CSV, maksimal 10 MB</small>
                        <input type="file" name="file" id="imporFile" accept=".xlsx,.csv" required>
                    </label>

                    <p class="impor-pesan" id="imporPesan" role="alert" hidden></p>

                    <div class="impor-aksi">
                        <a href="{{ route('admin.anggota.index') }}" class="hapus-batal">Batal</a>
                        <button type="submit" class="bidang-btn-tambah" id="imporKirim" disabled>
                            Unggah dan Proses
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            .impor-grid {
                display: grid;
                grid-template-columns: minmax(0, 2fr) minmax(0, 3fr);
                gap: 20px;
                margin-top: 20px;
            }

            .impor-kartu {
                padding: 24px;
            }

            .impor-kartu h2 {
                margin: 0 0 16px;
                font-size: 18px;
            }

            .impor-drop {
                position: relative;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 6px;
                padding: 36px 16px;
                border: 2px dashed #d9c9c0;
                border-radius: 14px;
                background: #fffaf7;
                text-align: center;
                cursor: pointer;
                transition: border-color .15s, background .15s;
            }

            .impor-drop:hover,
            .impor-drop.seret {
                border-color: #e8967a;
                background: #fff3ec;
            }

            .impor-drop.terpilih {
                border-style: solid;
                border-color: #218838;
                background: #f2faf4;
            }

            .impor-drop.salah {
                border-color: #c0392b;
                background: #fdf1ef;
            }

            .impor-drop input {
                position: absolute;
                inset: 0;
                opacity: 0;
                cursor: pointer;
            }

            .impor-drop-ikon {
                color: #b5684b;
            }

            .impor-drop strong {
                font-size: 15px;
                word-break: break-all;
            }

            .impor-drop small {
                color: #7a6a62;
            }

            .impor-pesan {
                margin: 10px 0 0;
                color: #b42318;
                font-size: 14px;
            }

            .impor-aksi {
                display: flex;
                justify-content: flex-end;
                align-items: center;
                gap: 10px;
                margin-top: 20px;
            }

            .impor-aksi .hapus-batal {
                text-decoration: none;
            }

            .impor-aksi button:disabled {
                opacity: .5;
                cursor: not-allowed;
            }

            .impor-teks,
            .impor-catatan {
                font-size: 14px;
                line-height: 1.55;
                color: #5b4a42;
                margin: 0 0 16px;
            }

            .impor-catatan {
                margin: 16px 0 0;
                padding: 12px;
                border-radius: 10px;
                background: #fff6e5;
            }

            .impor-akun {
                margin: 0 0 16px;
                padding: 12px 14px;
                border: 1px solid #f0d4c6;
                border-radius: 10px;
                background: #fff3ec;
                font-size: 14px;
                line-height: 1.5;
                color: #5b4a42;
            }

            .impor-akun p {
                margin: 6px 0 0;
            }

            .impor-sandi {
                white-space: nowrap;
            }

            .impor-unduh {
                display: inline-flex;
                align-items: center;
                gap: 8px;
            }

            .impor-nilai {
                margin-top: 16px;
                font-size: 14px;
            }

            .impor-nilai summary {
                cursor: pointer;
                font-weight: 600;
            }

            .impor-nilai dt {
                margin-top: 10px;
                font-weight: 600;
            }

            .impor-nilai dd {
                margin: 2px 0 0;
                color: #5b4a42;
            }

            @media (max-width: 900px) {
                .impor-grid {
                    grid-template-columns: minmax(0, 1fr);
                }

                .impor-aksi {
                    flex-direction: column-reverse;
                    align-items: stretch;
                }

                .impor-aksi>* {
                    text-align: center;
                    justify-content: center;
                }
            }
        </style>
    @endpush

    <script>
        (function() {
            const MAKS_BYTE = 10 * 1024 * 1024; // sama dengan max:10240 di ImporAnggotaController
            const EKSTENSI = ['xlsx', 'csv'];

            const form = document.getElementById('imporForm');
            const input = document.getElementById('imporFile');
            const drop = document.getElementById('imporDrop');
            const nama = document.getElementById('imporNama');
            const info = document.getElementById('imporInfo');
            const pesan = document.getElementById('imporPesan');
            const kirim = document.getElementById('imporKirim');
            if (!form || !input) return;

            const teksAwal = nama.textContent;
            const infoAwal = info.textContent;

            function ukuran(byte) {
                return byte >= 1048576 ?
                    (byte / 1048576).toFixed(1).replace('.', ',') + ' MB' :
                    Math.max(1, Math.round(byte / 1024)) + ' KB';
            }

            function salah(teks) {
                pesan.textContent = teks;
                pesan.hidden = false;
                drop.classList.add('salah');
                drop.classList.remove('terpilih');
                kirim.disabled = true;
            }

            function periksa() {
                pesan.hidden = true;
                drop.classList.remove('salah', 'terpilih');
                const f = input.files[0];

                if (!f) {
                    nama.textContent = teksAwal;
                    info.textContent = infoAwal;
                    kirim.disabled = true;
                    return;
                }

                nama.textContent = f.name;
                info.textContent = ukuran(f.size);

                const ext = f.name.split('.').pop().toLowerCase();
                if (!EKSTENSI.includes(ext)) return salah('Format berkas harus XLSX atau CSV.');
                if (f.size === 0) return salah('Berkas kosong.');
                if (f.size > MAKS_BYTE) return salah('Ukuran berkas melebihi batas 10 MB.');

                drop.classList.add('terpilih');
                kirim.disabled = false;
            }

            input.addEventListener('change', periksa);

            ['dragenter', 'dragover'].forEach(function(ev) {
                drop.addEventListener(ev, function() {
                    drop.classList.add('seret');
                });
            });
            ['dragleave', 'drop'].forEach(function(ev) {
                drop.addEventListener(ev, function() {
                    drop.classList.remove('seret');
                });
            });

            // Cegah kirim dua kali saat berkas besar sedang diproses.
            form.addEventListener('submit', function(e) {
                if (kirim.disabled) {
                    e.preventDefault();
                    return;
                }
                kirim.disabled = true;
                kirim.textContent = 'Memproses...';
            });
        })();
    </script>
@endsection