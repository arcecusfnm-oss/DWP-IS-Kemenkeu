@extends('layouts.bendahara')

@section('title', 'Catat Alokasi Dana')

@section('content')
<div class="content fa-page">
    <div class="fa-card">
    <header class="fa-kepala">
        <div>
            <h1>Catat Alokasi Dana</h1>
            <p>Lengkapi data alokasi dana ke bidang.</p>
        </div>
        <span class="fa-badge">Formulir Alokasi</span>
    </header>
    <p class="fa-info">ⓘ Semua kolom bertanda bintang <b>(*)</b> wajib diisi untuk mencatat alokasi dana.</p>
    <div class="fa-garis"></div>

    @if (session('galat_alokasi'))
        <p class="fa-gagal" role="alert">{{ session('galat_alokasi') }}</p>
    @endif

    <form class="fa-form" method="POST" action="{{ route('bendahara.alokasi-dana.store') }}" novalidate>
        @csrf

        <div class="fa-field">
            <label for="id_bidang">Bidang <em>*</em></label>
            <select id="id_bidang" name="id_bidang" @error('id_bidang') aria-invalid="true" @enderror>
                <option value="">Pilih bidang</option>
                @foreach ($daftarBidang as $bidang)
                    <option value="{{ $bidang->id_bidang }}" @selected(old('id_bidang') == $bidang->id_bidang)>{{ $bidang->nama_bidang }}</option>
                @endforeach
            </select>
            @error('id_bidang') <p class="fa-error">{{ $message }}</p> @enderror
        </div>

        <div class="fa-field">
            <label for="id_rekening_asal">Rekening Asal <em>*</em></label>
            <select id="id_rekening_asal" name="id_rekening_asal" @error('id_rekening_asal') aria-invalid="true" @enderror>
                <option value="">Pilih rekening</option>
                @foreach ($daftarRekening as $rekening)
                    <option value="{{ $rekening->id_rekening }}" @selected(old('id_rekening_asal') == $rekening->id_rekening)>{{ $rekening->nama_rekening }}</option>
                @endforeach
            </select>
            @error('id_rekening_asal') <p class="fa-error">{{ $message }}</p> @enderror
        </div>

        <div class="fa-field">
            <label for="nominal_tampil">Nominal <em>*</em></label>
            <input type="text" id="nominal_tampil" inputmode="decimal" autocomplete="off" placeholder="Rp 0"
                   value="{{ old('nominal') ? 'Rp ' . number_format((float) old('nominal'), str_contains((string) old('nominal'), '.') ? 2 : 0, ',', '.') : '' }}"
                   @error('nominal') aria-invalid="true" @enderror>
            <input type="hidden" id="nominal" name="nominal" value="{{ old('nominal') }}">
            @error('nominal') <p class="fa-error">{{ $message }}</p> @enderror
        </div>

        <div class="fa-field">
            <label for="tanggal">Tanggal <em>*</em></label>
            <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now('Asia/Jakarta')->toDateString()) }}"
                   @error('tanggal') aria-invalid="true" @enderror>
            @error('tanggal') <p class="fa-error">{{ $message }}</p> @enderror
        </div>

        <div class="fa-field fa-lebar">
            <label for="keterangan">Keterangan (opsional)</label>
            <textarea id="keterangan" name="keterangan" rows="4" maxlength="2000"
                      @error('keterangan') aria-invalid="true" @enderror>{{ old('keterangan') }}</textarea>
            @error('keterangan') <p class="fa-error">{{ $message }}</p> @enderror
        </div>

        <div class="fa-aksi fa-lebar">
            <a class="fa-batal" href="{{ route('keuangan.alokasi-dana.index') }}">← Batal</a>
            <button class="fa-simpan" type="submit">✓ Simpan Alokasi</button>
        </div>
    </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@400;500;600;700&display=swap');
    .fa-page, .fa-page :is(input, select, textarea, button) { font-family: 'Inter', system-ui, sans-serif; }
    .fa-page .fa-kepala h1 { font-family: 'Playfair Display', Georgia, serif !important; font-weight: 700; }
    .fa-page.content { max-width: none; width: auto; margin: 0; padding: 28px; }
    .fa-page .fa-card { padding: 32px; border-radius: 20px; }
    @media (max-width: 640px) {
        .fa-page.content { padding: 14px; }
        .fa-page .fa-card { padding: 16px; }
    }
    .fa-card { background: #fff; border-radius: 12px; padding: 16px; box-shadow: 0 5px 20px rgba(58,42,34,.08); }
    .fa-kepala { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; padding: 16px 20px; background: #FFF1EA; border-radius: 8px; }
    .fa-kepala h1 { margin: 0; color: #3A2A22; }
    .fa-kepala p { margin: 4px 0 0; color: #6B574D; }
    .fa-badge { padding: 6px 14px; border-radius: 99px; background: #FFDBC8; color: #3A2A22; font-size: 13px; font-weight: 600; }
    .fa-info, .fa-gagal { max-width: none; margin: 18px 0; padding: 12px 20px; border-radius: 8px; font-size: 14px; }
    .fa-info { background: #FFF1EA; color: #3A2A22; }
    .fa-gagal { background: #FFDBCE; color: #8D3812; }
    .fa-garis { height: 3px; background: linear-gradient(90deg, #F4B997, #8D3812); }
    .fa-form { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; padding: 28px 24px 12px; }
    .fa-field em { color: #B42318; font-style: normal; }
    .fa-field { min-width: 0; }
    .fa-lebar { grid-column: 1 / -1; }
    .fa-field label { display: block; margin-bottom: 6px; font-weight: 600; color: #3A2A22; }
    .fa-field :is(input, select, textarea) { box-sizing: border-box; width: 100%; min-height: 46px; padding: 10px 12px; border: 1px solid #DBC0B5; border-radius: 8px; background: #fff; color: #3A2A22; font: inherit; }
    .fa-field [aria-invalid="true"] { border-color: #8D3812; }
    .fa-error { margin: 6px 0 0; color: #8D3812; font-size: 13px; }
    .fa-aksi { display: flex; justify-content: flex-end; gap: 12px; }
    .fa-aksi > * { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 0 22px; border-radius: 8px; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; }
    .fa-batal { border: 1px solid #877368; color: #3A2A22; }
    .fa-simpan { border: 0; background: #8D3812; color: #fff; }
    @media (max-width: 640px) {
        .fa-form { grid-template-columns: minmax(0, 1fr); padding: 16px; }
        .fa-aksi > * { flex: 1; }
    }
</style>
@endpush

@push('scripts')
<script>
    const tampil = document.getElementById('nominal_tampil');
    tampil.addEventListener('input', (e) => {
        let teks = tampil.value;
        // Tempelan bergaya 1500000.50: titik dianggap koma desimal.
        if (e.inputType === 'insertFromPaste' && /^[^.,]*\.\d{1,2}$/.test(teks)) {
            teks = teks.replace('.', ',');
        }
        const [kiri, ...kanan] = teks.replace(/[^\d,]/g, '').split(',');
        const adaKoma = kanan.length > 0;
        const bulat = (kiri || (adaKoma ? '0' : '')).slice(0, 13);
        const desimal = kanan.join('').slice(0, 2);
        document.getElementById('nominal').value = bulat + (desimal ? '.' + desimal : '');
        tampil.value = bulat ? 'Rp ' + Number(bulat).toLocaleString('id-ID') + (adaKoma ? ',' + desimal : '') : '';
    });
</script>
@endpush