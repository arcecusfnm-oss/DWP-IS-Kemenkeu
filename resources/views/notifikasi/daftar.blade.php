@extends($layout)

@section('title', 'Daftar Notifikasi')

@section('content')
<style>
    .nd-kartu{margin:16px;padding:24px;background:#fff;border:1px solid #f1dfd5;border-radius:16px;box-shadow:0 1px 3px rgba(0,0,0,.06)}
    .nd-kepala{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:22px}
    .nd-kepala h1{font-family:Gelasio,serif;font-size:26px;color:#3b2417;margin:0}
    .nd-kepala p{font-size:13px;color:#7a6558;margin:6px 0 0}
    .nd-badge{display:inline-flex;align-items:center;justify-content:center;min-width:28px;height:28px;padding:0 9px;border-radius:999px;background:#b91c1c;color:#fff;font-size:12px;font-weight:700}
    .nd-filter{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:18px}
    .nd-filter a{display:inline-flex;align-items:center;justify-content:center;padding:9px 16px;border:1px solid #f1dfd5;border-radius:999px;background:#fff;color:#7a6558;text-decoration:none;font-size:12px;font-weight:600}
    .nd-filter a.aktif{background:#8e3714;border-color:#8e3714;color:#fff}
    .nd-list{display:flex;flex-direction:column;gap:10px}
    .nd-item{display:grid;grid-template-columns:38px minmax(0,1fr) auto;gap:12px;padding:16px;border:1px solid #f1dfd5;border-radius:12px;background:#fff}
    .nd-item.baru{background:#fff4ed;border-color:#f4d5c3}
    .nd-ikon{display:flex;align-items:center;justify-content:center;width:38px;height:38px;border-radius:50%;background:#f6e8df;color:#8e3714}
    .nd-ikon svg{width:20px;height:20px}
    .nd-isi{min-width:0}
    .nd-judul{margin:0;color:#3b2417;font-size:14px;font-weight:700;overflow-wrap:anywhere}
    .nd-pesan{margin:6px 0 0;color:#6b574b;font-size:13px;line-height:1.55;overflow-wrap:anywhere;white-space:pre-line}
    .nd-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px;color:#8b776a;font-size:11px}
    .nd-status{display:inline-flex;align-items:center;padding:3px 9px;border-radius:999px;font-size:10px;font-weight:700}
    .nd-status.baru{background:#fee2e2;color:#991b1b}
    .nd-status.lama{background:#e5e7eb;color:#4b5563}
    .nd-aksi{display:flex;align-items:center}
    .nd-aksi button{padding:8px 12px;border:1px solid #e8c7b3;border-radius:8px;background:#fff;color:#8e3714;font-size:11px;font-weight:600;cursor:pointer}
    .nd-aksi button:hover{background:#fdf0e6}
    .nd-aksi button:disabled{opacity:.6;cursor:wait}
    .nd-kosong{padding:48px 20px;text-align:center;border:1.5px dashed #ecd5c3;border-radius:12px;background:#fff8f2;color:#7a6558}
    .nd-kosong h2{font-family:Gelasio,serif;font-size:22px;color:#3b2417;margin:0 0 8px}
    .nd-kosong p{margin:0;font-size:13px}
    .nd-pagin{margin-top:20px}
    .nd-alert{margin-bottom:16px;padding:12px 16px;border-radius:8px;background:#e5f7ec;color:#166534;font-size:13px}
    @media(max-width:640px){
        .nd-kartu{margin:10px;padding:16px}
        .nd-kepala h1{font-size:22px}
        .nd-item{grid-template-columns:32px minmax(0,1fr);gap:10px;padding:12px}
        .nd-ikon{width:32px;height:32px}
        .nd-aksi{grid-column:2;justify-content:flex-start}
        .nd-filter a{padding:8px 12px;min-height:44px}
        .nd-aksi button{min-height:44px;padding:8px 16px}
    }
</style>

<div class="nd-kartu" id="nd-root">
    <div class="nd-kepala">
        <div>
            <h1>Daftar Notifikasi</h1>
            <p>Informasi dan pengingat aktivitas Anda.</p>
        </div>
        @if($jumlahBelumDibaca > 0)
            <span class="nd-badge" title="Jumlah belum dibaca">
                {{ $jumlahBelumDibaca > 99 ? '99+' : $jumlahBelumDibaca }}
            </span>
        @endif
    </div>

    @if(session('sukses'))
        <div class="nd-alert" role="status">{{ session('sukses') }}</div>
    @endif

    <nav class="nd-filter" aria-label="Filter notifikasi">
        <a href="{{ route('notifikasi.halaman', ['status' => 'semua']) }}"
           class="{{ $status === 'semua' ? 'aktif' : '' }}"
           @if($status === 'semua') aria-current="page" @endif>
            Semua
        </a>
        <a href="{{ route('notifikasi.halaman', ['status' => 'belum-dibaca']) }}"
           class="{{ $status === 'belum-dibaca' ? 'aktif' : '' }}"
           @if($status === 'belum-dibaca') aria-current="page" @endif>
            Belum Dibaca
        </a>
        <a href="{{ route('notifikasi.halaman', ['status' => 'sudah-dibaca']) }}"
           class="{{ $status === 'sudah-dibaca' ? 'aktif' : '' }}"
           @if($status === 'sudah-dibaca') aria-current="page" @endif>
            Sudah Dibaca
        </a>
    </nav>

    @if($notifikasi->isEmpty())
        <div class="nd-kosong">
            <h2>Data tidak ditemukan</h2>
            <p>
                @if($status === 'belum-dibaca')
                    Belum ada notifikasi yang belum dibaca.
                @elseif($status === 'sudah-dibaca')
                    Belum ada notifikasi yang sudah dibaca.
                @else
                    Belum ada notifikasi untuk ditampilkan.
                @endif
            </p>
        </div>
    @else
        <div class="nd-list">
            @foreach($notifikasi as $item)
                <article class="nd-item {{ $item->dibaca_pada === null ? 'baru' : '' }}"
                         data-id="{{ $item->id_notifikasi }}">
                    <span class="nd-ikon" aria-hidden="true">
                        @if(str_starts_with((string) $item->jenis, 'pengingat_laporan'))
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="M12 4 2.5 20h19zM12 10v4M12 17h.01"/>
                            </svg>
                        @else
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="M5 5h14v15H5zM5 10h14M8 3v4M16 3v4"/>
                            </svg>
                        @endif
                    </span>

                    <div class="nd-isi">
                        <h2 class="nd-judul">{{ $item->judul }}</h2>
                        <p class="nd-pesan">{{ $item->pesan }}</p>
                        <div class="nd-meta">
                            <span>
                                {{ $item->dibuat_pada
                                    ? \Illuminate\Support\Carbon::parse($item->dibuat_pada)->translatedFormat('d M Y, H:i')
                                    : '-' }}
                            </span>
                            @if($item->dibaca_pada === null)
                                <span class="nd-status baru">Belum Dibaca</span>
                            @else
                                <span class="nd-status lama">Sudah Dibaca</span>
                            @endif
                        </div>
                    </div>

                    @if($item->dibaca_pada === null)
                        <div class="nd-aksi">
                            <button type="button"
                                    class="nd-tandai"
                                    data-url="{{ route('notifikasi.tandai-dibaca', ['idNotifikasi' => $item->id_notifikasi]) }}">
                                Tandai Dibaca
                            </button>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="nd-pagin">
            {{ $notifikasi->links() }}
        </div>
    @endif
</div>

<script>
(function () {
    const root = document.getElementById('nd-root');
    if (!root) return;

    root.querySelectorAll('.nd-tandai').forEach(function (tombol) {
        tombol.addEventListener('click', async function () {
            tombol.disabled = true;
            tombol.textContent = 'Memproses...';

            try {
                const respons = await fetch(tombol.dataset.url, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });

                if (!respons.ok) throw new Error('Gagal menandai notifikasi.');

                window.location.reload();
            } catch (e) {
                tombol.disabled = false;
                tombol.textContent = 'Coba Lagi';
                tombol.title = e.message;
            }
        });
    });
})();
</script>
@endsection
