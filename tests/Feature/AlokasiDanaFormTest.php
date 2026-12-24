<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AlokasiDanaFormTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(string $peran): Pengguna
    {
        $idPeran = DB::table('peran')->where('nama_peran', $peran)->value('id_peran')
            ?? DB::table('peran')->insertGetId(['nama_peran' => $peran]);

        return Pengguna::create([
            'nama_lengkap' => "Uji $peran",
            'nama_pengguna' => 'uji_' . strtolower($peran),
            'kata_sandi_hash' => 'Password123!',
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
        ]);
    }

    public function test_bendahara_mencatat_alokasi_dari_formulir(): void
    {
        $bendahara = $this->pengguna('Bendahara');
        $idBidang = DB::table('bidang')->insertGetId(['nama_bidang' => 'Bidang Uji Alokasi']);
        $idRekening = DB::table('rekening')->insertGetId(['nama_rekening' => 'Rekening Uji', 'jenis' => 'bank', 'aktif' => true]);

        $this->actingAs($bendahara)->get(route('keuangan.alokasi-dana.create'))
            ->assertOk()->assertSee('Rekening Uji')->assertSee('Bidang Uji Alokasi');

        $this->actingAs($bendahara)->post(route('bendahara.alokasi-dana.store'), [])
            ->assertSessionHasErrors(['id_bidang', 'nominal', 'id_rekening_asal', 'tanggal']);

        $this->actingAs($bendahara)->post(route('bendahara.alokasi-dana.store'), [
            'id_bidang' => $idBidang,
            'id_rekening_asal' => $idRekening,
            'nominal' => 2500000,
            'tanggal' => '2026-12-24',
            'keterangan' => '',
        ])->assertRedirect(route('keuangan.alokasi-dana.index'))
            ->assertSessionHas('sukses_alokasi');

        $this->assertDatabaseHas('alokasi_dana', ['id_bidang' => $idBidang, 'keterangan' => '']);
    }

    public function test_selain_bendahara_tidak_bisa_membuka_formulir(): void
    {
        $this->actingAs($this->pengguna('Penasihat'))
            ->get(route('keuangan.alokasi-dana.create'))
            ->assertForbidden();
    }
}