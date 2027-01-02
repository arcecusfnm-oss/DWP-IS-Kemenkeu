<?php

namespace App\Services;

use App\Support\KetuaBidang;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Akun login untuk anggota hasil impor.
 *
 * - Akun baru berperan Anggota Bidang, aktif, dan wajib ganti kata sandi.
 * - Kata sandi awal: Dwp@ + tanggal lahir (hari, bulan, 2 angka tahun).
 * - Nama pengguna: namapertama.namakedua.
 */
class AkunAnggotaService
{
    public const PERAN = 'Anggota Bidang';

    public const AWALAN_KATA_SANDI = 'Dwp@';

    private const POSISI_PENASIHAT = 'Penasihat/Wakil Penasihat';

    // Sapaan dan gelar yang tidak ikut menjadi nama pengguna.
    private const SAPAAN = ['ny', 'nyonya', 'ibu', 'dr', 'dra', 'drs', 'drg', 'ir', 'prof', 'hj', 'h'];

    private const GELAR = [
        'se', 'mm', 'sh', 'st', 'mba', 'msi', 'spd', 'skom', 'sip', 'mh', 'ssos', 'amd', 'sak', 'msc',
    ];

    /**
     * @return array{status: string, id_pengguna?: int, username?: string, alasan?: string}
     *               status: dibuat, disambungkan, tanpa_akun, atau sudah_punya
     */
    public function proses(int $idAnggota): array
    {
        return DB::transaction(function () use ($idAnggota) {
            $anggota = DB::table('anggota')
                ->where('id_anggota', $idAnggota)
                ->lockForUpdate()
                ->first();

            if (! $anggota || $anggota->id_pengguna) {
                return ['status' => 'sudah_punya'];
            }

            if ($anggota->status !== 'aktif') {
                return $this->tanpaAkun('Anggota berstatus nonaktif.');
            }

            if ($anggota->posisi_kepengurusan === self::POSISI_PENASIHAT) {
                return $this->tanpaAkun('Posisi Penasihat: buat akun berperan Penasihat di Kelola Akun.');
            }

            // Akun bernama sama yang belum dipakai anggota aktif, supaya tidak terbuat akun ganda.
            $senama = $this->akunSenama($anggota->nama_lengkap);

            if ($senama->isNotEmpty()) {
                return $this->sambungkan($anggota, $senama);
            }

            if (! $anggota->tanggal_lahir) {
                return $this->tanpaAkun('Tanggal lahir kosong atau formatnya tidak terbaca.');
            }

            $idPeran = DB::table('peran')->where('nama_peran', self::PERAN)->value('id_peran');

            if (! $idPeran) {
                return $this->tanpaAkun('Peran '.self::PERAN.' belum tersedia di sistem.');
            }

            $username = $this->namaPengguna($anggota->nama_lengkap);

            $idPengguna = DB::table('pengguna')->insertGetId([
                'nama_lengkap' => $anggota->nama_lengkap,
                'nama_pengguna' => $username,
                'kata_sandi_hash' => Hash::make($this->kataSandiAwal($anggota->tanggal_lahir)),
                'status' => 'aktif',
                'perlu_ganti_kata_sandi' => 1,
                'id_peran' => $idPeran,
                'id_bidang' => $anggota->id_bidang,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_pengguna');

            $this->tautkan($anggota->id_anggota, $idPengguna);
            $this->samakanKetua($anggota, $idPengguna);

            return ['status' => 'dibuat', 'id_pengguna' => $idPengguna, 'username' => $username];
        });
    }

    public function kataSandiAwal(string $tanggalLahir): string
    {
        return self::AWALAN_KATA_SANDI.date('dmy', strtotime($tanggalLahir));
    }

    /**
     * Urutan percobaan: pertama.kedua, pertama.ketiga, dst., lalu kedua.pertama,
     * terakhir pertama.kedua2, pertama.kedua3, dst.
     */
    public function namaPengguna(string $namaLengkap): string
    {
        $kata = $this->kataNama($namaLengkap);
        $kandidat = [];

        if (count($kata) === 1) {
            $kandidat[] = $kata[0];
        } else {
            foreach (array_slice($kata, 1) as $lanjutan) {
                $kandidat[] = $kata[0].'.'.$lanjutan;
            }

            $kandidat[] = $kata[1].'.'.$kata[0];
        }

        $kandidat = array_map(fn ($k) => substr($k, 0, 45), $kandidat);

        foreach ($kandidat as $k) {
            if (strlen($k) >= 3 && ! $this->terpakai($k)) {
                return $k;
            }
        }

        $nomor = 2;

        while ($this->terpakai($kandidat[0].$nomor) || strlen($kandidat[0].$nomor) < 3) {
            $nomor++;
        }

        return $kandidat[0].$nomor;
    }

    /** Kata-kata nama tanpa sapaan dan gelar, huruf kecil, hanya a-z dan angka. */
    private function kataNama(string $nama): array
    {
        // Gelar di belakang koma dibuang: "Suryani Dewi, S.E., M.M."
        $nama = Str::lower(Str::ascii(Str::before($nama, ',')));

        // Sapaan yang menempel: "Ny.Suryani"
        $nama = preg_replace('/\b(ny|nyonya|dr|dra|drs|drg|ir|prof|hj)\.(?=[a-z]{3})/', '$1. ', $nama);

        $semua = [];
        $tanpaGelar = [];

        foreach (preg_split('/\s+/', trim($nama), -1, PREG_SPLIT_NO_EMPTY) as $token) {
            $bersih = preg_replace('/[^a-z0-9]/', '', $token);

            if ($bersih === '') {
                continue;
            }

            $semua[] = $bersih;

            $gelarBertitik = preg_match('/^[a-z]{1,3}\.([a-z]{1,4}\.?)+$|^[a-z]\.$/', $token) === 1;

            if ($gelarBertitik || in_array($bersih, self::SAPAAN, true) || in_array($bersih, self::GELAR, true)) {
                continue;
            }

            $tanpaGelar[] = $bersih;
        }

        return $tanpaGelar ?: ($semua ?: ['anggota']);
    }

    // Akun yang sudah dihapus ikut dihitung karena nama pengguna tetap unik di database.
    private function terpakai(string $username): bool
    {
        return DB::table('pengguna')->where('nama_pengguna', $username)->exists();
    }

    private function akunSenama(string $nama)
    {
        $kunci = $this->normalisasi($nama);

        return DB::table('pengguna')
            ->join('peran', 'peran.id_peran', '=', 'pengguna.id_peran')
            ->whereNull('pengguna.dihapus_pada')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))
                ->from('anggota')
                ->whereColumn('anggota.id_pengguna', 'pengguna.id_pengguna')
                ->whereNull('anggota.dihapus_pada'))
            ->get([
                'pengguna.id_pengguna',
                'pengguna.nama_lengkap',
                'pengguna.nama_pengguna',
                'pengguna.status',
                'pengguna.id_bidang',
                'peran.nama_peran',
            ])
            ->filter(fn ($akun) => $this->normalisasi($akun->nama_lengkap) === $kunci)
            ->values();
    }

    // Disambungkan hanya bila jelas: satu akun, aktif, bukan Penasihat, dan bidangnya sama.
    private function sambungkan(object $anggota, $senama): array
    {
        $akun = $senama->first();

        $cocok = $senama->count() === 1
            && $akun->status === 'aktif'
            && $akun->nama_peran !== 'Penasihat'
            && ((int) $akun->id_bidang === (int) $anggota->id_bidang
                || DB::table('pengguna_bidang')
                    ->where('id_pengguna', $akun->id_pengguna)
                    ->where('id_bidang', $anggota->id_bidang)
                    ->exists())
            // Akun yang masih tertaut ke data anggota terhapus tidak bisa dipakai lagi.
            && ! DB::table('anggota')->where('id_pengguna', $akun->id_pengguna)->exists();

        if (! $cocok) {
            return $this->tanpaAkun(
                'Sudah ada akun bernama sama ('.$senama->pluck('nama_pengguna')->implode(', ')
                .'), jadi akun baru tidak dibuat.'
            );
        }

        $this->tautkan($anggota->id_anggota, $akun->id_pengguna);
        $this->samakanKetua($anggota, (int) $akun->id_pengguna);

        return [
            'status' => 'disambungkan',
            'id_pengguna' => $akun->id_pengguna,
            'username' => $akun->nama_pengguna,
        ];
    }

    // Ketua yang baru punya akun ikut menjadi Pimpinan Bidang, selama bidangnya belum punya.
    private function samakanKetua(object $anggota, int $idPengguna): void
    {
        if ($anggota->jabatan_bidang === 'ketua' && $anggota->id_bidang
            && ! KetuaBidang::dari((int) $anggota->id_bidang)) {
            KetuaBidang::sesuaikanAkun((int) $anggota->id_bidang, $idPengguna);
        }
    }

    private function tautkan(int $idAnggota, int $idPengguna): void
    {
        DB::table('anggota')->where('id_anggota', $idAnggota)->update([
            'id_pengguna' => $idPengguna,
            'updated_at' => now(),
        ]);
    }

    private function tanpaAkun(string $alasan): array
    {
        return ['status' => 'tanpa_akun', 'alasan' => $alasan];
    }

    private function normalisasi(string $nama): string
    {
        return Str::lower(preg_replace('/\s+/u', ' ', trim($nama)));
    }
}
