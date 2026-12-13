@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Riwayat Laporan Kegiatan')

@section('content')
<div class="content riwayat">
    <div class="riwayat-judul">
        <h1 class="serif">Riwayat Laporan Kegiatan</h1>
        <a href="{{ url()->previous() }}" class="riwayat-tombol">&larr; Kembali</a>
    </div>

    <h2 class="serif">Daftar Laporan Periode {{ $data['tahun'] ?? '' }}</h2>

    {{-- Form filter: method GET, jadi pilihan tampil di alamat halaman --}}
    <form method="GET" action="{{ route('laporan-kegiatan.riwayat') }}" class="riwayat-filter">
        <label>Periode Tahun
            <select name="tahun">
                @foreach ($data['daftar_tahun'] ?? [] as $tahun)
                    <option value="{{ $tahun }}" @selected($tahun == $data['tahun'])>{{ $tahun }}</option>
                @endforeach
            </select>
        </label>

        <label>Bidang
            <select name="id_bidang">
                <option value="">Semua Bidang</option>
                @foreach ($daftarBidang as $bidang)
                    <option value="{{ $bidang->id_bidang }}" @selected(request('id_bidang') == $bidang->id_bidang)>
                        {{ $bidang->nama_bidang }}
                    </option>
                @endforeach
            </select>
        </label>

        <label class="riwayat-cari">Pencarian
            <input type="search" name="cari" maxlength="100" value="{{ request()->string('cari') }}" placeholder="Cari nama kegiatan...">
        </label>

        <button type="submit" class="riwayat-tombol">Terapkan</button>
    </form>

    @if ($gagal)
        <p class="riwayat-kosong">{{ $data['pesan'] }} <a href="{{ route('laporan-kegiatan.riwayat') }}">Atur ulang filter</a></p>
    @else
        <div class="riwayat-gulir">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Bidang</th>
                        <th>Nama Kegiatan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data['data'] as $laporan)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($laporan['tanggal_kegiatan'])->locale('id')->translatedFormat('j M Y') }}</td>
                            <td>{{ $laporan['nama_bidang'] }}</td>
                            <td><strong>{{ $laporan['judul_kegiatan'] }}</strong></td>
                            <td><span class="riwayat-status">{{ $laporan['status'] }}</span></td>
                            <td>
                                <details>
                                    <summary class="riwayat-tombol">Lihat</summary>
                                    <p>{{ $laporan['penjelasan_singkat'] ?: 'Belum ada penjelasan.' }}</p>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="riwayat-kosong">Data tidak ditemukan</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($data['last_page'] > 1)
            <div class="riwayat-halaman">
                @if ($data['prev_page_url'])
                    <a href="{{ $data['prev_page_url'] }}" class="riwayat-tombol">Sebelumnya</a>
                @endif
                <span>Halaman {{ $data['current_page'] }} dari {{ $data['last_page'] }}</span>
                @if ($data['next_page_url'])
                    <a href="{{ $data['next_page_url'] }}" class="riwayat-tombol">Berikutnya</a>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection

@push('styles')
<style>
    .content.riwayat { box-sizing: border-box; width: calc(100% - 48px); max-width: 1200px; margin: 24px auto; padding: 20px; background: #fff; border-radius: 14px; color: #2D221D; }
    .riwayat-judul { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; background: #FFF1EC; border-radius: 10px; padding: 16px; }
    .riwayat-judul h1 { margin: 0; font-size: 26px; }
    .riwayat h2 { font-size: 17px; }
    .riwayat-filter { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; margin-bottom: 14px; }
    .riwayat-filter label { display: flex; flex-direction: column; gap: 4px; font-size: 12px; font-weight: 600; }
    .riwayat-filter select, .riwayat-filter input { font: inherit; padding: 8px 12px; min-width: 150px; border: 1px solid #E5CFC4; border-radius: 8px; background: #fff; }
    .riwayat-cari { flex: 1; }
    .riwayat-tombol { display: inline-block; font: inherit; font-size: 13px; font-weight: 600; color: #2D221D; background: #fff; border: 1px solid #E5CFC4; border-radius: 8px; padding: 8px 14px; text-decoration: none; cursor: pointer; }
    .riwayat-gulir { overflow-x: auto; border: 1px solid #EBDAD0; border-radius: 10px; }
    .riwayat table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    .riwayat th { background: #FCEAE0; text-align: left; white-space: nowrap; }
    .riwayat th, .riwayat td { padding: 14px 16px; border-bottom: 1px solid #F0DDD3; vertical-align: top; }
    .riwayat-status { background: #BBF7D0; color: #166534; border-radius: 999px; padding: 3px 10px; font-size: 12px; font-weight: 600; white-space: nowrap; }
    .riwayat summary { list-style: none; }
    .riwayat details p { max-width: 260px; white-space: pre-wrap; }
    .riwayat-kosong { text-align: center; padding: 24px; }
    .riwayat-halaman { display: flex; justify-content: flex-end; align-items: center; gap: 10px; margin-top: 12px; font-size: 13px; }
</style>
@endpush