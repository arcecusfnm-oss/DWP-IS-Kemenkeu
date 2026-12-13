@extends('layouts.bidang')

@section('title', 'Kegiatan')

@section('content')
    <div class="content bidang-page">

        {{-- HEADER --}}
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div class="program-header-info">
                    <h1>Kegiatan</h1>
                    <span class="program-bidang-badge">
                        {{ $namaBidang ?? 'Bidang' }}
                    </span>
                </div>

                <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                    <a href="{{ route('laporan-kegiatan.riwayat') }}" style="display:inline-flex; align-items:center; gap:8px; padding:12px 20px; border:1px solid #8C3B14; border-radius:10px; background:#FFF1EC; color:#8C3B14; font-weight:600; text-decoration:none;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        Riwayat
                    </a>

                    <a href="{{ route('kegiatan.create') }}" class="bidang-btn-tambah" style="background: #b5532a;">
                        <span>+</span> Tambah Kegiatan
                    </a>
                </div>
            </div>
        </div>

        <x-pesan-konfirmasi :galat="! old('ubah_id') ? session('galat') : false" />



        {{-- DAFTAR KEGIATAN --}}
        <div class="bidang-card program-daftar-card">

            <div class="program-card-heading">
                <div>
                    <h2>Daftar Kegiatan</h2>
                    <p>Tahapan pelaksanaan setiap program kerja bidang {{ strtolower($namaBidang ?? 'ini') }}.</p>
                </div>

                <form action="{{ route('kegiatan.index') }}" method="GET" class="kegiatan-filter-form">
                    <div class="program-search">
                        <input type="search" name="cari" value="{{ request('cari') }}"
                               placeholder="Cari kegiatan..." aria-label="Cari kegiatan">
                        <button type="submit">Cari</button>
                    </div>

                    <select name="program" onchange="this.form.submit()" aria-label="Filter Program Kerja"
                            class="kegiatan-filter-select">
                        <option value="">Program Kerja: Semua program</option>
                        @foreach ($daftarProgram as $prog)
                            <option value="{{ $prog->id_program_kerja }}" @selected($programDipilih === (int) $prog->id_program_kerja)>
                                {{ $prog->nama_program }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="bidang-table-wrapper">
                <table class="bidang-table program-table">
                    <thead>
                        <tr>
                            <th style="width: auto; text-align: left;">NAMA KEGIATAN</th>
                            <th>PROGRAM KERJA</th>
                            <th>TANGGAL</th>
                            <th style="width: 220px;">AKSI</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($kegiatan as $item)
                            @php
                                $mulai = \Carbon\Carbon::parse($item->tanggal_mulai);
                                $selesai = \Carbon\Carbon::parse($item->tanggal_selesai);
                                $teksTanggal = $mulai->isSameDay($selesai)
                                    ? $mulai->format('d M Y')
                                    : $mulai->format('d M') . ' - ' . $selesai->format('d M Y');
                            @endphp
                            <tr>
                                <td style="text-align: left;">
                                    <strong>{{ $item->nama_kegiatan }}</strong>
                                </td>
                                <td>{{ $item->nama_program }}</td>
                                <td style="white-space: nowrap;">{{ $teksTanggal }}</td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 6px;">
                                        <button type="button" disabled title="Fitur lihat detail menyusul"
                                                class="program-btn-edit program-btn-disabled"
                                                style="background: #1e2d4a; border-color: #1e2d4a; color: #fff;">
                                            Lihat
                                        </button>
                                        <button type="button" data-ubah-kegiatan
                                                data-url="{{ route('kegiatan.update', $item->id_kegiatan) }}"
                                                data-id="{{ $item->id_kegiatan }}"
                                                data-nama="{{ $item->nama_kegiatan }}"
                                                data-mulai="{{ substr((string) $item->tanggal_mulai, 0, 10) }}"
                                                data-selesai="{{ substr((string) $item->tanggal_selesai, 0, 10) }}"
                                                data-deskripsi="{{ $item->deskripsi }}"
                                                class="program-btn-edit"
                                                style="background: #c2653d; border-color: #c2653d; color: #fff;">
                                            Edit
                                        </button>
                                        <button type="button" data-hapus-kegiatan
                                                data-url="{{ route('kegiatan.destroy', $item->id_kegiatan) }}"
                                                data-nama="{{ $item->nama_kegiatan }}"
                                                class="program-btn-edit"
                                                style="background: #7d3115; border-color: #7d3115; color: #fff;">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="bidang-kosong">
                                    {{ request('cari') || $programDipilih ? 'Kegiatan tidak ditemukan.' : 'Belum ada kegiatan untuk bidang ini.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($kegiatan->hasPages())
                <div class="program-pagination">
                    <span>
                        Menampilkan {{ $kegiatan->firstItem() }}–{{ $kegiatan->lastItem() }}
                        dari {{ $kegiatan->total() }} kegiatan
                    </span>

                    {{ $kegiatan->links() }}
                </div>
            @endif

        </div>
        </div>
            {{-- DIALOG KONFIRMASI HAPUS KEGIATAN (T-096) --}}
        <div class="hapus-keg-overlay" id="hapusKegOverlay" hidden>
            <div class="hapus-keg-dialog" role="dialog" aria-modal="true" aria-labelledby="hapusKegJudul">
                <h3 id="hapusKegJudul">Hapus Kegiatan?</h3>
                <p>Kegiatan <b id="hapusKegNama"></b> akan dihapus dari daftar kegiatan.</p>

                <form method="POST" id="hapusKegForm" action="">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="konfirmasi" value="1">

                    <div class="hapus-keg-aksi">
                        <button type="button" id="hapusKegBatal" class="hapus-keg-btn hapus-keg-batal">Batal</button>
                        <button type="submit" id="hapusKegYa" class="hapus-keg-btn hapus-keg-ya">Ya, Hapus</button>
                    </div>
                </form>
            </div>
        </div>

        <style>
            .hapus-keg-overlay {
                position: fixed;
                inset: 0;
                z-index: 1000;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 16px;
                background: rgba(73, 49, 38, .45);
            }
            .hapus-keg-overlay[hidden] { display: none; }
            .hapus-keg-dialog {
                width: 100%;
                max-width: 420px;
                padding: 24px;
                border-radius: 16px;
                background: #fff;
                box-shadow: 0 12px 40px rgba(73, 49, 38, .25);
                text-align: center;
            }
            .hapus-keg-dialog h3 { margin: 0 0 10px; font-size: 20px; color: #493126; }
            .hapus-keg-dialog p { margin: 0 0 20px; color: #75645A; font-size: 14px; line-height: 1.6; }
            .hapus-keg-dialog b { color: #493126; overflow-wrap: anywhere; }
            .hapus-keg-aksi { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
            .hapus-keg-btn {
                flex: 1 1 140px;
                padding: 11px 18px;
                border-radius: 8px;
                border: 1px solid transparent;
                font-size: 14px;
                font-weight: 600;
                cursor: pointer;
            }
            .hapus-keg-batal { background: #fff; border-color: #D9C8BC; color: #493126; }
            .hapus-keg-ya { background: #7d3115; color: #fff; }
            .hapus-keg-ya:disabled { opacity: .6; cursor: not-allowed; }
        </style>

        <script>
            (function () {
                const overlay = document.getElementById('hapusKegOverlay');
                const form = document.getElementById('hapusKegForm');
                const nama = document.getElementById('hapusKegNama');
                const tombolBatal = document.getElementById('hapusKegBatal');
                const tombolYa = document.getElementById('hapusKegYa');
                if (!overlay) return;

                function buka(url, namaKegiatan) {
                    form.action = url;
                    nama.textContent = namaKegiatan;
                    tombolYa.disabled = false;
                    overlay.hidden = false;
                    tombolBatal.focus();
                }

                function tutup() {
                    overlay.hidden = true;
                    form.action = '';
                }

                document.querySelectorAll('[data-hapus-kegiatan]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        buka(btn.dataset.url, btn.dataset.nama);
                    });
                });

                tombolBatal.addEventListener('click', tutup);
                overlay.addEventListener('click', function (e) { if (e.target === overlay) tutup(); });
                document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !overlay.hidden) tutup(); });
                form.addEventListener('submit', function () { tombolYa.disabled = true; });
            })();
        </script>

        {{-- DIALOG UBAH KEGIATAN (T-091) --}}
        @include('kegiatan._ubah')
@endsection