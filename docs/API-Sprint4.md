# Dokumentasi HTTP API Sprint 4 DWP-IS-Kemenkeu

## 1. Pendahuluan

Dokumen ini menjelaskan endpoint yang ditambahkan pada Sprint 4 berdasarkan route dan implementasi controller aplikasi DWP-IS-Kemenkeu.

Endpoint pada dokumen ini melayani dua mode respons: JSON jika klien mengirim header `Accept: application/json`, dan halaman Blade atau redirect untuk permintaan browser biasa.

## 2. Informasi Umum

| Komponen         | Keterangan                                           |
| ---------------- | ---------------------------------------------------- |
| Backend          | Laravel 12                                           |
| Database         | MySQL                                                |
| Definisi route   | `routes/web.php`                                     |
| Middleware dasar | `web`, `auth`, `role`, `NoCache`                     |
| Autentikasi      | Laravel Authentication dan session                   |
| Format respons   | JSON atau halaman Blade                              |
| Format tanggal   | `YYYY-MM-DD` untuk parameter tanggal yang divalidasi |

Karena route menggunakan middleware `web`, permintaan yang mengubah data wajib menyertakan token CSRF. Permintaan tanpa token atau dengan token salah ditolak dengan HTTP 419 dan data tidak berubah.

## 3. Autentikasi dan Hak Akses

Seluruh endpoint pada dokumen ini memerlukan autentikasi.

| Hak akses            | Endpoint                                                                                                                        |
| -------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| Bendahara            | Daftar dan tambah kategori transaksi (mata anggaran); ubah transaksi belum diposting; verifikasi dan kembalikan permintaan dana |
| Bendahara, Penasihat | Daftar permintaan dana seluruh bidang                                                                                           |
| Anggota Bidang       | Ajukan permintaan dana; daftar status permintaan dana bidang sendiri; riwayat status permintaan dana bidang sendiri             |
| Semua peran yang login | Halaman bidang dan data bidang; program kerja bidang lain; laporan kegiatan bidang lain (hanya baca) |
| Pimpinan Bidang, Anggota Bidang | Dasbor bidang; program kerja bidang saya; daftar anggota bidang saya |
| Penasihat, Admin | Laporan kegiatan seluruh bidang (hanya baca); ringkasan anggota seluruh bidang; statistik anggota per bidang |
| Penasihat | Halaman daftar anggota bidang (penasihat) |

Akses diperiksa oleh middleware `CheckRole` (alias `role`) di server. Menyembunyikan menu atau tombol pada tampilan tidak menggantikan pemeriksaan hak akses tersebut.

## 4. Daftar Endpoint

| Method | Endpoint                                     | Route Name                   | Fungsi                                                              | Akses                |
| ------ | -------------------------------------------- | ---------------------------- | ------------------------------------------------------------------- | -------------------- |
| GET    | `/keuangan/kategori`                         | `keuangan.kategori.index`    | Menampilkan daftar kategori transaksi beserta formulir tambah       | Bendahara            |
| POST   | `/keuangan/kategori`                         | `keuangan.kategori.store`    | Menambah kategori transaksi                                         | Bendahara            |
| PUT    | `/keuangan/transaksi/{idTransaksi}`          | `keuangan.transaksi.update`  | Mengubah transaksi yang belum diposting                             | Bendahara            |
| POST   | `/permintaan-dana`                           | `permintaan-dana.store`      | Mengajukan permintaan dana                                          | Anggota Bidang       |
| GET    | `/permintaan-dana`                           | `permintaan-dana.index`      | Menampilkan daftar permintaan dana seluruh bidang                   | Bendahara, Penasihat |
| POST   | `/permintaan-dana/{idPermintaan}/verifikasi` | `permintaan-dana.verifikasi` | Memverifikasi (menyetujui) permintaan dana                          | Bendahara            |
| POST   | `/permintaan-dana/{idPermintaan}/kembalikan` | `permintaan-dana.kembalikan` | Mengembalikan permintaan dana ke pengaju dengan catatan             | Bendahara            |
| GET    | `/permintaan-dana/saya`                      | `permintaan-dana.saya`       | Menampilkan daftar permintaan dana bidang sendiri beserta statusnya | Anggota Bidang       |
| GET    | `/permintaan-dana/{idPermintaan}/riwayat`    | `permintaan-dana.riwayat`    | Menampilkan status saat ini dan riwayat status satu permintaan dana | Anggota Bidang       |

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

| Parameter       | Tipe   | Ketentuan                                                                                                      |
| --------------- | ------ | -------------------------------------------------------------------------------------------------------------- |
| `nama_kategori` | String | Wajib, maksimal 100 karakter, unik (tidak membedakan huruf besar dan kecil, spasi di awal dan akhir dipangkas) |
| `jenis`         | String | Wajib; salah satu dari `masuk`, `keluar`, `keduanya`                                                           |
| `_token`        | String | Wajib untuk permintaan browser (token CSRF)                                                                    |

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

