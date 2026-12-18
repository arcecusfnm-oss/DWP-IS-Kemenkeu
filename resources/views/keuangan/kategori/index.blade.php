@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Kategori Transaksi')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/bidang.css') }}?v={{ filemtime(public_path('css/bidang.css')) }}">

    @php
        $labelJenis = [
            'masuk'    => 'Masuk',
            'keluar'   => 'Keluar',
            'keduanya' => 'Masuk dan Keluar',
        ];
    @endphp

    <div class="content bidang-page kategori-page">
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div class="program-header-info">
                    <h1>Kategori Transaksi</h1>
                    <span class="program-bidang-badge">Mata Anggaran</span>
                </div>
            </div>
        </div>

        <x-pesan-konfirmasi />

        <form action="{{ route('keuangan.kategori.store') }}"
              method="POST"
              class="akun-form kategori-form"
              novalidate>
            @csrf

            <h2>Tambah Kategori</h2>

            <div class="kategori-grid">
                <div class="akun-field {{ $errors->has('nama_kategori') ? 'has-error' : '' }}">
                    <label for="nama_kategori">Nama Kategori <em>*</em></label>
                    <div class="akun-input">
                        <input type="text" id="nama_kategori" name="nama_kategori"
                               value="{{ old('nama_kategori') }}" maxlength="100"
                               placeholder="Contoh: Donasi"
                               required aria-invalid="{{ $errors->has('nama_kategori') ? 'true' : 'false' }}">
                    </div>
                    @error('nama_kategori')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="akun-field {{ $errors->has('jenis') ? 'has-error' : '' }}">
                    <label for="jenis">Jenis <em>*</em></label>
                    <div class="akun-input">
                        <select id="jenis" name="jenis" required
                                aria-invalid="{{ $errors->has('jenis') ? 'true' : 'false' }}">
                            <option value="">Pilih jenis</option>
                            @foreach ($daftarJenis as $jenis)
                                <option value="{{ $jenis }}" {{ old('jenis') === $jenis ? 'selected' : '' }}>
                                    {{ $labelJenis[$jenis] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('jenis')
                        <p class="akun-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <button type="submit" class="btn-primary">Simpan Kategori</button>
        </form>

        <div class="bidang-card program-daftar-card">
            <div class="program-card-heading">
                <div>
                    <h2>Daftar Kategori</h2>
                    <p>Kategori aktif muncul pada pilihan mata anggaran sesuai jenisnya.</p>
                </div>
            </div>

            <div class="bidang-table-wrapper">
                <table class="bidang-table program-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Kategori</th>
                            <th>Jenis</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kategori as $index => $item)
                            <tr>
                                <td>{{ $kategori->firstItem() + $index }}</td>
                                <td>{{ $item->nama_kategori }}</td>
                                <td><span class="program-bidang-badge">{{ $labelJenis[$item->jenis] ?? $item->jenis }}</span></td>
                                <td>{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="bidang-kosong">
                                    {{ $pesan ?? 'Belum ada kategori transaksi.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($kategori->hasPages())
                <div class="program-pagination">
                    <span>
                        Menampilkan {{ $kategori->firstItem() }}–{{ $kategori->lastItem() }}
                        dari {{ $kategori->total() }} kategori
                    </span>
                    {{ $kategori->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection

@push('styles')
<style>
    .kategori-form {
        display: block;
        margin-bottom: 22px;
        padding: 22px;
        border: 1px solid #eee2dc;
        border-radius: 14px;
        background: #fff;
    }

    .kategori-form h2 {
        margin: 0 0 16px;
        color: #49352d;
        font-size: 18px;
    }

    .kategori-form > .btn-primary {
        display: flex;
        align-items: center;
        justify-content: center;
        width: auto;
        min-width: 160px;
        min-height: 42px;
        margin-left: auto;
        padding: 10px 20px;
        border: 1px solid var(--utama);
        border-radius: 8px;
        background: var(--utama);
        color: var(--utama-teks);
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.2s ease;
    }

    .kategori-form > .btn-primary:hover {
        background: var(--utama-hover);
        border-color: var(--utama-hover);
    }

    .kategori-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px 20px;
        margin-bottom: 18px;
    }

    .kategori-grid .akun-field {
        min-width: 0;
        margin: 0;
    }

    .kategori-grid .akun-input input,
    .kategori-grid .akun-input select {
        width: 100%;
        box-sizing: border-box;
    }

    .kategori-page .program-table {
        min-width: 480px;
    }

    @media (max-width: 600px) {
        .kategori-form {
            padding: 16px;
        }

        .kategori-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .kategori-form .btn-primary {
            width: 100%;
        }
    }
</style>
@endpush
