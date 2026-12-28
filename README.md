# DWP-IS-Kemenkeu

Sistem Informasi Dharma Wanita Persatuan Kementerian Keuangan (DWP Kemenkeu).
Aplikasi ini mendukung pengelolaan akun pengguna, peran, bidang organisasi, data anggota, program kerja dan kegiatan, persuratan, laporan kegiatan (isi, kirim, periksa, revisi), permintaan dana, serta pencatatan dan pelaporan keuangan organisasi (pemasukan, pengeluaran, posting, kategori).

---

## Teknologi
- **Framework:** Laravel 12
- **Language:** PHP 8.3
- **Database:** MySQL
- **Dependency Manager:** Composer

---

## 1. Persyaratan System
Pastikan perangkat Anda telah terpasang:
- PHP >= 8.3
- Composer
- MySQL Database
- Git
- Ekstensi PHP `zip` (dipakai untuk membaca file XLSX saat impor anggota) dan `fileinfo` (pemeriksaan tipe berkas)

---

## 2. Persiapan Proyek

1. **Clone Repositori:**
   ```bash
   git clone https://github.com/arcecusfnm-oss/DWP-IS-Kemenkeu.git
   ```

2. **Masuk ke Direktori Proyek:**
   ```bash
   cd DWP-IS-Kemenkeu
   ```

3. **Instal Dependensi:**
   ```bash
   composer install
   ```

4. **Salin File Environment:**
   - **Windows PowerShell:**
     ```powershell
     Copy-Item .env.example .env
     ```
   - **Linux / macOS:**
     ```bash
     cp .env.example .env
     ```

5. **Generate Application Key:**
   ```bash
   php artisan key:generate
   ```

---

## 3. Konfigurasi Environment

Buka file `.env` dan sesuaikan variabel berikut sesuai dengan konfigurasi lokal Anda:

```env
APP_NAME=DWP-IS-Kemenkeu
NAMA_SISTEM="DWP-IS Kemenkeu"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dwp_is_kemenkeu
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_SECURE_COOKIE=true

CACHE_STORE=database
QUEUE_CONNECTION=database

FILESYSTEM_DISK=local

SEED_ADMIN_PASSWORD=
SEED_USER_PASSWORD=
```

> **Catatan Penting:**
> - `SEED_ADMIN_PASSWORD`: Kata sandi untuk akun Admin bawaan seeder.
> - `SEED_USER_PASSWORD`: Kata sandi untuk akun pengguna uji lainnya.
> - Pastikan kedua variabel seeder di atas terisi sebelum menjalankan proses *seeding*.
> - `NAMA_SISTEM`: Nama sistem yang tampil di header, judul tab, halaman masuk, dan halaman galat (404 dan 500). Cukup diubah di sini (misalnya menjadi `DWP Kemenkeu-IS`) tanpa mengubah berkas lain. Jika kosong atau tidak diatur, aplikasi memakai nama bawaan `DWP-IS Kemenkeu`. Setelah mengubah `.env` jalankan `php artisan config:clear`.
> - `FILESYSTEM_DISK=local`: berkas yang diunggah (foto profil, PDF surat, dan foto dokumentasi laporan) disimpan di disk privat. Lihat bagian 7.
> - `.env.example` berisi nilai untuk server (`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=debug`). Blok di atas adalah contoh untuk lokal. `SESSION_SECURE_COOKIE=true` butuh HTTPS (Herd dengan gembok Secure, lihat `docs/HTTPS-UJI.md`); bila login gagal di `http://127.0.0.1:8000`, ubah ke `false` untuk lokal saja. Di server, naikkan `LOG_LEVEL` (misalnya `warning`).
> - Sesi, cache, dan antrean memakai driver `database`, jadi tabel `sessions`, `cache`, dan `jobs` harus sudah termigrasi (`php artisan migrate`).
> - Jangan pernah melakukan commit file `.env` yang berisi kredensial asli ke versi kontrol. Detail lengkap terdapat pada `docs/ENVIRONMENT.md`.