| Kondisi                      | Kolom           | Pesan                                |
| ---------------------------- | --------------- | ------------------------------------ |
| Nama kosong atau hanya spasi | `nama_kategori` | Nama kategori wajib diisi.           |
| Nama sudah ada               | `nama_kategori` | Nama kategori sudah ada.             |
| Nama lebih dari 100 karakter | `nama_kategori` | Nama kategori maksimal 100 karakter. |
| Jenis kosong                 | `jenis`         | Jenis kategori wajib dipilih.        |
| Jenis di luar daftar         | `jenis`         | Jenis kategori tidak tersedia.       |

Permintaan browser biasa yang berhasil diarahkan ke `keuangan.kategori.index` dengan pesan sukses `Data berhasil disimpan.`; yang gagal validasi dikembalikan ke halaman sebelumnya dengan pesan di kolom terkait.

### 5.3 Mengubah Transaksi Belum Diposting (B-069, T-059)

**Endpoint:** `PUT /keuangan/transaksi/{idTransaksi}`

Form HTML mengirim `POST` dengan `_method=PUT` dan `_token`.

Parameter body (validasi sama dengan saat mencatat pemasukan):

| Parameter              | Tipe    | Ketentuan                                                                   |
| ---------------------- | ------- | --------------------------------------------------------------------------- |
| `tanggal`              | Date    | Wajib, format `YYYY-MM-DD`                                                  |
| `id_rekening`          | Integer | Wajib, rekening harus ada dan aktif                                         |
| `nominal`              | Decimal | Wajib, lebih dari 0, maksimal 2 angka desimal, tanpa titik ribuan           |
| `keterangan`           | String  | Wajib, maksimal 2000 karakter                                               |
| `id_bidang`            | Integer | Opsional, bidang harus ada                                                  |
| `id_kategori_keuangan` | Integer | Opsional, kategori aktif dengan jenis sama dengan transaksi atau `keduanya` |
| `nomor_nota`           | String  | Opsional, maksimal 100 karakter                                             |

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

### 5.4 Status Permintaan Dana

Status yang dikenal oleh daftar permintaan dana (`DaftarPermintaanDanaController::DAFTAR_STATUS`) dan endpoint yang mengubahnya saat ini:

| Status         | Arti                                             | Endpoint yang mengubah                                  |
| -------------- | ------------------------------------------------ | ------------------------------------------------------- |
| `diajukan`     | Permintaan baru dari Anggota Bidang              | `POST /permintaan-dana` (5.5)                           |
| `disetujui`    | Sudah diverifikasi Bendahara                     | `POST /permintaan-dana/{idPermintaan}/verifikasi` (5.7) |
| `dikembalikan` | Dikembalikan Bendahara ke pengaju dengan catatan | `POST /permintaan-dana/{idPermintaan}/kembalikan` (5.8) |
| `ditolak`      | Ditolak                                          | Belum ada endpoint (kolom sudah ada di tabel)           |
| `dicairkan`    | Dana sudah dicairkan                             | Belum ada endpoint (kolom sudah ada di tabel)           |
| `selesai`      | Selesai                                          | Belum ada endpoint                                      |
| `dibatalkan`   | Dibatalkan                                       | Belum ada endpoint                                      |

Hanya permintaan berstatus `diajukan` yang dapat diverifikasi atau dikembalikan.

### 5.5 Ajukan Permintaan Dana (B-061, T-010)

**Endpoint:** `POST /permintaan-dana`

Akses: Anggota Bidang.

Parameter body:

| Parameter              | Tipe    | Ketentuan                                                                                  |
| ---------------------- | ------- | ------------------------------------------------------------------------------------------ |
| `id_kegiatan`          | Integer | Wajib, minimal 1; kegiatan harus ada, belum dihapus, dan milik bidang akun yang masuk      |
| `tanggal`              | Date    | Wajib, format `YYYY-MM-DD`                                                                 |
| `nomor_nota`           | String  | Wajib, maksimal 100 karakter, unik di seluruh bidang; spasi di awal dan akhir dipangkas    |
| `nominal`              | Decimal | Wajib, angka, lebih dari 0, maksimal 2 angka di belakang koma, maksimal `9999999999999.99` |
| `peruntukan`           | String  | Wajib, maksimal 2000 karakter; spasi di awal dan akhir dipangkas                           |
| `id_kategori_keuangan` | Integer | Wajib; kategori harus aktif dengan jenis `keluar` atau `keduanya`                          |
| `_token`               | String  | Wajib untuk permintaan browser (token CSRF)                                                |

