@extends(\App\Support\PeranProgramKerja::layoutHalaman(auth()->user()))

@section('title', 'Dasbor')

@section('content')
<div class="content akun-page">
    <div class="bidang-header-card">
        <h1 class="serif">Dasbor</h1>
        <p>Selamat datang, <strong>{{ auth()->user()->nama_lengkap }}</strong>. Berikut acara dan kegiatan DWP.</p>
    </div>

    <x-pesan-konfirmasi />

    @include('dasbor._ringkasan')
</div>
@endsection
