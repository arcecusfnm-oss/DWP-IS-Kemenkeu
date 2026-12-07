# DWP-IS-Kemenkeu

Sistem Informasi Dharma Wanita Persatuan Kementerian Keuangan (DWP Kemenkeu).
Aplikasi ini mendukung pengelolaan akun pengguna, peran, bidang organisasi, data anggota, program kerja dan kegiatan, persuratan, laporan kegiatan, serta pencatatan pemasukan organisasi.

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
> - `FILESYSTEM_DISK=local`: berkas yang diunggah (foto profil dan PDF surat) disimpan di disk privat. Lihat bagian 7.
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
- Seeder lain dapat dijalankan sendiri, misalnya `php artisan db:seed --class=RekeningSeeder`.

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

Catatan:
- Nama berkas di disk diacak. Nama asli hanya disimpan di database sebagai metadata dan selalu di-escape saat ditampilkan.
- Jika penyimpanan gagal di tengah jalan, berkas yang sudah tertulis dihapus, jadi tidak ada berkas yatim.
- Batas 5 MB untuk PDF surat adalah asumsi tim dan belum dikonfirmasi klien. Nilainya ada di `UnggahBerkasSuratController::BATAS_KB`.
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

## 9. Daftar Endpoint Web (Sprint 1 & 2)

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

### Dokumentasi endpoint Sprint 3

Endpoint JSON Sprint 3 (laporan kegiatan, surat keputusan, tautan surat ke program kerja, statistik anggota, struktur organisasi, dan lainnya) dijelaskan di [`docs/API-Sprint3.md`](docs/API-Sprint3.md). Draf desain skema dan kontrak Sprint 3 ada di [`docs/DESAIN-SPRINT3.md`](docs/DESAIN-SPRINT3.md).

## 10. Pengujian (Testing)

Proyek ini dilengkapi dengan pengujian otomatis (*Feature & Unit Testing*).

Untuk menjalankan seluruh suite pengujian:
```bash
php artisan test
```
Detail lengkap mengenai struktur pengujian dapat dilihat pada `docs/TESTING.md`.

---

## 11. Dokumentasi Tambahan

Dokumen teknis pendukung yang tersedia pada direktori `docs/`:

- `ARCHITECTURE.md` - Arsitektur sistem & alur data.
- `CONTRIBUTING.md` - Panduan standar kontribusi & alur Git.
- `ENVIRONMENT.md` - Panduan detail variabel lingkungan.
- `HTTPS-UJI.md` - Panduan setup HTTPS di lingkungan lokal.
- `TESTING.md` - Panduan penulisan & eksekusi pengujian.
- `API-Sprint2.md` - Dokumentasi endpoint web Sprint 2.
- `API-Sprint3.md` - Dokumentasi endpoint JSON Sprint 3.
- `DESAIN-SPRINT3.md` - Draf desain skema dan kontrak Sprint 3.
- `API.md` - Ringkasan dokumentasi API.

---

## 12. Panduan Kontribusi

1. Buat branch baru untuk setiap pengerjaan fitur/perbaikan (`feat/nama-fitur` atau `fix/nama-perbaikan`).
2. Pastikan seluruh pengujian (`php artisan test`) berhasil sebelum membuat Pull Request.
3. Ajukan Pull Request ke branch `main` untuk dilakukan peninjauan kode (*code review*).