---

## 4. Migration & Seeder

Struktur database disiapkan menggunakan fitur migrasi Laravel.

1. **Menjalankan Migration:**
   ```bash
   php artisan migrate
   ```

2. **Menjalankan Migration beserta Data Awal (Seeder):**
   ```bash
   php artisan migrate --seed
   ```

### Data Awal yang Dihasilkan Seeder:
`php artisan migrate --seed` menjalankan `DatabaseSeeder`, yang memanggil seeder berikut secara berurutan:

| Seeder | Isi |
| :--- | :--- |
| `PeranSeeder` | Admin, Penanggung Jawab, Pimpinan Bidang, Anggota Bidang, Bendahara, Penasihat |
| `BidangSeeder` | Ekonomi, Sosial Budaya, Pendidikan, Sekretariat, Bendahara |
| `PenggunaSeeder` | Akun uji (tabel di bawah). Gagal dengan pesan jelas bila `SEED_ADMIN_PASSWORD` atau `SEED_USER_PASSWORD` kosong |
| `UnitKerjaSeeder` | 13 unit kerja (dipakai pada impor anggota dan data anggota) |
| `JabatanDwpSeeder` | Daftar jabatan DWP |
| `RekeningSeeder` | 11 rekening (bank dan kas) untuk pencatatan keuangan |
| `KategoriKeuanganSeeder` | Kategori pemasukan dan pengeluaran |
| `TemplatLaporanSeeder` | **Sengaja kosong.** Templat laporan kegiatan dibuat Admin lewat halaman templat laporan (lihat bagian 8) |

- **Akun Uji Bawaan:**

| Nama Pengguna | Peran | Status |
| :--- | :--- | :--- |
| `admin` | Admin | Aktif |
| `penasihat` | Penasihat | Aktif |
| `penanggungjawab` | Penanggung Jawab | Aktif |
| `pimpinan` | Pimpinan Bidang | Aktif |
| `anggota` | Anggota Bidang | Aktif |
| `bendahara` | Bendahara | Aktif |
| `nonaktif` | Anggota Bidang | Nonaktif |

*Seluruh kata sandi akun uji disimpan dalam bentuk hash menggunakan algoritma BCrypt.*

---

### Seeder tambahan

- `AnggotaSeeder`: seeder 10 data anggota contoh, tidak otomatis dijalankan oleh `DatabaseSeeder`. Jalankan terpisah dengan `php artisan db:seed --class=AnggotaSeeder`.
- Untuk mengulang dari nol (menghapus seluruh data): `php artisan migrate:fresh --seed`. Jangan dipakai di lingkungan yang berisi data asli.
- `AnggotaSeeder` memakai insert biasa, jadi **jalankan sekali saja** pada database yang belum berisi anggota contoh. Tanpa seeder ini daftar anggota di halaman bidang kosong.
- Seeder lain dapat dijalankan sendiri, misalnya `php artisan db:seed --class=RekeningSeeder`.

### Migrasi Sprint 4 (Desember 2026)

`php artisan migrate` menambahkan, berurutan: tabel `rekening`, `kategori_keuangan`, `transaksi_keuangan`; penanda hapus pada `program_kerja`; `riwayat_perpindahan_bidang`; kolom anggota untuk impor; kolom `status_pembayaran` pada transaksi; pengiriman laporan dan `catatan_laporan`; `permintaan_dana`; kolom pemosting transaksi; kolom pengembalian `permintaan_dana`; kolom laporan kegiatan yang boleh kosong (Draf); kolom `dibaca_pada` pada catatan laporan; `dokumentasi_laporan`; dan `riwayat_status_permintaan_dana`. Cek dengan `php artisan migrate:status`, tidak boleh ada yang `Pending`.