Perilaku:

- Bidang pengaju diambil dari akun yang masuk. `id_bidang`, `diajukan_oleh`, dan `status` dari request tidak pernah dibaca; status permintaan baru selalu `diajukan`.
- Akun yang tidak terhubung dengan bidang ditolak dengan HTTP 403 (`Akun Anda belum terhubung dengan bidang.`).
- Kegiatan yang tidak ada atau sudah dihapus ditolak dengan HTTP 422 pada kolom `id_kegiatan`.
- Kegiatan milik bidang lain ditolak dengan HTTP 403 (`Anda tidak memiliki hak akses.`) dan dicatat ke log.
- Keunikan `nomor_nota` dijaga oleh aturan validasi dan indeks unik tabel `permintaan_dana`. Jika dua pengajuan dengan nomor nota sama masuk bersamaan, yang kedua mendapat pesan yang sama pada kolom `nomor_nota`.
- Pengajuan dan penolakan akses dicatat lewat `LogKeamanan::catat` dengan aksi `ajukan_permintaan_dana` (hasil `berhasil` atau `ditolak`). Isi `peruntukan` tidak dicatat.

Respons JSON berhasil (HTTP 201):

```json
{
    "pesan": "Data berhasil disimpan.",
    "id_permintaan_dana": 7,
    "status": "diajukan"
}
```

Respons JSON validasi gagal (HTTP 422):

```json
{
    "message": "Nomor nota sudah digunakan.",
    "errors": {
        "nomor_nota": ["Nomor nota sudah digunakan."]
    }
}
```

Pesan validasi:

| Kondisi                                                            | Kolom                  | Pesan                                      |
| ------------------------------------------------------------------ | ---------------------- | ------------------------------------------ |
| Kegiatan kosong                                                    | `id_kegiatan`          | Kegiatan wajib dipilih.                    |
| Kegiatan bukan angka, kurang dari 1, tidak ada, atau sudah dihapus | `id_kegiatan`          | Kegiatan tidak tersedia.                   |
| Tanggal kosong                                                     | `tanggal`              | Tanggal wajib diisi.                       |
| Format tanggal salah                                               | `tanggal`              | Format tanggal tidak sah.                  |
| Nomor nota kosong                                                  | `nomor_nota`           | Nomor nota wajib diisi.                    |
| Nomor nota bukan teks                                              | `nomor_nota`           | Nomor nota tidak sah.                      |
| Nomor nota lebih dari 100 karakter                                 | `nomor_nota`           | Nomor nota maksimal 100 karakter.          |
| Nomor nota sudah ada                                               | `nomor_nota`           | Nomor nota sudah digunakan.                |
| Nominal kosong                                                     | `nominal`              | Nominal wajib diisi.                       |
| Nominal bukan angka                                                | `nominal`              | Nominal harus berupa angka.                |
| Nominal lebih dari 2 angka di belakang koma                        | `nominal`              | Nominal maksimal 2 angka di belakang koma. |
| Nominal nol atau negatif                                           | `nominal`              | Nominal harus lebih dari 0.                |
| Nominal melebihi batas                                             | `nominal`              | Nominal terlalu besar.                     |
| Peruntukan kosong                                                  | `peruntukan`           | Peruntukan wajib diisi.                    |
| Peruntukan bukan teks                                              | `peruntukan`           | Peruntukan tidak sah.                      |
| Peruntukan lebih dari 2000 karakter                                | `peruntukan`           | Peruntukan maksimal 2000 karakter.         |
| Kategori kosong                                                    | `id_kategori_keuangan` | Kategori wajib dipilih.                    |
| Kategori bukan angka, tidak ada, nonaktif, atau berjenis `masuk`   | `id_kategori_keuangan` | Kategori tidak tersedia.                   |

Permintaan browser biasa yang berhasil dikembalikan ke halaman sebelumnya dengan pesan sukses; yang gagal validasi dikembalikan dengan pesan di kolom terkait.

### 5.6 Daftar Permintaan Dana Seluruh Bidang (B-064, T-054)

**Endpoint:** `GET /permintaan-dana`

Akses: Bendahara dan Penasihat. Anggota Bidang memakai `GET /permintaan-dana/saya` (5.9).

Parameter query:

| Parameter | Tipe    | Ketentuan                                                                                          |
| --------- | ------- | -------------------------------------------------------------------------------------------------- |
| `status`  | String  | Opsional; salah satu status pada 5.4. Nilai lain ditolak dengan HTTP 422 (`Status tidak dikenal.`) |
| `page`    | Integer | Opsional, nomor halaman                                                                            |

Perilaku:

