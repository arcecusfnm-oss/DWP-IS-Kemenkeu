# Dokumentasi API Transaksi dan Laporan Keuangan

**Tugas:** B-023 / T-179  
**Modul:** Transaksi dan Laporan Keuangan  
**Framework:** Laravel 12  
**Database:** MySQL

## 1. Gambaran Umum

Dokumentasi ini menjelaskan endpoint transaksi keuangan organisasi, posting transaksi, pembatalan transaksi, perubahan transaksi, serta laporan keuangan.

Endpoint menggunakan route web Laravel (`routes/web.php`), bukan route API stateless.

Untuk memperoleh respons JSON:
- Sertakan header `Accept: application/json`.
- Pengguna harus sudah terautentikasi.
- Permintaan POST, PUT, dan DELETE dari browser wajib menyertakan token CSRF.
- Hak akses ditentukan berdasarkan peran pengguna.

### Header Request

```http
Accept: application/json
Content-Type: application/json
```

### Peran Pengguna

| Peran | Hak Akses |
|---|---|
| Bendahara | Mencatat, melihat, mengubah, memposting, dan membatalkan transaksi |
| Bendahara | Melihat laporan keuangan |
| Penasihat | Melihat laporan keuangan (read-only) |

## 2. Daftar Endpoint

| Method | Endpoint | Fungsi | Akses |
|---|---|---|---|
| GET | `/keuangan/pemasukan` | Daftar pemasukan | Bendahara |
| GET | `/keuangan/pemasukan/tambah` | Data formulir pemasukan | Bendahara |
| POST | `/keuangan/pemasukan` | Mencatat pemasukan | Bendahara |
| GET | `/keuangan/pengeluaran` | Daftar pengeluaran | Bendahara |
| GET | `/keuangan/pengeluaran/tambah` | Data formulir pengeluaran | Bendahara |
| POST | `/keuangan/pengeluaran` | Mencatat pengeluaran | Bendahara |
| GET | `/keuangan/transaksi/{idTransaksi}/edit` | Formulir perubahan transaksi | Bendahara |
| PUT | `/keuangan/transaksi/{idTransaksi}` | Mengubah transaksi | Bendahara |
| POST | `/keuangan/transaksi/{idTransaksi}/posting` | Posting transaksi | Bendahara |
| POST | `/keuangan/transaksi/{idTransaksi}/batal` | Membatalkan transaksi | Bendahara |
| DELETE | `/keuangan/transaksi/{idTransaksi}` | Membatalkan transaksi | Bendahara |
| GET | `/keuangan/laporan` | Laporan keuangan organisasi | Bendahara, Penasihat |

## 3. Pencatatan Pemasukan

### 3.1 Daftar Pemasukan

**Endpoint:** `GET /keuangan/pemasukan`

Akses: Bendahara.

Parameter query:

| Parameter | Tipe | Keterangan |
|---|---|---|
| `cari` | String | Opsional, pencarian berdasarkan keterangan |
| `tampilkan_batal` | Boolean | Opsional, jika true menampilkan transaksi batal |
| `page` | Integer | Nomor halaman |

Perilaku:
- Hanya menampilkan transaksi dengan jenis `masuk`.
- Transaksi yang dihapus tidak ditampilkan.
- Secara default transaksi batal tidak ditampilkan.
- Data diurutkan berdasarkan tanggal terbaru, kemudian ID terbaru.
- Pagination sebanyak 15 data per halaman.

Respons JSON berhasil (HTTP 200):

```json
{
    "data": [],
    "total": 0,
    "halaman": 1,
    "totalPemasukan": 0,
    "pesan": "Belum ada catatan pemasukan."
}
```

### 3.2 Data Formulir Pemasukan

**Endpoint:** `GET /keuangan/pemasukan/tambah`

Akses: Bendahara.

Data yang disediakan:
- `daftarRekening`: rekening aktif.
- `daftarBidang`: seluruh bidang.
- `daftarKategori`: kategori aktif dengan jenis `masuk` atau `keduanya`.

Endpoint ini menampilkan formulir Blade.

### 3.3 Tambah Pemasukan

**Endpoint:** `POST /keuangan/pemasukan`

Akses: Bendahara.

Parameter body:

