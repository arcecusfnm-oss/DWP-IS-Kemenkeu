
{{-- T-146 | B-088 | Komponen Unggah Lampiran --}}
@props([
    'url',
    'daftar',
    'bisaUnggah' => false,
    'idKolom' => 'id_lampiran_permintaan_dana'
])

<div {{ $attributes->class('ul-card') }}
    data-unggah
    data-url="{{ $url }}"
    data-id="{{ $idKolom }}">

    <div class="ul-heading">
        <h2 class="ul-title serif">Lampiran</h2>
        <span class="ul-optional">(opsional)</span>
    </div>

    @if ($bisaUnggah)
        <label class="ul-dropzone">
            <input type="file"
                class="ul-input"
                accept=".pdf,.jpg,.jpeg,.png"
                aria-label="Pilih berkas lampiran">

            <span class="ul-upload-icon">
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 16V4"/>
                    <path d="m7 9 5-5 5 5"/>
                    <path d="M5 14v5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-5"/>
                </svg>
            </span>

            <strong>Seret berkas ke sini atau klik untuk memilih</strong>
            <span class="ul-hint">
                Format PDF, JPG, atau PNG. PDF maksimal 5 MB,
                foto maksimal 2 MB.
            </span>
        </label>

        <div class="ul-preview" hidden>
            <div class="ul-file-icon">
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.7"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <path d="M14 2v6h6"/>
                    <path d="M8 13h8M8 17h5"/>
                </svg>
            </div>

            <div class="ul-file-info">
                <strong class="ul-filename"></strong>
                <small class="ul-filesize"></small>
            </div>

            <button type="button" class="ul-remove"
                aria-label="Hapus berkas yang dipilih">
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round">
                    <path d="m18 6-12 12M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="ul-actions" hidden>
            <button type="button" class="ul-cancel">Batal</button>
            <button type="button" class="ul-submit">
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 16V4"/>
                    <path d="m7 9 5-5 5 5"/>
                    <path d="M5 14v5h14v-5"/>
                </svg>
                <span>Unggah</span>
            </button>
        </div>

        <p class="ul-message" role="status" aria-live="polite" hidden></p>
    @endif

    <ul class="ul-list">
        @foreach ($daftar as $lampiran)
            <li class="ul-list-item">
                <span class="ul-list-icon">
                    <svg viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.7"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <path d="M14 2v6h6"/>
                    </svg>
                </span>

                <div class="ul-list-info">
                    <a href="{{ $url }}/{{ $lampiran->{$idKolom} }}"
                        target="_blank" rel="noopener">
                        {{ $lampiran->nama_asli }}
                    </a>

                    <small>
                        @if (isset($lampiran->ukuran_byte))
                            {{ number_format($lampiran->ukuran_byte / 1048576, 2) }} MB
                            ·
                        @endif
                        Diunggah
                        {{ \Carbon\Carbon::parse($lampiran->created_at)
                            ->timezone('Asia/Jakarta')
                            ->locale('id')
                            ->translatedFormat('d M Y, H.i') }} WIB
                    </small>
                </div>
            </li>
        @endforeach
    </ul>

    @if ($daftar->isEmpty())
        <p class="ul-empty">Belum ada lampiran</p>
    @endif
</div>