- Hanya baca. Menampilkan permintaan dari semua bidang, diurutkan berdasarkan `tanggal` terbaru lalu ID terbaru.
- Data dibagi per halaman, 15 permintaan per halaman; filter `status` ikut terbawa pada tautan halaman.
- `ringkasanStatus` berisi jumlah permintaan per status dari seluruh permintaan dan tidak terpengaruh filter `status`.
- Pengaju hanya ditampilkan sebagai nama lengkap; username dan data akun tidak ikut.
- Jika tidak ada permintaan yang cocok, properti `pesan` berisi `Belum ada permintaan dana.`.
- Jika view `keuangan.permintaan-dana.index` belum ada, endpoint membalas JSON walaupun permintaan berasal dari browser.
- Daftar ini belum menampilkan `catatan_pengembalian` dan `alasan_penolakan`.

Respons JSON berhasil (HTTP 200):

```json
{
    "data": [
        {
            "id_permintaan_dana": 7,
            "tanggal": "2026-12-08",
            "nomor_nota": "NOTA-2026-007",
            "nominal": "1500000.00",
            "peruntukan": "Konsumsi rapat koordinasi",
            "status": "diajukan",
            "created_at": "2026-12-08 09:15:00",
            "id_bidang": 2,
            "nama_bidang": "Nama Bidang",
            "id_kegiatan": 4,
            "nama_kegiatan": "Rapat Koordinasi",
            "nama_pengaju": "Nama Pengaju",
            "id_kategori_keuangan": 2,
            "nama_kategori": "Biaya Operasional"
        }
    ],
    "total": 1,
    "halaman": 1,
    "status": null,
    "daftarStatus": [
        "diajukan",
        "disetujui",
        "ditolak",
        "dicairkan",
        "selesai",
        "dibatalkan",
        "dikembalikan"
    ],
    "ringkasanStatus": {
        "diajukan": 1
    },
    "pesan": null
}
```

Properti `data` hanya memuat isi halaman yang diminta; jumlah seluruh data ada di `total` dan halaman aktif di `halaman`.

### 5.7 Verifikasi Permintaan Dana (B-065, T-076)

**Endpoint:** `POST /permintaan-dana/{idPermintaan}/verifikasi`

Akses: Bendahara. Tidak memerlukan parameter body selain `_token` untuk permintaan browser.

Perilaku:

- Permintaan yang tidak ditemukan menghasilkan HTTP 404 (`Permintaan dana tidak ditemukan.`).
- Hanya permintaan berstatus `diajukan` yang dapat diverifikasi. Status lain ditolak dengan HTTP 409 dan data tidak berubah.
- Jika berhasil, `status` menjadi `disetujui`, `diverifikasi_oleh` diisi dari sesi, dan `diverifikasi_pada` diisi waktu sekarang. Status, pelaku, dan waktu dari request tidak pernah dibaca.
- Perubahan memakai UPDATE bersyarat (status masih `diajukan`), sehingga dua verifikasi serentak tidak saling menimpa; yang kedua mendapat HTTP 409.
- Bendahara dapat memverifikasi permintaan dari bidang mana pun.
- Hasil dicatat lewat `LogKeamanan::catat` dengan aksi `verifikasi_permintaan_dana` (hasil `berhasil` atau `ditolak` dengan alasan `status_bukan_diajukan`).
- Asumsi tim: "verifikasi" diartikan menyetujui permintaan. Arti ini belum dikonfirmasi ke Acceptance Criteria B-065.

Respons JSON berhasil (HTTP 200):

```json
{
    "pesan": "Permintaan dana berhasil diverifikasi.",
    "id_permintaan_dana": 7,
    "status": "disetujui",
    "diverifikasi_pada": "2026-12-09 10:30:00"
}
```

Respons JSON status tidak sesuai (HTTP 409):

```json
{
    "pesan": "Permintaan dana ini tidak dapat diverifikasi karena statusnya bukan diajukan."
}
```

Permintaan browser biasa dikembalikan ke halaman sebelumnya dengan pesan sukses (`sukses`) atau pesan galat (`galat`).

### 5.8 Kembalikan Permintaan Dana dengan Catatan (B-090, T-145)

**Endpoint:** `POST /permintaan-dana/{idPermintaan}/kembalikan`

Akses: Bendahara.

Parameter body:

| Parameter | Tipe   | Ketentuan                                                        |
| --------- | ------ | ---------------------------------------------------------------- |
| `catatan` | String | Wajib, maksimal 2000 karakter; spasi di awal dan akhir dipangkas |
| `_token`  | String | Wajib untuk permintaan browser (token CSRF)                      |

Perilaku:

