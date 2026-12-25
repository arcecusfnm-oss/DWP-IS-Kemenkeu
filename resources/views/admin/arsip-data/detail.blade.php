@extends('layouts.admin')

@section('title', $judul)

@section('content')
<div class="content akun-page">
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>{{ $judul }}</h1>
                <p>Informasi data arsip dalam mode baca.</p>
            </div>
            <a class="skb-pindah" href="{{ route('admin.arsip-data.index') }}">
                Kembali ke Daftar Arsip
            </a>
        </div>
    </div>

    <section class="bidang-header-card" style="margin-top: 20px;">
        <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;">
            @foreach ($data->getAttributes() as $kolom => $nilai)
                <div style="padding:12px;border:1px solid #eee;border-radius:8px;">
                    <dt style="font-weight:600;margin-bottom:6px;">
                        {{ str($kolom)->replace('_', ' ')->title() }}
                    </dt>
                    <dd style="margin:0;overflow-wrap:anywhere;">
                        {{ $nilai ?? '-' }}
                    </dd>
                </div>
            @endforeach
        </dl>
    </section>
</div>
@endsection
