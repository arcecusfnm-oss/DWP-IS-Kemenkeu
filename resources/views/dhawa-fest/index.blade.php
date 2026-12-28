@php
    $namaPeran = auth()->user()->peran?->nama_peran;
@endphp

@if ($namaPeran === 'Bendahara')
    @extends('layouts.bendahara')
@elseif (in_array($namaPeran, ['Anggota Bidang', 'Pimpinan Bidang'], true))
    @extends('layouts.bidang')
@elseif ($namaPeran === 'Penasihat')
    @extends('layouts.penasihat')
@else
    @extends('layouts.admin')
@endif

@section('title', 'Dhawa Fest')

@section('content')
<div class="content akun-page">
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>Dhawa Fest</h1>
                <p>Halaman Dhawa Fest sedang dalam tahap pengembangan.</p>
            </div>
        </div>
    </div>

    <div class="akun-stats">
        <div class="bidang-header-card">
            <div class="bidang-header">
                <div>
                    <h2>Under Construction</h2>
                    <p>Fitur Dhawa Fest akan tersedia pada pengembangan selanjutnya.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
