@props([
    'sukses' => session('sukses'),
    'galat' => session('galat'),
    'judulSukses' => 'Berhasil',
    'judulGalat' => 'Belum berhasil',
    'tutup' => false,
    'keteranganSukses' => null,
    'idSukses' => null,
    'idTutup' => null,
])

@php
    // Notifikasi hanya boleh menampilkan pesan berupa teks yang tidak kosong.
    // Nilai boolean, array, null, dan tipe selain string tidak boleh
    // membuat judul notifikasi tampil sendirian.
    $sukses = is_string($sukses) && trim($sukses) !== ''
        ? trim($sukses)
        : null;

    $galat = is_string($galat) && trim($galat) !== ''
        ? trim($galat)
        : null;
@endphp

@if (filled($sukses))
    <div
        class="pesan-konfirmasi pesan-konfirmasi-sukses"
        role="status"
        aria-live="polite"
        @if ($idSukses) id="{{ $idSukses }}" @endif
    >
        <span class="pesan-konfirmasi-ikon" aria-hidden="true">✓</span>
        <div class="pesan-konfirmasi-konten">
            <strong>{{ $judulSukses }}</strong>
            <p>{{ $sukses }}</p>
            @if (filled($keteranganSukses))
                <span>{{ $keteranganSukses }}</span>
            @endif
        </div>
        @if ($tutup)
            <button
                type="button"
                class="pesan-konfirmasi-tutup"
                @if ($idTutup) id="{{ $idTutup }}" @endif
                onclick="this.closest('.pesan-konfirmasi').remove()"
                aria-label="Tutup pesan"
            >×</button>
        @endif
    </div>
@endif

@if (filled($galat))
    <div class="pesan-konfirmasi pesan-konfirmasi-galat" role="alert" aria-live="assertive">
        <span class="pesan-konfirmasi-ikon" aria-hidden="true">!</span>
        <div class="pesan-konfirmasi-konten">
            <strong>{{ $judulGalat }}</strong>
            <p>{{ $galat }}</p>
        </div>
        @if ($tutup)
            <button type="button" class="pesan-konfirmasi-tutup"
                onclick="this.closest('.pesan-konfirmasi').remove()" aria-label="Tutup pesan">×</button>
        @endif
    </div>
@endif
