{{-- Tab Program Kerja dan Anggaran untuk Penasihat (wireframe T-101, T-104).
     $tabAktif: 'program' atau 'anggaran'. --}}
<style>
    .ang-tab { display: flex; gap: 24px; margin-bottom: 20px; border-bottom: 1px solid #f1dfd5; }
    .akun-panel > .ang-tab { margin-bottom: 0; padding: 8px 24px 0; } /* halaman Program Kerja: panel tanpa jarak */
    .ang-tab a { display: inline-flex; align-items: center; min-height: 44px; margin-bottom: -1px; color: var(--coklat);
        font-size: 14px; border-bottom: 3px solid transparent; }
    .ang-tab a[aria-current] { color: var(--coklat-tua); font-weight: 600; border-bottom-color: #c4603a; }
    .ang-tab a:focus-visible { outline: 3px solid #9a3f1d; outline-offset: 1px; }
</style>
<nav class="ang-tab" aria-label="Program kerja dan anggaran">
    <a href="{{ route('penasihat.program-kerja.index') }}" @if ($tabAktif === 'program') aria-current="page" @endif>Program Kerja</a>
    <a href="{{ route('keuangan.anggaran.index') }}" @if ($tabAktif === 'anggaran') aria-current="page" @endif>Anggaran</a>
</nav>
