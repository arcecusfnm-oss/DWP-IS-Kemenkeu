<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** Ketua DWP dan Wakil Ketua: melihat semua bidang, tanpa mengubah data. */
class PemantauTest extends TestCase
{
    use BuatDataUji, RefreshDatabase;

    public function test_ketua_dwp_dan_wakil_bisa_membaca_halaman_penasihat(): void
    {
        foreach (['Ketua DWP', 'Penanggung Jawab'] as $peran) {
            $akun = $this->akun($peran, $this->bidang('Sekretariat'));

            $this->actingAs($akun)->get(route('penasihat.program-kerja.index'))->assertOk();
        }
    }

    public function test_permintaan_yang_mengubah_data_tetap_ditolak(): void
    {
        foreach (['Ketua DWP', 'Penanggung Jawab'] as $peran) {
            $akun = $this->akun($peran);
            $request = Request::create('/apa-saja', 'POST');
            $request->setUserResolver(fn () => $akun);

            try {
                (new CheckRole())->handle($request, fn () => response('lolos'), 'Admin', 'Penasihat');
                $this->fail("{$peran} tidak boleh mengubah data.");
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
    }

    public function test_wakil_berbidang_sekretariat_hanya_melihat_persuratan(): void
    {
        $sekretariat = $this->bidang('Sekretariat');
        $wakil = $this->akun('Penanggung Jawab');
        DB::table('pengguna_bidang')->insert(['id_pengguna' => $wakil->id_pengguna, 'id_bidang' => $sekretariat]);

        $this->actingAs($wakil)->get(route('surat.index'))
            ->assertOk()
            ->assertDontSee('href="' . route('surat.catat-masuk') . '"', false)
            ->assertDontSee('href="' . route('surat.keluar.create') . '"', false);

        $this->actingAs($wakil)->get(route('surat.catat-masuk'))->assertForbidden();
        $this->actingAs($wakil)->get(route('surat.keluar.create'))->assertForbidden();
        $this->actingAs($wakil)->post(route('surat.simpan-masuk'), [])->assertForbidden();
        $this->actingAs($wakil)->post(route('surat.keluar.store'), [])->assertForbidden();

        $anggota = $this->akun('Anggota Bidang', $sekretariat);

        $this->actingAs($anggota)->get(route('surat.index'))
            ->assertOk()
            ->assertSee('href="' . route('surat.catat-masuk') . '"', false);
    }

    public function test_wakil_langsung_difilter_ke_bidangnya_dan_tetap_bisa_melihat_semua(): void
    {
        $ekonomi = $this->bidang('Ekonomi');
        $pendidikan = $this->bidang('Pendidikan');
        $wakil = $this->akun('Penanggung Jawab', $ekonomi);
        DB::table('pengguna_bidang')->insert(['id_pengguna' => $wakil->id_pengguna, 'id_bidang' => $ekonomi]);

        $this->program($ekonomi, $wakil->id_pengguna, 'Program Ekonomi Uji');
        $this->program($pendidikan, $wakil->id_pengguna, 'Program Pendidikan Uji');

        $this->actingAs($wakil)->get(route('penasihat.program-kerja.index'))
            ->assertOk()
            ->assertSee('Program Ekonomi Uji')
            ->assertDontSee('Program Pendidikan Uji');

        $this->actingAs($wakil)->get(route('penasihat.program-kerja.index', ['bidang' => '']))
            ->assertOk()
            ->assertSee('Program Ekonomi Uji')
            ->assertSee('Program Pendidikan Uji');
    }
}
