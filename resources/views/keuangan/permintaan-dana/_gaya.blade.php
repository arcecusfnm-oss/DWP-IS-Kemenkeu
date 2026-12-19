@push('styles')
<style>
    .pd { padding: 24px; max-height: calc(100vh - 2rem); overflow-y: auto; }
    .pd-card { background: #fff; border: 1px solid #f1e4dc; border-radius: 14px; padding: 20px 24px; margin-bottom: 16px; }
    .pd-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .pd h1 { margin: 0; font-size: 28px; }
    .pd-tabel { overflow-x: auto; }
    .pd table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .pd th { background: #fdeee4; text-align: left; }
    .pd th, .pd td { padding: 12px; border-bottom: 1px solid #f1e4dc; }
    .pd input, .pd select, .pd textarea { box-sizing: border-box; width: 100%; padding: 10px; font: inherit; border: 1px solid #e5d5cb; border-radius: 8px; }
    .pd-filter { display: grid; grid-template-columns: 1fr 200px; gap: 12px; margin-bottom: 12px; }
    .pd-btn { display: inline-block; padding: 8px 16px; font: inherit; font-weight: 600; border: 1px solid #e5d5cb; border-radius: 8px; background: #fff; color: #3b2f2a; text-decoration: none; cursor: pointer; }
    .pd-utama { background: #c8643b; border-color: #c8643b; color: #fff; }
    .pd-hijau { background: #2f5d2b; border-color: #2f5d2b; color: #fff; }
    .pd-badge { padding: 4px 10px; border-radius: 99px; font-size: 12px; font-weight: 600; background: #eee; }
    .pd-diajukan { background: #fdf0c4; } .pd-disetujui { background: #cdeec4; } .pd-dicairkan { background: #d8eefa; }
    .pd-dikembalikan { background: #fde6d0; } .pd-ditolak { background: #fbd5d0; }
    .pd-label { font-size: 11px; text-transform: uppercase; color: #7c6b60; margin-top: 14px; }
    .pd-aksi { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 10px; margin-top: 18px; }
    .pd dialog { width: min(420px, 90vw); border: 0; border-radius: 14px; padding: 22px; }
    .pd-galat { padding: 10px 14px; background: #fef2f2; color: #991b1b; border-radius: 8px; margin-bottom: 12px; }
    .pd-sukses { padding: 10px 14px; background: #ecfdf5; color: #065f46; border-radius: 8px; margin-bottom: 12px; }
</style>
@endpush