- Migrasi `status_pembayaran` menganggap pemasukan lama sebagai **lunas** (asumsi tim, belum dikonfirmasi klien).
- **Templat laporan wajib dibuat dulu** sebelum laporan kegiatan bisa diisi (lihat urutan demo di bagian 9). Pemulihan cepat bila templat hilang:
  ```powershell
  php artisan tinker --execute="DB::table('template_laporan')->insert(['label_judul_kegiatan'=>'Judul Kegiatan','label_tanggal_kegiatan'=>'Tanggal Kegiatan','label_penjelasan_singkat'=>'Penjelasan Singkat','label_dokumentasi'=>'Dokumentasi','created_at'=>now(),'updated_at'=>now()]);"
  ```

## 5. Menjalankan Aplikasi

1. **Jalankan Server Lokal:**
   ```bash
   php artisan serve
   ```
2. **Akses Aplikasi:**
   Buka browser dan kunjungi `http://127.0.0.1:8000`.

*(Untuk pengujian lokal menggunakan protokol HTTPS, silakan merujuk ke panduan `docs/HTTPS-UJI.md`).*

---

## 6. Impor Data Anggota

Admin dapat memasukkan banyak anggota sekaligus dari satu file.

- **Halaman:** `/admin/anggota/impor` (hanya Admin). Template dapat diunduh dari halaman itu, atau langsung dari `public/contoh/template-impor-anggota.xlsx`.
- **Format file:** `.xlsx` atau `.csv`, ukuran maksimal **10 MB**. Tipe file diperiksa di server (ekstensi dan isi), bukan hanya nama file.
- **Baris pertama** harus berisi judul kolom sesuai template.
- **Kolom wajib:** Nama Asli dan Bidang di Kepengurusan.
- **Kolom opsional:** Nomor Telepon, Posisi di Kepengurusan, Unit Kerja Suami, Bekerja (`Ya` atau `Tidak`), dan Tempat, Tanggal Lahir (contoh `Jakarta, 12 Maret 1985`).
- **Nilai yang diterima:** nama bidang harus sama dengan data di sistem (hasil seeder atau yang dibuat Admin). Posisi dipilih dari: Penasihat/Wakil Penasihat, Ketua, Wakil Ketua (Penanggungjawab Bidang), Ketua Bidang, Anggota Bidang. Unit kerja harus ada di tabel unit kerja (`UnitKerjaSeeder`).
- **Perilaku:** baris yang valid langsung disimpan. Jika anggota dengan Nama Asli dan Bidang yang sama sudah ada, hanya kolom yang masih kosong yang dilengkapi, data lama tidak ditimpa. Baris yang tidak valid tidak menggagalkan baris lain dan ditampilkan beserta nomor baris dan alasannya.
- **Catatan server:** pembacaan XLSX memerlukan ekstensi PHP `zip`. Agar file 10 MB dapat diterima, atur:
  - PHP: `upload_max_filesize = 12M`, `post_max_size = 13M`
  - Nginx (jika dipakai): `client_max_body_size 13M;`
  - Produksi: `APP_DEBUG=false`
  - Restart PHP dan web server setelah mengubah setelan.

---

## 7. Penyimpanan Berkas

Semua berkas unggahan disimpan di **disk privat Laravel** (`FILESYSTEM_DISK=local`, folder `storage/app/private`), di luar folder publik. Karena itu **tidak perlu** menjalankan `php artisan storage:link`, dan berkas tidak bisa dibuka lewat alamat langsung. Berkas hanya dibuka lewat route yang memeriksa hak akses.

