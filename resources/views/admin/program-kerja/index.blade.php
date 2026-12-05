@extends(auth()->user()->peran?->nama_peran === 'Penasihat' ? 'layouts.penasihat' : 'layouts.admin')
@section('title', 'Program Kerja Seluruh Bidang')

{{--
    T-94 (B-044): daftar program kerja SELURUH bidang, hanya baca.
    Struktur dan kelas CSS disamakan dengan halaman Kelola Akun (admin/akun/index).
    Data dari ProgramKerjaController::seluruhBidang (T-93):
      $programKerja  paginator (id_program_kerja, nama_program, tujuan,
                     tanggal_mulai, tanggal_selesai, id_bidang, nama_bidang)
      $daftarBidang  untuk dropdown filter
      $bidangDipilih id_bidang terpilih atau null

    Layout 'layouts.admin' dipakai Admin dan Penasihat, jadi view ini bisa dipakai keduanya.
    Sisa ruang: kolom Status/Aksi (B-051, B-123) bisa ditambah di akhir tabel nanti
    (tambah <col>, <th class="kolom-aksi">, dan <td>). Jangan tampilkan tombol apa pun sekarang.
--}}

@section('content')
    @php
        // Kolom Surat (T-070) hanya untuk Admin; halaman ini juga dipakai Penasihat
        $adalahAdmin = auth()->user()->peran?->nama_peran === 'Admin';

        // Mode antrean persetujuan (T-104): view yang sama, route admin.program-kerja.diajukan
        $antrean = request()->routeIs('admin.program-kerja.diajukan');

        $namaRouteIndex = auth()->user()->peran?->nama_peran === 'Penasihat'
            ? 'penasihat.program-kerja.index'
            : ($antrean ? 'admin.program-kerja.diajukan' : 'admin.program-kerja.index');

        $namaBidangDipilih = $bidangDipilih
            ? optional($daftarBidang->firstWhere('id_bidang', $bidangDipilih))->nama_bidang
            : null;
        $adaFilter = $namaBidangDipilih !== null || (! $antrean && $statusDipilih !== null);
        $daftarStatus = ['Diajukan', 'Disetujui', 'Ditolak', 'Berjalan', 'Selesai'];

        $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $tgl = function ($nilai) use ($bulan) {
            if (! $nilai) {
                return '-';
            }
            $c = \Carbon\Carbon::parse($nilai);
            return $c->day . ' ' . $bulan[$c->month] . ' ' . $c->year;
        };

        // Warna pill per bidang: [latar, teks]. Bidang lain memakai warna bawaan akun-pill.
        $warnaBidang = [
            'Sekretariat'   => ['#f9d2bc', '#7a3b1e'],
            'Sosial Budaya' => ['#e4e7fb', '#3b4390'],
            'Ekonomi'       => ['#fdf0b5', '#6b5200'],
            'Pendidikan'    => ['#bff0b0', '#1f5a14'],
            'Bendahara'     => ['#cdf6e4', '#10634a'],
        ];
        $gayaPill = function ($nama) use ($warnaBidang) {
            return isset($warnaBidang[$nama])
                ? "background: {$warnaBidang[$nama][0]}; color: {$warnaBidang[$nama][1]};"
                : '';
        };
    @endphp

    <div class="content akun-page">

        {{-- Header --}}
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div>
                    <h1>{{ $antrean ? 'Antrean Persetujuan' : 'Program Kerja Seluruh Bidang' }}</h1>
                    <p>{{ $antrean ? 'Program kerja berstatus Diajukan yang menunggu persetujuan.' : 'Daftar program kerja dari semua bidang.' }}</p>
                </div>
                @if ($adalahAdmin)
                    <a class="skb-pindah" href="{{ route($antrean ? 'admin.program-kerja.index' : 'admin.program-kerja.diajukan') }}">
                        {{ $antrean ? 'Semua Program Kerja' : 'Antrean Persetujuan' }}
                    </a>
                @endif
            </div>
        </div>

        @unless ($antrean)
        {{-- Akses khusus Program Kerja Sekretariat --}}
        <div class="skb-navigasi-sekretariat">
            <div>
                <strong>Program Kerja Sekretariat</strong>
                <p>Kelola program kerja khusus bidang Sekretariat.</p>
            </div>
            <a href="{{ route('program-kerja.sekretariat.index') }}">
                Buka Sekretariat
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
        @endunless

        @if ($antrean && session('sukses'))
            <div class="skb-pesan" role="status">{{ session('sukses') }}</div>
        @endif
        @error('persetujuan')
            <div class="skb-pesan galat" role="alert">{{ $message }}</div>
        @enderror

        {{-- Alert galat (filter bidang tidak valid) --}}
        @error('bidang')
            <div class="akun-alert akun-alert-galat" id="skbGalat" role="alert">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10" />
                    <path d="M12 8v4M12 16h.01" />
                </svg>
                <strong>{{ $message }}</strong>
                <button type="button" class="akun-alert-tutup" onclick="document.getElementById('skbGalat').remove()"
                    aria-label="Tutup">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round">
                        <path d="M18 6 6 18M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @enderror

        {{-- Tabel + filter --}}
        <div class="akun-panel">
            <form method="GET" action="{{ route($namaRouteIndex) }}" class="akun-filter">
                <div class="akun-filter-grup">
                    <label for="fBidang">Bidang</label>
                    <select name="bidang" id="fBidang">
                        <option value="">Semua Bidang</option>
                        @foreach ($daftarBidang as $b)
                            <option value="{{ $b->id_bidang }}" @selected((int) $bidangDipilih === (int) $b->id_bidang)>
                                {{ $b->nama_bidang }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @unless ($antrean)
                <div class="akun-filter-grup">
                    <label for="fStatus">Status</label>
                    <select name="status" id="fStatus">
                        <option value="">Semua Status</option>
                        @foreach ($daftarStatus as $s)
                            <option value="{{ $s }}" @selected($statusDipilih === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                @endunless

                <button type="submit" class="skb-terapkan">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="22 3 2 3 10 12.5 10 19 14 21 14 12.5 22 3" />
                    </svg>
                    Terapkan
                </button>

                <a href="{{ route($namaRouteIndex) }}" class="akun-btn-reset">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                        <path d="M3 3v5h5" />
                    </svg>
                    Atur Ulang
                </a>

                @if ($adaFilter)
                    <div class="akun-filter-info">
                        Filter Aktif:
                        @if ($namaBidangDipilih) <span>{{ $namaBidangDipilih }}</span> @endif
                        @if (! $antrean && $statusDipilih) <span>{{ $statusDipilih }}</span> @endif
                    </div>
                @endif
            </form>

            {{-- Tabel selalu tampil, header kolom tidak ikut hilang saat data kosong --}}
            <div class="akun-tabel-wrap">
                <table class="akun-tabel skb-tabel">
                    <colgroup>
                        <col style="width: 5%">
                        <col style="width: 22%">
                        <col style="width: 14%">
                        <col style="width: 25%">
                        <col style="width: 12%">
                        <col style="width: 12%">
                        <col style="width: 10%">
                        @if ($adalahAdmin) <col style="width: 12%"> @endif
                    </colgroup>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Program</th>
                            <th>Bidang</th>
                            <th>Deskripsi</th>
                            <th>{{ $antrean ? 'Tanggal Pengajuan' : 'Tanggal Mulai' }}</th>
                            <th>{{ $antrean ? 'Jadwal Pelaksanaan' : 'Tanggal Selesai' }}</th>
                            <th>Status</th>
                            @if ($adalahAdmin) <th @class(['kolom-aksi' => $antrean])>{{ $antrean ? 'Aksi' : 'Surat' }}</th> @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($programKerja as $i => $p)
                            <tr>
                                <td>{{ $programKerja->firstItem() + $i }}</td>
                                <td><strong>{{ $p->nama_program }}</strong></td>
                                <td>
                                    <span class="akun-pill" @style([$gayaPill($p->nama_bidang) => isset($warnaBidang[$p->nama_bidang])])>{{ $p->nama_bidang }}</span>
                                </td>
                                <td>
                                    <span class="skb-deskripsi" title="{{ $p->tujuan }}">{{ $p->tujuan ?: '-' }}</span>
                                </td>
                                @if ($antrean)
                                    <td>{{ $tgl($p->created_at ?? null) }}</td>
                                    <td>{{ $tgl($p->tanggal_mulai) }} &ndash; {{ $tgl($p->tanggal_selesai) }}</td>
                                @else
                                    <td>{{ $tgl($p->tanggal_mulai) }}</td>
                                    <td>{{ $tgl($p->tanggal_selesai) }}</td>
                                @endif
                                <td>{{ $p->status ?: '-' }}</td>
                                @if ($adalahAdmin)
                                    <td>
                                        @if ($antrean)
                                            <div class="aksi-baris">
                                                <button type="button" class="sj-buka" data-nama="{{ $p->nama_program }}"
                                                    data-url="{{ route('admin.program-kerja.setujui', $p->id_program_kerja) }}">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>Setujui
                                                </button>
                                                @if (strcasecmp((string) $p->status, 'Diajukan') === 0)
                                                    <button type="button" class="rv-buka" data-nama="{{ $p->nama_program }}"
                                                        data-url="{{ route('admin.program-kerja.revisi', $p->id_program_kerja) }}">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>Revisi
                                                    </button>
                                                @endif
                                            </div>
                                        @else
                                            <button type="button" class="st-buka" data-nama="{{ $p->nama_program }}"
                                                data-url="{{ route('api.tautan-surat-program.terkait', $p->id_program_kerja) }}">
                                                Surat terkait
                                            </button>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($programKerja->isEmpty())
                {{-- Empty state, di bawah header kolom --}}
                <div class="akun-kosong">
                    <div class="akun-kosong-ikon">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                        </svg>
                    </div>
                    <h3 class="serif">{{ $antrean ? 'Tidak ada program yang menunggu persetujuan' : 'Belum ada program kerja' }}</h3>
                    <p>
                        @if ($antrean)
                            {{ $namaBidangDipilih ? 'Bidang ' . $namaBidangDipilih . ' tidak punya program berstatus Diajukan.' : 'Semua program yang diajukan sudah diproses.' }}
                        @elseif ($namaBidangDipilih)
                            Tidak ada data program kerja untuk bidang <b>{{ $namaBidangDipilih }}</b>.
                            Pilih bidang lain atau atur ulang filter.
                        @elseif ($statusDipilih)
                            Tidak ada program kerja berstatus <b>{{ $statusDipilih }}</b>.
                            Pilih status lain atau atur ulang filter.
                        @else
                            Belum ada program kerja yang tercatat di bidang mana pun.
                        @endif
                    </p>
                    @if ($adaFilter)
                        <div class="akun-kosong-aksi">
                            <a href="{{ route($namaRouteIndex) }}" class="akun-btn-ghost">Atur Ulang Filter</a>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Footer / pagination --}}
            <div class="akun-footer">
                <span>Menampilkan <b>{{ $programKerja->firstItem() ?? 0 }}-{{ $programKerja->lastItem() ?? 0 }}</b> dari
                    <b>{{ $programKerja->total() }}</b> program</span>

                @if ($programKerja->hasPages())
                    <div class="akun-page-nav">
                        @if ($programKerja->onFirstPage())
                            <span class="nav mati">‹ Sebelumnya</span>
                        @else
                            <a href="{{ $programKerja->previousPageUrl() }}" class="nav">‹ Sebelumnya</a>
                        @endif

                        @include('partials.nomor-halaman', ['paginator' => $programKerja])

                        @if ($programKerja->hasMorePages())
                            <a href="{{ $programKerja->nextPageUrl() }}" class="nav">Selanjutnya ›</a>
                        @else
                            <span class="nav mati">Selanjutnya ›</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($adalahAdmin)
        @include($antrean ? 'admin.program-kerja._setujui' : 'admin.program-kerja._surat-terkait')
    @if ($antrean)
        @include('admin.program-kerja._revisi')
    @endif
    @endif

    @push('scripts')
        <script>
            // Terapkan filter: susun alamat dari isi dropdown lalu buka halamannya.
            (() => {
                const form = document.querySelector('form.akun-filter');
                if (!form) return;

                const terapkan = (e) => {
                    if (e) e.preventDefault();
                    const url = new URL(form.getAttribute('action'), window.location.href);
                    form.querySelectorAll('select[name]').forEach((s) => {
                        if (s.value) url.searchParams.set(s.name, s.value);
                    });
                    window.location.assign(url.toString());
                };

                form.querySelectorAll('select').forEach((s) => s.addEventListener('change', () => terapkan()));
                form.querySelector('.skb-terapkan')?.addEventListener('click', terapkan);
            })();
        </script>
    @endpush

    @push('styles')
        <style>
            /* T-109: tombol Setujui dan Terapkan hijau (menimpa tema.css), Aksi sejajar */
            html body .akun-filter .skb-terapkan,
            html body .skb-tabel .sj-buka,
            html body .sj-dialog .sj-ya { background: #1b4a15 !important; border-color: #1b4a15 !important; color: #fff !important; }
            html body .akun-filter .skb-terapkan:hover,
            html body .skb-tabel .sj-buka:hover,
            html body .sj-dialog .sj-ya:hover { background: #183a14 !important; border-color: #183a14 !important; }
            .aksi-baris { display: flex; flex-wrap: nowrap; align-items: center; gap: 6px; }
            .aksi-baris .sj-buka, .aksi-baris .rv-buka { display: inline-flex; align-items: center; gap: 4px; flex: 0 0 auto; margin: 0; padding: 6px 10px; font-size: 12px; line-height: 1.2; white-space: nowrap; border-radius: 7px; } .aksi-baris svg { width: 14px; height: 14px; flex-shrink: 0; }
            .skb-tabel:has(th.kolom-aksi) { table-layout: auto; } .skb-tabel th.kolom-aksi { width: 1%; white-space: nowrap; } .skb-tabel:has(th.kolom-aksi) th:last-child, .skb-tabel:has(th.kolom-aksi) td:last-child { padding-right: 28px; }

            /* Hanya untuk elemen yang tidak ada di Kelola Akun */
            .skb-pindah { padding: 10px 16px; font-size: 13px; font-weight: 600; color: #fff; text-decoration: none; background: #7d4328; border-radius: 8px; }
            .skb-pesan { margin: 0 0 16px; padding: 12px 16px; color: #20491a; background: #e8f3e5; border: 1px solid #b9d9b2; border-radius: 8px; }
            .skb-pesan.galat { color: #8d3812; background: #fdf1ea; border-color: #f1d5c7; }

            .skb-terapkan {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                align-self: flex-end;
                padding: 11px 20px;
                border: 1px solid #1b4a15;
                border-radius: 10px;
                background: #1b4a15;
                color: #fff;
                font: inherit;
                font-size: 14px;
                font-weight: 600;
                cursor: pointer;
            }

            /* Ukuran tombol dan chip tetap, tidak berubah saat filter aktif */
            .akun-filter .akun-btn-reset,
            .akun-filter .skb-terapkan,
            .akun-filter .akun-filter-info {
                flex: 0 0 auto;
                white-space: nowrap;
            }

            /* Lebar kolom dikunci supaya sama untuk semua isi dan filter */
            .skb-tabel {
                table-layout: fixed;
                width: 100%;
                min-width: 860px;
            }

            .skb-tabel th,
            .skb-tabel td {
                overflow-wrap: anywhere;
            }

            .skb-tabel .akun-pill {
                white-space: nowrap;
            }

            .skb-deskripsi {
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
                line-height: 1.4;
            }

/* Navigasi Program Kerja Sekretariat */
.skb-navigasi-sekretariat {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin: 18px 0;
    padding: 20px 24px;
    border: 1px solid #ead7c9;
    border-radius: 12px;
    background: #fffaf6;
}

.skb-navigasi-sekretariat strong {
    display: block;
    color: #63351f;
    font-size: 15px;
}

.skb-navigasi-sekretariat p {
    margin: 5px 0 0;
    color: #78675e;
    font-size: 13px;
}

.skb-navigasi-sekretariat a {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 11px 18px;
    border-radius: 8px;
    background: #7d4328;
    color: #fff;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
}

.skb-navigasi-sekretariat a:hover {
    background: #60321e;
}

@media (max-width: 600px) {
    .skb-navigasi-sekretariat {
        align-items: stretch;
        flex-direction: column;
    }

    .skb-navigasi-sekretariat a {
        justify-content: center;
    }
}

</style>
    @endpush
@endsection