@push('styles')
<style>
    .ars { display: flex; flex-direction: column; gap: 18px; }
    .ars-kartu { background: #fff; border: 1px solid #f1dfd5; border-radius: 16px; padding: 22px; }
    .ars-kepala, .ars-alat, .ars-kaki { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
    .ars-kaki p { margin: 0; font-size: 14px; color: #6b5b53; }
    .ars-pil { display: inline-block; padding: 4px 12px; border-radius: 999px; background: #eceaea; font-size: 12px; font-weight: 600; }
    .ars-pil.baca { background: #FDE8DC; }
    .ars-tab { display: flex; gap: 24px; margin-top: 18px; border-bottom: 1px solid #eee3dc; }
    .ars-tab a { padding: 10px 0; border-bottom: 2px solid transparent; color: #3b2a25; font-weight: 600; text-decoration: none; }
    .ars-tab a.aktif { border-color: #2f5d2b; color: #2f5d2b; }
    .ars-jenis { display: flex; flex-wrap: wrap; gap: 4px; padding: 4px; border: 1px solid #f1dfd5; border-radius: 10px; background: #FFF1EA; }
    .ars-jenis a { padding: 8px 14px; border-radius: 8px; color: #3b2a25; font-size: 13px; font-weight: 600; text-decoration: none; }
    .ars-jenis a.aktif { background: #2f5d2b; color: #fff; }
    .ars-cari { display: flex; flex: 1 1 260px; min-width: 0; max-width: 420px; gap: 8px; }
    .ars-cari input { flex: 1; min-width: 0; padding: 10px 14px; border: 1px solid #d9c3b8; border-radius: 8px; font: inherit; }
    .ars-tombol { padding: 10px 18px; border: 0; border-radius: 8px; background: #9a421c; color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
    .ars table { width: 100%; margin: 16px 0; border-collapse: collapse; font-size: 13.5px; }
    .ars th, .ars td { padding: 14px 10px; text-align: left; border-bottom: 1px solid #f4eae4; overflow-wrap: anywhere; }
    .ars th { background: #FFF1EA; font-size: 11.5px; text-transform: uppercase; }
    .ars td a { color: #1f4d1c; font-weight: 700; }
    .ars tr[hidden] { display: none; }
    .ars-halaman { display: flex; flex-wrap: wrap; gap: 6px; }
    .ars-halaman button { width: 34px; height: 34px; border: 1px solid #e5d6cd; border-radius: 8px; background: #fff; cursor: pointer; }
    .ars-halaman button.aktif { background: #2f5d2b; color: #fff; }
    .ars-dialog { width: min(640px, calc(100vw - 24px)); max-height: 90vh; padding: 0; overflow-y: auto; border: 0; border-top: 4px solid #9a421c; border-radius: 12px; }
    .ars-dialog::backdrop { background: rgba(43, 26, 20, .5); }
    .ars-dialog > form { padding: 14px 22px; background: #FFF1EA; text-align: right; }
    .ars-detail { padding: 22px; }
    .ars-detail h2 { margin: 0 0 16px; font-family: 'Gelasio', serif; font-size: 21px; }
    .ars-detail h3 { margin: 18px 0 8px; font-size: 15px; }
    .ars-isi { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .ars-isi div, .ars-keg { padding: 12px 14px; border: 1px solid #f1dfd5; border-radius: 8px; background: #FFF4EF; font-size: 14px; }
    .ars-isi small { display: block; margin-bottom: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; color: #7A6A62; }
    .ars-isi .lebar { grid-column: 1 / -1; }
    .ars-keg { margin-bottom: 8px; background: #fff; }
    .ars-info { margin-top: 14px; padding: 12px 14px; border-radius: 8px; background: #e3e5ff; font-size: 13px; }
    /* Tablet dan ponsel: 7 kolom terlalu sempit, jadi tiap baris menjadi kartu. */
    @media (max-width: 900px) {
        .ars table, .ars tbody, .ars tr, .ars td { display: block; }
        .ars thead { display: none; }
        .ars td { padding: 2px 0; border: 0; }
        .ars tr { padding: 10px 0; border-bottom: 1px solid #f4eae4; }
        .ars td[data-label]::before { content: attr(data-label) ": "; color: #7A6A62; font-size: 12px; }
        .ars-tab a, .ars-jenis a, .ars td a { display: inline-flex; align-items: center; min-height: 44px; }
        .ars-cari input, .ars-tombol { min-height: 44px; }
        .ars-halaman button { width: 44px; height: 44px; }
    }
    @media (max-width: 640px) {
        .ars-kartu { padding: 14px; }
        .ars-isi { grid-template-columns: 1fr; }
    }
    dialog[open] {
    position: fixed;
    inset: 0;
    margin: auto !important;
    height: fit-content;
    width: min(560px, calc(100% - 32px));
    max-height: calc(100vh - 32px);
    overflow-y: auto;
}
</style>
@endpush