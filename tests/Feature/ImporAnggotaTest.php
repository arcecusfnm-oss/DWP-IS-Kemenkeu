<?php

namespace Tests\Feature;
use Illuminate\Support\Facades\Log;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImporAnggotaTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $namaPeran, string $username): Pengguna
    {
        $idPeran = DB::table('peran')
            ->where('nama_peran', $namaPeran)
            ->value('id_peran');

        if (! $idPeran) {
            $idPeran = DB::table('peran')->insertGetId([
                'nama_peran' => $namaPeran,
            ]);
        }

        $id = DB::table('pengguna')->insertGetId([
            'nama_lengkap' => 'Pengguna '.$username,
            'nama_pengguna' => $username,
            'kata_sandi_hash' => Hash::make('Rahasia123!'),
            'status' => 'aktif',
            'perlu_ganti_kata_sandi' => false,
            'id_peran' => $idPeran,
            'id_bidang' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_pengguna');

        return Pengguna::findOrFail($id);
    }

    private function buatBidang(string $nama = 'Ekonomi'): int
    {
        return DB::table('bidang')->insertGetId([
            'nama_bidang' => $nama,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_bidang');
    }

    private function buatUnitKerja(string $nama = 'DJP'): int
    {
        return DB::table('unit_kerja')->insertGetId([
            'nama_unit_kerja' => $nama,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_unit_kerja');
    }

    private function fileCsv(array $baris): UploadedFile
    {
        $isi = implode("\n", array_map(
            fn (array $kolom) => implode(',', array_map(
                fn ($nilai) => '"'.str_replace('"', '""', (string) $nilai).'"',
                $kolom
            )),
            $baris
        ));

        return UploadedFile::fake()->createWithContent('anggota.csv', $isi);
    }

    private function headerTemplate(): array
    {
        return [
            'No',
            'Nama Asli',
            'Unit Kerja Suami',
            'Nama Suami',
            'Nama Panggilan (contoh: Ny. Wiwik Suryo)',
            'Tempat Tanggal Lahir',
            'Alamat Lengkap',
            'email',
            'Tingkat Pendidikan terakhir',
            'Bidang Pendidikan',
            'Keahlian/keterampilan/pengetahuan yang bisa dibagikan',
            'Bidang usaha yang dimiliki (kosongkan jika tidak memiliki bidang usaha)',
            'Bekerja [Ya/Tidak]',
            'Instansi tempat bekerja',
            'Foto Close Up',
            'Posisi di Kepengurusan',
            'Bidang di Kepengurusan',
            'Nomor Telepon',
        ];
    }

    private function barisValid(): array
    {
        return [
            '1',
            'Ani Puspita',
            'DJP',
            'Budi',
            'Wiwik Suryo',
            'Jakarta, 17 Agustus 1980',
            'Jakarta',
            'ani@example.com',
            'S1 (Sarjana)',
            'Ekonomi',
            'Akuntansi',
            '',
            'Ya',
            'Kementerian Keuangan',
            '',
            'Ketua Bidang',
            'Ekonomi',
            '081234567890',
        ];
    }

    private function fileXlsx(array $baris): UploadedFile
    {
        $direktori = storage_path('framework/testing');

        if (! is_dir($direktori)) {
            mkdir($direktori, 0777, true);
        }

        $path = tempnam($direktori, 'impor-anggota-');
        $zip = new \ZipArchive;

        if ($zip->open($path, \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Tidak dapat membuat file XLSX test.');
        }

        $zip->addFromString(
            'xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Anggota" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>'
        );

        // Target ../worksheets sengaja dipakai untuk menguji normalisasi path.
        $zip->addFromString(
            'xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="../worksheets/sheet1.xml"/>'
            .'</Relationships>'
        );

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($baris as $nomorBaris => $kolom) {
            $nomorExcel = $nomorBaris + 1;
            $xml .= '<row r="'.$nomorExcel.'">';

            foreach ($kolom as $indeks => $nilai) {
                $nomorKolom = $indeks + 1;
                $hurufKolom = '';

                while ($nomorKolom > 0) {
                    $sisa = ($nomorKolom - 1) % 26;
                    $hurufKolom = chr(65 + $sisa).$hurufKolom;
                    $nomorKolom = intdiv($nomorKolom - 1, 26);
                }

                $referensi = $hurufKolom.$nomorExcel;
                $nilai = htmlspecialchars(
                    (string) $nilai,
                    ENT_XML1 | ENT_QUOTES,
                    'UTF-8'
                );

                $xml .= '<c r="'.$referensi.'" t="inlineStr"><is><t>'
                    .$nilai
                    .'</t></is></c>';
            }

            $xml .= '</row>';
        }

        $xml .= '</sheetData></worksheet>';

        $zip->addFromString('worksheets/sheet1.xml', $xml);
        $zip->close();

        return new UploadedFile(
            $path,
            'anggota.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_admin_dapat_mengimpor_xlsx_dengan_target_worksheet_rel(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_impor_xlsx');
        $bidang = $this->buatBidang();
        $unit = $this->buatUnitKerja();
        $file = $this->fileXlsx([
            $this->headerTemplate(),
            $this->barisValid(),
        ]);

        try {
            $response = $this->actingAs($admin)->post(
                route('admin.anggota.impor'),
                ['file' => $file]
            );

            $response->assertRedirect(route('admin.anggota.index'));
            $response->assertSessionHasNoErrors();
            $response->assertSessionHas('hasil_impor', function (array $hasil) {
                return $hasil['total'] === 1
                    && $hasil['berhasil'] === 1
                    && $hasil['gagal'] === 0;
            });

            $this->assertDatabaseHas('anggota', [
                'nama_lengkap' => 'Ani Puspita',
                'email' => 'ani@example.com',
                'id_bidang' => $bidang,
                'id_unit_kerja' => $unit,
                'posisi_kepengurusan' => 'Ketua Bidang',
                'nomor_telepon' => '081234567890',
                'dibuat_oleh' => $admin->id_pengguna,
            ]);
        } finally {
            @unlink($file->getPathname());
        }
    }

    public function test_admin_dapat_mengimpor_csv_dan_menyimpan_data_anggota(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_impor');
        $bidang = $this->buatBidang();
        $unit = $this->buatUnitKerja();

        $response = $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            [
                'file' => $this->fileCsv([
                    $this->headerTemplate(),
                    $this->barisValid(),
                ]),
            ]
        );

        $response->assertRedirect(route('admin.anggota.index'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('hasil_impor', function (array $hasil) {
            return $hasil['total'] === 1
                && $hasil['berhasil'] === 1
                && $hasil['gagal'] === 0;
        });

        $this->assertDatabaseHas('anggota', [
            'nama_lengkap' => 'Ani Puspita',
            'nama_panggilan' => 'Ny. Wiwik Suryo',
            'email' => 'ani@example.com',
            'id_bidang' => $bidang,
            'id_unit_kerja' => $unit,
            'posisi_kepengurusan' => 'Ketua Bidang',
            'nomor_telepon' => '081234567890',
            'dibuat_oleh' => $admin->id_pengguna,
            'status' => 'aktif',
        ]);

        $this->assertDatabaseCount('pengguna', 1);
    }

    public function test_baris_tidak_valid_dilaporkan_tanpa_menggagalkan_baris_valid(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_impor_sebagian');
        $this->buatBidang();
        $this->buatUnitKerja();

        $barisTidakValid = $this->barisValid();
        $barisTidakValid[1] = '';
        $barisTidakValid[0] = '2';

        $response = $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            [
                'file' => $this->fileCsv([
                    $this->headerTemplate(),
                    $this->barisValid(),
                    $barisTidakValid,
                ]),
            ]
        );

        $response->assertRedirect(route('admin.anggota.index'));
        $response->assertSessionHas('hasil_impor', function (array $hasil) {
            return $hasil['total'] === 2
                && $hasil['berhasil'] === 1
                && $hasil['gagal'] === 1
                && $hasil['baris_gagal'][0]['baris'] === 3;
        });

        $this->assertDatabaseCount('anggota', 1);
        $this->assertDatabaseHas('anggota', [
            'nama_lengkap' => 'Ani Puspita',
        ]);
    }

    public function test_file_dengan_format_selain_csv_dan_xlsx_ditolak(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_format_salah');

        $response = $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            [
                'file' => UploadedFile::fake()->createWithContent(
                    'anggota.txt',
                    'data tidak valid'
                ),
            ]
        );

        $response->assertSessionHasErrors('file');
        $this->assertDatabaseCount('anggota', 0);
    }

    public function test_pengguna_non_admin_tidak_dapat_mengimpor_anggota(): void
    {
        $pengguna = $this->buatPengguna('Anggota Bidang', 'anggota_biasa');

        $response = $this->actingAs($pengguna)->post(
            route('admin.anggota.impor'),
            [
                'file' => $this->fileCsv([
                    $this->headerTemplate(),
                    $this->barisValid(),
                ]),
            ]
        );

        $response->assertForbidden();
        $this->assertDatabaseCount('anggota', 0);
    }

    public function test_file_tanpa_data_anggota_ditolak(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_kosong');

        $response = $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            [
                'file' => $this->fileCsv([
                    $this->headerTemplate(),
                ]),
            ]
        );

        $response->assertSessionHasErrors('file');
        $this->assertDatabaseCount('anggota', 0);
    }

    public function test_impor_ulang_mengenali_nama_dengan_kapitalisasi_dan_spasi_berbeda(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_impor_normalisasi');
        $this->buatBidang();
        $this->buatUnitKerja();

        $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            ['file' => $this->fileCsv([
                $this->headerTemplate(),
                $this->barisValid(),
            ])]
        )->assertSessionHas('hasil_impor', function (array $hasil) {
            return $hasil['berhasil'] === 1;
        });

        $baris = $this->barisValid();
        $baris[1] = '  aNI   pUsPiTa  ';

        $response = $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            ['file' => $this->fileCsv([
                $this->headerTemplate(),
                $baris,
            ])]
        );

        $response->assertSessionHas('hasil_impor', function (array $hasil) {
            return $hasil['total'] === 1
                && $hasil['berhasil'] === 0
                && $hasil['dilengkapi'] === 0
                && $hasil['tidak_berubah'] === 1
                && $hasil['gagal'] === 0;
        });

        $this->assertDatabaseCount('anggota', 1);
    }

    public function test_impor_melengkapi_kolom_kosong_tanpa_menimpa_data_terisi(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_impor_lengkapi');
        $this->buatBidang();
        $this->buatUnitKerja();

        $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            ['file' => $this->fileCsv([
                $this->headerTemplate(),
                $this->barisValid(),
            ])]
        );

        $idAnggota = DB::table('anggota')
            ->where('nama_lengkap', 'Ani Puspita')
            ->value('id_anggota');

        DB::table('anggota')
            ->where('id_anggota', $idAnggota)
            ->update([
                'alamat_lengkap' => null,
                'keahlian' => null,
                'email' => 'email-lama@example.com',
                'nama_suami' => 'Suami Lama',
            ]);

        $baris = $this->barisValid();
        $baris[3] = 'Suami Baru';
        $baris[6] = 'Alamat Baru';
        $baris[7] = 'email-baru@example.com';
        $baris[10] = 'Keahlian Baru';

        $response = $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            ['file' => $this->fileCsv([
                $this->headerTemplate(),
                $baris,
            ])]
        );

        $response->assertSessionHas('hasil_impor', function (array $hasil) {
            return $hasil['total'] === 1
                && $hasil['berhasil'] === 0
                && $hasil['dilengkapi'] === 1
                && $hasil['tidak_berubah'] === 0
                && $hasil['gagal'] === 0
                && $hasil['baris_dilengkapi'][0]['baris'] === 2
                && in_array('Alamat Lengkap', $hasil['baris_dilengkapi'][0]['kolom'])
                && in_array('Keahlian', $hasil['baris_dilengkapi'][0]['kolom']);
        });

        $this->assertDatabaseHas('anggota', [
            'id_anggota' => $idAnggota,
            'alamat_lengkap' => 'Alamat Baru',
            'keahlian' => 'Keahlian Baru',
            'email' => 'email-lama@example.com',
            'nama_suami' => 'Suami Lama',
        ]);

        $this->assertDatabaseCount('anggota', 1);
    }

    public function test_impor_menolak_jika_ditemukan_lebih_dari_satu_anggota_yang_cocok(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_impor_duplikat');
        $bidang = $this->buatBidang();
        $this->buatUnitKerja();

        foreach (['Ani Puspita', ' ANI   PUSPITA '] as $nama) {
            DB::table('anggota')->insert([
                'id_pengguna' => null,
                'nama_lengkap' => $nama,
                'nomor_telepon' => null,
                'id_bidang' => $bidang,
                'status' => 'aktif',
                'dibuat_oleh' => $admin->id_pengguna,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $response = $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            ['file' => $this->fileCsv([
                $this->headerTemplate(),
                $this->barisValid(),
            ])]
        );

        $response->assertSessionHas('hasil_impor', function (array $hasil) {
            return $hasil['total'] === 1
                && $hasil['berhasil'] === 0
                && $hasil['dilengkapi'] === 0
                && $hasil['gagal'] === 1
                && str_contains(
                    $hasil['baris_gagal'][0]['alasan'][0],
                    'lebih dari satu anggota'
                );
        });

        $this->assertDatabaseCount('anggota', 2);
    }


    public function test_impor_menolak_duplikasi_nama_dan_bidang_dalam_satu_file(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_impor_duplikat_file');
        $this->buatBidang();
        $this->buatUnitKerja();

        $barisDuplikat = $this->barisValid();
        $barisDuplikat[0] = '2';
        $barisDuplikat[2] = 'Unit Kerja Lain';

        $response = $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            ['file' => $this->fileCsv([
                $this->headerTemplate(),
                $this->barisValid(),
                $barisDuplikat,
            ])]
        );

        $response->assertSessionHas('hasil_impor', function (array $hasil) {
            return $hasil['total'] === 2
                && $hasil['berhasil'] === 1
                && $hasil['gagal'] === 1
                && $hasil['baris_gagal'][0]['baris'] === 3;
        });

        $this->assertDatabaseCount('anggota', 1);
    }

    public function test_impor_melewati_placeholder_pilihan_tetapi_menolak_nama_kosong(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_impor_placeholder');
        $this->buatBidang();
        $this->buatUnitKerja();

        $barisPlaceholder = array_fill(0, count($this->headerTemplate()), '');
        $barisPlaceholder[1] = 'Pilihan';
        $barisPlaceholder[2] = 'Pilihan';
        $barisPlaceholder[16] = 'Pilihan';

        $barisNamaKosong = $this->barisValid();
        $barisNamaKosong[0] = '3';
        $barisNamaKosong[1] = '';
        $barisNamaKosong[2] = 'DJP';

        $response = $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            ['file' => $this->fileCsv([
                $this->headerTemplate(),
                $barisPlaceholder,
                $barisNamaKosong,
            ])]
        );

        $response->assertSessionHas('hasil_impor', function (array $hasil) {
            return $hasil['total'] === 1
                && $hasil['berhasil'] === 0
                && $hasil['gagal'] === 1
                && $hasil['baris_gagal'][0]['baris'] === 3;
        });

        $this->assertDatabaseCount('anggota', 0);
    }

    public function test_impor_menolak_nomor_telepon_dengan_format_tidak_valid(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_impor_telepon_invalid');
        $this->buatBidang();
        $this->buatUnitKerja();

        $baris = $this->barisValid();
        $baris[17] = 'nomor-telepon-tidak-valid';

        $response = $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            ['file' => $this->fileCsv([
                $this->headerTemplate(),
                $baris,
            ])]
        );

        $response->assertSessionHas('hasil_impor', function (array $hasil) {
            return $hasil['total'] === 1
                && $hasil['berhasil'] === 0
                && $hasil['gagal'] === 1
                && str_contains(
                    implode(' ', $hasil['baris_gagal'][0]['alasan']),
                    'Nomor Telepon'
                );
        });

        $this->assertDatabaseCount('anggota', 0);
    }

    public function test_file_melebihi_10_mb_ditolak(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_file_besar');

        $response = $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            [
                'file' => UploadedFile::fake()->create('anggota.csv', 10241, 'text/csv'),
            ]
        );

        $response->assertSessionHasErrors('file');
        $this->assertDatabaseCount('anggota', 0);
    }

    public function test_baris_dengan_unit_kerja_posisi_bekerja_dan_email_tidak_valid_dilaporkan_di_baris_gagal(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_impor_validasi_kolom');
        $this->buatBidang();
        $this->buatUnitKerja();

        $barisUnitSalah = $this->barisValid();
        $barisUnitSalah[0] = '1';
        $barisUnitSalah[2] = 'Unit Tidak Ada';

        $barisPosisiSalah = $this->barisValid();
        $barisPosisiSalah[0] = '2';
        $barisPosisiSalah[1] = 'Budi Santoso';
        $barisPosisiSalah[15] = 'Posisi Ngawur';

        $barisBekerjaSalah = $this->barisValid();
        $barisBekerjaSalah[0] = '3';
        $barisBekerjaSalah[1] = 'Citra Dewi';
        $barisBekerjaSalah[12] = 'Mungkin';

        $barisEmailSalah = $this->barisValid();
        $barisEmailSalah[0] = '4';
        $barisEmailSalah[1] = 'Dina Lestari';
        $barisEmailSalah[7] = 'bukan-email-valid';

        $response = $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            [
                'file' => $this->fileCsv([
                    $this->headerTemplate(),
                    $barisUnitSalah,
                    $barisPosisiSalah,
                    $barisBekerjaSalah,
                    $barisEmailSalah,
                ]),
            ]
        );

        $response->assertRedirect(route('admin.anggota.index'));
        $response->assertSessionHas('hasil_impor', function (array $hasil) {
            if ($hasil['total'] !== 4 || $hasil['berhasil'] !== 0 || $hasil['gagal'] !== 4) {
                return false;
            }

            $gagal = $hasil['baris_gagal'];

            return $gagal[0]['baris'] === 2
                && str_contains(implode(' ', $gagal[0]['alasan']), 'Unit Kerja Suami')
                && $gagal[1]['baris'] === 3
                && str_contains(implode(' ', $gagal[1]['alasan']), 'Posisi')
                && $gagal[2]['baris'] === 4
                && str_contains(implode(' ', $gagal[2]['alasan']), 'Bekerja')
                && $gagal[3]['baris'] === 5
                && str_contains(implode(' ', $gagal[3]['alasan']), 'email');
        });

        $this->assertDatabaseCount('anggota', 0);
    }

    public function test_sel_berawalan_sama_dengan_atau_at_tersimpan_sebagai_teks(): void
    {
        $admin = $this->buatPengguna('Admin', 'admin_impor_teks_formula');
        $this->buatBidang();
        $this->buatUnitKerja();

        $baris = $this->barisValid();
        $baris[6] = '=SUM(A1:A2)';
        $baris[10] = '@keahlian_khusus';

        $response = $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            [
                'file' => $this->fileCsv([
                    $this->headerTemplate(),
                    $baris,
                ]),
            ]
        );

        $response->assertRedirect(route('admin.anggota.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('anggota', [
            'nama_lengkap' => 'Ani Puspita',
            'alamat_lengkap' => '=SUM(A1:A2)',
            'keahlian' => '@keahlian_khusus',
        ]);
    }

    public function test_log_impor_berisi_jumlah_berhasil_dan_gagal_tanpa_data_pribadi(): void
    {
        Log::spy();

        $admin = $this->buatPengguna('Admin', 'admin_impor_log');
        $this->buatBidang();
        $this->buatUnitKerja();

        $barisGagal = $this->barisValid();
        $barisGagal[0] = '2';
        $barisGagal[1] = '';

        $this->actingAs($admin)->post(
            route('admin.anggota.impor'),
            [
                'file' => $this->fileCsv([
                    $this->headerTemplate(),
                    $this->barisValid(),
                    $barisGagal,
                ]),
            ]
        )->assertRedirect(route('admin.anggota.index'));

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(function (string $pesan, array $konteks) {
                $teksKonteks = json_encode($konteks);

                return $pesan === 'Impor anggota berhasil diproses.'
                    && ($konteks['jumlah_berhasil'] ?? null) === 1
                    && ($konteks['jumlah_gagal'] ?? null) === 1
                    && ! str_contains($teksKonteks, 'Ani Puspita')
                    && ! str_contains($teksKonteks, 'ani@example.com')
                    && ! str_contains($teksKonteks, '081234567890');
            });
    }

}