@once
@push('styles')
<style>
    .ul-card {
        background: #fff;
        border: 1px solid #edcfc1;
        border-radius: 12px;
        padding: 18px;
        min-width: 0;
        color: #3b2920;
    }

    .ul-card [hidden] {
        display: none !important;
    }

    .ul-heading {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 13px;
    }

    .ul-title {
        margin: 0;
        font-size: 1rem;
        font-weight: 600;
    }

    .ul-optional {
        color: #806d62;
        font-size: .75rem;
    }

    .ul-dropzone {
        min-height: 105px;
        padding: 16px 12px;
        border: 1px dashed #e8bba5;
        border-radius: 8px;
        background: #fffaf8;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        gap: 7px;
        cursor: pointer;
        transition: background .2s, border-color .2s;
    }

    .ul-dropzone:hover,
    .ul-dropzone.is-dragging {
        background: #fff1e9;
        border-color: #a3471d;
    }

    .ul-input {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
        overflow: hidden;
    }

    .ul-dropzone:focus-within {
        outline: 2px solid #9a4c24;
        outline-offset: 3px;
    }

    .ul-upload-icon {
        width: 32px;
        height: 32px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        color: #934019;
        background: #ffe0d0;
    }

    .ul-upload-icon svg {
        width: 17px;
        height: 17px;
    }

    .ul-dropzone strong {
        font-size: .78rem;
        font-weight: 600;
    }

    .ul-hint {
        color: #806d62;
        font-size: .68rem;
        line-height: 1.5;
    }

    .ul-preview {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 10px 12px;
        margin-top: 10px;
        border: 1px solid #edcfc1;
        border-radius: 8px;
        background: #fff;
        min-width: 0;
    }

    .ul-file-icon,
    .ul-list-icon {
        width: 34px;
        height: 38px;
        flex: 0 0 auto;
        display: grid;
        place-items: center;
        border-radius: 6px;
        background: #fce9e2;
        color: #963f1b;
    }

    .ul-file-icon svg,
    .ul-list-icon svg {
        width: 19px;
        height: 19px;
    }

    .ul-file-info,
    .ul-list-info {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 3px;
    }

    .ul-filename,
    .ul-list-info a {
        font-size: .78rem;
        font-weight: 600;
        color: #493328;
        overflow-wrap: anywhere;
        text-decoration: none;
    }

    .ul-filesize,
    .ul-list-info small {
        font-size: .68rem;
        color: #806d62;
    }

    .ul-remove {
        border: 0;
        background: transparent;
        color: #806d62;
        cursor: pointer;
        padding: 5px;
        display: grid;
        place-items: center;
    }

    .ul-remove:hover {
        color: #b42318;
    }

    .ul-remove svg {
        width: 17px;
        height: 17px;
    }

    .ul-actions {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        margin-top: 11px;
    }

    .ul-cancel,
    .ul-submit {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 36px;
        padding: 8px 15px;
        border-radius: 7px;
        font: inherit;
        font-size: .76rem;
        font-weight: 600;
        cursor: pointer;
    }

    .ul-cancel {
        color: #493328;
        background: #fff;
        border: 1px solid #edcfc1;
    }

    .ul-submit {
        color: #fff;
        background: #963f1b;
        border: 1px solid #963f1b;
    }

    .ul-submit:hover {
        background: #7d3215;
    }

    .ul-submit svg {
        width: 14px;
        height: 14px;
    }

    .ul-submit:disabled,
    .ul-cancel:disabled,
    .ul-remove:disabled {
        opacity: .6;
        cursor: wait;
    }

    .ul-message {
        margin: 10px 0 0;
        padding: 9px 11px;
        border-radius: 7px;
        font-size: .76rem;
        line-height: 1.5;
        color: #991b1b;
        background: #fef2f2;
    }

    .ul-message.is-success {
        color: #166534;
        background: #f0fdf4;
    }

    .ul-list {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .ul-list:not(:empty) {
        margin-top: 10px;
        border-top: 1px solid #f1e5df;
        padding-top: 9px;
    }

    .ul-list-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 2px;
        min-width: 0;
    }

    .ul-list-icon {
        width: 32px;
        height: 35px;
    }

    .ul-list-info a:hover {
        color: #963f1b;
        text-decoration: underline;
    }

    .ul-empty {
        margin: 0;
        padding: 12px 0 1px;
        border-top: 1px solid #f1e5df;
        text-align: center;
        color: #806d62;
        font-size: .75rem;
    }

    @media (max-width: 640px) {
        .ul-card {
            padding: 15px;
        }

        .ul-dropzone {
            padding: 15px 9px;
        }

        .ul-filename,
        .ul-list-info a {
            font-size: .74rem;
        }

        .ul-actions button {
            flex: 1;
        }
    }
</style>
@endpush

