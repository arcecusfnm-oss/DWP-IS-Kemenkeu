# Dokumentasi HTTP API Sprint 4 DWP-IS-Kemenkeu

## 1. Pendahuluan

Dokumen ini menjelaskan endpoint yang ditambahkan pada Sprint 4 berdasarkan route dan implementasi controller aplikasi DWP-IS-Kemenkeu.

Endpoint pada dokumen ini melayani dua mode respons: JSON jika klien mengirim header `Accept: application/json`, dan halaman Blade atau redirect untuk permintaan browser biasa.

## 2. Informasi Umum

| Komponen | Keterangan |
|---|---|
| Backend | Laravel 12 |
| Database | MySQL |
| Definisi route | `routes/web.php` |
| Middleware dasar | `web`, `auth`, `role`, `NoCache` |
| Autentikasi | Laravel Authentication dan session |
| Format respons | JSON atau halaman Blade |
| Format tanggal | `YYYY-MM-DD` untuk parameter tanggal yang divalidasi |

Karena route menggunakan middleware `web`, permintaan yang mengubah data wajib menyertakan token CSRF. Permintaan tanpa token atau dengan token salah ditolak dengan HTTP 419 dan data tidak berubah.

## 3. Autentikasi dan Hak Akses

Seluruh endpoint pada dokumen ini memerlukan autentikasi.

| Hak akses | Endpoint |
|---|---|
| Bendahara | Daftar dan tambah kategori transaksi (mata anggaran); ubah transaksi belum diposting |

Akses diperiksa oleh middleware `CheckRole` (alias `role`) di server. Menyembunyikan menu atau tombol pada tampilan tidak menggantikan pemeriksaan hak akses tersebut.

## 4. Daftar Endpoint

| Method | Endpoint | Route Name | Fungsi | Akses |
|---|---|---|---|---|
| GET | `/keuangan/kategori` | `keuangan.kategori.index` | Menampilkan daftar kategori transaksi beserta formulir tambah | Bendahara |
| POST | `/keuangan/kategori` | `keuangan.kategori.store` | Menambah kategori transaksi | Bendahara |
| PUT | `/keuangan/transaksi/{idTransaksi}` | `keuangan.transaksi.update` | Mengubah transaksi yang belum diposting | Bendahara |

## 5. Detail Request dan Response

### 5.1 Daftar Kategori Transaksi (B-092, T-003)

**Endpoint:** `GET /keuangan/kategori`

Perilaku:
- Menampilkan seluruh kategori (aktif dan nonaktif), diurutkan berdasarkan nama kategori.
- Data dibagi per halaman, 15 kategori per halaman (parameter `page`).
- Jika belum ada kategori, properti `pesan` berisi `Belum ada kategori transaksi.`.

Respons JSON berhasil (HTTP 200):

```json
{
  "data": [
    {
      "id_kategori_keuangan": 2,
      "nama_kategori": "Biaya Operasional",
      "jenis": "keluar",
      "aktif": true
    },
    {
      "id_kategori_keuangan": 1,
      "nama_kategori": "Donasi",
      "jenis": "masuk",
      "aktif": true
    }
  ],
  "total": 2,
  "halaman": 1,
  "pesan": null
}
```

Daftar awal dari `KategoriKeuanganSeeder` berisi Donasi (`masuk`) dan Biaya Operasional (`keluar`). Sewa Stand dan Keperluan Bazar tidak disertakan karena khusus Dhawa Fest.

### 5.2 Menambah Kategori Transaksi (B-092, T-003)

**Endpoint:** `POST /keuangan/kategori`

Parameter body:

| Parameter | Tipe | Ketentuan |
|---|---|---|
| `nama_kategori` | String | Wajib, maksimal 100 karakter, unik (tidak membedakan huruf besar dan kecil, spasi di awal dan akhir dipangkas) |
| `jenis` | String | Wajib; salah satu dari `masuk`, `keluar`, `keduanya` |
| `_token` | String | Wajib untuk permintaan browser (token CSRF) |

Perilaku:
- Kategori baru selalu tersimpan dengan `aktif = true`; nilai `aktif` dari request diabaikan.
- Kategori aktif langsung muncul pada pilihan mata anggaran formulir transaksi sesuai jenisnya: `masuk` dan `keduanya` untuk pemasukan, `keluar` dan `keduanya` untuk pengeluaran.
- Nama yang sudah ada, termasuk kategori nonaktif, ditolak dengan pesan pada kolom `nama_kategori`.
- Penambahan dicatat ke log keamanan lewat `LogKeamanan::catat` dengan aksi `tambah_kategori_keuangan`, ID pengguna acak, IP, peran, dan ID kategori.

Respons JSON berhasil (HTTP 201):

```json
{
  "pesan": "Data berhasil disimpan.",
  "id_kategori_keuangan": 3,
  "nama_kategori": "Iuran Anggota",
  "jenis": "masuk",
  "aktif": true
}
```

Respons JSON validasi gagal (HTTP 422):

```json
{
  "message": "Nama kategori sudah ada.",
  "errors": {
    "nama_kategori": ["Nama kategori sudah ada."]
  }
}
```

Pesan validasi:

| Kondisi | Kolom | Pesan |
|---|---|---|
| Nama kosong atau hanya spasi | `nama_kategori` | Nama kategori wajib diisi. |
| Nama sudah ada | `nama_kategori` | Nama kategori sudah ada. |
| Nama lebih dari 100 karakter | `nama_kategori` | Nama kategori maksimal 100 karakter. |
| Jenis kosong | `jenis` | Jenis kategori wajib dipilih. |
| Jenis di luar daftar | `jenis` | Jenis kategori tidak tersedia. |