| Jenis berkas | Folder | Aturan | Siapa yang boleh |
| :--- | :--- | :--- | :--- |
| PDF surat masuk dan surat keluar | `storage/app/private/berkas-surat/masuk` dan `.../keluar` | Hanya PDF (tipe dan isi diperiksa), maksimal **5 MB**, satu berkas per surat, unggah ulang mengganti berkas lama | Unggah: `POST /surat/{jenis}/{id}/berkas`. Buka: `GET /surat/{jenis}/{id}/berkas`. Keduanya hanya Admin |
| Foto profil anggota | `storage/app/private/foto-anggota` | JPG atau PNG, maksimal **2 MB** | Unggah: `POST /profil-saya/foto`. Tampil: `GET /profil-saya/foto`. Pemilik akun |
| Foto dokumentasi laporan kegiatan | `storage/app/private/dokumentasi-laporan/{id_laporan}` | JPG atau PNG (jenis dicek dari isi berkas), maksimal **5 MB**, hanya pada laporan berstatus Draf | Unggah: `POST /api/laporan-kegiatan/{id}/dokumentasi` (Anggota Bidang). Buka: `GET /api/laporan-kegiatan/{id}/dokumentasi/{idFoto}` (yang berhak melihat laporan itu) |

Catatan:
- Nama berkas di disk diacak. Nama asli hanya disimpan di database sebagai metadata dan selalu di-escape saat ditampilkan.
- Jika penyimpanan gagal di tengah jalan, berkas yang sudah tertulis dihapus, jadi tidak ada berkas yatim.
- Batas 5 MB untuk PDF surat adalah asumsi tim dan belum dikonfirmasi klien. Nilainya ada di `UnggahBerkasSuratController::BATAS_KB`.
- Batas 5 MB untuk foto dokumentasi laporan juga asumsi tim dan belum dikonfirmasi klien. Nilainya ada di `DokumentasiLaporanController::BATAS_KB`. Agar foto sampai 5 MB bisa diterima, `upload_max_filesize` dan `post_max_size` PHP harus lebih besar dari 5 MB (lihat pengaturan di bagian 6).
- Folder `storage/app/private` harus bisa ditulis oleh server dan **ikut dicadangkan**, karena isinya tidak ada di repositori maupun database.
- Pada produksi pastikan `APP_DEBUG=false`.

---

## 8. Fitur Sprint 3

Daftar fitur yang tersedia pada Sprint 3, berikut hak akses utamanya. Untuk alamat endpoint JSON lihat `docs/API-Sprint3.md`.

| Fitur | Alamat | Akses |
| :--- | :--- | :--- |
| Nama sistem dari satu konfigurasi (`NAMA_SISTEM`) di header, halaman masuk, dan halaman galat 404/500 | semua halaman | semua |
| Pesan konfirmasi standar setelah simpan ("Data berhasil disimpan."), dapat ditutup dan hilang otomatis | semua form tambah dan ubah | semua |
| Impor data anggota dari XLSX/CSV | `/admin/anggota/impor` | Admin |
| Pindah bidang anggota dan riwayat perpindahan | `/admin/anggota/riwayat-perpindahan` | Admin |
| Penetapan ketua, wakil ketua, dan penanggung jawab sistem per bidang | halaman bidang | Admin |
| Profil saya dan unggah foto | `/profil-saya` | pemilik akun |
| Struktur organisasi | `/struktur-organisasi` | semua yang masuk |
| Pencarian anggota berdasarkan keahlian, statistik dan ringkasan anggota per bidang | `/api/anggota/*`, `/api/statistik/*` | Admin, Penasihat (pencarian juga Pimpinan dan Anggota Bidang) |
| Catat, cari, dan ubah surat masuk dan surat keluar | `/surat/*` | Admin dan Sekretariat |
| Unggah dan buka PDF surat | `/surat/{jenis}/{id}/berkas` | Admin |
| Tautkan surat masuk ke program kerja | `/api/surat-masuk/{id}/program-kerja` | Admin |
| Catat dan lihat surat keputusan (SK) | `/admin/surat-keputusan` | Admin |
| Tambah, ubah, dan hapus program kerja dan kegiatan bidang | `/program-kerja`, `/kegiatan` | Pimpinan Bidang, Anggota Bidang |
| Program kerja Sekretariat (tambah, ubah, hapus) | `/program-kerja/sekretariat` | Admin dan pengisi Sekretariat |
| Antrean persetujuan: Admin menyetujui atau mengembalikan program untuk revisi (dengan catatan) | `/admin/program-kerja` | Admin |
| Status persetujuan dan catatan revisi pada program bidang saya | `/program-kerja/bidang-saya` | Pimpinan Bidang, Anggota Bidang |
| Program kerja bidang lain, riwayat program kerja lintas bidang | `/program-kerja/bidang-lain`, `/program-kerja/riwayat` | peran yang masuk |
| Daftar program kerja seluruh bidang | `/penasihat/program-kerja` | Penasihat |
| Templat laporan kegiatan | `/admin/laporan-kegiatan` (daftar), `/admin/template-laporan` (kelola), `/template-laporan` (lihat) | Admin (kelola), semua yang masuk (lihat) |
| Isi laporan kegiatan sebagai Draf | `/laporan-kegiatan` | Pimpinan Bidang, Anggota Bidang |
| Catat pemasukan organisasi (nominal rupiah, maksimal 2 angka desimal) | `/keuangan/pemasukan` | Bendahara |