@push('scripts')
<script>
document.querySelectorAll('[data-unggah]').forEach(function (root) {
    if (root.dataset.initialized) return;
    root.dataset.initialized = 'true';

    const input = root.querySelector('.ul-input');
    if (!input) return;

    const find = (name) => root.querySelector('.ul-' + name);

    const area = find('dropzone');
    const preview = find('preview');
    const filename = find('filename');
    const filesize = find('filesize');
    const actions = find('actions');
    const message = find('message');
    const submit = find('submit');
    const cancel = find('cancel');
    const remove = find('remove');
    const list = find('list');
    const empty = find('empty');

    const formatSize = (bytes) => {
        return bytes >= 1048576
            ? (bytes / 1048576).toFixed(2) + ' MB'
            : (bytes / 1024).toFixed(0) + ' KB';
    };

    function showMessage(text, success = false) {
        message.textContent = text;
        message.hidden = !text;
        message.classList.toggle('is-success', success);
    }

    function resetFile() {
        input.value = '';
        preview.hidden = true;
        actions.hidden = true;
        area.hidden = false;
    }

    function checkFile(file) {
        showMessage('');

        if (!file) return;

        const extension = file.name.split('.').pop().toLowerCase();
        const isPdf = extension === 'pdf';
        const isImage = ['jpg', 'jpeg', 'png'].includes(extension);

        if (!isPdf && !isImage) {
            resetFile();
            showMessage('Format berkas tidak didukung. Pilih PDF, JPG, atau PNG.');
            return;
        }

        const maxSize = isPdf ? 5 * 1024 * 1024 : 2 * 1024 * 1024;

        if (file.size > maxSize) {
            resetFile();
            showMessage(
                isPdf
                    ? 'Ukuran PDF melebihi 5 MB.'
                    : 'Ukuran foto melebihi 2 MB.'
            );
            return;
        }

        filename.textContent = file.name;
        filesize.textContent = formatSize(file.size);

        area.hidden = true;
        preview.hidden = false;
        actions.hidden = false;
    }

    input.addEventListener('change', function () {
        checkFile(input.files[0]);
    });

    function removeFile() {
        resetFile();
        showMessage('');
    }

    remove.addEventListener('click', removeFile);
    cancel.addEventListener('click', removeFile);

    area.addEventListener('dragover', function (event) {
        event.preventDefault();
        area.classList.add('is-dragging');
    });

    area.addEventListener('dragleave', function () {
        area.classList.remove('is-dragging');
    });

    area.addEventListener('drop', function (event) {
        event.preventDefault();
        area.classList.remove('is-dragging');

        const files = event.dataTransfer.files;
        if (!files.length) return;

        input.files = files;
        checkFile(files[0]);
    });

    submit.addEventListener('click', async function () {
        const file = input.files[0];
        if (!file) return;

        const formData = new FormData();
        formData.append('lampiran', file);

        submit.disabled = true;
        cancel.disabled = true;
        remove.disabled = true;
        submit.querySelector('span').textContent = 'Mengunggah...';
        showMessage('');

        try {
            const response = await fetch(root.dataset.url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            });

            const result = await response.json().catch(() => ({}));

            if (response.status === 201) {
                const data = result.data;
                const li = document.createElement('li');
                li.className = 'ul-list-item';

                const icon = document.createElement('span');
                icon.className = 'ul-list-icon';
                icon.textContent = 'PDF';

                const info = document.createElement('div');
                info.className = 'ul-list-info';

                const link = document.createElement('a');
                link.href = root.dataset.url + '/' + data[root.dataset.id];
                link.target = '_blank';
                link.rel = 'noopener';
                link.textContent = data.nama_asli;

                const detail = document.createElement('small');
                detail.textContent = formatSize(data.ukuran_byte) +
                    ' · Diunggah ' +
                    new Date().toLocaleString('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    }) + ' WIB';

                info.append(link, detail);
                li.append(icon, info);
                list.append(li);

                if (empty) empty.remove();

                resetFile();
                showMessage('Lampiran berhasil diunggah.', true);
            } else if (response.status === 419) {
                showMessage('Sesi sudah berakhir. Muat ulang halaman, lalu coba lagi.');
            } else if (response.status === 413) {
                showMessage('Berkas terlalu besar untuk diterima server.');
            } else {
                const validationError = result.errors?.lampiran?.[0];

                showMessage(
                    validationError ||
                    result.pesan ||
                    'Lampiran gagal diunggah. Periksa format dan ukuran berkas.'
                );
            }
        } catch (error) {
            showMessage('Koneksi bermasalah. Periksa jaringan, lalu coba lagi.');
        } finally {
            submit.disabled = false;
            cancel.disabled = false;
            remove.disabled = false;
            submit.querySelector('span').textContent = 'Unggah';
        }
    });
});
</script>
@endpush
@endonce