- Urutan pemeriksaan: permintaan tidak ditemukan (HTTP 404), status bukan `diajukan` (HTTP 409), lalu validasi `catatan` (HTTP 422). Status diperiksa sebelum validasi.
- Jika berhasil, `status` menjadi `dikembalikan`, `catatan_pengembalian` terisi, `dikembalikan_oleh` diisi dari sesi, dan `dikembalikan_pada` diisi waktu sekarang. Status, pelaku, dan waktu dari request tidak pernah dibaca.
- Perubahan memakai UPDATE bersyarat (status masih `diajukan`), sehingga dua aksi serentak tidak saling menimpa.
- Hasil dicatat lewat `LogKeamanan::catat` dengan aksi `kembalikan_permintaan_dana`. Isi catatan tidak dicatat.
- Endpoint ini memerlukan migration `2026_12_09_031919_tambah_kolom_pengembalian_pada_permintaan_dana.php` yang menambah kolom `catatan_pengembalian`, `dikembalikan_oleh`, dan `dikembalikan_pada`. Jalankan `php artisan migrate` setelah menarik branch `main` terbaru.
- Belum ada endpoint bagi pengaju untuk mengubah dan mengajukan ulang permintaan yang dikembalikan. Karena nomor nota unik, pengajuan baru dengan nomor nota yang sama ditolak.

Respons JSON berhasil (HTTP 200):

```json
{
    "pesan": "Permintaan dana berhasil dikembalikan ke pengaju.",
    "id_permintaan_dana": 7,
    "status": "dikembalikan",
    "dikembalikan_pada": "2026-12-09 11:00:00"
}
```

Respons JSON status tidak sesuai (HTTP 409):

```json
{
    "pesan": "Permintaan dana ini tidak dapat dikembalikan karena statusnya bukan diajukan."
}
```

Pesan validasi:

| Kondisi                          | Kolom     | Pesan                                        |
| -------------------------------- | --------- | -------------------------------------------- |
| Catatan kosong                   | `catatan` | Catatan pengembalian wajib diisi.            |
| Catatan bukan teks               | `catatan` | Catatan pengembalian tidak sah.              |
| Catatan lebih dari 2000 karakter | `catatan` | Catatan pengembalian maksimal 2000 karakter. |

Permintaan browser biasa dikembalikan ke halaman sebelumnya dengan pesan sukses (`sukses`) atau pesan galat (`galat`).

### 5.9 Daftar Status Permintaan Dana Bidang Sendiri (B-063, T-108)

**Endpoint:** `GET /permintaan-dana/saya`

Akses: Anggota Bidang.

Parameter query:

| Parameter | Tipe    | Ketentuan                                                                                          |
| --------- | ------- | -------------------------------------------------------------------------------------------------- |
| `status`  | String  | Opsional; salah satu status pada 5.4. Nilai lain ditolak dengan HTTP 422 (`Status tidak dikenal.`) |
| `page`    | Integer | Opsional, nomor halaman                                                                            |

Perilaku:

- Hanya memuat permintaan dana milik bidang akun yang masuk, dicek di server dari akun. `id_bidang` dari request tidak pernah dibaca.
- Anggota Bidang melihat semua permintaan bidangnya, bukan hanya yang ia ajukan sendiri (asumsi tim).
- Diurutkan berdasarkan `tanggal` terbaru lalu ID terbaru, 15 permintaan per halaman.
- Setiap baris memuat `alasan_penolakan` dan `catatan_pengembalian` agar pengaju dapat melihat alasan keputusan.
- Pengaju hanya ditampilkan sebagai nama lengkap.
- Akun yang tidak terhubung dengan bidang ditolak dengan HTTP 403 dan dicatat ke log (aksi `lihat_status_permintaan_dana`).
- Jika belum ada permintaan, properti `pesan` berisi `Belum ada permintaan dana untuk bidang Anda.`.
- Jika view `permintaan-dana.saya` belum ada, endpoint membalas JSON walaupun permintaan berasal dari browser.

Respons JSON berhasil (HTTP 200):

```json
{
    "data": [
        {
            "id_permintaan_dana": 7,
            "tanggal": "2026-12-08",
            "nomor_nota": "NOTA-2026-007",
            "nominal": "1500000.00",
            "peruntukan": "Konsumsi rapat koordinasi",
            "status": "dikembalikan",
            "created_at": "2026-12-08 09:15:00",
            "alasan_penolakan": null,
            "catatan_pengembalian": "Lampirkan rincian konsumsi.",
            "id_kegiatan": 4,
            "nama_kegiatan": "Rapat Koordinasi",
            "id_kategori_keuangan": 2,
            "nama_kategori": "Biaya Operasional",
            "nama_pengaju": "Nama Pengaju"
        }
    ],
    "total": 1,
    "halaman": 1,
    "status": null,
    "daftarStatus": [
        "diajukan",
        "disetujui",
        "ditolak",
        "dicairkan",
        "selesai",
        "dibatalkan",
        "dikembalikan"
    ],
    "ringkasanStatus": {
        "dikembalikan": 1
    },
    "namaBidang": "Nama Bidang",
    "pesan": null
}
```

