@extends($layout)

@section('title', 'Riwayat Persetujuan')

@section('content')
    @php
        // Waktu tersimpan dalam UTC, ditampilkan dalam WIB.
        $tanggal = fn ($t) => \Carbon\Carbon::parse($t, 'UTC')->timezone('Asia/Jakarta')->format('d-m-Y H:i') . ' WIB';
        $namaTahap = fn ($n) => \App\Support\PersetujuanProker::TAHAP[$n] ?? '-';
    @endphp

    <div class="content akun-page rp-halaman">
        <div class="bidang-header-card">
            <div class="bidang-header rp-header">
                <div>
                    <h1>Riwayat Persetujuan</h1>
                    <p>{{ $program->nama_program }} &middot; Bidang {{ $program->nama_bidang }} &middot; Status: <strong>{{ $program->status }}</strong></p>
                </div>
                <a href="{{ $kembali }}" class="rp-kembali">&larr; Daftar Program Kerja</a>
            </div>
        </div>

        @if (session('sukses'))
            <p class="rp-sukses" role="status">{{ session('sukses') }}</p>
        @endif

        <section class="rp-kartu">
            <h2>Tahap persetujuan</h2>
            <ol>
                @foreach (\App\Support\PersetujuanProker::TAHAP as $nomor => $nama)
                    <li>
                        <strong>{{ $nama }}</strong>
                        @if ($program->status === 'Disetujui' && ! isset($tahap[$nomor]))
                            <span>Disetujui</span>
                        @elseif (isset($tahap[$nomor]))
                            <span>Disetujui {{ $tanggal($tahap[$nomor]->disetujui_pada) }}, dicatat {{ $tahap[$nomor]->nama_lengkap }}</span>
                        @else
                            <span>Belum</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="rp-kartu">
            <h2>Catatan dan tanggapan</h2>
            @forelse ($riwayat as $r)
                <article class="rp-catatan">
                    <strong>
                        @if ($r->jenis === 'tanggapan')
                            Tanggapan Ketua Bidang ({{ $r->nama_lengkap }})
                        @else
                            {{ $r->jenis === 'tolak' ? 'Ditolak' : 'Revisi diminta' }} di tahap {{ $namaTahap($r->tahap) }}
                        @endif
                    </strong>
                    <small>{{ $tanggal($r->dibuat_pada) }}@if ($r->jenis !== 'tanggapan'), dicatat {{ $r->nama_lengkap }}@endif</small>
                    <p>{{ $r->catatan }}</p>
                </article>
            @empty
                <p>Belum ada catatan.</p>
            @endforelse
        </section>

        @if ($bolehTanggapi)
            <section class="rp-kartu">
                <h2>Tanggapan Ketua Bidang</h2>
                <form method="POST" action="{{ route('program-kerja.tanggapan', $program->id_program_kerja) }}">
                    @csrf
                    <label for="tanggapan">Tulis tanggapan atas catatan di atas.</label>
                    <textarea id="tanggapan" name="tanggapan" rows="4" maxlength="1000" required>{{ old('tanggapan') }}</textarea>
                    @error('tanggapan')
                        <p class="rp-galat" role="alert">{{ $message }}</p>
                    @enderror
                    <button type="submit">{{ $program->status === 'Perlu Revisi' ? 'Kirim tanggapan dan ajukan lagi' : 'Kirim tanggapan' }}</button>
                </form>
            </section>
        @endif
    </div>

    <style>
        .rp-halaman { overflow-wrap: anywhere; color: #3a2a22; }
        .rp-header { flex-wrap: wrap; }
        .rp-kembali { padding: 10px 16px; color: #8d3812; font-size: 14px; font-weight: 600; text-decoration: none; background: #fbe4d8; border-radius: 10px; }
        .rp-sukses { margin: 0 0 14px; padding: 10px 14px; color: #1f6b3a; background: #e3f3e6; border-radius: 8px; }
        .rp-kartu { margin-bottom: 14px; padding: 22px 30px; background: #fff; border: 1px solid #f1dfd5; border-radius: 20px; }
        .rp-kartu h2 { margin: 0 0 12px; font-family: "Gelasio", serif; font-size: 18px; color: var(--coklat-tua); }
        .rp-kartu ol { margin: 0; padding-left: 20px; }
        .rp-kartu li { margin-bottom: 10px; }
        .rp-kartu li span { display: block; font-size: 13px; color: #6b5b52; }
        .rp-kartu > p { margin: 0; }
        .rp-catatan { padding: 12px 0; border-top: 1px solid #f1e3da; }
        .rp-catatan small { display: block; color: #8a7f78; }
        .rp-catatan p { margin: 6px 0 0; white-space: pre-line; }
        .rp-kartu label { display: block; margin-bottom: 6px; font-size: 14px; }
        .rp-kartu textarea { display: block; width: 100%; box-sizing: border-box; padding: 10px 12px; font: inherit; border: 1px solid #eadbd3; border-radius: 8px; }
        .rp-kartu button { margin-top: 10px; padding: 9px 16px; font: inherit; font-size: 14px; font-weight: 600; color: #fff; background: #8d3812; border: 0; border-radius: 8px; cursor: pointer; }
        .rp-galat { margin: 6px 0 0; color: #b3261e; font-size: 13px; }
        @media (max-width: 560px) { .rp-kartu { padding: 18px; } }
    </style>
@endsection
