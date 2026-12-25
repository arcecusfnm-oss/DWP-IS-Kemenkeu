# Dokumentasi API Laporan Kegiatan dan Pemeriksaan

Dokumentasi endpoint API laporan kegiatan bidang, riwayat laporan, laporan seluruh bidang, dokumentasi foto, dan pemeriksaan laporan oleh Admin.

## 1. Informasi Umum

- Base URL: `/api`
- Autentikasi: session login Laravel.
- Format response: JSON, kecuali endpoint buka foto.
- Request unggah foto menggunakan multipart/form-data.
- Middleware: auth dan NoCache dengan pembatasan role.
- Status laporan: Draf, Terkirim, Dikembalikan, Diperiksa.
- Batas penjelasan singkat: 2.000 karakter.

## 2. API Pengisian Laporan Kegiatan

Role: Pimpinan Bidang dan Anggota Bidang.

### 2.1 Formulir Laporan

GET `/api/laporan-kegiatan/formulir`

Mengambil template laporan, kolom formulir, daftar kegiatan yang disetujui, batas penjelasan, dan tanggal maksimal.

### 2.2 Daftar Laporan Bidang Sendiri

GET `/api/laporan-kegiatan`

Query parameter: status (opsional).

Data dipaginasi 10 data per halaman dan diurutkan berdasarkan tanggal serta ID descending.

### 2.3 Detail Laporan

GET `/api/laporan-kegiatan/{id}`

Mengambil detail laporan milik bidang pengguna. Response berisi laporan, catatan, dan foto.

### 2.4 Membuat Laporan

POST `/api/laporan-kegiatan`

Request body: id_kegiatan (wajib), judul_kegiatan (maksimal 255 karakter), tanggal_kegiatan (format Y-m-d, maksimal hari ini), penjelasan_singkat (maksimal 2.000 karakter).

Laporan baru berstatus Draf.

### 2.5 Mengubah Laporan

PUT `/api/laporan-kegiatan/{id}`

Hanya laporan Draf atau Dikembalikan milik bidang pengguna yang dapat diubah.

### 2.6 Mengirim Laporan

POST `/api/laporan-kegiatan/{id}/kirim`

Mengubah status Draf menjadi Terkirim. Data wajib harus lengkap.

### 2.7 Mengirim Ulang Laporan

POST `/api/laporan-kegiatan/{id}/kirim-ulang`

Mengubah status Dikembalikan menjadi Terkirim setelah data diperbaiki.

## 3. API Laporan Bidang Lain

GET `/api/laporan-kegiatan/bidang-lain`

Seluruh role login dapat mengakses. Hanya laporan Terkirim dan Diperiksa yang ditampilkan. Pagination 10 data per halaman.

## 4. API Riwayat Laporan

GET `/api/laporan-kegiatan/riwayat`

Query parameter: tahun, id_bidang, cari. Tahun default adalah tahun sebelumnya. Admin dan Penasihat melihat laporan non-Draf. Bidang pemilik dapat melihat semua status laporannya.

## 5. API Laporan Seluruh Bidang

Role: Admin dan Penasihat.

### 5.1 Daftar Laporan

GET `/api/laporan-kegiatan/seluruh-bidang`

Query parameter: id_bidang dan status (opsional). Status yang ditampilkan adalah Terkirim, Dikembalikan, dan Diperiksa. Data dipaginasi 10 data per halaman.

### 5.2 Detail Laporan Seluruh Bidang

GET `/api/laporan-kegiatan/seluruh-bidang/{id}`

Menampilkan detail laporan non-Draf beserta foto dan catatan. Penasihat tidak mendapatkan daftar catatan, sedangkan Admin dapat melihat catatan.

## 6. API Pemeriksaan Laporan oleh Admin

Role: Admin.

### 6.1 Daftar Antrean Pemeriksaan

GET `/api/pemeriksaan-laporan`

Menampilkan laporan berstatus Terkirim. Antrean diurutkan dari laporan yang paling awal dikirim. Pagination 10 data per halaman.

### 6.2 Detail Laporan untuk Pemeriksaan

GET `/api/pemeriksaan-laporan/{id}`

Menampilkan detail laporan yang masih berstatus Terkirim beserta dokumentasi foto.

### 6.3 Menandai Laporan Diperiksa

POST `/api/pemeriksaan-laporan/{id}/periksa`

Mengubah status laporan Terkirim menjadi Diperiksa dan mencatat Admin serta waktu pemeriksaan.

### 6.4 Mengembalikan Laporan