**Urutan demo yang disarankan:** sebelum Pimpinan atau Anggota Bidang mengisi laporan kegiatan, Admin harus lebih dulu membuat templat laporan (seeder sengaja membiarkannya kosong), dan laporan hanya bisa diisi untuk kegiatan dari program kerja yang sudah **Disetujui**.

---

## 9. Fitur Sprint 4

Sprint 4 (7 sampai 18 Desember 2026) melengkapi dua alur utama: laporan kegiatan sampai diperiksa Sekretariat, dan permintaan dana sampai dicairkan, sementara Bendahara mencatat, memposting, dan melaporkan keuangan. Untuk alamat endpoint dan contoh request/response lihat `docs/API-Sprint4.md`, `docs/API-Keuangan.md`, dan `docs/API-Laporan-Kegiatan-Pemeriksaan.md`.

### 9.1 Laporan kegiatan

Status laporan: **Draf, Terkirim, Diperiksa, Dikembalikan**.

| Fitur (PBI) | Alamat | Akses |
| :--- | :--- | :--- |
| Isi, simpan, dan ubah laporan Draf (B-080, B-081) | `/laporan-kegiatan`, `/laporan-kegiatan/{id}/ubah` | Pimpinan Bidang, Anggota Bidang (ubah: Anggota Bidang) |
| Unggah foto dokumentasi pada Draf (B-058) | `POST /api/laporan-kegiatan/{id}/dokumentasi` | Anggota Bidang |
| Kirim laporan ke Sekretariat (B-059) | `POST /api/laporan-kegiatan/{id}/kirim` | Pimpinan Bidang, Anggota Bidang |
| Lihat catatan Sekretariat dan kirim ulang setelah revisi (B-082, B-083) | `POST /api/laporan-kegiatan/{id}/kirim-ulang` | Pimpinan Bidang, Anggota Bidang |
| Laporan bidang saya (B-057) | `/laporan-kegiatan` | Pimpinan Bidang, Anggota Bidang |
| Laporan bidang lain (B-054) | `/laporan-kegiatan/bidang-lain` | semua yang masuk |
| Riwayat laporan periode sebelumnya (B-055) | `/laporan-kegiatan/riwayat` | semua yang masuk |
| Laporan seluruh bidang (B-056) | `/laporan-kegiatan/seluruh-bidang` | Penasihat, Admin |
| Periksa laporan, beri catatan umpan balik, kembalikan ke bidang (B-060, B-073, B-074) | `/admin/pemeriksaan-laporan` | Admin (akun Admin berada di bidang Sekretariat) |

### 9.2 Permintaan dana

Status permintaan dana: **diajukan, disetujui (diverifikasi), ditolak, dikembalikan, dicairkan (paid), dibatalkan**.