| Parameter | Tipe | Ketentuan |
|---|---|---|
| `tanggal` | Date | Wajib, format `Y-m-d` |
| `id_rekening` | Integer | Wajib, rekening aktif |
| `nominal` | Numeric | Wajib, lebih dari 0, maksimal 2 desimal |
| `keterangan` | String | Wajib, maksimal 2000 karakter |
| `id_bidang` | Integer | Opsional, bidang harus tersedia |
| `id_kategori_keuangan` | Integer | Opsional, kategori aktif jenis `masuk` atau `keduanya` |
| `nomor_nota` | String | Opsional, maksimal 100 karakter |
| `status_pembayaran` | String | Wajib, `lunas` atau `belum_lunas` |

Data yang disimpan:
- `jenis`: `masuk`
- `status_posting`: `belum_diposting`
- `dicatat_oleh`: ID pengguna yang sedang login

Respons berhasil (HTTP 201):

```json
{
    "pesan": "Data berhasil disimpan.",
    "id_transaksi_keuangan": 1,
    "jenis": "masuk",
    "status_posting": "belum_diposting",
    "status_pembayaran": "lunas"
}
```

## 4. Pencatatan Pengeluaran

### 4.1 Daftar Pengeluaran

**Endpoint:** `GET /keuangan/pengeluaran`

Akses: Bendahara.

Parameter query:

| Parameter | Tipe | Keterangan |
|---|---|---|
| `cari` | String | Opsional, pencarian berdasarkan keterangan |
| `tampilkan_batal` | Boolean | Opsional, jika true menampilkan transaksi batal |
| `page` | Integer | Nomor halaman |

Perilaku:
- Hanya menampilkan transaksi dengan jenis `keluar`.
- Transaksi yang dihapus tidak ditampilkan.
- Transaksi batal tidak ditampilkan secara default.
- Pagination sebanyak 15 data per halaman.

Respons JSON berhasil (HTTP 200):

```json
{
    "data": [],
    "total": 0,
    "halaman": 1,
    "totalPengeluaran": 0,
    "pesan": "Belum ada catatan pengeluaran."
}
```

### 4.2 Data Formulir Pengeluaran

**Endpoint:** `GET /keuangan/pengeluaran/tambah`

Akses: Bendahara.

Data yang disediakan:
- `daftarRekening`: rekening aktif.
- `daftarBidang`: seluruh bidang.
- `daftarKategori`: kategori aktif jenis `keluar` atau `keduanya`.
- `idKategoriAwal`: ID kategori aktif `Biaya Operasional`, jika tersedia.

### 4.3 Tambah Pengeluaran

**Endpoint:** `POST /keuangan/pengeluaran`

Akses: Bendahara.

Parameter body:

| Parameter | Tipe | Ketentuan |
|---|---|---|
| `tanggal` | Date | Wajib, format `Y-m-d` |
| `id_rekening` | Integer | Wajib, rekening aktif |
| `nominal` | Numeric | Wajib, lebih dari 0, maksimal 2 desimal |
| `keterangan` | String | Wajib, maksimal 2000 karakter |
| `id_bidang` | Integer | Opsional, bidang harus tersedia |
| `id_kategori_keuangan` | Integer | Opsional, kategori aktif jenis `keluar` atau `keduanya` |
| `nomor_nota` | String | Opsional, maksimal 100 karakter |

Jika kategori tidak diberikan, sistem menggunakan kategori aktif `Biaya Operasional` apabila tersedia.

Data yang disimpan:
- `jenis`: `keluar`
- `status_posting`: `belum_diposting`
- `status_pembayaran`: null
- `dicatat_oleh`: ID pengguna yang sedang login

Respons berhasil (HTTP 201):

```json
{
    "pesan": "Data berhasil disimpan.",
    "id_transaksi_keuangan": 2,
    "jenis": "keluar",
    "status_posting": "belum_diposting"
}
```

## 5. Mengubah Transaksi

### 5.1 Formulir Edit

**Endpoint:** `GET /keuangan/transaksi/{idTransaksi}/edit`

Akses: Bendahara.

Perilaku:
- Transaksi tidak ditemukan menghasilkan HTTP 404.
- Transaksi yang sudah diposting atau dibatalkan ditolak dengan HTTP 409.
- Data formulir menyediakan rekening aktif, bidang, dan kategori aktif yang sesuai dengan jenis transaksi.

