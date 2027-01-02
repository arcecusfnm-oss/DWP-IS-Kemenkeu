{{-- Muncul hanya kalau simpanan ini akan menggantikan ketua yang ditetapkan manual. --}}
@if ($errors->has('ganti_ketua') || old('ganti_ketua'))
    <div class="akun-field has-error">
        <label style="display:flex; gap:8px; align-items:center;">
            <input type="checkbox" name="ganti_ketua" value="1" @checked(old('ganti_ketua'))
                style="width:16px; height:16px; padding:0; flex:none;">
            <span>Ganti ketua lama dengan akun ini</span>
        </label>
        @error('ganti_ketua')
            <p class="akun-error"><x-icon name="x-circle" :size="14" /> {{ $message }}</p>
        @enderror
    </div>
@endif