| Fitur (PBI) | Alamat | Akses |
| :--- | :--- | :--- |
| Ajukan permintaan dana (B-061) | `/permintaan-dana/tambah` | Anggota Bidang |
| Ubah dan batalkan permintaan (B-086, B-087) | `/permintaan-dana/{id}/ubah`, `POST /permintaan-dana/{id}/batalkan` | Anggota Bidang |
| Daftar dan status permintaan bidang saya, riwayat status (B-062, B-063) | `/permintaan-dana/saya`, `/permintaan-dana/{id}`, `/permintaan-dana/{id}/riwayat` | Pimpinan Bidang, Anggota Bidang |
| Daftar permintaan seluruh bidang (B-064) | `/permintaan-dana` | Bendahara, Penasihat |
| Verifikasi, tolak, kembalikan dengan catatan, tandai dicairkan (B-065, B-089, B-090, B-066) | `POST /permintaan-dana/{id}/verifikasi`, `/tolak`, `/kembalikan`, `/cairkan`; detail `/keuangan/permintaan-dana/{id}` | Bendahara |

### 9.3 Keuangan

| Fitur (PBI) | Alamat | Akses |
| :--- | :--- | :--- |
| Catat pemasukan (Sprint 3) dan pengeluaran (B-068), dengan status pembayaran lunas atau belum lunas untuk pemasukan | `/keuangan/pemasukan`, `/keuangan/pengeluaran` | Bendahara |
| Ubah transaksi sebelum diposting (B-069) | `/keuangan/transaksi/{id}/edit` | Bendahara |
| Posting transaksi (B-070) | `POST /keuangan/transaksi/{id}/posting` | Bendahara |
| Hapus transaksi sebelum diposting (B-091) | `DELETE /keuangan/transaksi/{id}` | Bendahara |
| Buat kategori transaksi / mata anggaran (B-092) | `/keuangan/kategori` | Bendahara |
| Laporan keuangan (B-071): total pemasukan, total pengeluaran, saldo, rincian per rekening; dana dicairkan ditampilkan terpisah dari total pengeluaran | `/keuangan/laporan` | Bendahara, Penasihat |

### 9.4 Halaman khusus bidang

| Fitur (PBI) | Alamat | Akses |
| :--- | :--- | :--- |
| Halaman setiap bidang: penanggung jawab, anggota, program kerja, laporan (B-023) | `/bidang/{id}`, `/api/bidang/{id}` | semua yang masuk |

Catatan: nilai kosong (misalnya laporan Draf tanpa judul atau tanggal) tampil sebagai `-`, dan penanggung jawab yang belum dipilih tampil "Belum ditetapkan".

### 9.5 Urutan demo yang disarankan

1. `php artisan migrate --seed`, lalu `php artisan db:seed --class=AnggotaSeeder` (sekali).
2. Admin membuat **templat laporan** di `/admin/template-laporan` (seeder sengaja kosong). Tanpa templat, `GET /api/laporan-kegiatan/formulir` membalas 404 dan Pimpinan atau Anggota tidak bisa mengisi laporan.
3. Pastikan ada program kerja berstatus **Disetujui** beserta kegiatannya (laporan hanya bisa diisi untuk kegiatan dari program yang disetujui).
4. Ikuti alur lengkap di `docs/PANDUAN-DEMO-SPRINT4.md`.

### 9.6 Catatan yang masih perlu konfirmasi klien

Beberapa perilaku Sprint 4 adalah asumsi tim (misalnya isi laporan keuangan, batas foto 5 MB, status lunas data lama). Daftar lengkapnya ada di bagian akhir `docs/PANDUAN-DEMO-SPRINT4.md`.

---

## 10. Daftar Endpoint Web (Sprint 1 & 2)