### 5.2 Update Transaksi

**Endpoint:** `PUT /keuangan/transaksi/{idTransaksi}`

Akses: Bendahara.

Kolom yang dapat diubah:

| Parameter | Ketentuan |
|---|---|
| `tanggal` | Wajib, format `Y-m-d` |
| `id_rekening` | Wajib, rekening aktif |
| `nominal` | Wajib, lebih dari 0, maksimal 2 desimal |
| `keterangan` | Wajib, maksimal 2000 karakter |
| `id_bidang` | Opsional |
| `id_kategori_keuangan` | Opsional, kategori harus sesuai jenis transaksi |
| `nomor_nota` | Opsional, maksimal 100 karakter |

Kolom `jenis`, `status_posting`, `dicatat_oleh`, dan kolom posting tidak dapat diubah melalui endpoint ini.

Perubahan hanya diizinkan jika status transaksi `belum_diposting`. Sistem menggunakan transaksi database dan `lockForUpdate()` untuk mencegah perubahan bersamaan.

Respons berhasil (HTTP 200):

```json
{
    "pesan": "Data berhasil disimpan.",
    "id_transaksi_keuangan": 1,
    "status_posting": "belum_diposting",
    "kolom_berubah": ["nominal", "keterangan"]
}
```

Transaksi yang sudah diposting atau dibatalkan menghasilkan HTTP 409.

## 6. Posting Transaksi

**Endpoint:** `POST /keuangan/transaksi/{idTransaksi}/posting`

Akses: Bendahara.

Ketentuan:
- Hanya transaksi yang belum diposting dan belum dihapus dapat diposting.
- Pemasukan wajib memiliki `status_pembayaran` = `lunas`.
- Transaksi yang sudah diposting atau dibatalkan tidak dapat diposting.
- Sistem menggunakan `lockForUpdate()` untuk mencegah proses posting bersamaan.
- Pelaku posting dan waktu posting ditentukan oleh server.

Respons berhasil (HTTP 200):

```json
{
    "pesan": "Data berhasil disimpan.",
    "id_transaksi_keuangan": 1,
    "status_posting": "diposting",
    "diposting_oleh": "Nama Bendahara",
    "diposting_pada": "2026-12-19 10:00:00"
}
```

Respons konflik (HTTP 409):

```json
{
    "pesan": "Transaksi sudah diposting."
}
```

Pesan penolakan lainnya:
- `Transaksi yang dibatalkan tidak dapat diposting.`
- `Pemasukan yang belum lunas tidak dapat diposting.`

Transaksi tidak ditemukan menghasilkan HTTP 404.

## 7. Pembatalan Transaksi

**Endpoint:**
- `POST /keuangan/transaksi/{idTransaksi}/batal`
- `DELETE /keuangan/transaksi/{idTransaksi}`

Akses: Bendahara.

Perilaku:
- Hanya transaksi berstatus `belum_diposting` yang dapat dibatalkan.
- Pembatalan tidak menghapus data secara permanen.
- Status posting diubah menjadi `batal`.
- Transaksi yang sudah diposting atau dibatalkan ditolak dengan HTTP 409.
- Sistem menggunakan `lockForUpdate()`.
- Aksi pembatalan dicatat melalui `LogKeamanan::catat`.

Respons berhasil (HTTP 200):

```json
{
    "pesan": "Data berhasil disimpan.",
    "id_transaksi_keuangan": 1,
    "status_posting": "batal"
}
```

Respons konflik (HTTP 409):

```json
{
    "pesan": "Transaksi yang sudah diposting tidak dapat dibatalkan."
}
```

Pesan penolakan jika sudah dibatalkan:

```json
{
    "pesan": "Transaksi sudah dibatalkan."
}
```

Transaksi tidak ditemukan menghasilkan HTTP 404.

## 8. Laporan Keuangan

**Endpoint:** `GET /keuangan/laporan`

Akses:
- Bendahara
- Penasihat (read-only)

Laporan bersifat hanya baca.

### 8.1 Dasar Perhitungan

Total pemasukan, pengeluaran, dan saldo dihitung dari transaksi:
- Berstatus `diposting`.
- Belum dihapus (`dihapus_pada` bernilai null).

Transaksi `belum_diposting` dan `batal` tidak ikut perhitungan.

