
@extends('layouts.bidang')

@section('title', 'Ajukan Permintaan Dana')

@push('styles')
<style>
   .pd-form-container {
        max-width: 1280px;
        width: calc(100% - 20px);
        margin: 12px auto 16px;
        padding: 18px;
        box-sizing: border-box;
    }

    /* CARD UTAMA */
    .pd-main-card {
        width: 100%;
        background: #fff;
        border: 1px solid #f1e3dc;
        border-radius: 24px;
        padding: 18px;
        box-shadow: 0 6px 24px rgba(90, 45, 28, .08);
        box-sizing: border-box;
    }

    /* HEADER */
    .pd-header {
        background: #fff2eb;
        border: 1px solid #efd2c3;
        border-radius: 9px;
        padding: 13px 15px;
        margin-bottom: 11px;
    }

    .pd-header h1 {
        color: #4a2818;
        font-family: Georgia, serif;
        font-size: 1.8rem;
        font-weight: 700;
        margin: 0 0 4px;
    }

    .pd-header p {
        color: #806d61;
        font-size: .75rem;
        margin: 0;
    }

    /* GRID CARD */
    .pd-content-grid {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(220px, .95fr);
        gap: 14px;
        align-items: start;
    }

    .pd-card {
        background: #fff;
        border: 1px solid #f1e4dc;
        border-radius: 16px;
        padding: 1.5rem 1.75rem;
        min-width: 0;
        box-sizing: border-box;
    }

    .pd-card-title {
        color: #4a2818;
        font-family: Georgia, serif;
        font-size: .9rem;
        font-weight: 700;
        padding-bottom: 10px;
        margin: 0 0 12px;
        border-bottom: 1px solid #f0e2da;
    }

    /* FORM */
    .pd-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0 12px;
    }

    .pd-form-group {
        min-width: 0;
        margin-bottom: 11px;
    }

    .pd-full {
        grid-column: 1 / -1;
    }

    .pd-label {
        display: block;
        color: #493326;
        font-size: .72rem;
        font-weight: 600;
        margin-bottom: 5px;
    }

    .pd-required {
        color: #b91c1c;
    }

    .pd-control {
        display: block;
        width: 100%;
        min-width: 0;
        height: 36px;
        padding: 7px 9px;
        border: 1px solid #d9c9bf;
        border-radius: 5px;
        background: #fff;
        color: #493326;
        font-family: inherit;
        font-size: .75rem;
        box-sizing: border-box;
    }

    .pd-control:focus {
        outline: 2px solid #f4d9c9;
        border-color: #a34f26;
    }

    textarea.pd-control {
        height: 63px;
        resize: vertical;
        line-height: 1.5;
    }

    .pd-hint {
        display: block;
        color: #8a786c;
        font-size: .65rem;
        line-height: 1.4;
        margin-top: 4px;
    }

    .pd-error {
        color: #b91c1c;
        font-size: .72rem;
        margin-top: 4px;
    }

    /* INFORMASI PENGAJU */
    .pd-info-item {
        margin-bottom: 12px;
    }

    .pd-info-label {
        color: #927f73;
        font-size: .68rem;
        margin-bottom: 4px;
    }

    .pd-info-value {
        color: #493326;
        font-size: .75rem;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    /* UPLOAD */
    .pd-upload-box {
        display: block;
        width: 100%;
        border: 1px dashed #e5bca6;
        border-radius: 7px;
        background: #fffaf7;
        padding: 13px 10px;
        text-align: center;
        cursor: pointer;
        box-sizing: border-box;
        transition: .2s;
    }

    .pd-upload-box:hover,
    .pd-upload-box.dragging {
        background: #fff1e9;
        border-color: #a34f26;
    }

    .pd-upload-icon {
        color: #a34f26;
        margin-bottom: 5px;
    }

    .pd-upload-icon svg {
        width: 23px;
        height: 23px;
    }

    .pd-upload-title {
        color: #633b28;
        font-size: .75rem;
        font-weight: 600;
        margin-bottom: 4px;
    }

    .pd-upload-description {
        color: #927f73;
        font-size: .65rem;
    }

    .pd-file-input {
        display: none;
    }

    .pd-file-preview {
        display: none;
        align-items: center;
        gap: 9px;
        margin-top: 8px;
        padding: 9px;
        border: 1px solid #ead4c9;
        border-radius: 7px;
        background: #fff;
    }

    .pd-file-preview.show {
        display: flex;
    }

    .pd-file-icon {
        width: 33px;
        height: 33px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fbe8dc;
        color: #9a4c24;
        border-radius: 6px;
        font-size: .65rem;
        font-weight: 700;
    }

    .pd-file-details {
        flex: 1;
        min-width: 0;
    }

    .pd-file-name {
        color: #493326;
        font-size: .72rem;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .pd-file-size {
        color: #927f73;
        font-size: .65rem;
        margin-top: 3px;
    }

    .pd-file-remove {
        border: 0;
        background: transparent;
        color: #9b5140;
        font-size: 1.2rem;
        cursor: pointer;
        padding: 3px 7px;
    }

    /* ALERT */
    .pd-alert {
        border: 1px solid #fecaca;
        border-radius: 7px;
        background: #fef2f2;
        color: #991b1b;
        padding: 10px 12px;
        margin-bottom: 11px;
        font-size: .78rem;
    }

    /* FOOTER */
    .pd-footer {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 8px;
        border-top: 1px solid #f0e2da;
        margin-top: 30px;
        padding-top: 9px;
    }

    .pd-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 36px;
        padding: 7px 15px;
        border-radius: 6px;
        border: 1px solid transparent;
        font-family: inherit;
        font-size: .75rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        box-sizing: border-box;
    }

    .pd-btn-secondary {
        background: #fff;
        color: #5c493d;
        border-color: #e5d5cb;
    }

    .pd-btn-primary {
        background: #963f16;
        color: #fff;
    }

    .pd-btn-primary:hover {
        background: #78300f;
    }

    .pd-btn-primary:disabled {
        opacity: .55;
        cursor: not-allowed;
    }

    @media (max-width: 650px) {
        .pd-form-container {
            padding: .5rem;
        }

        .pd-main-card {
            padding: 10px;
        }

        .pd-content-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .pd-form-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .pd-full {
            grid-column: auto;
        }

        .pd-footer {
            flex-wrap: wrap;
        }

        .pd-btn {
            flex: 1;
        }
    }
</style>
@endpush

@section('content')
<div class="pd-form-container">

    {{-- CARD UTAMA --}}
    <div class="pd-main-card">

        {{-- HEADER --}}
        <div class="pd-header">
            <h1>Ajukan Permintaan Dana</h1>
            <p>Lengkapi data permintaan dana bidang Anda.</p>
        </div>

        @if ($errors->any())
            <div class="pd-alert" role="alert">
                <strong>Pengajuan belum dapat disimpan.</strong>
                <ul style="margin:5px 0 0;padding-left:18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($daftarKegiatan->isEmpty())
            <div class="pd-alert" role="status">
                Belum ada kegiatan dari program kerja bidang Anda yang berstatus Disetujui.
            </div>
        @endif

        <form method="POST"
              action="{{ route('permintaan-dana.store') }}"
              enctype="multipart/form-data"
              id="formPermintaanDana">
            @csrf

            <div class="pd-content-grid">

                {{-- CARD INFORMASI PERMINTAAN --}}
                <div class="pd-card">
                    <h2 class="pd-card-title">Informasi Permintaan Dana</h2>

                    <div class="pd-form-grid">

                        {{-- NOMOR NOTA --}}
                        <div class="pd-form-group">
                            <label class="pd-label" for="nomor_nota">
                                Nomor Nota <span class="pd-required">*</span>
                            </label>
                            <input class="pd-control"
                                   type="text"
                                   id="nomor_nota"
                                   name="nomor_nota"
                                   maxlength="100"
                                   value="{{ old('nomor_nota') }}"
                                   required>
                            @error('nomor_nota')
                                <div class="pd-error">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- TANGGAL --}}
                        <div class="pd-form-group">
                            <label class="pd-label" for="tanggal">
                                Tanggal <span class="pd-required">*</span>
                            </label>
                            <input class="pd-control"
                                   type="date"
                                   id="tanggal"
                                   name="tanggal"
                                   value="{{ old('tanggal', now()->format('Y-m-d')) }}"
                                   required>
                            @error('tanggal')
                                <div class="pd-error">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- KEGIATAN --}}
                        <div class="pd-form-group">
                            <label class="pd-label" for="id_kegiatan">
                                Kegiatan <span class="pd-required">*</span>
                            </label>
                            <select class="pd-control"
                                    id="id_kegiatan"
                                    name="id_kegiatan"
                                    required>
                                <option value="">Pilih kegiatan</option>
                                @foreach ($daftarKegiatan as $kegiatan)
                                    <option value="{{ $kegiatan->id_kegiatan }}"
                                        {{ (string) old('id_kegiatan') === (string) $kegiatan->id_kegiatan ? 'selected' : '' }}>
                                        {{ $kegiatan->nama_program }} — {{ $kegiatan->nama_kegiatan }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="pd-hint">
                                Hanya kegiatan bidang yang sudah disetujui.
                            </small>
                            @error('id_kegiatan')
                                <div class="pd-error">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- MATA ANGGARAN --}}
                        <div class="pd-form-group">
                            <label class="pd-label" for="id_kategori_keuangan">
                                Mata Anggaran <span class="pd-required">*</span>
                            </label>
                            <select class="pd-control"
                                    id="id_kategori_keuangan"
                                    name="id_kategori_keuangan"
                                    required>
                                <option value="">Pilih mata anggaran</option>
                                @foreach ($daftarKategori as $kategori)
                                    <option value="{{ $kategori->id_kategori_keuangan }}"
                                        {{ (string) old('id_kategori_keuangan') === (string) $kategori->id_kategori_keuangan ? 'selected' : '' }}>
                                        {{ $kategori->nama_kategori }}
                                    </option>
                                @endforeach
                            </select>
                            @error('id_kategori_keuangan')
                                <div class="pd-error">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- NOMINAL --}}
                        <div class="pd-form-group pd-full">
                            <label class="pd-label" for="nominal">
                                Nominal <span class="pd-required">*</span>
                            </label>
                            <input class="pd-control"
                                   type="number"
                                   id="nominal"
                                   name="nominal"
                                   min="0.01"
                                   step="0.01"
                                   value="{{ old('nominal') }}"
                                   required>
                            @error('nominal')
                                <div class="pd-error">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- KEPERLUAN --}}
                        <div class="pd-form-group pd-full">
                            <label class="pd-label" for="peruntukan">
                                Keperluan <span class="pd-required">*</span>
                            </label>
                            <textarea class="pd-control"
                                      id="peruntukan"
                                      name="peruntukan"
                                      maxlength="2000"
                                      required>{{ old('peruntukan') }}</textarea>
                            @error('peruntukan')
                                <div class="pd-error">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- LAMPIRAN --}}
                        <div class="pd-form-group pd-full">
                            <label class="pd-label" for="lampiran">
                                Lampiran <span style="font-weight:400;color:#927f73;">(opsional)</span>
                            </label>

                            <label class="pd-upload-box" id="uploadArea" for="lampiran">
                                <div class="pd-upload-icon">
                                    <svg viewBox="0 0 24 24" fill="none"
                                         stroke="currentColor" stroke-width="1.8"
                                         stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 16V4m0 0L7 9m5-5 5 5"/>
                                        <path d="M20 16.5v2A1.5 1.5 0 0 1 18.5 20h-13A1.5 1.5 0 0 1 4 18.5v-2"/>
                                    </svg>
                                </div>
                                <div class="pd-upload-title">
                                    Seret berkas ke sini atau klik untuk memilih
                                </div>
                                <div class="pd-upload-description">
                                    Format PDF, JPG, atau PNG. PDF maksimal 5 MB, foto maksimal 2 MB.
                                </div>
                            </label>

                            <input class="pd-file-input"
                                   type="file"
                                   id="lampiran"
                                   name="lampiran" multiple
                                   accept=".pdf,.jpg,.jpeg,.png">

                            <div id="antrean"></div>
                            <div class="pd-error" id="fileError" style="display:none;"></div>

                            @error('lampiran')
                                <div class="pd-error">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>
                </div>

                {{-- CARD INFORMASI PENGAJU --}}
                <div class="pd-card">
                    <h2 class="pd-card-title">Informasi Pengaju</h2>

                    <div class="pd-info-item">
                        <div class="pd-info-label">Bidang</div>
                        <div class="pd-info-value">{{ $namaBidang ?? '-' }}</div>
                    </div>

                    <div class="pd-info-item">
                        <div class="pd-info-label">Pengaju</div>
                        <div class="pd-info-value">
                            {{ auth()->user()->nama ?? auth()->user()->name ?? '-' }}
                        </div>
                    </div>
                </div>

            </div>

            {{-- TOMBOL --}}
            <div class="pd-footer">
                <a class="pd-btn pd-btn-secondary"
                   href="{{ route('permintaan-dana.saya') }}">
                    Batal
                </a>

                <button class="pd-btn pd-btn-primary"
                        type="submit"
                        {{ $daftarKegiatan->isEmpty() || $daftarKategori->isEmpty() ? 'disabled' : '' }}>
                    Ajukan Permintaan
                </button>
            </div>

        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formPermintaanDana');
    const input = document.getElementById('lampiran');
    const area = document.getElementById('uploadArea');
    const box = document.getElementById('antrean');
    const error = document.getElementById('fileError');
    const save = form.querySelector('button[type="submit"]');
    let queue = [];
    let busy = false;

    function element(tag, className, text) {
        const node = document.createElement(tag);
        node.className = className;
        if (text) node.textContent = text;
        return node;
    }

    function render() {
        box.replaceChildren(...queue.map(function (file) {
            const row = element('div', 'pd-file-preview show');
            const remove = element('button', 'pd-file-remove', 'x');
            remove.type = 'button';
            remove.onclick = function () {
                if (busy) return;
                queue = queue.filter((item) => item !== file);
                render();
            };
            row.append(element('div', 'pd-file-details pd-file-name', file.name), remove);
            return row;
        }));
    }

    function addFiles(files) {
        if (busy) return;
        const errors = [];
        Array.from(files).forEach(function (file) {
            const ext = file.name.split('.').pop().toLowerCase();
            const max = ext === 'pdf' ? 5 : 2;
            if (!['pdf', 'jpg', 'jpeg', 'png'].includes(ext)) errors.push(file.name + ': format tidak didukung.');
            else if (file.size > max * 1048576) errors.push(file.name + ': melebihi ' + max + ' MB.');
            else queue.push(file);
        });
        input.value = '';
        error.textContent = errors.join('\n');
        error.style.whiteSpace = 'pre-line';
        error.style.display = errors.length ? 'block' : 'none';
        render();
    }

    input.addEventListener('change', () => addFiles(input.files));
    area.addEventListener('dragover', function (event) {
        event.preventDefault();
        area.classList.add('dragging');
    });
    area.addEventListener('dragleave', () => area.classList.remove('dragging'));
    area.addEventListener('drop', function (event) {
        event.preventDefault();
        area.classList.remove('dragging');
        addFiles(event.dataTransfer.files);
    });

    form.addEventListener('submit', async function (event) {
        if (!queue.length) return;
        event.preventDefault();
        if (busy) return;
        busy = true;
        save.disabled = true;

        const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' };
        const data = new FormData(form);
        data.delete('lampiran');
        let id;

        try {
            const res = await fetch(form.action, { method: 'POST', headers, body: data });
            const result = await res.json().catch(() => ({}));
            if (res.status !== 201) {
                const list = Object.values(result.errors || {}).flat();
                throw new Error(list.join('\n') || result.pesan || 'Pengajuan gagal disimpan.');
            }
            id = result.id_permintaan_dana;
        } catch (err) {
            alert(err.message);
            busy = false;
            save.disabled = false;
            return;
        }

        const failed = [];
        for (const file of queue) {
            const body = new FormData();
            body.append('lampiran', file);
            try {
                const res = await fetch(form.action + '/' + id + '/lampiran', { method: 'POST', headers, body });
                if (!res.ok) failed.push(file.name);
            } catch (err) {
                failed.push(file.name);
            }
        }

        if (failed.length) {
            alert('Permintaan sudah tersimpan, tapi berkas ini gagal diunggah: ' + failed.join(', '));
            window.location.href = form.action + '/' + id + '/ubah';
        } else {
            window.location.href = "{{ route('permintaan-dana.saya') }}";
        }
    });
});
</script>
@endpush
