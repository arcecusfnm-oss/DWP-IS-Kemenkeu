<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Revisi R2 (B-036): nomor surat keluar otomatis.
 * Format urut/bulan Romawi/tahun, satu urutan untuk semua bidang.
 */
class NomorSuratKeluarOtomatisTest extends TestCase
{
    use DatabaseTransactions;

    private ?Pengguna $admin = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Tahun uji dikosongkan di dalam transaksi agar urutannya pasti.
        DB::table('surat_keluar')->where('nomor_surat', 'like', '%/2041')->delete();
        DB::table('surat_keluar')->where('nomor_surat', 'like', '%/2042')->delete();
    }

    private function admin(): Pengguna
    {
        if ($this->admin) {
            return $this->admin;
        }

        $p = new Pengguna();
        $p->nama_lengkap = 'Uji Nomor Surat';
        $p->nama_pengguna = 'uji_nomor_' . uniqid();
        $p->kata_sandi_hash = Hash::make('Rahasia#123');
        $p->status = 'aktif';
        $p->perlu_ganti_kata_sandi = false;
        $p->id_peran = Peran::firstOrCreate(['nama_peran' => 'Admin'])->id_peran;
        $p->save();

        return $this->admin = $p;
    }

    private function catat(array $override = [])
    {
        return $this->actingAs($this->admin())
            ->post(route('surat.keluar.store'), array_merge([
                'nomor_surat' => '',
                'tanggal_surat' => '2041-01-10',
                'tujuan' => 'Kantor Pengujian',
                'perihal' => 'Uji nomor otomatis',
                'id_bidang_terkait' => Bidang::firstOrCreate(['nama_bidang' => 'Sekretariat'])->id_bidang,
                'status_terkirim' => 'belum',
            ], $override));
    }

    private function assertTercatat(string $nomor): void
    {
        $this->assertDatabaseHas('surat_keluar', ['nomor_surat' => $nomor]);
    }

    // AC1: nomor kosong dibuat otomatis dan ditampilkan
    public function test_nomor_kosong_dibuat_otomatis(): void
    {
        $this->catat()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses', 'Data berhasil disimpan. Nomor surat: 1/I/2041.');

        $this->assertTercatat('1/I/2041');
    }

    // AC2: lanjut lintas bulan dan bidang, kembali ke 1 tiap tahun
    public function test_urutan_lanjut_dan_reset_tiap_tahun(): void
    {
        $this->catat();
        $this->catat([
            'tanggal_surat' => '2041-12-05',
            'id_bidang_terkait' => Bidang::firstOrCreate(['nama_bidang' => 'Ekonomi'])->id_bidang,
        ]);
        $this->catat(['tanggal_surat' => '2042-03-01']);

        $this->assertTercatat('1/I/2041');
        $this->assertTercatat('2/XII/2041');
        $this->assertTercatat('1/III/2042');
    }

    // AC3: nomor manual dipakai apa adanya dan dilompati urutan otomatis
    public function test_nomor_manual_dilompati_dan_format_lain_diabaikan(): void
    {
        $this->catat(['nomor_surat' => '7/I/2041'])
            ->assertSessionHas('sukses', 'Data berhasil disimpan.');
        $this->catat(['nomor_surat' => '90/DWP/2041']);
        $this->catat();

        $this->assertTercatat('7/I/2041');
        $this->assertTercatat('90/DWP/2041');
        $this->assertTercatat('8/I/2041');
    }

    // AC4: nomor surat batal tidak dipakai ulang
    public function test_nomor_surat_batal_tidak_dipakai_ulang(): void
    {
        $this->catat(['status_terkirim' => 'batal']);
        $this->catat();

        $this->assertTercatat('1/I/2041');
        $this->assertTercatat('2/I/2041');
    }

    // AC5: form menerima perkiraan urutan berikutnya per tahun
    public function test_form_menerima_perkiraan_urutan_berikutnya(): void
    {
        $this->catat();
        $this->catat();

        $this->actingAs($this->admin())
            ->get(route('surat.keluar.create'))
            ->assertOk()
            ->assertViewHas('urutanBerikutnya', fn (array $u) => $u[2041] === 3 && ! isset($u[2042]));
    }
}
