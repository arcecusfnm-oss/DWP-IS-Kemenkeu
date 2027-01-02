<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class ImporAnggotaService
{
    private const POSISI = [
        'Penasihat/Wakil Penasihat',
        'Ketua',
        'Wakil Ketua (Penanggungjawab Bidang)',
        'Ketua Bidang',
        'Anggota Bidang',
    ];

    private const BULAN = [
        'januari' => '01', 'februari' => '02', 'maret' => '03',
        'april' => '04', 'mei' => '05', 'juni' => '06',
        'juli' => '07', 'agustus' => '08', 'september' => '09',
        'oktober' => '10', 'november' => '11', 'desember' => '12',
    ];

    /**
     * Membaca file, memvalidasi setiap baris, lalu menyimpan baris valid.
     * Anggota yang belum punya akun sekaligus dibuatkan akun login.
     */
    public function impor(UploadedFile $file, int $adminId): array
    {
        $baris = $this->bacaFile($file);

        if (count($baris) < 2) {
            throw new RuntimeException('File tidak memiliki data anggota.');
        }

        unset($baris[0]['__nomor_baris']);

        $header = array_map(fn ($nilai) => $this->normalisasiHeader($nilai), $baris[0]);
        $kolom = $this->petakanKolom($header);

        foreach (['nama', 'bidang'] as $wajib) {
            if (! isset($kolom[$wajib])) {
                throw new RuntimeException("Kolom wajib tidak ditemukan: {$wajib}.");
            }
        }

        $bidang = DB::table('bidang')->get()->keyBy(
            fn ($item) => Str::lower(trim($item->nama_bidang))
        );

        $unitKerja = DB::table('unit_kerja')->get()->keyBy(
            fn ($item) => Str::upper(trim($item->nama_unit_kerja))
        );

        $kunciDalamFile = [];

        $hasil = [
            'total' => 0,
            'berhasil' => 0,
            'dilengkapi' => 0,
            'tidak_berubah' => 0,
            'gagal' => 0,
            'baris_gagal' => [],
            'baris_dilengkapi' => [],
            'akun_dibuat' => [],
            'akun_disambungkan' => [],
            'tanpa_akun' => [],
            'penasihat' => [],
        ];

        $akun = app(AkunAnggotaService::class);

        foreach (array_slice($baris, 1) as $indeks => $nilaiBaris) {
            $nomorBaris = $nilaiBaris['__nomor_baris'] ?? ($indeks + 2);
            unset($nilaiBaris['__nomor_baris']);

            if ($this->barisKosong($nilaiBaris)) {
                continue;
            }

            $data = $this->ambilData($nilaiBaris, $kolom);
            $error = [];

            $nama = trim($data['nama']);
            $namaBidang = trim($data['bidang']);

            // Lewati baris placeholder dropdown "Pilihan", bukan data anggota.
            $adaDataNyata = false;

            foreach ($data as $nilai) {
                $nilai = trim((string) $nilai);

                if ($nilai !== '' && Str::lower($nilai) !== 'pilihan') {
                    $adaDataNyata = true;
                    break;
                }
            }

            if (! $adaDataNyata) {
                continue;
            }

            $hasil['total']++;

            // Penasihat bukan anggota: barisnya tidak disimpan, cukup dibuatkan akun Penasihat.
            if (trim($data['posisi']) === 'Penasihat/Wakil Penasihat' && $nama !== '') {
                $hasil['penasihat'][] = $nama;

                continue;
            }

            $namaUnit = trim($data['unit_kerja']);
            $posisi = trim($data['posisi']);
            $bekerja = trim($data['bekerja']);
            $email = trim($data['email']);
            $nomorTelepon = trim($data['nomor_telepon']);

            if ($nama === '') {
                $error[] = 'Nama Asli wajib diisi.';
            } elseif (mb_strlen($nama) > 255 || preg_match('/[<>]/u', $nama)) {
                $error[] = 'Nama Asli tidak valid.';
            }

            $recordBidang = $bidang->get(Str::lower($namaBidang));

            if ($namaBidang === '') {
                $error[] = 'Bidang wajib diisi.';
            } elseif (! $recordBidang) {
                $error[] = "Bidang '{$namaBidang}' tidak tersedia.";
            }

            $recordUnit = null;

            if ($namaUnit !== '') {
                $recordUnit = $unitKerja->get(Str::upper($namaUnit));

                if (! $recordUnit) {
                    $error[] = "Unit Kerja Suami '{$namaUnit}' tidak tersedia.";
                }
            }

            if ($posisi !== '' && ! in_array($posisi, self::POSISI, true)) {
                $error[] = "Posisi '{$posisi}' tidak sesuai pilihan template.";
            }

            if ($bekerja !== '' && ! in_array($bekerja, ['Ya', 'Tidak'], true)) {
                $error[] = "Pilihan Bekerja '{$bekerja}' tidak valid.";
            }

            if ($email !== '' && (
                ! filter_var($email, FILTER_VALIDATE_EMAIL)
                || mb_strlen($email) > 255
            )) {
                $error[] = 'Format email tidak valid.';
            }

            if ($nomorTelepon !== '') {
                $digitTelepon = preg_replace('/\D/', '', $nomorTelepon);

                if (
                    mb_strlen($nomorTelepon) > 20
                    || ! preg_match('/^[0-9+().\-\s]+$/u', $nomorTelepon)
                    || strlen($digitTelepon) < 8
                    || strlen($digitTelepon) > 15
                ) {
                    $error[] = 'Nomor Telepon harus berisi 8–15 digit dan maksimal 20 karakter.';
                }
            }

            $tempatTanggal = $this->pecahTempatTanggal($data['tempat_tanggal']);

            if ($error !== []) {
                $hasil['gagal']++;
                $hasil['baris_gagal'][] = [
                    'baris' => $nomorBaris,
                    'nama' => $nama,
                    'alasan' => $error,
                ];

                continue;
            }

            $kunciDuplikat = $this->normalisasiNama($nama).'|'.$recordBidang->id_bidang;

            if (isset($kunciDalamFile[$kunciDuplikat])) {
                $hasil['gagal']++;
                $hasil['baris_gagal'][] = [
                    'baris' => $nomorBaris,
                    'nama' => $nama,
                    'alasan' => [
                        'Nama Asli dan Bidang yang sama ditemukan lebih dari satu kali dalam file impor.',
                    ],
                ];

                continue;
            }

            $kunciDalamFile[$kunciDuplikat] = true;

            try {
                $statusImpor = DB::transaction(function () use (
                    $data, $recordBidang, $recordUnit, $tempatTanggal,
                    $nama, $posisi, $bekerja, $email, $nomorTelepon, $adminId
                ) {
                    $dataAnggota = [
                        'nama_panggilan' => $this->rapikanPanggilan($data['nama_panggilan']),
                        'tempat_lahir' => $tempatTanggal['tempat'],
                        'tanggal_lahir' => $tempatTanggal['tanggal'],
                        'alamat_lengkap' => $this->batasi($data['alamat'], 1000),
                        'email' => $email !== '' ? $email : null,
                        'nomor_telepon' => $nomorTelepon !== '' ? $nomorTelepon : null,
                        'nama_suami' => $this->batasi($data['nama_suami'], 255),
                        'id_unit_kerja' => $recordUnit?->id_unit_kerja,
                        'tingkat_pendidikan' => $this->batasi($data['pendidikan'], 255),
                        'bidang_pendidikan' => $this->batasi($data['bidang_pendidikan'], 255),
                        'keahlian' => $this->batasi($data['keahlian'], 1000),
                        'bidang_usaha' => $this->batasi($data['bidang_usaha'], 255),
                        'bekerja' => $bekerja !== '' ? $bekerja : null,
                        'instansi_kerja' => $bekerja === 'Tidak'
                            ? null
                            : $this->batasi($data['instansi'], 255),
                        'posisi_kepengurusan' => $posisi !== '' ? $posisi : null,
                    ];

                    $calonAnggota = DB::table('anggota')
                        ->where('id_bidang', $recordBidang->id_bidang)
                        ->whereNull('dihapus_pada')
                        ->lockForUpdate()
                        ->get()
                        ->filter(fn ($anggota) =>
                            $this->normalisasiNama($anggota->nama_lengkap)
                            === $this->normalisasiNama($nama)
                        )
                        ->values();

                    if ($calonAnggota->count() > 1) {
                        return [
                            'status' => 'ganda',
                            'kolom' => [],
                        ];
                    }

                    if ($calonAnggota->isEmpty()) {
                        $idBaru = DB::table('anggota')->insertGetId(array_merge($dataAnggota, [
                            'id_pengguna' => null,
                            'nama_lengkap' => $nama,
                            'id_bidang' => $recordBidang->id_bidang,
                            'status' => 'aktif',
                            'dibuat_oleh' => $adminId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]), 'id_anggota');

                        return [
                            'status' => 'berhasil',
                            'kolom' => [],
                            'id_anggota' => $idBaru,
                        ];
                    }

                    $anggotaLama = $calonAnggota->first();

                    $labelKolom = [
                        'nama_panggilan' => 'Nama Panggilan',
                        'tempat_lahir' => 'Tempat Lahir',
                        'tanggal_lahir' => 'Tanggal Lahir',
                        'alamat_lengkap' => 'Alamat Lengkap',
                        'email' => 'Email',
                        'nomor_telepon' => 'Nomor Telepon',
                        'nama_suami' => 'Nama Suami',
                        'id_unit_kerja' => 'Unit Kerja Suami',
                        'tingkat_pendidikan' => 'Tingkat Pendidikan',
                        'bidang_pendidikan' => 'Bidang Pendidikan',
                        'keahlian' => 'Keahlian',
                        'bidang_usaha' => 'Bidang Usaha',
                        'bekerja' => 'Bekerja',
                        'instansi_kerja' => 'Instansi Tempat Bekerja',
                        'posisi_kepengurusan' => 'Posisi di Kepengurusan',
                    ];

                    $perubahan = [];
                    $kolomTerisi = [];

                    foreach ($dataAnggota as $kolom => $nilaiBaru) {
                        $nilaiLama = $anggotaLama->{$kolom};

                        $lamaKosong = $nilaiLama === null
                            || (is_string($nilaiLama) && trim($nilaiLama) === '');

                        $baruTerisi = $nilaiBaru !== null
                            && (! is_string($nilaiBaru) || trim($nilaiBaru) !== '');

                        if ($lamaKosong && $baruTerisi) {
                            $perubahan[$kolom] = $nilaiBaru;
                            $kolomTerisi[] = $labelKolom[$kolom];
                        }
                    }

                    if ($perubahan === []) {
                        return [
                            'status' => 'tidak_berubah',
                            'kolom' => [],
                            'id_anggota' => $anggotaLama->id_anggota,
                        ];
                    }

                    $perubahan['updated_at'] = now();

                    DB::table('anggota')
                        ->where('id_anggota', $anggotaLama->id_anggota)
                        ->update($perubahan);

                    return [
                        'status' => 'dilengkapi',
                        'kolom' => $kolomTerisi,
                        'id_anggota' => $anggotaLama->id_anggota,
                    ];
                });

                if ($statusImpor['status'] === 'berhasil') {
                    $hasil['berhasil']++;
                } elseif ($statusImpor['status'] === 'dilengkapi') {
                    $hasil['dilengkapi']++;

                    $hasil['baris_dilengkapi'][] = [
                        'baris' => $nomorBaris,
                        'nama' => $nama,
                        'kolom' => $statusImpor['kolom'],
                    ];
                } elseif ($statusImpor['status'] === 'tidak_berubah') {
                    $hasil['tidak_berubah']++;
                } else {
                    $hasil['gagal']++;

                    $hasil['baris_gagal'][] = [
                        'baris' => $nomorBaris,
                        'nama' => $nama,
                        'alasan' => [
                            'Ditemukan lebih dari satu anggota dengan Nama Asli dan Bidang yang sama. Periksa data anggota yang duplikat terlebih dahulu.',
                        ],
                    ];
                }
            } catch (\Throwable $e) {
                // Jangan mencatat exception mentah karena dapat memuat data pribadi.

                $hasil['gagal']++;
                $hasil['baris_gagal'][] = [
                    'baris' => $nomorBaris,
                    'nama' => $nama,
                    'alasan' => ['Gagal menyimpan data ke database.'],
                ];

                continue;
            }

            // Dipisah dari penyimpanan data: kalau akun gagal dibuat, data anggota tetap tersimpan.
            if (isset($statusImpor['id_anggota'])) {
                $this->catatAkun($hasil, $akun, $statusImpor['id_anggota'], $nama);
            }
        }

        return $hasil;
    }

    private function catatAkun(array &$hasil, AkunAnggotaService $akun, int $idAnggota, string $nama): void
    {
        try {
            $status = $akun->proses($idAnggota);
        } catch (\Throwable $e) {
            $status = ['status' => 'tanpa_akun', 'alasan' => 'Akun gagal dibuat. Unggah ulang berkas ini.'];
        }

        match ($status['status']) {
            'dibuat' => $hasil['akun_dibuat'][] = [
                'nama' => $nama,
                'username' => $status['username'],
                'id_pengguna' => $status['id_pengguna'],
            ],
            'disambungkan' => $hasil['akun_disambungkan'][] = [
                'nama' => $nama,
                'username' => $status['username'],
            ],
            'tanpa_akun' => $hasil['tanpa_akun'][] = [
                'nama' => $nama,
                'alasan' => $status['alasan'],
            ],
            default => null,
        };
    }

    private function normalisasiNama(string $nama): string
    {
        $nama = preg_replace('/\\s+/u', ' ', trim($nama));

        return Str::lower($nama);
    }

    /**
     * Membaca CSV atau XLSX berdasarkan ekstensi.
     */
    private function bacaFile(UploadedFile $file): array
    {
        return match (strtolower($file->getClientOriginalExtension())) {
            'csv' => $this->bacaCsv($file->getRealPath()),
            'xlsx' => $this->bacaXlsx($file->getRealPath()),
            default => throw new RuntimeException('Format file harus CSV atau XLSX.'),
        };
    }

    private function bacaCsv(string $path): array
    {
        $handle = fopen($path, 'rb');

        if (! $handle) {
            throw new RuntimeException('File CSV tidak dapat dibaca.');
        }

        try {
            $sampel = file_get_contents($path, false, null, 0, 8192);

            if (
                $sampel === false
                || str_contains($sampel, "\0")
                || preg_match('/[\x01-\x08\x0B\x0C\x0E-\x1F]/', $sampel)
                || ! mb_check_encoding($sampel, 'UTF-8')
            ) {
                throw new RuntimeException(
                    'File CSV berisi data non-teks atau encoding tidak didukung. Gunakan CSV berformat UTF-8.'
                );
            }

            $awal = fgets($handle);

            if ($awal === false) {
                return [];
            }

            $delimiter = ',';
            $jumlah = [
                ',' => substr_count($awal, ','),
                ';' => substr_count($awal, ';'),
                "\t" => substr_count($awal, "\t"),
            ];

            arsort($jumlah);
            $delimiter = array_key_first($jumlah);

            rewind($handle);
            $baris = [];

            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                $baris[] = array_map(
                    fn ($nilai) => $this->bersihkanNilai($nilai),
                    $data
                );
            }

            return $baris;
        } finally {
            fclose($handle);
        }
    }

    private function bacaXlsx(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new RuntimeException('File XLSX tidak dapat dibuka.');
        }

        try {
            $workbook = simplexml_load_string(
                $zip->getFromName('xl/workbook.xml') ?: ''
            );

            $relXml = simplexml_load_string(
                $zip->getFromName('xl/_rels/workbook.xml.rels') ?: ''
            );

            if (! $workbook || ! $relXml) {
                throw new RuntimeException('Struktur workbook XLSX tidak valid.');
            }

            $sheet = $workbook->xpath('//*[local-name()="sheet"]')[0] ?? null;

            if (! $sheet) {
                throw new RuntimeException('Worksheet tidak ditemukan.');
            }

            $atributRel = $sheet->attributes(
                'http://schemas.openxmlformats.org/officeDocument/2006/relationships'
            );

            $idRel = (string) ($atributRel['id'] ?? '');

            $target = null;

            foreach ($relXml->xpath('//*[local-name()="Relationship"]') as $rel) {
                if ((string) $rel['Id'] === $idRel) {
                    $target = (string) $rel['Target'];
                    break;
                }
            }

            if (! $target) {
                throw new RuntimeException('Lokasi worksheet tidak ditemukan.');
            }

            $sheetPath = str_starts_with($target, '/')
                ? ltrim($target, '/')
                : 'xl/'.$target;

            // Normalisasi segmen . dan .. pada target relasi worksheet.
            $segmenPath = [];

            foreach (explode('/', $sheetPath) as $segmen) {
                if ($segmen === '' || $segmen === '.') {
                    continue;
                }

                if ($segmen === '..') {
                    array_pop($segmenPath);

                    continue;
                }

                $segmenPath[] = $segmen;
            }

            $sheetPath = implode('/', $segmenPath);

            $sheetXml = simplexml_load_string(
                $zip->getFromName($sheetPath) ?: ''
            );

            if (! $sheetXml) {
                throw new RuntimeException('Isi worksheet tidak valid.');
            }

            $sharedStrings = [];

            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');

            if ($sharedXml !== false) {
                $shared = simplexml_load_string($sharedXml);

                foreach ($shared->xpath('//*[local-name()="si"]') ?: [] as $item) {
                    $teks = '';

                    foreach ($item->xpath('.//*[local-name()="t"]') ?: [] as $bagian) {
                        $teks .= (string) $bagian;
                    }

                    $sharedStrings[] = $teks;
                }
            }

            $hasil = [];

            foreach ($sheetXml->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [] as $row) {
                $nilaiBaris = [];
                $nomorBarisExcel = (int) ($row['r'] ?? 0);

                foreach ($row->xpath('./*[local-name()="c"]') ?: [] as $cell) {
                    $referensi = (string) $cell['r'];

                    preg_match('/^[A-Z]+/', $referensi, $cocok);
                    $huruf = $cocok[0] ?? '';

                    if ($huruf === '') {
                        continue;
                    }

                    $nomorKolom = 0;

                    foreach (str_split($huruf) as $karakter) {
                        $nomorKolom = ($nomorKolom * 26) + ord($karakter) - 64;
                    }

                    $nomorKolom--;

                    $tipe = (string) $cell['t'];
                    $v = $cell->xpath('./*[local-name()="v"]');
                    $nilai = isset($v[0]) ? (string) $v[0] : '';

                    if ($tipe === 's') {
                        $nilai = $sharedStrings[(int) $nilai] ?? '';
                    } elseif ($tipe === 'inlineStr') {
                        $bagian = $cell->xpath('.//*[local-name()="t"]') ?: [];
                        $nilai = implode('', array_map('strval', $bagian));
                    }

                    $nilaiBaris[$nomorKolom] = $this->bersihkanNilai($nilai);
                }

                if ($nilaiBaris !== []) {
                    ksort($nilaiBaris);

                    $hasil[] = array_replace(
                        array_fill(0, max(array_keys($nilaiBaris)) + 1, ''),
                        $nilaiBaris,
                        ['__nomor_baris' => $nomorBarisExcel > 0 ? $nomorBarisExcel : count($hasil) + 1]
                    );
                }
            }

            return $hasil;
        } catch (RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new RuntimeException(
                'File XLSX rusak atau strukturnya tidak dapat dibaca. Silakan gunakan kembali template impor yang tersedia.'
            );
        } finally {
            $zip->close();
        }
    }

    private function normalisasiHeader(mixed $nilai): string
    {
        $nilai = Str::lower(trim((string) $nilai));
        $nilai = str_replace(['[ya/tidak]', '(contoh: ny. wiwik suryo)'], '', $nilai);

        return preg_replace('/[^a-z0-9]/', '', $nilai);
    }

    private function petakanKolom(array $header): array
    {
        $alias = [
            'nama' => ['namaasli'],
            'unit_kerja' => ['unitkerjasuami'],
            'nama_suami' => ['namasuami'],
            'nama_panggilan' => ['namapanggilan'],
            'tempat_tanggal' => ['tempattanggallahir'],
            'alamat' => ['alamatlengkap'],
            'email' => ['email'],
            'pendidikan' => ['tingkatpendidikanterakhir'],
            'bidang_pendidikan' => ['bidangpendidikan', 'biangpendidikan'],
            'keahlian' => ['keahlianketerampilanpengetahuanyangbisadibagikan'],
            'bidang_usaha' => ['bidangusahayangdimiliki', 'bidangusahayangdimilikikosongkanjikatidakmemilikibidangusaha'],
            'bekerja' => ['bekerja'],
            'instansi' => ['instansitempatbekerja'],
            'posisi' => ['posisidikepengurusan'],
            'bidang' => ['bidangdikepengurusan'],
            'nomor_telepon' => ['nomortelepon', 'notelp', 'nohp', 'nomorhp', 'telepon'],
        ];

        $hasil = [];

        foreach ($alias as $nama => $pilihan) {
            foreach ($header as $indeks => $nilai) {
                if (in_array($nilai, $pilihan, true)) {
                    $hasil[$nama] = $indeks;
                    break;
                }
            }
        }

        return $hasil;
    }

    private function ambilData(array $baris, array $kolom): array
    {
        $ambil = fn ($nama) => trim((string) ($baris[$kolom[$nama] ?? -1] ?? ''));

        return [
            'nama' => $ambil('nama'),
            'unit_kerja' => $ambil('unit_kerja'),
            'nama_suami' => $ambil('nama_suami'),
            'nama_panggilan' => $ambil('nama_panggilan'),
            'tempat_tanggal' => $ambil('tempat_tanggal'),
            'alamat' => $ambil('alamat'),
            'email' => $ambil('email'),
            'pendidikan' => $ambil('pendidikan'),
            'bidang_pendidikan' => $ambil('bidang_pendidikan'),
            'keahlian' => $ambil('keahlian'),
            'bidang_usaha' => $ambil('bidang_usaha'),
            'bekerja' => $ambil('bekerja'),
            'instansi' => $ambil('instansi'),
            'posisi' => $ambil('posisi'),
            'bidang' => $ambil('bidang'),
            'nomor_telepon' => $ambil('nomor_telepon'),
        ];
    }

    private function pecahTempatTanggal(string $nilai): array
    {
        $hasil = ['tempat' => null, 'tanggal' => null];

        if ($nilai === '') {
            return $hasil;
        }

        $bulan = implode('|', array_keys(self::BULAN));

        if (preg_match(
            '/^(.+?),?\s+(\d{1,2})\s+('.$bulan.')\s+(\d{4})$/iu',
            trim($nilai),
            $cocok
        )) {
            $namaBulan = Str::lower($cocok[3]);
            $tanggal = sprintf(
                '%04d-%s-%02d',
                (int) $cocok[4],
                self::BULAN[$namaBulan],
                (int) $cocok[2]
            );

            if (checkdate(
                (int) self::BULAN[$namaBulan],
                (int) $cocok[2],
                (int) $cocok[4]
            ) && $tanggal <= now()->toDateString()) {
                $hasil['tempat'] = trim(rtrim($cocok[1], ','));
                $hasil['tanggal'] = $tanggal;

                return $hasil;
            }
        }

        if (preg_match('/^(.+?),\s*(\d{4}-\d{2}-\d{2})$/', $nilai, $cocok)) {
            $tanggal = $cocok[2];

            if (strtotime($tanggal) !== false && $tanggal <= now()->toDateString()) {
                $hasil['tempat'] = trim($cocok[1]);
                $hasil['tanggal'] = $tanggal;
            }
        }

        return $hasil;
    }

    private function rapikanPanggilan(string $nama): ?string
    {
        $nama = trim(preg_replace('/\s+/u', ' ', $nama));
        $nama = preg_replace('/^(nyonya|ny)(\.\s*|\s+)/iu', '', $nama);

        return $nama === '' ? null : 'Ny. '.$nama;
    }

    private function batasi(string $nilai, int $maks): ?string
    {
        $nilai = trim($nilai);

        if ($nilai === '') {
            return null;
        }

        return mb_substr($nilai, 0, $maks);
    }

    private function bersihkanNilai(mixed $nilai): string
    {
        $nilai = (string) ($nilai ?? '');
        $nilai = preg_replace('/^\xEF\xBB\xBF/', '', $nilai);

        return trim($nilai);
    }

    private function barisKosong(array $baris): bool
    {
        foreach ($baris as $nilai) {
            if (trim((string) $nilai) !== '') {
                return false;
            }
        }

        return true;
    }
}
