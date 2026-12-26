@push('styles')
<style>
    .ars { display: flex; flex-direction: column; gap: 20px; }
    .ars-kartu { background: #fff; border: 1px solid #f1dfd5; border-radius: 16px; padding: 26px; }
    .ars-kepala { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
    .ars h1 { margin: 0 0 8px; font-family: 'Gelasio', serif; font-size: 30px; color: #5C280E; }
    .ars h2 { margin: 0; font-size: 19px; color: #3b2a25; }
    .ars p { margin: 0; font-size: 14px; color: #7A6A62; }
    .ars-tombol { display: inline-flex; align-items: center; min-height: 44px; padding: 0 20px; border: 0; border-radius: 10px;
        background: #F4B99A; color: #3b2a25; font: inherit; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; }
    .ars-cari { display: flex; flex-wrap: wrap; gap: 10px; }
    .ars-cari input { flex: 1 1 240px; min-height: 44px; padding: 0 14px; border: 1px solid #d9c3b8; border-radius: 10px; font: inherit; }
    .ars-judul { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; margin-bottom: 16px; }
    .ars table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .ars th, .ars td { padding: 13px 12px; text-align: left; border-bottom: 1px solid #f4eae4; overflow-wrap: anywhere; }
    .ars th { background: #FCEAE0; font-size: 12px; }
    .ars td a { color: #8C3B14; font-weight: 600; }
    .ars-pil { display: inline-block; padding: 3px 11px; border-radius: 999px; background: #FBE6D9; font-size: 12px; font-weight: 600; }
    .ars-kosong { padding: 18px !important; border-radius: 10px; background: #FFF1EA; text-align: center !important; }
    .ars dl { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr)); gap: 14px; margin: 0; }
    .ars dl div { padding: 14px 16px; border: 1px solid #f1dfd5; border-radius: 10px; background: #FFFAF7; }
    .ars dt { margin-bottom: 6px; font-size: 12px; color: #7A6A62; }
    .ars dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
    @media (max-width: 640px) {
        .ars-kartu { padding: 16px; }
        .ars table, .ars tbody, .ars tr, .ars td { display: block; }
        .ars thead { display: none; }
        .ars tr { padding: 8px 0; border-bottom: 1px solid #f4eae4; }
        .ars td { padding: 3px 0; border: 0; }
        .ars td[data-label]::before { content: attr(data-label) ": "; font-size: 12px; color: #7A6A62; }
    }
</style>
@endpush