### Akses Pengguna & Otentikasi
| Metode | Alamat | Fungsi |
| :--- | :--- | :--- |
| `GET` | `/` | Halaman utama |
| `GET` | `/login` | Menampilkan formulir login |
| `POST` | `/login` | Memproses sesi login |
| `POST` | `/logout` | Memproses pengakhiran sesi (logout) |
| `POST` | `/ubah-kata-sandi` | Mengubah kata sandi pengguna aktif |

### Dashboard & Kelola Bidang
| Metode | Alamat | Fungsi |
| :--- | :--- | :--- |
| `GET` | `/admin/dashboard` | Dashboard Admin |
| `GET` | `/admin/profil` | Menampilkan profil Admin |
| `GET` | `/admin/bidang` | Daftar bidang organisasi |
| `GET` | `/admin/bidang/tambah` | Formulir tambah bidang |
| `POST` | `/admin/bidang` | Menyimpan bidang baru |
| `GET` | `/admin/bidang/{id}/edit` | Formulir edit bidang |
| `DELETE` | `/admin/bidang/{id}` | Menghapus bidang |

### Pengelolaan Akun (RBAC Admin)
| Metode | Alamat | Fungsi |
| :--- | :--- | :--- |
| `GET` | `/admin/akun` | Menampilkan daftar akun |
| `GET` | `/admin/akun/tambah` | Menampilkan formulir pembuatan akun |
| `POST` | `/admin/akun` | Membuat akun pengguna baru |
| `GET` | `/admin/akun/{id}/edit` | Menampilkan formulir edit akun |
| `PUT` | `/admin/akun/{id}` | Memperbarui data pengguna |
| `PUT` | `/admin/akun/{id}/bidang` | Menetapkan/mengubah bidang akun |
| `GET` | `/admin/akun/{id}/peran` | Menampilkan konfigurasi peran akun |
| `PUT` | `/admin/akun/{id}/peran` | Memperbarui peran (*role*) akun |
| `POST` | `/admin/akun/{id}/reset-password` | Mengatur ulang kata sandi pengguna oleh Admin |
| `DELETE` | `/admin/akun/{id}` | Menghapus akun (Soft Delete) |

> Untuk melihat daftar rute lengkap dalam aplikasi, jalankan: `php artisan route:list`.

---

### Dokumentasi endpoint Sprint 2

Inventaris route, HTTP method, middleware, dan endpoint fitur Sprint 2 dijelaskan lebih lengkap di [`docs/API-Sprint2.md`](docs/API-Sprint2.md). Aplikasi menggunakan web route/session, bukan REST API JSON. Untuk melihat route aktual jalankan `php artisan route:list -v`.

### Dokumentasi endpoint Sprint 4

Endpoint Sprint 4 (laporan kegiatan, foto dokumentasi, pemeriksaan, permintaan dana, keuangan, dan halaman bidang) ada di [`docs/API-Sprint4.md`](docs/API-Sprint4.md), dengan rincian tambahan di [`docs/API-Keuangan.md`](docs/API-Keuangan.md) dan [`docs/API-Laporan-Kegiatan-Pemeriksaan.md`](docs/API-Laporan-Kegiatan-Pemeriksaan.md).

### Dokumentasi endpoint Sprint 3

Endpoint JSON Sprint 3 (laporan kegiatan, surat keputusan, tautan surat ke program kerja, statistik anggota, struktur organisasi, dan lainnya) dijelaskan di [`docs/API-Sprint3.md`](docs/API-Sprint3.md). Draf desain skema dan kontrak Sprint 3 ada di [`docs/DESAIN-SPRINT3.md`](docs/DESAIN-SPRINT3.md).

## 11. Pengujian (Testing)

Proyek ini dilengkapi dengan pengujian otomatis (*Feature & Unit Testing*).

Untuk menjalankan seluruh suite pengujian:
```bash
php artisan test
```