POST `/api/pemeriksaan-laporan/{id}/kembalikan`

Request body: catatan (wajib, tidak boleh kosong setelah trim).

Mengubah status Terkirim menjadi Dikembalikan serta menyimpan Admin, waktu, dan catatan pengembalian.

## 7. API Catatan Laporan

Role: Admin.

POST `/api/pemeriksaan-laporan/{id}/catatan`

Request body: isi (wajib, string maksimal 2.000 karakter dan tidak boleh kosong setelah trim).

Catatan dapat ditambahkan saat laporan berstatus Terkirim maupun Diperiksa. Sistem menyimpan catatan pada laporan dan mengembalikan ID catatan.

Response sukses: HTTP 201 Created.

Catatan laporan digunakan sebagai umpan balik pemeriksaan dan dapat dilihat oleh pemilik laporan sesuai hak akses.

## 8. API Dokumentasi Foto

### 8.1 Mengunggah Foto

POST `/api/laporan-kegiatan/{id}/dokumentasi`

Role: Anggota Bidang pemilik laporan.

Request menggunakan multipart/form-data dengan field foto.

Format file yang diterima: JPG, JPEG, dan PNG. Ukuran maksimal 5 MB. Foto hanya dapat ditambahkan pada laporan berstatus Draf.

Response sukses: HTTP 201 Created, berisi informasi foto yang tersimpan.

### 8.2 Membuka Foto

GET `/api/laporan-kegiatan/{id}/dokumentasi/{idFoto}`

Foto ditampilkan secara inline. Pengguna hanya dapat mengakses foto sesuai hak akses terhadap laporan. Admin dan Penasihat hanya dapat membuka foto laporan non-Draf.

File disimpan secara privat dengan nama/path acak. Akses file dilakukan melalui endpoint aplikasi, bukan melalui path file yang dikirim pengguna.

## 9. Response dan Penanganan Error

API menggunakan HTTP status code untuk menunjukkan hasil pemrosesan:

- 200 OK: permintaan berhasil.
- 201 Created: data laporan, catatan, atau foto berhasil dibuat.
- 403 Forbidden: pengguna tidak memiliki hak akses.
- 404 Not Found: data tidak ditemukan atau tidak dapat diakses.
- 422 Unprocessable Entity: validasi gagal atau status laporan tidak memenuhi ketentuan.
- 500 Internal Server Error: terjadi kesalahan pada server atau database.

Response error validasi umumnya berisi pesan kesalahan dan detail field yang gagal divalidasi.

## 10. Ketentuan Keamanan dan Akses

- Endpoint API memerlukan autentikasi pengguna.
- Hak akses dibatasi berdasarkan role dan bidang pengguna.
- Pengguna bidang hanya dapat mengelola laporan milik bidangnya.
- Laporan Draf tidak ditampilkan pada daftar laporan seluruh bidang.
- Perubahan status pemeriksaan dilakukan melalui proses transaksi database dan penguncian baris untuk mencegah perubahan bersamaan.
- Catatan pemeriksaan dibatasi pada laporan berstatus Terkirim atau Diperiksa.
- File foto disimpan privat dan tidak menggunakan path file yang diberikan oleh pengguna.
- Endpoint pada web.php mengikuti middleware web, sehingga request mutasi perlu memperhatikan proteksi CSRF Laravel.

## 11. API Laporan Kegiatan Lanjutan (Sprint 5)

Semua endpoint di bagian ini memakai session login. Unduh rekap PDF (11.2) tidak memakai awalan `/api`.

### 11.1 Rekap Laporan per Semester

GET `/api/laporan-kegiatan/rekap-semester?tahun=2026&semester=1`

Role: Admin dan Penasihat.

Query parameter wajib: `tahun` (2000 sampai 2100) dan `semester` (1 = Januari sampai Juni, 2 = Juli sampai Desember).

Memuat laporan berstatus Terkirim dan Diperiksa, diurutkan dari tanggal kegiatan paling awal.

Response 200: `tahun`, `semester`, `periode_mulai`, `periode_selesai`, `mode` (`baca_saja`), `total`, dan `data` (`id_laporan_kegiatan`, `judul_kegiatan`, `tanggal_kegiatan`, `penjelasan_singkat`, `status`, `nama_bidang`, `nama_kegiatan`).

### 11.2 Unduh Rekap Semester (PDF)

GET `/laporan-kegiatan/rekap-semester/pdf?tahun=2026&semester=1`

Role: Admin dan Penasihat. Parameter sama dengan 11.1.

