<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Support\LogKeamanan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CairkanPermintaanDanaTest extends TestCase
{
    use RefreshDatabase;

    private int $urutanNota = 0;

    private function buatBidang(string $nama): int
    {
        return DB::table('bidang')->where('nama_bidang', $nama)->value('id_bidang')
            ?? DB::table('bidang')->insertGetId([
                'nama_bidang' => $nama,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function buatPeran(string $nama): int
    {
        return DB::table('peran')->where('nama_peran', $nama)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $nama,
            ]);
    }

    private function buatPengguna(
        string $peran,
        ?int $idBidang,
        string $username
    ): Pengguna {
        return Pengguna::create([
            'nama_lengkap' => 'Nama ' . $username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $this->buatPeran($peran),
            'id_bidang' => $idBidang,
        ]);
    }

    private function bendahara(string $username = 'bendahara_uji113'): Pengguna
    {
        return $this->buatPengguna('Bendahara', null, $username);
    }

    private function siapkanBidang(): array
    {
        $bidang = $this->buatBidang('Bidang Pencairan Uji');

        $anggota = $this->buatPengguna(
            'Anggota Bidang',
            $bidang,
            'anggota_uji113'
        );

        $program = DB::table('program_kerja')->insertGetId([
            'id_bidang' => $bidang,
            'nama_program' => 'Program Pencairan Uji',
            'tujuan' => 'Tujuan uji.',
            'sasaran_peserta' => 'Anggota DWP',
            'metode' => 'Workshop',
            'tanggal_mulai' => '2026-11-10',
            'tanggal_selesai' => '2026-12-25',
            'tempat' => 'Aula Kemenkeu',
            'anggaran' => 5000000,
            'dibuat_oleh' => $anggota->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_program_kerja');

        $kegiatan = DB::table('kegiatan')->insertGetId([
            'id_program_kerja' => $program,
            'nama_kegiatan' => 'Kegiatan Pencairan Uji',
            'tanggal_mulai' => '2026-11-12',
            'tanggal_selesai' => '2026-11-15',
            'deskripsi' => 'Deskripsi uji.',
            'dibuat_oleh' => $anggota->id_pengguna,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kegiatan');

        $kategori = DB::table('kategori_keuangan')->insertGetId([
            'nama_kategori' => 'Kategori Pencairan Uji',
            'jenis' => 'keluar',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kategori_keuangan');

        return compact('bidang', 'anggota', 'kegiatan', 'kategori');
    }

    private function buatPermintaan(array $s, array $ubah = []): int
    {
        $this->urutanNota++;

        return DB::table('permintaan_dana')->insertGetId(array_merge([
            'id_bidang' => $s['bidang'],
            'id_kegiatan' => $s['kegiatan'],
            'diajukan_oleh' => $s['anggota']->id_pengguna,
            'tanggal' => '2026-12-01',
            'nomor_nota' => 'NOTA-UJI-' . str_pad(
                (string) $this->urutanNota,
                4,
                '0',
                STR_PAD_LEFT
            ),
            'nominal' => 1000000,
            'peruntukan' => 'Peruntukan uji.',
            'id_kategori_keuangan' => $s['kategori'],
            'status' => 'disetujui',
            'created_at' => now(),
            'updated_at' => now(),
        ], $ubah), 'id_permintaan_dana');
    }

    private function buatRekening(bool $aktif = true): int
    {
        return DB::table('rekening')->insertGetId([
            'nama_rekening' => 'Rekening Uji ' . uniqid(),
            'jenis' => 'bank',
            'aktif' => $aktif,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_rekening');
    }

    private function cairkan(Pengguna $pelaku, int $idPermintaan, array $data = [])
    {
        return $this->actingAs($pelaku)->postJson(
            route('permintaan-dana.cairkan', [
                'idPermintaan' => $idPermintaan,
            ]),
            $data
        );
    }

    private function dataPencairan(int $idRekening, array $ubah = []): array
    {
        return array_merge([
            'id_rekening_asal' => $idRekening,
            'jumlah_dicairkan' => 750000,
            'tanggal_pencairan' => '2026-12-05',
        ], $ubah);
    }

    private function baris(int $id): object
    {
        return DB::table('permintaan_dana')
            ->where('id_permintaan_dana', $id)
            ->first();
    }

    // ---------- 1. Pencairan berhasil ----------

    public function test_bendahara_berhasil_mencairkan_permintaan_dana(): void
    {
        $s = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);
        $rekening = $this->buatRekening();
        $bendahara = $this->bendahara();

        $this->cairkan(
            $bendahara,
            $id,
            $this->dataPencairan($rekening)
        )
            ->assertOk()
            ->assertJson([
                'pesan' => 'Permintaan dana berhasil ditandai Paid (dicairkan).',
                'id_permintaan_dana' => $id,
                'status' => 'dicairkan',
                'id_rekening_asal' => $rekening,
                'jumlah_dicairkan' => '750000',
                'tanggal_pencairan' => '2026-12-05',
            ]);

        $baris = $this->baris($id);

        $this->assertSame('dicairkan', $baris->status);
        $this->assertSame($rekening, (int) $baris->id_rekening_asal);
        $this->assertEquals(750000, $baris->jumlah_dicairkan);
        $this->assertSame('2026-12-05', $baris->tanggal_pencairan);
        $this->assertSame(
            $bendahara->id_pengguna,
            (int) $baris->dicairkan_oleh
        );
    }

    public function test_pencairan_ganda_ditolak_dengan_status_409(): void
    {
        $s = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);
        $rekening = $this->buatRekening();
        $bendahara = $this->bendahara();

        $this->cairkan(
            $bendahara,
            $id,
            $this->dataPencairan($rekening)
        )->assertOk();

        $this->cairkan(
            $bendahara,
            $id,
            $this->dataPencairan($rekening)
        )->assertStatus(409);

        $this->assertSame('dicairkan', $this->baris($id)->status);
    }

    // ---------- 2. Status permintaan ----------

    public static function statusSelainDisetujui(): array
    {
        return [
            'diajukan' => ['diajukan'],
            'ditolak' => ['ditolak'],
            'dicairkan' => ['dicairkan'],
            'dibatalkan' => ['dibatalkan'],
        ];
    }

    #[DataProvider('statusSelainDisetujui')]
    public function test_status_selain_disetujui_ditolak_409(
        string $status
    ): void {
        $s = $this->siapkanBidang();
        $id = $this->buatPermintaan($s, ['status' => $status]);
        $rekening = $this->buatRekening();

        $this->cairkan(
            $this->bendahara(),
            $id,
            $this->dataPencairan($rekening)
        )->assertStatus(409);

        $this->assertSame($status, $this->baris($id)->status);
        $this->assertNull($this->baris($id)->dicairkan_oleh);
    }

    // ---------- 3. Validasi input ----------

    public function test_jumlah_pencairan_melebihi_nominal_ditolak(): void
    {
        $s = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);
        $rekening = $this->buatRekening();

        $this->cairkan(
            $this->bendahara(),
            $id,
            $this->dataPencairan($rekening, [
                'jumlah_dicairkan' => 1000001,
            ])
        )->assertStatus(422);

        $this->assertSame('disetujui', $this->baris($id)->status);
    }

    public function test_jumlah_pencairan_nol_ditolak(): void
    {
        $s = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);
        $rekening = $this->buatRekening();

        $this->cairkan(
            $this->bendahara(),
            $id,
            $this->dataPencairan($rekening, [
                'jumlah_dicairkan' => 0,
            ])
        )->assertStatus(422);

        $this->assertSame('disetujui', $this->baris($id)->status);
    }

    public function test_rekening_tidak_aktif_ditolak(): void
    {
        $s = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);
        $rekening = $this->buatRekening(false);

        $this->cairkan(
            $this->bendahara(),
            $id,
            $this->dataPencairan($rekening)
        )->assertStatus(422);

        $this->assertSame('disetujui', $this->baris($id)->status);
    }

    public function test_rekening_tidak_ditemukan_ditolak(): void
    {
        $s = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);

        $this->cairkan(
            $this->bendahara(),
            $id,
            $this->dataPencairan(99999)
        )->assertStatus(422);

        $this->assertSame('disetujui', $this->baris($id)->status);
    }

    public function test_tanggal_pencairan_sebelum_pengajuan_ditolak(): void
    {
        $s = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);
        $rekening = $this->buatRekening();

        $this->cairkan(
            $this->bendahara(),
            $id,
            $this->dataPencairan($rekening, [
                'tanggal_pencairan' => '2026-11-30',
            ])
        )->assertStatus(422);

        $this->assertSame('disetujui', $this->baris($id)->status);
    }


    // ---------- 4. Pencatatan keamanan dan transaksi ----------

    public function test_pencairan_tidak_membuat_transaksi_keuangan_baru(): void
    {
        $s = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);
        $rekening = $this->buatRekening();

        $jumlahSebelum = DB::table('transaksi_keuangan')->count();

        $this->cairkan(
            $this->bendahara(),
            $id,
            $this->dataPencairan($rekening)
        )->assertOk();

        $jumlahSesudah = DB::table('transaksi_keuangan')->count();

        $this->assertSame($jumlahSebelum, $jumlahSesudah);
    }

    public function test_pencairan_berhasil_dicatat_di_log_keamanan(): void
    {
        Log::spy();

        $s = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);
        $rekening = $this->buatRekening();
        $bendahara = $this->bendahara();

        $this->cairkan(
            $bendahara,
            $id,
            $this->dataPencairan($rekening)
        )->assertOk();

        Log::shouldHaveReceived('info')
            ->withArgs(function ($pesan, $konteks = []) use (
                $id,
                $rekening,
                $bendahara
            ) {
                return $pesan === 'keamanan'
                    && ($konteks['aksi'] ?? null) === 'cairkan_permintaan_dana'
                    && ($konteks['hasil'] ?? null) === 'berhasil'
                    && ($konteks['pengguna'] ?? null)
                        === LogKeamanan::idAnonim($bendahara->id_pengguna)
                    && (int) ($konteks['id_permintaan_dana'] ?? 0) === $id
                    && (int) ($konteks['id_rekening_asal'] ?? 0) === $rekening
                    && (float) ($konteks['jumlah_dicairkan'] ?? 0) === 750000.0
                    && ($konteks['tanggal_pencairan'] ?? null) === '2026-12-05';
            })
            ->once();
    }

    // ---------- 4. Akses ----------

    public static function peranYangDitolak(): array
    {
        return [
            'Admin' => ['Admin'],
            'Penasihat' => ['Penasihat'],
            'Penanggung Jawab' => ['Penanggung Jawab'],
            'Pimpinan Bidang' => ['Pimpinan Bidang'],
            'Anggota Bidang' => ['Anggota Bidang'],
        ];
    }

    #[DataProvider('peranYangDitolak')]
    public function test_peran_selain_bendahara_ditolak(
        string $peran
    ): void {
        $s = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);
        $rekening = $this->buatRekening();

        $akun = $this->buatPengguna(
            $peran,
            $s['bidang'],
            'peran_lain_uji113'
        );

        $this->cairkan(
            $akun,
            $id,
            $this->dataPencairan($rekening)
        )->assertForbidden();

        $this->assertSame('disetujui', $this->baris($id)->status);
        $this->assertNull($this->baris($id)->dicairkan_oleh);
    }

    public function test_tanpa_sesi_diarahkan_ke_login(): void
    {
        $s = $this->siapkanBidang();
        $id = $this->buatPermintaan($s);
        $rekening = $this->buatRekening();

        $this->postJson(
            route('permintaan-dana.cairkan', [
                'idPermintaan' => $id,
            ]),
            $this->dataPencairan($rekening)
        )->assertUnauthorized();

        $this->assertSame('disetujui', $this->baris($id)->status);
    }

    public function test_permintaan_tidak_ditemukan_mengembalikan_404(): void
    {
        $rekening = $this->buatRekening();

        $this->cairkan(
            $this->bendahara(),
            99999,
            $this->dataPencairan($rekening)
        )->assertNotFound();
    }
}
