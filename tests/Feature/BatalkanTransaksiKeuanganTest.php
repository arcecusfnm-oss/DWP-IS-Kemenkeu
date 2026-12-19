<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Support\LogKeamanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * B-091 / T-152: feature test pembatalan transaksi keuangan.
 */
class BatalkanTransaksiKeuanganTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $bendahara;
    private int $idRekening;

    /** @var array<int, array{level: string, message: string, context: array}> */
    private array $logTertangkap = [];

    protected function setUp(): void
    {
        parent::setUp();

        Event::listen(MessageLogged::class, function (MessageLogged $e): void {
            $this->logTertangkap[] = [
                'level'   => $e->level,
                'message' => $e->message,
                'context' => $e->context,
            ];
        });

        $idBidang = DB::table('bidang')->insertGetId([
            'nama_bidang' => 'Bidang Uji T152',
            'created_at'  => now(),
            'updated_at'  => now(),
        ], 'id_bidang');

        $idPeran = DB::table('peran')->where('nama_peran', 'Bendahara')->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => 'Bendahara',
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');

        $this->bendahara = Pengguna::create([
            'nama_lengkap'           => 'Bendahara T152',
            'nama_pengguna'          => 'bendahara_t152',
            'kata_sandi_hash'        => 'Password123!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $idPeran,
            'id_bidang'              => $idBidang,
        ]);

        $this->idRekening = DB::table('rekening')->insertGetId([
            'nama_rekening' => 'Rekening Uji T152',
            'jenis'         => 'bank',
            'aktif'         => true,
            'created_at'    => now(),
            'updated_at'    => now(),
        ], 'id_rekening');
    }

    private function buatTransaksi(
        string $jenis = 'keluar',
        string $statusPosting = 'belum_diposting',
        ?string $dihapusPada = null
    ): int {
        return DB::table('transaksi_keuangan')->insertGetId([
            'tanggal'        => '2026-12-10',
            'id_rekening'    => $this->idRekening,
            'jenis'          => $jenis,
            'keterangan'     => 'Transaksi uji pembatalan',
            'nominal'        => 150000,
            'status_pembayaran' => null,
            'status_posting' => $statusPosting,
            'dicatat_oleh'   => $this->bendahara->id_pengguna,
            'dihapus_pada'   => $dihapusPada,
            'created_at'     => now(),
            'updated_at'     => now(),
        ], 'id_transaksi_keuangan');
    }

    private function batalkanDelete(int $id, ?Pengguna $pelaku = null)
    {
        return $this->actingAs($pelaku ?? $this->bendahara)
            ->deleteJson(route('keuangan.transaksi.destroy', $id));
    }

    private function batalkanPost(int $id, ?Pengguna $pelaku = null)
    {
        return $this->actingAs($pelaku ?? $this->bendahara)
            ->postJson(route('keuangan.transaksi.batal', $id));
    }

    private function buatPenggunaDenganPeran(string $peran, string $username): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId([
                'nama_peran' => $peran,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_peran');

        return Pengguna::create([
            'nama_lengkap'           => 'Pengguna ' . $username,
            'nama_pengguna'          => $username,
            'kata_sandi_hash'        => 'Password123!',
            'status'                 => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran'               => $idPeran,
            'id_bidang'              => $this->bendahara->id_bidang,
        ]);
    }

    public function test_bendahara_berhasil_membatalkan_transaksi_dengan_delete(): void
    {
        $id = $this->buatTransaksi();

        $this->batalkanDelete($id)
            ->assertOk()
            ->assertJson([
                'id_transaksi_keuangan' => $id,
                'status_posting' => 'batal',
            ]);

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'status_posting' => 'batal',
            'dihapus_pada' => null,
        ]);
    }

    public function test_bendahara_berhasil_membatalkan_transaksi_dengan_post(): void
    {
        $id = $this->buatTransaksi('masuk');

        $this->batalkanPost($id)
            ->assertOk()
            ->assertJson([
                'id_transaksi_keuangan' => $id,
                'status_posting' => 'batal',
            ]);

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'status_posting' => 'batal',
            'dihapus_pada' => null,
        ]);
    }

    public function test_transaksi_yang_sudah_diposting_ditolak(): void
    {
        $id = $this->buatTransaksi('keluar', 'diposting');

        $this->batalkanDelete($id)->assertStatus(409);

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'status_posting' => 'diposting',
        ]);
    }

    public function test_transaksi_yang_sudah_batal_ditolak(): void
    {
        $id = $this->buatTransaksi('keluar', 'batal');

        $this->batalkanDelete($id)->assertStatus(409);

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'status_posting' => 'batal',
        ]);
    }

    public function test_transaksi_tidak_ditemukan_mengembalikan_404(): void
    {
        $this->batalkanDelete(999999)->assertNotFound();
    }

    public function test_transaksi_yang_sudah_dihapus_mengembalikan_404(): void
    {
        $id = $this->buatTransaksi(
            'keluar',
            'belum_diposting',
            now()->toDateTimeString()
        );

        $this->batalkanDelete($id)->assertNotFound();
    }

    public function test_non_bendahara_tidak_dapat_membatalkan_transaksi(): void
    {
        $id = $this->buatTransaksi();
        $admin = $this->buatPenggunaDenganPeran('Admin', 'admin_t152');

        $this->batalkanDelete($id, $admin)->assertForbidden();

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'status_posting' => 'belum_diposting',
        ]);
    }

    public function test_pengguna_tidak_login_tidak_dapat_membatalkan_transaksi(): void
    {
        $id = $this->buatTransaksi();

        auth()->logout();

        $this->deleteJson(route('keuangan.transaksi.destroy', $id))
            ->assertUnauthorized();

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi_keuangan' => $id,
            'status_posting' => 'belum_diposting',
        ]);
    }

    public function test_pembatalan_berhasil_dicatat_di_log_keamanan(): void
    {
        $id = $this->buatTransaksi();

        $this->batalkanDelete($id)->assertOk();

        $log = array_values(array_filter(
            $this->logTertangkap,
            fn (array $l) => $l['message'] === 'keamanan'
                && ($l['context']['aksi'] ?? null) === 'batalkan_transaksi_keuangan'
                && ($l['context']['hasil'] ?? null) === 'berhasil'
        ));

        $this->assertCount(1, $log);
        $this->assertSame(
            LogKeamanan::idAnonim($this->bendahara->id_pengguna),
            $log[0]['context']['pengguna']
        );
        $this->assertSame($id, $log[0]['context']['id_transaksi_keuangan']);
        $this->assertNotEmpty($log[0]['context']['waktu']);
    }

    public function test_penolakan_pembatalan_dicatat_di_log_keamanan(): void
    {
        $id = $this->buatTransaksi('keluar', 'diposting');

        $this->batalkanDelete($id)->assertStatus(409);

        $log = array_values(array_filter(
            $this->logTertangkap,
            fn (array $l) => $l['message'] === 'keamanan'
                && ($l['context']['aksi'] ?? null) === 'batalkan_transaksi_keuangan'
                && ($l['context']['hasil'] ?? null) === 'ditolak'
        ));

        $this->assertCount(1, $log);
        $this->assertSame($id, $log[0]['context']['id_transaksi_keuangan']);
        $this->assertSame('diposting', $log[0]['context']['status_posting']);
    }
}
