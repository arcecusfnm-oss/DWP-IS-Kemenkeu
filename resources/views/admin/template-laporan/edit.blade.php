@extends('layouts.admin')

@section('title', $templat ? 'Ubah Templat Laporan' : 'Tambah Templat Laporan')

@section('content')
<div class="content akun-page template-page">
    <div class="kartu-besar">
    @include('partials.kartu-besar')
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>{{ $templat ? 'Ubah Templat Laporan' : 'Tambah Templat Laporan' }}</h1>
                <p>Atur nama kolom yang digunakan pada formulir laporan kegiatan seluruh bidang.</p>
            </div>
        </div>
    </div>

    <form action="{{ $templat ? route('admin.template-laporan.update') : route('admin.template-laporan.store') }}"
              method="POST"
              class="akun-form pk-form {{ $errors->any() ? 'ada-error' : '' }}"
              novalidate>
            @csrf
            @if ($templat)
                @method('PUT')
            @endif

            <div class="akun-form-judul">
                <div class="pk-judul-wrap">
                    <h2><i></i> Konfigurasi Kolom Laporan</h2>
                    <p class="akun-hint">Perubahan templat berlaku secara global untuk formulir laporan kegiatan berikutnya.</p>
                </div>
                <span>* Kolom wajib diisi</span>
            </div>

            @if ($errors->any())
                <div class="akun-alert-error" role="alert">
                    <x-icon name="x-circle" :size="22" />
                    <div>
                        <strong>Periksa kembali isian Anda.</strong>
                        <span>Terdapat beberapa kolom yang belum diisi dengan benar.</span>
                    </div>
                </div>
            @endif

            @php
                $fields = [
                    'label_judul_kegiatan' => 'Judul Kegiatan',
                    'label_tanggal_kegiatan' => 'Tanggal Kegiatan',
                    'label_penjelasan_singkat' => 'Penjelasan Singkat',
                    'label_dokumentasi' => 'Dokumentasi',
                ];

                $descriptions = [
                    'label_judul_kegiatan' => 'Nama kolom judul kegiatan pada formulir laporan.',
                    'label_tanggal_kegiatan' => 'Nama kolom tanggal pelaksanaan kegiatan.',
                    'label_penjelasan_singkat' => 'Nama kolom penjelasan atau deskripsi kegiatan.',
                    'label_dokumentasi' => 'Nama kolom dokumentasi kegiatan.',
                ];
            @endphp

            @foreach (collect($fields)->chunk(2) as $baris)
                <div class="akun-baris">
                    @foreach ($baris as $field => $label)
                        <div class="akun-field {{ $errors->has($field) ? 'has-error' : '' }}">
                            <label for="{{ $field }}">{{ $label }} <em>*</em></label>
                            <div class="akun-input">
                                <input type="text" id="{{ $field }}" name="{{ $field }}" maxlength="255"
                                       value="{{ old($field, $templat->$field ?? '') }}"
                                       @error($field) aria-invalid="true" @enderror>
                            </div>
                            @error($field)
                                <p class="akun-error" role="alert"><x-icon name="x-circle" :size="14" /> {{ $message }}</p>
                            @else
                                <p class="akun-hint">{{ $descriptions[$field] }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            @endforeach

            <div class="akun-form-aksi">
                <a href="{{ route('admin.laporan.templat') }}" class="akun-btn-batal">&larr; Batal</a>
                <button type="submit" class="akun-btn-simpan">{{ $templat ? 'Simpan Perubahan' : 'Simpan Templat' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    .template-card {
        background: #fff;
        border: 1px solid #e9e5df;
        border-radius: 14px;
        padding: clamp(18px, 4vw, 30px);
        box-shadow: 0 3px 14px rgba(30, 30, 30, .04);
    }

    .template-card-heading {
        padding-bottom: 20px;
        margin-bottom: 22px;
        border-bottom: 1px solid #eeeae5;
    }

    .template-card-heading h2 {
        margin: 0;
        color: #333;
        font-size: 20px;
    }

    .template-card-heading p {
        color: #777;
        font-size: 14px;
        line-height: 1.6;
        margin: 8px 0 0;
    }

    .template-fields {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px;
    }

    .template-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
    }

    .template-field label {
        color: #3b3b3b;
        font-size: 14px;
        font-weight: 600;
    }

    .template-field input {
        box-sizing: border-box;
        width: 100%;
        min-height: 44px;
        border: 1px solid #d9d5cf;
        border-radius: 8px;
        padding: 10px 12px;
        font: inherit;
        color: #333;
        background: #fff;
    }

    .template-field input:focus {
        outline: none;
        border-color: #92764b;
        box-shadow: 0 0 0 3px rgba(146, 118, 75, .13);
    }

    .template-field input[aria-invalid="true"] {
        border-color: #b94343;
    }

    .template-field small {
        color: #888;
        font-size: 12px;
        line-height: 1.5;
    }

    .template-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        margin-top: 28px;
        padding-top: 20px;
        border-top: 1px solid #eeeae5;
    }

    @media (max-width: 600px) {
        .template-page {
            padding-top: 0;
        }

        .template-fields {
            grid-template-columns: minmax(0, 1fr);
            gap: 18px;
        }

        .template-actions {
            align-items: stretch;
            flex-direction: column-reverse;
        }
    }
    .kartu-besar .template-card { padding: 18px 8px 8px; background: transparent; border: 0; box-shadow: none; }
    /* pk-templat-rapi: jarak teks bantuan dan isi kolom tanpa ikon */
    .kartu-besar .akun-form > .akun-hint { margin: 4px 0 22px; }
    .kartu-besar .akun-form .akun-input input[type="text"] { padding-left: 16px; }
    .kartu-besar .pk-judul-wrap .akun-hint { margin: 4px 0 0 24px; }
</style>
@endpush
