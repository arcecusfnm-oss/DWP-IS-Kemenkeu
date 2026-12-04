{{-- Nomor halaman ringkas: 1 … 32 33 34 35 36 … 238
     Pakai: @include('partials.nomor-halaman', ['paginator' => $data]) --}}
@php
    $kini = $paginator->currentPage();
    $terakhir = $paginator->lastPage();
    $daftarHalaman = collect([1, $terakhir])
        ->merge(range(max(1, $kini - 2), min($terakhir, $kini + 2)))
        ->unique()
        ->sort()
        ->values();
    $sebelum = 0;
@endphp

@foreach ($daftarHalaman as $halaman)
    @if ($halaman - $sebelum > 1)
        <span class="nav mati">…</span>
    @endif
    <a class="num {{ $halaman === $kini ? 'aktif' : '' }}" href="{{ $paginator->url($halaman) }}"
        aria-current="{{ $halaman === $kini ? 'page' : 'false' }}">{{ $halaman }}</a>
    @php $sebelum = $halaman; @endphp
@endforeach

@once
    @push('styles')
        <style>
            .akun-page-nav {
                flex-wrap: wrap;
            }
        </style>
    @endpush
@endonce