### 5.10 Riwayat Status Permintaan Dana (B-063, T-108)

**Endpoint:** `GET /permintaan-dana/{idPermintaan}/riwayat`

Akses: Anggota Bidang. Endpoint ini selalu membalas JSON.

Perilaku:

- Permintaan yang tidak ditemukan menghasilkan HTTP 404 (`Permintaan dana tidak ditemukan.`).
- Permintaan milik bidang lain ditolak dengan HTTP 403 (`Anda tidak memiliki hak akses.`) dan dicatat ke log (aksi `lihat_riwayat_permintaan_dana`, alasan `permintaan_bidang_lain`).
- Akun yang tidak terhubung dengan bidang ditolak dengan HTTP 403.
- Riwayat disusun dari kolom waktu pada tabel `permintaan_dana`; belum ada tabel riwayat khusus. Urutan entri: `diajukan`, `disetujui`, `ditolak`, `dikembalikan`, `dicairkan`, lalu `selesai` atau `dibatalkan`. Entri hanya muncul bila kolom waktunya terisi.
- Keterbatasan presisi: `selesai` dan `dibatalkan` memakai `updated_at` karena tidak punya kolom waktu sendiri, dan `dicairkan` memakai `tanggal_pencairan` yang hanya berisi tanggal. Riwayat yang presisi memerlukan tabel riwayat yang ditulis setiap endpoint (di luar cakupan Sprint 4 saat ini).
- Nama pelaku (`oleh`) hanya berupa nama lengkap.

Keterangan entri:

| Status                  | Sumber waktu        | Sumber `oleh`       | `keterangan`                        |
| ----------------------- | ------------------- | ------------------- | ----------------------------------- |
| `diajukan`              | `created_at`        | `diajukan_oleh`     | `null`                              |
| `disetujui`             | `diverifikasi_pada` | `diverifikasi_oleh` | `null`                              |
| `ditolak`               | `ditolak_pada`      | `ditolak_oleh`      | `alasan_penolakan`                  |
| `dikembalikan`          | `dikembalikan_pada` | `dikembalikan_oleh` | `catatan_pengembalian`              |
| `dicairkan`             | `tanggal_pencairan` | `dicairkan_oleh`    | `null`, ditambah `jumlah_dicairkan` |
| `selesai`, `dibatalkan` | `updated_at`        | `null`              | `null`                              |

Respons JSON berhasil (HTTP 200):

```json
{
    "permintaan": {
        "id_permintaan_dana": 7,
        "tanggal": "2026-12-08",
        "nomor_nota": "NOTA-2026-007",
        "nominal": "1500000.00",
        "peruntukan": "Konsumsi rapat koordinasi",
        "nama_kegiatan": "Rapat Koordinasi",
        "nama_kategori": "Biaya Operasional"
    },
    "statusSaatIni": "dikembalikan",
    "riwayat": [
        {
            "status": "diajukan",
            "waktu": "2026-12-08 09:15:00",
            "oleh": "Nama Pengaju",
            "keterangan": null
        },
        {
            "status": "dikembalikan",
            "waktu": "2026-12-09 11:00:00",
            "oleh": "Nama Bendahara",
            "keterangan": "Lampirkan rincian konsumsi."
        }
    ]
}
```

## 6. Ringkasan Penanganan Error

| Kondisi                                                                     | Perilaku                                                                                   |
| --------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------ |
| Validasi request gagal                                                      | HTTP 422 untuk request JSON; redirect kembali dengan pesan per kolom untuk request browser |
| Tidak terautentikasi                                                        | HTTP 401 untuk request JSON; redirect ke halaman masuk untuk request browser               |
| Tidak memiliki hak akses                                                    | HTTP 403                                                                                   |
| Transaksi tidak ditemukan atau sudah dihapus                                | HTTP 404                                                                                   |
| Permintaan dana tidak ditemukan                                             | HTTP 404                                                                                   |
| Transaksi sudah diposting atau dibatalkan                                   | HTTP 409                                                                                   |
| Status permintaan dana bukan `diajukan` saat diverifikasi atau dikembalikan | HTTP 409                                                                                   |
| Token CSRF tidak ada atau salah                                             | HTTP 419                                                                                   |
| Kegagalan penyimpanan yang ditangani controller                             | HTTP 500 untuk request JSON                                                                |
| Penyimpanan berhasil membuat data baru                                      | HTTP 201 untuk request JSON                                                                |

Bentuk isi respons error pada request JSON bergantung pada cara controller menolaknya:

