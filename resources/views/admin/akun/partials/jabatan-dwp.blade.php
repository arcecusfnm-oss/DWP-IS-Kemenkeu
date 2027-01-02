{{-- Pilihan Wakil Ketua DWP, khusus peran Penanggung Jawab. Otomatis terisi nomor kosong pertama. --}}
@php $terpilih ??= $wakil->first(fn ($j) => ! $j->id_pengguna)?->id_jabatan; @endphp
<div id="bidangJabatan" class="akun-field {{ isset($err['jabatan']) ? 'has-error' : '' }}" @if (! $tampil) hidden @endif>
    <label for="jabatan">Jabatan DWP <em>*</em></label>
    <div class="akun-input">
        <x-icon name="org" :size="18" />
        <select id="jabatan" name="jabatan">
            <option value="">Pilih Wakil Ketua</option>
            @foreach ($wakil as $j)
                @php $milikLain = $j->id_pengguna && (int) $j->id_pengguna !== (int) $idAkun; @endphp
                <option value="{{ $j->id_jabatan }}" @selected((int) old('jabatan', $terpilih) === (int) $j->id_jabatan) @disabled($milikLain)>
                    {{ $j->nama_jabatan }}{{ $milikLain ? ' (sudah terisi: ' . $j->nama_lengkap . ')' : '' }}
                </option>
            @endforeach
        </select>
    </div>
    @isset($err['jabatan'])
        <p class="akun-error"><x-icon name="x-circle" :size="14" /> {{ $err['jabatan'] }}</p>
    @else
        <p class="akun-hint">Nama akun ini tampil di Struktur Organisasi pada jabatan yang dipilih, beserta bidangnya.</p>
    @endisset
</div>