Rumus:

```text
Saldo = Total Pemasukan - Total Pengeluaran
```

Laporan dirinci berdasarkan rekening. Rekening aktif ditampilkan; rekening nonaktif tetap ditampilkan jika memiliki transaksi terposting.

### 8.2 Dana Dicairkan

Permintaan dana dengan status `dicairkan` ditampilkan terpisah pada bagian `dana_dicairkan`.

Dana dicairkan tidak dijumlahkan sebagai pengeluaran transaksi keuangan.

### 8.3 Respons JSON Berhasil

HTTP 200:

```json
{
    "ringkasan": {
        "total_pemasukan": 1000000,
        "total_pengeluaran": 250000,
        "saldo": 750000,
        "jumlah_transaksi_diposting": 2
    },
    "total_pemasukan": 1000000,
    "total_pengeluaran": 250000,
    "saldo": 750000,
    "per_rekening": [
        {
            "id_rekening": 1,
            "nama_rekening": "Rekening Organisasi",
            "jenis": "bank",
            "aktif": true,
            "total_pemasukan": 1000000,
            "total_pengeluaran": 250000,
            "saldo": 750000,
            "jumlah_transaksi": 2
        }
    ],
    "dana_dicairkan": {
        "total": 500000,
        "jumlah_permintaan": 1,
        "data": []
    },
    "pesan": null
}
```

Jika belum ada transaksi terposting, sistem mengembalikan nilai total 0 dan pesan:

```json
{
    "pesan": "Belum ada transaksi"
}
```

Jika laporan gagal dimuat melalui request JSON, sistem mengembalikan HTTP 500:

```json
{
    "pesan": "Laporan keuangan belum bisa dimuat. Silakan coba lagi."
}
```

## 9. Penanganan Error

| HTTP | Kondisi |
|---|---|
| 200 | Request berhasil |
| 201 | Data transaksi berhasil dibuat |
| 401 | Pengguna belum terautentikasi |
| 403 | Pengguna tidak memiliki hak akses |
| 404 | Transaksi tidak ditemukan |
| 409 | Status transaksi tidak memungkinkan aksi |
| 419 | Token CSRF tidak valid |
| 422 | Validasi request gagal |
| 500 | Terjadi kegagalan penyimpanan atau pemuatan data |

Respons validasi gagal (HTTP 422) mengikuti format Laravel:

```json
{
    "message": "The given data was invalid.",
    "errors": {
        "nominal": [
            "Nominal harus lebih dari 0."
        ]
    }
}
```

## 10. Keamanan dan Audit

- Seluruh endpoint keuangan dilindungi middleware autentikasi dan role.
- Endpoint perubahan transaksi hanya mengizinkan transaksi yang belum diposting.
- Posting dan pembatalan menggunakan penguncian baris database.
- Pelaku dan waktu posting ditetapkan dari sesi server.
- Pembatalan dan posting dicatat menggunakan `LogKeamanan::catat`.
- Perubahan transaksi mencatat nilai sebelum dan sesudah.
- Pesan galat tidak boleh menampilkan stack trace, query SQL, kata sandi, atau token.

## 11. Pengujian

Jalankan pengujian menggunakan:

```bash
php artisan test
```

Pengujian fitur terkait transaksi keuangan mencakup:
- Pencatatan dan perubahan transaksi.
- Posting transaksi.
- Pembatalan transaksi.
- Validasi input.
- Pembatasan hak akses.
- Laporan keuangan.

## Sprint 5 — Endpoint Modul Keuangan

Endpoint Sprint 5 menggunakan autentikasi aplikasi dan middleware role yang ditetapkan pada route.

### Lampiran Permintaan Dana

| Method | Endpoint | Keterangan | Role |
|---|---|---|---|
| POST | /permintaan-dana/{idPermintaan}/lampiran | Upload lampiran | Anggota Bidang |
| GET | /permintaan-dana/{idPermintaan}/lampiran/{idLampiran} | Membuka lampiran | Auth, sesuai otorisasi |
| DELETE | /permintaan-dana/{idPermintaan}/lampiran/{idLampiran} | Menghapus lampiran | Anggota Bidang |

