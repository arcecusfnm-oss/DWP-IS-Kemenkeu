@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Daftar Pemasukan Organisasi')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/bidang.css') }}?v={{ filemtime(public_path('css/bidang.css')) }}">

    <div class="content bidang-page">
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div class="program-header-info">
                    <h1>Pemasukan Organisasi</h1>
                    @php
                        $desimalTotal = fmod((float) $totalPemasukan, 1.0) !== 0.0 ? 2 : 0;
                    @endphp
                    <span class="program-bidang-badge">
                        Total Pemasukan: Rp {{ number_format((float) $totalPemasukan, $desimalTotal, ',', '.') }}
                    </span>
                </div>

                <div class="trx-header-aksi">
                    {{-- T-151: filter tampilan transaksi batal (default disembunyikan) --}}
                    <form action="{{ route('keuangan.pemasukan.index') }}" method="GET">
                        @if (request()->filled('cari'))
                            <input type="hidden" name="cari" value="{{ request('cari') }}">
                        @endif
                        <label class="trx-filter-batal">
                            <input type="checkbox" name="tampilkan_batal" value="1"
                                @checked(request()->boolean('tampilkan_batal'))
                                onchange="this.form.submit()">
                            Tampilkan transaksi batal
                        </label>
                    </form>

                    <a href="{{ route('keuangan.pemasukan.create') }}" class="btn-primary">
                        + Catat Pemasukan
                    </a>
                </div>
            </div>
        </div>

        <x-pesan-konfirmasi :galat="false" tutup />
        <x-pesan-konfirmasi :sukses="false" tutup />

        <div class="bidang-card program-daftar-card">
            <div class="program-card-heading">
                <div>
                    <h2>Daftar Transaksi Pemasukan</h2>
                    <p>Seluruh pemasukan organisasi yang tercatat oleh Bendahara.</p>
                </div>

                @include('keuangan.transaksi._cari', ['rute' => 'keuangan.pemasukan.index', 'jenis' => 'pemasukan'])
            </div>

            @if (request()->filled('cari') && $pemasukan->total() === 0)
                <div class="trx-kosong" role="status">
                    <span aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4M8.5 8.5l5 5m0-5-5 5"/></svg>
                    </span>
                    <strong>Data tidak ditemukan</strong>
                    <p>Coba kata kunci lain.</p>
                </div>
            @else
            <div class="bidang-table-wrapper">
                <table class="bidang-table program-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tanggal</th>
                            <th>Rekening</th>
                            <th>Keterangan</th>
                            <th>Bidang</th>
                            <th>Kategori</th>
                            <th>Nomor Nota</th>
                            <th>Nominal</th>
                            <th>Status Pembayaran</th>
                            <th>Jenis</th>
                            <th>Status</th>
                            <th>Pemosting</th>
                            <th>Waktu Posting</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pemasukan as $index => $item)
                            @php
                                $nominalAngka = (float) $item->nominal;
                                $desimalItem  = fmod($nominalAngka, 1.0) !== 0.0 ? 2 : 0;
                                $labelStatus  = match ($item->status_posting) {
                                    'diposting' => 'Diposting',
                                    'batal'     => 'Batal',
                                    default     => 'Belum diposting',
                                };
                                $bisaHapus = $item->status_posting === 'belum_diposting';
                            @endphp
                            <tr @class(['trx-baris-batal' => $item->status_posting === 'batal'])>
                                <td>{{ $pemasukan->firstItem() + $index }}</td>
                                <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d-m-Y') }}</td>
                                <td>{{ $item->nama_rekening }}</td>
                                <td>{{ $item->keterangan }}</td>
                                <td>{{ $item->nama_bidang ?? '-' }}</td>
                                <td>{{ $item->nama_kategori ?? '-' }}</td>
                                <td>{{ $item->nomor_nota ?? '-' }}</td>
                                <td><strong class="trx-nominal">Rp {{ number_format($nominalAngka, $desimalItem, ',', '.') }}</strong></td>
                                <td>
                                    <span class="trx-status" data-status-pembayaran="{{ $item->status_pembayaran }}">
                                        {{ $item->status_pembayaran === 'lunas' ? 'Lunas' : 'Belum Lunas' }}
                                    </span>
                                </td>
                                <td><span class="program-bidang-badge">Masuk</span></td>
                                <td><span class="trx-status" data-status="{{ $item->status_posting }}">{{ $labelStatus }}</span></td>
                                <td>{{ $item->nama_pemosting ?? '-' }}</td>
                                <td>
                                    {{ $item->diposting_pada ? \Carbon\Carbon::parse($item->diposting_pada)->format('d-m-Y H:i') : '-' }}
                                </td>
                                <td>
                                    <div class="trx-aksi">
                                        <a href="{{ route('keuangan.transaksi.bukti.index', $item->id_transaksi_keuangan) }}"
                                            class="trx-btn trx-btn-posting">Bukti</a>
                                        @if ($bisaHapus && auth()->user()?->peran?->nama_peran === 'Bendahara')
                                            <a href="{{ route('keuangan.transaksi.edit', $item->id_transaksi_keuangan) }}"
                                                class="trx-btn trx-btn-posting">Edit</a>
                                            @if ($item->status_pembayaran === 'lunas')
                                                <button type="button" class="trx-btn trx-btn-posting"
                                                    data-url="{{ route('keuangan.transaksi.posting', $item->id_transaksi_keuangan) }}">Posting</button>
                                            @endif
                                            <button type="button" class="trx-btn trx-btn-hapus"
                                                data-url="{{ route('keuangan.transaksi.destroy', $item->id_transaksi_keuangan) }}">Hapus</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="bidang-kosong">
                                    {{ $pesan ?? 'Belum ada catatan pemasukan.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @endif

            @if ($pemasukan->hasPages())
                <div class="program-pagination">
                    <span>
                        Menampilkan {{ $pemasukan->firstItem() }}-{{ $pemasukan->lastItem() }}
                        dari {{ $pemasukan->total() }} transaksi
                    </span>
                    {{ $pemasukan->links() }}
                </div>
            @endif
        </div>
    </div>

    @include('keuangan.transaksi._aksi')
@endsection