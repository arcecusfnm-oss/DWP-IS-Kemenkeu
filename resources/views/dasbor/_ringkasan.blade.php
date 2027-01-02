{{-- Tiga bagian dasbor (US-011, B-120, T-003). $bagian membatasi bagian yang ditampilkan. --}}
@php
    $bagian = $bagian ?? ['acara', 'terbaru', 'tautan'];
    // Data dan aturan lihatnya sama dengan GET /api/dasbor (T-002).
    $dasbor = app(\App\Http\Controllers\DasborDataController::class)->data(request());
    $tgl = fn ($nilai) => \Carbon\Carbon::parse($nilai)->locale('id')->translatedFormat('j M Y');
    $daftar = array_filter([
        'acara' => ['Acara Mendatang', $dasbor['acara_mendatang']],
        'terbaru' => ['Kegiatan Terbaru', $dasbor['kegiatan_terbaru']],
    ], fn ($kunci) => in_array($kunci, $bagian, true), ARRAY_FILTER_USE_KEY);
@endphp

@once
    @push('styles')
    <style>
        .rk-grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:16px; }
        .rk-panel { min-width:0; background:#fff; border:1px solid #f1dfd5; border-radius:14px; padding:18px; color:#3b2a25; }
        .rk-lebar { grid-column:1 / -1; }
        .rk-panel h2 { margin:0 0 10px; font-size:17px; }
        .rk-item { padding:10px 0; border-top:1px solid #f3e4da; }
        .rk-judul { margin:0; font-size:14px; font-weight:600; overflow-wrap:anywhere; }
        .rk-meta, .rk-kosong { margin:4px 0 0; font-size:12.5px; color:#75645a; overflow-wrap:anywhere; }
        .rk-menu { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:10px; }
        .rk-tautan { display:flex; align-items:center; gap:10px; min-width:0; min-height:48px; padding:10px 12px; border:1px solid #f1dfd5; border-radius:10px; background:#fffaf7; color:#3b2a25; font-size:13px; font-weight:600; text-decoration:none; }
        .rk-tautan svg { flex:0 0 auto; }
        .rk-tautan:hover { background:#fde8dc; }
        .rk-tautan:focus-visible { outline:2px solid #9a421c; outline-offset:2px; }
        @media (max-width:768px) { .rk-grid { grid-template-columns:minmax(0, 1fr); } }
    </style>
    @endpush
@endonce

<div class="rk-grid">
    @foreach ($daftar as $kunci => [$judul, $isi])
        <section class="rk-panel {{ count($daftar) === 1 ? 'rk-lebar' : '' }}" aria-labelledby="rk-{{ $kunci }}">
            <h2 id="rk-{{ $kunci }}">{{ $judul }}</h2>
            @forelse ($isi['data'] as $k)
                <div class="rk-item">
                    <p class="rk-judul">{{ $k->nama_kegiatan }}</p>
                    <p class="rk-meta">{{ $tgl($k->tanggal_mulai) }}@if ($k->tanggal_selesai !== $k->tanggal_mulai) s.d. {{ $tgl($k->tanggal_selesai) }}@endif</p>
                    <p class="rk-meta">{{ $k->nama_program }} · Bidang {{ $k->nama_bidang }}</p>
                </div>
            @empty
                <p class="rk-kosong">{{ $isi['pesan'] }}</p>
            @endforelse
        </section>
    @endforeach

    @if (in_array('tautan', $bagian, true))
        <section class="rk-panel rk-lebar" aria-labelledby="rk-tautan">
            <h2 id="rk-tautan">Tautan Menu</h2>
            @if ($dasbor['tautan_menu'])
                <nav class="rk-menu" aria-label="Tautan menu">
                    @foreach ($dasbor['tautan_menu'] as $menu)
                        <a class="rk-tautan" href="{{ $menu['url'] }}">
                            <x-icon :name="$menu['icon']" :size="20" />
                            <span>{{ $menu['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            @else
                <p class="rk-kosong">Belum ada menu yang bisa dibuka.</p>
            @endif
        </section>
    @endif
</div>