- Validasi (HTTP 422) memakai bentuk standar Laravel: `message` dan `errors`.
- Penolakan lewat `abort`, seperti HTTP 403 dan HTTP 404 pada permintaan dana, memakai bentuk standar Laravel: `message`.
- Penolakan yang dibuat controller, seperti HTTP 409 dan HTTP 500 pada permintaan dana, memakai properti `pesan`.

Klien sebaiknya membaca `pesan` dan `message` secara berurutan.

Pesan error yang diberikan kepada pengguna tidak boleh memuat stack trace, query SQL, kata sandi, token, atau detail internal aplikasi.

## 7. Catatan Implementasi

1. Endpoint kategori memakai middleware `['auth', 'role:Bendahara', NoCache::class]`.
2. Keunikan nama dijaga oleh aturan validasi `unique` dan indeks unik tabel `kategori_keuangan`; jika dua permintaan bersamaan lolos validasi, indeks unik menolak yang kedua dan controller mengembalikan pesan yang sama pada kolom `nama_kategori`.
3. Tabel daftar kategori dibungkus `.bidang-table-wrapper` (`overflow-x: auto`) sehingga dapat digulir mendatar pada layar 375 px; formulir tambah menjadi satu kolom pada lebar di bawah 600 px.
4. Contoh nilai pada dokumentasi merupakan ilustrasi struktur respons, bukan data produksi.
5. Dokumentasi ini mengikuti implementasi controller dan route yang diperiksa. Perubahan implementasi harus diikuti pembaruan dokumen.
6. Endpoint permintaan dana memakai middleware per peran dengan pola `['auth', 'role:NamaPeran', NoCache::class]`: Anggota Bidang untuk ajukan, daftar bidang sendiri, dan riwayat; Bendahara dan Penasihat untuk daftar seluruh bidang; Bendahara untuk verifikasi dan kembalikan.
7. Path `GET /permintaan-dana` hanya untuk Bendahara dan Penasihat. Anggota Bidang memakai `GET /permintaan-dana/saya`.
8. Perubahan permintaan dana oleh controller memakai UPDATE bersyarat pada status `diajukan`, bukan penguncian baris.
9. Log keamanan permintaan dana tidak memuat isi `peruntukan` maupun isi `catatan`. `LogKeamanan::catat` juga membuang key sensitif (email, username, token) dan menyamarkan ID pengguna.
10. Asumsi yang perlu dicek ke Acceptance Criteria di Trello: arti "verifikasi" sebagai menyetujui (B-065); Pimpinan Bidang tidak mendapat akses ajukan (B-061) dan status (B-063) karena user story hanya menyebut Anggota Bidang; Anggota Bidang melihat semua permintaan bidangnya (B-063).
11. Belum tersedia: endpoint tolak dan pencairan (kolomnya sudah ada di tabel), endpoint ubah dan ajukan ulang permintaan yang dikembalikan, endpoint data pilihan formulir ajukan (kegiatan bidang sendiri dan kategori jenis keluar), serta halaman atau formulir di browser. Seluruh endpoint permintaan dana saat ini membalas JSON.
12. Daftar Bendahara dan Penasihat (5.6) belum menampilkan `catatan_pengembalian` dan `alasan_penolakan`.

## 8. Pengujian

Jalankan pengujian aplikasi dengan:

```bash
php artisan test
```

Pengujian endpoint kategori:

```bash
php artisan test --filter=KategoriKeuanganTest
```

Pengujian endpoint permintaan dana (semua class dengan nama berisi `PermintaanDana`):

```bash
php artisan test --filter=PermintaanDana
```

Pengujian status dan riwayat permintaan dana:

```bash
php artisan test --filter=StatusPermintaanDanaTest
```

Periksa daftar endpoint dan middleware dengan:

```bash
php artisan route:list --path=keuangan -v
php artisan route:list --path=permintaan-dana -v
```

## 9. Riwayat Perubahan

| Perubahan | Keterangan                                                                    |
| --------- | ----------------------------------------------------------------------------- |
| Sprint 4  | T-003 (B-092): daftar dan tambah kategori transaksi                           |
| Sprint 4  | T-059 (B-069): ubah transaksi belum diposting                                 |
| Sprint 4  | T-010 (B-061): ajukan permintaan dana                                         |
| Sprint 4  | T-054 (B-064): daftar permintaan dana seluruh bidang                          |
| Sprint 4  | T-076 (B-065): verifikasi permintaan dana                                     |
| Sprint 4  | T-145 (B-090): kembalikan permintaan dana dengan catatan                      |
| Sprint 4  | T-108 (B-063): status dan riwayat status permintaan dana untuk Anggota Bidang |
| Sprint 4  | T-178 (B-023, lintas PBI): pembaruan dokumentasi API endpoint permintaan dana |