Permintaan browser biasa yang berhasil diarahkan ke `keuangan.kategori.index` dengan pesan sukses `Data berhasil disimpan.`; yang gagal validasi dikembalikan ke halaman sebelumnya dengan pesan di kolom terkait.

### 5.3 Mengubah Transaksi Belum Diposting (B-069, T-059)

**Endpoint:** `PUT /keuangan/transaksi/{idTransaksi}`

Form HTML mengirim `POST` dengan `_method=PUT` dan `_token`.

Parameter body (validasi sama dengan saat mencatat pemasukan):

| Parameter | Tipe | Ketentuan |
|---|---|---|
| `tanggal` | Date | Wajib, format `YYYY-MM-DD` |
| `id_rekening` | Integer | Wajib, rekening harus ada dan aktif |
| `nominal` | Decimal | Wajib, lebih dari 0, maksimal 2 angka desimal, tanpa titik ribuan |
| `keterangan` | String | Wajib, maksimal 2000 karakter |
| `id_bidang` | Integer | Opsional, bidang harus ada |
| `id_kategori_keuangan` | Integer | Opsional, kategori aktif dengan jenis sama dengan transaksi atau `keduanya` |
| `nomor_nota` | String | Opsional, maksimal 100 karakter |

Perilaku:
- Endpoint mengganti seluruh kolom di atas. Kolom opsional yang tidak dikirim atau dikosongkan disimpan sebagai `null`, jadi klien harus selalu mengirim semua kolom.
- Hanya transaksi berstatus `belum_diposting` yang belum dihapus yang dapat diubah. Transaksi `diposting` atau `batal` ditolak dengan HTTP 409 sebelum validasi, dan data tidak berubah.
- Kolom `jenis`, `status_posting`, `dicatat_oleh`, `diposting_oleh`, dan `diposting_pada` tidak dapat diubah; nilai dari request diabaikan.
- Isian tidak sah ditolak (HTTP 422) dan data lama tetap.
- Status diperiksa ulang di dalam transaksi database dengan penguncian baris, sehingga transaksi yang diposting bersamaan tidak ikut terubah.
- Perubahan dicatat ke log keamanan (`LogKeamanan::catat`, aksi `ubah_transaksi_keuangan`) berisi ID pengguna acak, peran, waktu, IP, ID transaksi, serta `sebelum` dan `sesudah` untuk kolom yang berubah saja. Percobaan mengubah transaksi terkunci dicatat dengan hasil `ditolak`.

Respons JSON berhasil (HTTP 200):

```json
{
  "pesan": "Data berhasil disimpan.",
  "id_transaksi_keuangan": 12,
  "status_posting": "belum_diposting",
  "kolom_berubah": ["nominal", "keterangan"]
}
```

Respons JSON transaksi terkunci (HTTP 409):

```json
{
  "pesan": "Transaksi yang sudah diposting atau dibatalkan tidak dapat diubah."
}
```

Permintaan browser biasa yang berhasil diarahkan ke `keuangan.pemasukan.index` untuk transaksi `masuk` (halaman sebelumnya untuk transaksi `keluar`) dengan pesan sukses. Transaksi terkunci dikembalikan ke halaman sebelumnya dengan pesan `galat`.

## 6. Ringkasan Penanganan Error

| Kondisi | Perilaku |
|---|---|
| Validasi request gagal | HTTP 422 untuk request JSON; redirect kembali dengan pesan per kolom untuk request browser |
| Tidak terautentikasi | HTTP 401 untuk request JSON; redirect ke halaman masuk untuk request browser |
| Tidak memiliki hak akses | HTTP 403 |
| Transaksi tidak ditemukan atau sudah dihapus | HTTP 404 |
| Transaksi sudah diposting atau dibatalkan | HTTP 409 |
| Token CSRF tidak ada atau salah | HTTP 419 |
| Kegagalan penyimpanan yang ditangani controller | HTTP 500 untuk request JSON |
| Penyimpanan berhasil membuat data baru | HTTP 201 untuk request JSON |

Pesan error yang diberikan kepada pengguna tidak boleh memuat stack trace, query SQL, kata sandi, token, atau detail internal aplikasi.

## 7. Catatan Implementasi

1. Endpoint kategori memakai middleware `['auth', 'role:Bendahara', NoCache::class]`.
2. Keunikan nama dijaga oleh aturan validasi `unique` dan indeks unik tabel `kategori_keuangan`; jika dua permintaan bersamaan lolos validasi, indeks unik menolak yang kedua dan controller mengembalikan pesan yang sama pada kolom `nama_kategori`.
3. Tabel daftar kategori dibungkus `.bidang-table-wrapper` (`overflow-x: auto`) sehingga dapat digulir mendatar pada layar 375 px; formulir tambah menjadi satu kolom pada lebar di bawah 600 px.
4. Contoh nilai pada dokumentasi merupakan ilustrasi struktur respons, bukan data produksi.
5. Dokumentasi ini mengikuti implementasi controller dan route yang diperiksa. Perubahan implementasi harus diikuti pembaruan dokumen.

## 8. Pengujian

Jalankan pengujian aplikasi dengan:

```bash
php artisan test
```

Pengujian endpoint kategori:

```bash
php artisan test --filter=KategoriKeuanganTest
```

Periksa daftar endpoint dan middleware dengan:

```bash
php artisan route:list --path=keuangan -v
```

## 9. Riwayat Perubahan

| Perubahan | Keterangan |
|---|---|
| Sprint 4 | T-003 (B-092): daftar dan tambah kategori transaksi |
| Sprint 4 | T-059 (B-069): ubah transaksi belum diposting |