> **Pengaman data:** `phpunit.xml` menunjuk ke database `dwp_is_kemenkeu_test`, tetapi nilai itu tidak dipaksa (`force="true"`), dan 79 berkas test memakai `RefreshDatabase`. Sebelum menjalankan `php artisan test` pertama kali di laptop, cadangkan database kerja dan pastikan database `dwp_is_kemenkeu_test` sudah dibuat. Jangan jalankan test pada database yang berisi data demo atau data asli.
Detail lengkap mengenai struktur pengujian dapat dilihat pada `docs/TESTING.md`.

---

## 12. Dokumentasi Tambahan

Dokumen teknis pendukung yang tersedia pada direktori `docs/`:

- `ARCHITECTURE.md` - Arsitektur sistem & alur data.
- `CONTRIBUTING.md` - Panduan standar kontribusi & alur Git.
- `ENVIRONMENT.md` - Panduan detail variabel lingkungan.
- `HTTPS-UJI.md` - Panduan setup HTTPS di lingkungan lokal.
- `TESTING.md` - Panduan penulisan & eksekusi pengujian.
- `API-Sprint2.md` - Dokumentasi endpoint web Sprint 2.
- `API-Sprint3.md` - Dokumentasi endpoint JSON Sprint 3.
- `API-Sprint4.md` - Dokumentasi endpoint Sprint 4 (laporan, permintaan dana, keuangan, halaman bidang).
- `API-Keuangan.md` - Dokumentasi endpoint keuangan (pemasukan, pengeluaran, posting, kategori, laporan).
- `API-Laporan-Kegiatan-Pemeriksaan.md` - Dokumentasi isi, kirim, dan pemeriksaan laporan kegiatan.
- `PANDUAN-DEMO-SPRINT4.md` - Panduan demo Sprint 4 dan daftar asumsi untuk klien.
- `DESAIN-SPRINT3.md` - Draf desain skema dan kontrak Sprint 3.
- `API.md` - Ringkasan dokumentasi API.

---

## 13. Panduan Kontribusi

1. Buat branch baru untuk setiap pengerjaan fitur/perbaikan (`feat/nama-fitur` atau `fix/nama-perbaikan`).
2. Pastikan seluruh pengujian (`php artisan test`) berhasil sebelum membuat Pull Request.
3. Ajukan Pull Request ke branch `main` untuk dilakukan peninjauan kode (*code review*).
4. Simpan berkas PHP, Blade, dan JS sebagai **UTF-8 tanpa BOM**. BOM (tiga byte `EF BB BF` di awal berkas) ikut terkirim di awal setiap respons dan merusak gambar (foto dokumentasi). Kasus nyata: `routes/web.php` pernah berisi BOM, diperbaiki lewat PR #282. Di editor, pilih "UTF-8" (bukan "UTF-8 with BOM"); `.editorconfig` dengan `charset = utf-8` membantu.

## Sprint 5 — Modul Keuangan

Sprint 5 mencakup:
- Pengelolaan vendor.
- Anggaran program kerja dan riwayat anggaran.
- Pencatatan dan rekap alokasi dana.
- Lampiran permintaan dana.
- Bukti transaksi.
- Relasi transaksi dengan program kerja.

### Scheduler Notifikasi Agenda

Notifikasi agenda dijadwalkan setiap hari pukul 07.00.
Proses menggunakan withoutOverlapping() untuk mencegah eksekusi bersamaan.
Log disimpan pada storage/logs/notifikasi-agenda.log.

Untuk menjalankan scheduler lokal:

    php artisan schedule:work

Pada server produksi, scheduler Laravel perlu dijalankan melalui cron setiap menit:

    * * * * * cd /path/to/DWP-IS-Kemenkeu && php artisan schedule:run >> /dev/null 2>&1

### Migrasi Database

Jalankan migrasi:

    php artisan migrate

Untuk migrasi beserta data awal:

    php artisan migrate --seed

Detail endpoint tersedia pada docs/API-Keuangan.md.