## Halaman Khusus Bidang (B-023)

### Daftar Endpoint

| Method | Endpoint | Route Name | Fungsi | Akses |
| ------ | -------- | ---------- | ------ | ----- |
| GET | `/bidang/{idBidang}` | `bidang.halaman` | Halaman khusus satu bidang (Blade) | Semua peran yang login |
| GET | `/api/bidang/{idBidang}` | `api.bidang.show` | Data JSON halaman bidang | Semua peran yang login |
| GET | `/dasbor-bidang` | `dasbor.bidang` | Dasbor bidang sendiri | Pimpinan Bidang, Anggota Bidang |
| GET | `/anggota/bidang-saya` | `anggota.bidang-saya` | Daftar anggota bidang sendiri | Pimpinan Bidang, Anggota Bidang |
| GET | `/program-kerja/bidang-saya` | `program-kerja.bidang-saya` | Daftar program kerja bidang sendiri | Pimpinan Bidang, Anggota Bidang |
| GET | `/program-kerja/bidang-lain` | `program-kerja.bidang-lain` | Program kerja bidang lain (hanya baca) | Semua peran yang login |
| GET | `/laporan-kegiatan/bidang-lain` | `laporan-kegiatan.bidang-lain` | Halaman laporan bidang lain (hanya baca) | Semua peran yang login |
| GET | `/api/laporan-kegiatan/bidang-lain` | `api.laporan-kegiatan.bidang-lain` | Data laporan bidang lain | Semua peran yang login |
| GET | `/laporan-kegiatan/seluruh-bidang` | `laporan-kegiatan.seluruh-bidang` | Halaman laporan seluruh bidang (hanya baca) | Penasihat, Admin |
| GET | `/api/laporan-kegiatan/seluruh-bidang` | `api.laporan-kegiatan.seluruh-bidang.index` | Data laporan seluruh bidang | Penasihat, Admin |
| GET | `/api/laporan-kegiatan/seluruh-bidang/{id}` | `api.laporan-kegiatan.seluruh-bidang.show` | Detail satu laporan | Penasihat, Admin |
| GET | `/api/anggota/ringkas-seluruh-bidang` | `api.anggota.ringkas-seluruh-bidang` | Ringkasan anggota seluruh bidang | Admin, Penasihat |
| GET | `/api/statistik/anggota-per-bidang` | `api.statistik.anggota-per-bidang` | Jumlah anggota aktif per bidang | Admin, Penasihat |
| GET | `/penasihat/anggota-bidang` | `penasihat.anggota-bidang.index` | Halaman anggota bidang untuk Penasihat | Penasihat |

### GET /bidang/{idBidang}

- Deskripsi: halaman Blade. Layout dan tautan "Dasbor" menyesuaikan peran pengguna. Akses hanya dibatasi middleware `auth`, tanpa `role`.
- Parameter: `idBidang` harus angka, selain angka ditolak route dengan 404.
- Respons: 200 jika bidang ada, 404 jika bidang tidak ada (tetap berupa halaman), 302 ke `/login` tanpa sesi.
- Catatan: peran di luar Admin, Penasihat, Bendahara, Anggota Bidang, dan Pimpinan Bidang memakai layout bidang dengan tautan Dasbor ke `/struktur-organisasi`.

### GET /api/bidang/{idBidang}

- Deskripsi: data JSON halaman bidang. Akses hanya dibatasi middleware `auth`.
- Respons 200:
  - `bidang`: `id_bidang`, `nama_bidang`
  - `penanggung_jawab_sistem`: nama, atau "Belum ditetapkan"
  - `program_kerja.data`: `id_program_kerja`, `nama_program`, `tujuan`, `sasaran_peserta`, `metode`, `tanggal_mulai`, `tanggal_selesai`, `tempat`, `anggaran`, `keterangan`, `status`
  - `laporan_kegiatan.data`: `id_laporan_kegiatan`, `judul_kegiatan`, `tanggal_kegiatan`, `penjelasan_singkat`, `status`, `nama_kegiatan`, `nama_program`
  - `anggota.data`: `id_anggota`, `nama_lengkap`, `nama_panggilan` (anggota aktif saja, data pribadi lain tidak dikirim)
  - setiap bagian memuat `pesan` bila datanya kosong
- Respons lain: 404 (`Bidang tidak ditemukan.`), 500 (`Halaman bidang belum bisa dimuat. Silakan coba lagi.`, dicatat ke log tanpa data laporan), 302 tanpa sesi.
- Catatan: laporan berstatus Draf hanya tampil bila `id_bidang` akun pengguna sama dengan `idBidang`. Program kerja dan kegiatan yang sudah dihapus tidak ikut ditampilkan.
