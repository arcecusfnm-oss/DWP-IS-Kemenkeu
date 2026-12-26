{{-- T-157 (B-095, US-187): kotak cari daftar transaksi dengan tombol hapus pencarian.
     Dipakai di daftar Pemasukan dan Pengeluaran. Parameter: $rute, $jenis. --}}
<style>
    .trx-cari { display: flex; align-items: center; gap: 10px; width: 100%; max-width: 380px; min-height: 44px;
        padding: 0 4px 0 14px; border: 1px solid #d9c3b8; border-radius: 8px; background: #fff; color: var(--coklat); }
    .trx-cari:focus-within { border-color: #8e3714; }
    .trx-cari svg { flex: none; width: 18px; height: 18px; }
    .trx-cari input { flex: 1; min-width: 0; min-height: 42px; border: 0; outline: 0; background: transparent;
        color: var(--ink); font: inherit; font-size: 13px; }
    .trx-cari input::-webkit-search-cancel-button { display: none; }
    .trx-cari a, .trx-cari button { display: flex; flex: none; align-items: center; justify-content: center; min-width: 40px;
        height: 36px; border: 0; border-radius: 6px; background: none; color: var(--ink); cursor: pointer; }
    .trx-cari button { padding: 0 14px; background: #8e3714; color: #fff; font: inherit; font-size: 13px; font-weight: 600; }
    .trx-cari :is(a, button):focus-visible { outline: 3px solid #9a3f1d; outline-offset: 1px; }
    .trx-kosong { padding: 56px 16px; text-align: center; }
    .trx-kosong span { display: inline-flex; align-items: center; justify-content: center; width: 58px; height: 58px;
        margin-bottom: 14px; border: 1px solid #f2cdbb; border-radius: 50%; background: #fef1ea; color: #8e3714; }
    .trx-kosong svg { width: 24px; height: 24px; }
    .trx-kosong strong { display: block; font-size: 14px; }
    .trx-kosong p { margin: 6px 0 0; color: var(--coklat); font-size: 12px; }
    @media (max-width: 768px) { .trx-cari { max-width: none; } }
</style>

<form action="{{ route($rute) }}" method="GET" class="trx-cari" role="search">
    @if (request()->boolean('tampilkan_batal'))
        <input type="hidden" name="tampilkan_batal" value="1">
    @endif
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
    <input type="search" name="cari" value="{{ request('cari') }}" maxlength="100" autocomplete="off"
        placeholder="Cari keterangan..." aria-label="Cari keterangan {{ $jenis }}">
    @if (request()->filled('cari'))
        <a href="{{ route($rute, request()->boolean('tampilkan_batal') ? ['tampilkan_batal' => 1] : []) }}" aria-label="Hapus pencarian">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </a>
    @endif
    <button type="submit">Cari</button>
</form>