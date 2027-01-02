{{-- Hasil pembuatan akun setelah data anggota disimpan. Hanya tampil sekali. --}}
@php $akunBaru = session('akun_baru'); @endphp

@if (is_array($akunBaru))
    <section class="akun-panel" style="margin:20px 0; padding:20px 24px;" aria-labelledby="akunBaruJudul">
        @if ($akunBaru['status'] === 'dibuat')
            <h2 id="akunBaruJudul" class="serif" style="margin:0 0 4px; font-size:18px;">Akun {{ $akunBaru['nama'] }} sudah dibuat</h2>
            <p style="margin:0 0 10px; font-size:14px;">Sampaikan ke yang bersangkutan. Pesan ini hanya tampil sekali, salin dulu.</p>
            <textarea id="pesanAkunBaru" rows="5" readonly aria-label="Info masuk akun baru"
                style="display:block; width:100%; box-sizing:border-box; padding:12px; border:1px solid #e3d5cc; border-radius:10px; font:inherit; font-size:14px;">Alamat: {{ route('login') }}
Nama pengguna: {{ $akunBaru['username'] }}
Kata sandi awal: {{ $akunBaru['kata_sandi'] }}
Setelah masuk, wajib ganti kata sandi.</textarea>
            <div style="display:flex; flex-wrap:wrap; gap:12px; align-items:center; margin-top:10px;">
                <button type="button" class="bidang-btn-tambah" id="salinAkunBaru">Salin</button>
                <span id="salinAkunStatus" role="status"></span>
            </div>
            <script>
                document.getElementById('salinAkunBaru').addEventListener('click', function() {
                    const teks = document.getElementById('pesanAkunBaru');
                    teks.select();
                    document.getElementById('salinAkunStatus').textContent =
                        document.execCommand('copy') ? 'Tersalin.' : 'Gagal menyalin. Tekan Ctrl+C.';
                });
            </script>
        @elseif ($akunBaru['status'] === 'disambungkan')
            <h2 id="akunBaruJudul" class="serif" style="margin:0 0 4px; font-size:18px;">{{ $akunBaru['nama'] }} disambungkan ke akun {{ $akunBaru['username'] }}</h2>
            <p style="margin:0; font-size:14px;">Akunnya sudah ada, kata sandinya tidak diubah.</p>
        @elseif ($akunBaru['status'] === 'tanpa_akun')
            <h2 id="akunBaruJudul" class="serif" style="margin:0 0 4px; font-size:18px;">{{ $akunBaru['nama'] }} belum dibuatkan akun</h2>
            <p style="margin:0; font-size:14px;">{{ $akunBaru['alasan'] }}</p>
        @endif
    </section>
@endif