Format file: PDF, JPG, JPEG, PNG. Ukuran foto maksimal 2 MB.
File disimpan pada storage lokal privat. Penghapusan memperhatikan kepemilikan dan status permintaan.

### Bukti Transaksi

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | /keuangan/transaksi/{idTransaksi}/bukti | Halaman bukti transaksi |
| POST | /keuangan/transaksi/{idTransaksi}/bukti | Upload bukti transaksi |
| GET | /keuangan/transaksi/{idTransaksi}/bukti/{idBukti} | Membuka bukti transaksi |

Format file PDF, JPG/JPEG, atau PNG. Upload hanya untuk transaksi yang belum diposting. Akses pembukaan mengikuti otorisasi.

### Vendor

| Method | Endpoint | Keterangan | Role |
|---|---|---|---|
| GET | /api/vendor | Daftar vendor | Bendahara |
| POST | /api/vendor | Menambah vendor | Bendahara |
| PUT | /api/vendor | Memperbarui vendor | Bendahara |
| GET | /keuangan/vendor | Halaman vendor | Bendahara |

Field:
- nama_vendor: wajib, string, maksimal 150 karakter, unik.
- kontak: wajib, string, maksimal 100 karakter.

### Anggaran Program Kerja

| Method | Endpoint | Keterangan | Role |
|---|---|---|---|
| GET | /keuangan/anggaran-program-kerja | Daftar anggaran program kerja | Auth |
| POST | /bendahara/anggaran-program-kerja | Membuat anggaran | Bendahara |
| PUT | /bendahara/anggaran-program-kerja/{id} | Mengubah nominal | Bendahara |
| GET | /bendahara/anggaran-program-kerja/{id}/riwayat | Riwayat anggaran | Bendahara |
| GET | /keuangan/anggaran | Daftar anggaran | Bendahara, Penasihat, Pimpinan Bidang, Anggota Bidang |

Field pembuatan anggaran:
- id_bidang: wajib, integer, bidang harus tersedia.
- id_program_kerja: wajib, integer, program harus tersedia.
- nominal: wajib, numeric, lebih dari 0.
- tahun_anggaran: opsional, integer 2000–2100.
- keterangan: opsional, string maksimal 2000 karakter.
- id_kategori_keuangan: opsional, integer, kategori harus tersedia.

Perubahan nominal memerlukan nilai lebih dari 0 dengan maksimal dua angka desimal. Perubahan dicatat dalam riwayat; nominal yang sama ditolak.

### Alokasi Dana

| Method | Endpoint | Keterangan | Role |
|---|---|---|---|
| POST | /bendahara/alokasi-dana | Mencatat alokasi dana | Bendahara |
| GET | /keuangan/alokasi-dana | Daftar alokasi | Bendahara, Penasihat |
| GET | /keuangan/alokasi-dana/tambah | Form alokasi | Bendahara |
| GET | /keuangan/alokasi-dana/rekap | Rekap alokasi | Bendahara, Penasihat |

Field:
- id_bidang: wajib, integer, bidang harus tersedia.
- nominal: wajib, numeric, lebih dari 0.
- id_rekening_asal: wajib, integer, rekening harus aktif.
- tanggal: wajib, tanggal valid.
- keterangan: opsional, string maksimal 2000 karakter.

Pencatatan alokasi menggunakan transaksi database.

### Relasi Transaksi dengan Program Kerja

| Method | Endpoint | Keterangan | Role |
|---|---|---|---|
| PUT | /keuangan/transaksi/{idTransaksi}/program-kerja | Menghubungkan atau melepas program kerja | Bendahara |
| GET | /program-kerja/{idProgramKerja}/transaksi | Daftar transaksi program kerja | Auth |

Field id_program_kerja bersifat opsional. Jika diisi, program kerja harus tersedia dan belum dihapus. Transaksi berstatus diposting tidak dapat diubah relasi program kerjanya (HTTP 422).

### Respons dan Status HTTP

| Status | Keterangan |
|---|---|
| 200 | Operasi berhasil |
| 403 | Akses ditolak |
| 404 | Data atau file tidak ditemukan |
| 422 | Validasi gagal atau operasi tidak diperbolehkan |
| 500 | Kesalahan server |

Respons JSON menggunakan field pesan untuk informasi hasil operasi atau kesalahan. Validasi dan otorisasi mengikuti controller serta middleware aplikasi.
