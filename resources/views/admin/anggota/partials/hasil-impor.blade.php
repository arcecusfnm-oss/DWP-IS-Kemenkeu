{{-- T-030 (B-028): tabel hasil impor data anggota.
     Data dari session('hasil_impor') yang dikirim ImporAnggotaController (T-029):
     ['total' => int, 'berhasil' => int, 'gagal' => int,
      'baris_gagal' => [['baris' => int, 'nama' => string, 'alasan' => string[]], ...]] --}}
@php $hasilImpor = session('hasil_impor'); @endphp

@if (is_array($hasilImpor))
    @php
        $total = (int) ($hasilImpor['total'] ?? 0);
        $berhasil = (int) ($hasilImpor['berhasil'] ?? 0);
        $dilengkapi = (int) ($hasilImpor['dilengkapi'] ?? 0);
        $tidakBerubah = (int) ($hasilImpor['tidak_berubah'] ?? 0);
        $gagal = (int) ($hasilImpor['gagal'] ?? 0);
        $barisGagal = $hasilImpor['baris_gagal'] ?? [];
        $barisDilengkapi = $hasilImpor['baris_dilengkapi'] ?? [];
        // true kalau service sudah mendukung "lengkapi data yang kosong" (key 'dilengkapi' ada).
        $dukungLengkapi = array_key_exists('dilengkapi', $hasilImpor);
    @endphp

    <section class="akun-panel hasil-impor" id="hasilImpor" aria-labelledby="hasilImporJudul">
        <div class="hasil-impor-kepala">
            <div>
                <h2 id="hasilImporJudul" class="serif">Hasil Impor Data Anggota</h2>
                <p>
                    @if ($total === 0)
                        Tidak ada baris data yang dibaca dari berkas.
                    @elseif ($gagal === 0)
                        Semua baris berhasil diproses.
                    @elseif ($berhasil + $dilengkapi + $tidakBerubah === 0)
                        Tidak ada baris yang tersimpan. Periksa alasan pada tabel di bawah.
                    @elseif ($dukungLengkapi)
                        Sebagian baris belum tersimpan. Perbaiki baris tidak valid di berkas lalu unggah ulang
                        berkas yang sama; anggota yang sudah ada tidak akan tercatat ganda.
                    @else
                        Sebagian baris belum tersimpan. Perbaiki baris tidak valid lalu unggah ulang baris tersebut
                        saja, supaya baris yang sudah tersimpan tidak tercatat dua kali.
                    @endif
                </p>
            </div>
            <button type="button" class="akun-alert-tutup" aria-label="Tutup hasil impor"
                onclick="document.getElementById('hasilImpor').remove()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round">
                    <path d="M18 6 6 18M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="hasil-impor-ringkas">
            <div class="hasil-impor-angka">
                <small>DIBACA</small>
                <b class="serif">{{ number_format($total, 0, ',', '.') }}</b>
            </div>
            <div class="hasil-impor-angka hijau">
                <small>{{ $dukungLengkapi ? 'ANGGOTA BARU' : 'BERHASIL' }}</small>
                <b class="serif">{{ number_format($berhasil, 0, ',', '.') }}</b>
            </div>
            @if ($dukungLengkapi)
                <div class="hasil-impor-angka biru">
                    <small>DILENGKAPI</small>
                    <b class="serif">{{ number_format($dilengkapi, 0, ',', '.') }}</b>
                </div>
                <div class="hasil-impor-angka">
                    <small>SUDAH ADA, TIDAK BERUBAH</small>
                    <b class="serif">{{ number_format($tidakBerubah, 0, ',', '.') }}</b>
                </div>
            @endif
            <div class="hasil-impor-angka merah">
                <small>TIDAK VALID</small>
                <b class="serif">{{ number_format($gagal, 0, ',', '.') }}</b>
            </div>
        </div>

        @if (count($barisGagal) > 0)
            <h3 class="hasil-impor-sub">Baris tidak valid</h3>
            <div class="akun-tabel-wrap">
                <table class="akun-tabel hasil-impor-tabel">
                    <thead>
                        <tr>
                            <th>Baris</th>
                            <th>Nama Asli</th>
                            <th>Alasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($barisGagal as $b)
                            <tr>
                                <td class="hasil-impor-nomor">{{ $b['baris'] ?? '-' }}</td>
                                <td>{{ filled($b['nama'] ?? null) ? $b['nama'] : '—' }}</td>
                                <td>
                                    <ul>
                                        @foreach ((array) ($b['alasan'] ?? []) as $alasan)
                                            <li>{{ $alasan }}</li>
                                        @endforeach
                                    </ul>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if (count($barisDilengkapi) > 0)
            <h3 class="hasil-impor-sub">Anggota yang dilengkapi</h3>
            <div class="akun-tabel-wrap">
                <table class="akun-tabel hasil-impor-tabel">
                    <thead>
                        <tr>
                            <th>Baris</th>
                            <th>Nama Asli</th>
                            <th>Kolom yang diisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($barisDilengkapi as $b)
                            <tr>
                                <td class="hasil-impor-nomor">{{ $b['baris'] ?? '-' }}</td>
                                <td>{{ $b['nama'] ?? '—' }}</td>
                                <td>{{ implode(', ', (array) ($b['kolom'] ?? [])) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="hasil-impor-kaki">
            <a href="{{ route('admin.anggota.impor.form') }}" class="akun-btn-ghost">Unggah Berkas Lain</a>
        </div>
    </section>

    @push('styles')
        <style>
            .hasil-impor {
                margin: 20px 0;
                padding: 24px;
            }

            .hasil-impor-kepala {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 12px;
            }

            .hasil-impor-kepala h2 {
                margin: 0 0 4px;
                font-size: 18px;
            }

            .hasil-impor-kepala p {
                margin: 0;
                color: #5b4a42;
                font-size: 14px;
            }

            .hasil-impor-ringkas {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
                gap: 12px;
                margin: 18px 0;
            }

            .hasil-impor-angka {
                padding: 14px 16px;
                border-radius: 12px;
                background: #fff6f0;
            }

            .hasil-impor-angka small {
                display: block;
                font-size: 11px;
                letter-spacing: .06em;
                color: #7a6a62;
            }

            .hasil-impor-angka b {
                font-size: 24px;
            }

            .hasil-impor-angka.hijau {
                background: #e4f5e9;
                color: #1b6e2e;
            }

            .hasil-impor-angka.merah {
                background: #fde8e6;
                color: #a12a1e;
            }

            .hasil-impor-angka.biru {
                background: #e6effb;
                color: #1d4f91;
            }

            .hasil-impor-sub {
                margin: 18px 0 8px;
                font-size: 15px;
            }

            .hasil-impor-tabel ul {
                margin: 0;
                padding-left: 18px;
            }

            .hasil-impor-tabel td {
                vertical-align: top;
            }

            .hasil-impor-nomor {
                font-weight: 600;
                white-space: nowrap;
            }

            .hasil-impor-kaki {
                display: flex;
                justify-content: flex-end;
                margin-top: 16px;
            }

        </style>
    @endpush
@endif