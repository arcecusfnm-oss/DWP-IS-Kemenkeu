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
