@extends('layouts.admin')

@section('title', $judul)

@include('admin.arsip-data._gaya')

@section('content')
<div class="content ars">
    <div class="ars-kartu ars-kepala">
        <div>
            <h1>{{ $judul }}</h1>
            <p>Informasi data arsip dalam mode baca.</p>
        </div>
        <a class="ars-tombol" href="{{ route('admin.arsip-data.index') }}">Kembali ke Daftar Arsip</a>
    </div>

    <section class="ars-kartu">
        <dl>
            @foreach ($data->getAttributes() as $kolom => $nilai)
                {{-- ID dan kolom teknis tidak ditampilkan --}}
                @continue(str_starts_with($kolom, 'id_') || str_ends_with($kolom, '_id') || str_ends_with($kolom, '_oleh')
                    || in_array($kolom, ['created_at', 'updated_at', 'dihapus_pada']))
                <div>
                    <dt>{{ str($kolom)->replace('_', ' ')->title() }}</dt>
                    <dd>{{ $nilai ?? '-' }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
</div>
@endsection