Response: berkas `rekap-laporan-kegiatan-{tahun}-semester-{semester}.pdf`.

Catatan: PDF saat ini hanya memuat laporan berstatus Diperiksa, berbeda dengan 11.1. Waktu "Dicetak pada" masih UTC.

### 11.3 Unduh Laporan Kegiatan (PDF)

GET `/api/laporan-kegiatan/{id}/pdf`

Role: Pimpinan Bidang dan Anggota Bidang pemilik laporan.

Response: berkas `laporan-kegiatan-{id}.pdf` berisi data laporan, catatan, dan foto dokumentasi JPG/PNG.

Galat: 403 (akun belum terhubung dengan bidang atau role tidak sesuai), 404 (laporan tidak ada atau milik bidang lain), 500 (PDF gagal dibuat).

### 11.4 Kegiatan Belum Memiliki Laporan Terkirim

GET `/api/pemeriksaan-laporan/kegiatan-belum-terkirim`

Role: Admin.

Memuat kegiatan yang tanggal selesainya sudah lewat (dihitung dalam UTC), belum dihapus, dan belum memiliki laporan berstatus Terkirim yang tidak diarsipkan.

Response 200: `total` dan `data` (`id_kegiatan`, `nama_kegiatan`, `tanggal_mulai`, `tanggal_selesai`, `id_program_kerja`, `nama_program`, `id_bidang`, `nama_bidang`).

Catatan: kegiatan yang laporannya sudah Diperiksa masih ikut tampil di daftar ini.

## 12. API Laporan Realisasi

Semua endpoint di bagian ini memerlukan login. Pesan memakai kunci `message`.

Hak lihat: Admin dan Penasihat hanya melihat laporan selain Draf. Pengguna lain hanya melihat laporan bidangnya sendiri.

Catatan: belum ada endpoint untuk mengirim laporan realisasi, sehingga laporan baru tetap berstatus Draf.

### 12.1 Daftar

GET `/api/laporan-realisasi`

Response 200: `template` (label kolom, bisa `null`) dan `data`, diurutkan dari tanggal terbaru. 403 bila akun tidak terhubung dengan bidang.

### 12.2 Membuat

POST `/api/laporan-realisasi`

Role: Anggota Bidang.

Request body: `judul_kegiatan` (wajib, maksimal 255 karakter), `penjelasan_singkat` (wajib), `tanggal` (wajib, tanggal).

Response 201: `message`, `template`, `data`. Galat: 403, 422.

### 12.3 Detail

GET `/api/laporan-realisasi/{id}`

Response 200: `template`, `data`, dan `dokumentasi`. Galat: 403 (tidak berhak), 404.

### 12.4 Unggah Dokumentasi

POST `/api/laporan-realisasi/{id}/dokumentasi`

Role: Anggota Bidang pemilik, hanya untuk laporan Draf.

Request multipart/form-data dengan field `foto`: JPG atau PNG, maksimal 5 MB.

Response 201: `message` dan `data` foto. Galat: 403, 404, 422.

### 12.5 Buka Dokumentasi

GET `/api/laporan-realisasi/{id}/dokumentasi/{idFoto}`

Mengikuti hak lihat laporan. Galat: 403, 404.

## 13. API Tautan Laporan Kegiatan ke Laporan Realisasi

Pesan memakai kunci `pesan`.

### 13.1 Melihat Tautan

GET `/api/laporan-kegiatan/{id}/laporan-realisasi`

Role: Pimpinan Bidang dan Anggota Bidang pemilik laporan; Admin dan Penasihat untuk laporan selain Draf.

Response 200: `id_laporan_kegiatan`, `laporan_realisasi` (atau `null`), `boleh_menautkan` (hanya `true` untuk Anggota Bidang), dan `pilihan` (laporan realisasi bidang sendiri). Tiap laporan realisasi berisi `id_laporan_realisasi`, `judul_kegiatan`, `tanggal`, `penjelasan_singkat`, `status`. Galat: 404.

### 13.2 Menyimpan Tautan

PUT `/api/laporan-kegiatan/{id}/laporan-realisasi`

Role: Anggota Bidang pemilik laporan.

Request body: `laporan_realisasi_id` (wajib dikirim; isi `null` untuk mengosongkan).

Response 200: `pesan`, `id_laporan_kegiatan`, `laporan_realisasi`. Galat: 403 (realisasi milik bidang lain), 404 (laporan tidak ditemukan), 422 (nilai tidak valid atau realisasi tidak ada).
