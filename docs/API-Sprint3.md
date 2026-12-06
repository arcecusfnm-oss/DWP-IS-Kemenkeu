# Dokumentasi HTTP API Sprint 3 DWP-IS-Kemenkeu

## 1. Pendahuluan

Dokumen ini menjelaskan endpoint JSON yang tersedia pada Sprint 3 berdasarkan route dan implementasi controller aplikasi DWP-IS-Kemenkeu.

Berbeda dari endpoint halaman Blade pada Sprint 1 dan Sprint 2, endpoint dalam dokumen ini mengembalikan respons JSON untuk kebutuhan pengambilan dan pengiriman data.

## 2. Informasi Umum

| Komponen | Keterangan |
|---|---|
| Backend | Laravel 12 |
| Database | MySQL |
| Definisi route | `routes/web.php` |
| Middleware dasar | `web`, `auth`, `NoCache` |
| Autentikasi | Laravel Authentication dan session |
| Format respons | JSON |
| Format tanggal | `YYYY-MM-DD` untuk parameter tanggal yang divalidasi |

Klien disarankan mengirim header `Accept: application/json` agar respons validasi dan operasi yang mendukung JSON dikembalikan dalam format JSON.

Karena route menggunakan middleware `web`, permintaan yang mengubah data tetap mengikuti mekanisme session dan perlindungan CSRF Laravel.

## 3. Autentikasi dan Hak Akses

Seluruh endpoint pada dokumen ini memerlukan autentikasi.

| Hak akses | Endpoint |
|---|---|
| Admin | Daftar dan tambah surat keputusan; pilihan program kerja; tautkan dan lepas tautan surat masuk |
| Admin, Penasihat | Statistik anggota per bidang; ringkasan anggota seluruh bidang |
| Admin, Penasihat, Pimpinan Bidang, Anggota Bidang | Pencarian keahlian |
| Pimpinan Bidang, Anggota Bidang | Daftar laporan kegiatan; formulir laporan; tambah laporan kegiatan |
| Admin atau pengguna yang memenuhi middleware `AksesPersuratan` | Melihat surat terkait program kerja |
| Semua pengguna terautentikasi | Struktur organisasi |

Akses diperiksa oleh middleware di server. Menyembunyikan menu atau tombol pada tampilan tidak menggantikan pemeriksaan hak akses tersebut.

## 4. Daftar Endpoint

| Method | Endpoint | Route Name | Fungsi | Akses |
|---|---|---|---|---|
| GET | `/api/anggota/cari-keahlian` | `api.anggota.cari-keahlian` | Mencari anggota berdasarkan keahlian | Admin, Penasihat, Pimpinan Bidang, Anggota Bidang |
| GET | `/api/anggota/ringkas-seluruh-bidang` | `api.anggota.ringkas-seluruh-bidang` | Mengambil ringkasan anggota aktif seluruh bidang | Admin, Penasihat |
| GET | `/api/laporan-kegiatan/formulir` | `api.laporan-kegiatan.formulir` | Mengambil template dan pilihan kegiatan untuk formulir laporan | Pimpinan Bidang, Anggota Bidang |
| GET | `/api/laporan-kegiatan` | `api.laporan-kegiatan.index` | Mengambil daftar laporan bidang pengguna | Pimpinan Bidang, Anggota Bidang |
| POST | `/api/laporan-kegiatan` | `api.laporan-kegiatan.store` | Menyimpan laporan kegiatan sebagai Draf | Pimpinan Bidang, Anggota Bidang |
| GET | `/api/program-kerja/{idProgram}/surat-terkait` | `api.tautan-surat-program.terkait` | Mengambil surat masuk yang terkait dengan program kerja | Middleware `AksesPersuratan` |
| GET | `/api/statistik/anggota-per-bidang` | `api.statistik.anggota-per-bidang` | Mengambil jumlah anggota aktif per bidang | Admin, Penasihat |
| GET | `/api/struktur-organisasi` | `api.struktur-organisasi` | Mengambil data struktur organisasi | Auth |
| GET | `/api/surat-keputusan` | `api.surat-keputusan.index` | Mengambil daftar surat keputusan | Admin |
| POST | `/api/surat-keputusan` | `api.surat-keputusan.store` | Mencatat surat keputusan | Admin |
| GET | `/api/surat-masuk/program-kerja-pilihan` | `api.tautan-surat-program.pilihan` | Mengambil pilihan program kerja untuk tautan surat | Admin |
| PUT | `/api/surat-masuk/{id}/program-kerja` | `api.tautan-surat-program.tautkan` | Menautkan surat masuk ke program kerja | Admin |
| DELETE | `/api/surat-masuk/{id}/program-kerja` | `api.tautan-surat-program.lepas` | Melepas tautan surat masuk dari program kerja | Admin |

## 5. Detail Request dan Response

### 5.1 Pencarian Keahlian Anggota

**Endpoint:** `GET /api/anggota/cari-keahlian`

Parameter query:

| Parameter | Tipe | Ketentuan |
|---|---|---|
| `q` | String | Wajib, minimal 2 dan maksimal 100 karakter |

Perilaku:
- Pencarian dilakukan pada data keahlian anggota aktif yang belum dihapus.
- Hasil dapat memuat nama lengkap, bidang, dan unit kerja.
- Hasil diurutkan berdasarkan nama anggota.
- Hasil menggunakan pagination sebanyak 10 data per halaman.

Bentuk respons sukses:

```json
{
  "hasil": [
    {
      "nama_lengkap": "Nama Anggota",
      "nama_bidang": "Nama Bidang",
      "nama_unit_kerja": "Nama Unit Kerja"
    }
  ],
  "pagination": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 10,
    "total": 1
  }
}
```

Validasi gagal menghasilkan respons validasi Laravel. Parameter `q` harus memenuhi ketentuan di atas.

### 5.2 Ringkasan Anggota Seluruh Bidang

**Endpoint:** `GET /api/anggota/ringkas-seluruh-bidang`

Tidak memerlukan parameter.

Perilaku:
- Mengambil anggota dengan status aktif dan belum dihapus.
- Data dapat memuat nama lengkap, nama bidang, dan nama unit kerja.
- Hasil diurutkan berdasarkan nama lengkap.

Bentuk respons sukses:

```json
{
  "anggota": [
    {
      "nama_lengkap": "Nama Anggota",
      "nama_bidang": "Nama Bidang",
      "nama_unit_kerja": "Nama Unit Kerja"
    }
  ]
}
```

### 5.3 Formulir Laporan Kegiatan

**Endpoint:** `GET /api/laporan-kegiatan/formulir`

Tidak memerlukan parameter.

Perilaku:
- Mengambil template laporan kegiatan.
- Menyediakan empat kolom: judul kegiatan, tanggal kegiatan, penjelasan singkat, dan dokumentasi.
- Kolom dokumentasi disediakan tetapi belum tersedia untuk diisi.
- Pilihan kegiatan hanya berasal dari program kerja bidang akun yang berstatus `Disetujui`.
- Akun yang tidak terhubung dengan bidang mendapatkan respons 403.
- Template yang belum tersedia menghasilkan respons 404.

Bentuk respons sukses:

```json
{
  "id_template_laporan": 1,
  "kolom": [
    {
      "kunci": "judul_kegiatan",
      "label": "Label dari template",
      "wajib": true,
      "urutan": 1,
      "tersedia": true
    },
    {
      "kunci": "tanggal_kegiatan",
      "label": "Label dari template",
      "wajib": true,
      "urutan": 2,
      "tersedia": true
    },
    {
      "kunci": "penjelasan_singkat",
      "label": "Label dari template",
      "wajib": true,
      "urutan": 3,
      "tersedia": true
    },
    {
      "kunci": "dokumentasi",
      "label": "Label dari template",
      "wajib": false,
      "urutan": 4,
      "tersedia": false
    }
  ],
  "kegiatan": [
    {
      "id_kegiatan": 1,
      "nama_kegiatan": "Nama Kegiatan",
      "tanggal_mulai": "2026-01-01",
      "tanggal_selesai": "2026-01-02",
      "nama_program": "Nama Program"
    }
  ],
  "batas_penjelasan": 2000,
  "tanggal_maks": "2026-01-01"
}
```

Contoh di atas menunjukkan bentuk dan nama properti respons; jumlah kolom dan kegiatan mengikuti data aplikasi.

### 5.4 Daftar Laporan Kegiatan

**Endpoint:** `GET /api/laporan-kegiatan`

Parameter query:

| Parameter | Tipe | Ketentuan |
|---|---|---|
| `status` | String | Opsional; salah satu dari `Draf`, `Terkirim`, `Dikembalikan`, `Diperiksa` |
| `page` | Integer | Opsional; nomor halaman pagination Laravel |

Perilaku:
- Daftar dibatasi pada bidang akun yang sedang login.
- Hasil diurutkan berdasarkan tanggal kegiatan dan ID laporan secara menurun.
- Pagination menggunakan 10 data per halaman.
- Filter status dapat digunakan untuk membatasi hasil.

Data laporan memuat ID laporan, judul kegiatan, tanggal kegiatan, penjelasan singkat, status, waktu pembuatan, dan nama kegiatan.

Respons sukses mengikuti struktur pagination Laravel (`data`, `current_page`, `last_page`, dan metadata pagination lainnya).

Status di luar daftar yang diizinkan menghasilkan respons validasi 422 dengan pesan `Filter tidak valid.` dan detail pada properti `galat`.

### 5.5 Menyimpan Laporan Kegiatan

**Endpoint:** `POST /api/laporan-kegiatan`

Parameter body:

| Parameter | Tipe | Ketentuan |
|---|---|---|
| `id_kegiatan` | Integer | Wajib; kegiatan harus tersedia pada bidang akun |
| `judul_kegiatan` | String | Wajib, maksimal 255 karakter |
| `tanggal_kegiatan` | Date | Wajib, format `YYYY-MM-DD`, tidak boleh melewati hari ini |
| `penjelasan_singkat` | String | Wajib, maksimal 2.000 karakter |

Perilaku:
- Bidang laporan diambil dari akun yang sedang login, bukan dari request.
- Laporan hanya dapat dibuat untuk kegiatan pada program kerja bidang sendiri yang berstatus `Disetujui`.
- Laporan baru selalu disimpan dengan status `Draf`.
- Data `id_bidang` dan `dibuat_oleh` dari request tidak digunakan.
- Kegiatan yang tidak tersedia atau berasal dari bidang lain ditolak dengan pesan yang sama untuk mencegah kebocoran informasi.

Respons JSON berhasil:

```json
{
  "pesan": "Laporan kegiatan berhasil disimpan sebagai Draf.",
  "id_laporan_kegiatan": 1,
  "status": "Draf"
}
```

Penyimpanan JSON berhasil menggunakan HTTP 201. Akun yang tidak terhubung dengan bidang menghasilkan 403. Kegagalan validasi mengikuti respons validasi Laravel.

### 5.6 Surat Terkait Program Kerja

**Endpoint:** `GET /api/program-kerja/{idProgram}/surat-terkait`

Parameter URL:

| Parameter | Tipe | Ketentuan |
|---|---|---|
| `idProgram` | Integer | ID program kerja |

Perilaku:
- Memeriksa keberadaan program kerja.
- Mengambil surat masuk yang memiliki tautan ke program tersebut.
- Hasil diurutkan berdasarkan tanggal surat dan ID surat secara menurun.
- Data yang dikembalikan meliputi ID surat masuk, nomor agenda, nomor surat, perihal, dan tanggal surat.
- Program kerja yang tidak ditemukan menghasilkan respons 404.

Bentuk respons sukses berupa array JSON:

```json
[
  {
    "id_surat_masuk": 1,
    "nomor_agenda": "001",
    "nomor_surat": "001/ABC/2026",
    "perihal": "Perihal Surat",
    "tanggal_surat": "2026-01-01"
  }
]
```

### 5.7 Statistik Anggota per Bidang

**Endpoint:** `GET /api/statistik/anggota-per-bidang`

Tidak memerlukan parameter.

Perilaku:
- Mengambil seluruh bidang.
- Menghitung anggota dengan status aktif dan belum dihapus pada setiap bidang.
- Bidang tanpa anggota tetap ditampilkan dengan jumlah nol.
- Hasil diurutkan berdasarkan nama bidang.

Bentuk respons sukses:

```json
{
  "statistik": [
    {
      "id_bidang": 1,
      "nama_bidang": "Nama Bidang",
      "jumlah_anggota": 5
    }
  ]
}
```

### 5.8 Struktur Organisasi

**Endpoint:** `GET /api/struktur-organisasi`

Tidak memerlukan parameter.

Perilaku:
- Mengambil data penasihat, ketua DWP, wakil ketua DWP, sekretariat, bendahara, dan bidang.
- Anggota bidang yang ditampilkan harus aktif dan belum dihapus.
- Anggota yang memiliki akun juga harus memiliki akun aktif dan belum dihapus.
- Data ketua dan wakil ketua bidang disusun berdasarkan jabatan.
- Jumlah anggota dihitung dari anggota aktif yang ditampilkan.

Bentuk respons utama:

```json
{
  "data": {
    "penasihat": [
      {
        "jabatan": "Penasihat",
        "nama": "Nama Anggota"
      }
    ],
    "ketua_dwp": {
      "jabatan": "Ketua DWP",
      "nama": "Nama Ketua"
    },
    "wakil_ketua_dwp": [
      {
        "jabatan": "Wakil Ketua DWP",
        "nama": "Nama Wakil"
      }
    ],
    "sekretariat": {
      "nama": "Sekretariat"
    },
    "bendahara": {
      "nama": "Bendahara"
    },
    "bidang": [
      {
        "nama": "Nama Bidang",
        "ketua": {
          "nama": "Nama Ketua Bidang"
        },
        "wakil_ketua": [
          {
            "nama": "Nama Wakil Ketua Bidang"
          }
        ],
        "anggota": [
          {
            "nama": "Nama Anggota",
            "jabatan": "Anggota Bidang"
          }
        ],
        "jumlah_anggota": 1
      }
    ]
  }
}
```

Nilai nama dapat berupa `null` atau daftar kosong jika data jabatan belum tersedia.

### 5.9 Daftar Surat Keputusan

**Endpoint:** `GET /api/surat-keputusan`

Tidak memerlukan parameter.

Perilaku:
- Mengambil daftar surat keputusan.
- Hasil diurutkan berdasarkan tanggal dan ID surat keputusan secara menurun.

Bentuk respons sukses:

```json
{
  "data": [
    {
      "id_surat_keputusan": 1,
      "nomor_sk": "001/SK/2026",
      "tanggal": "2026-01-01",
      "perihal": "Perihal Keputusan",
      "status_penetapan": "sudah"
    }
  ]
}
```

### 5.10 Mencatat Surat Keputusan

**Endpoint:** `POST /api/surat-keputusan`

Parameter body:

| Parameter | Tipe | Ketentuan |
|---|---|---|
| `nomor_sk` | String | Wajib, maksimal 100 karakter, unik |
| `tanggal` | Date | Wajib, format `YYYY-MM-DD` |
| `perihal` | String | Wajib, maksimal 255 karakter |
| `status_penetapan` | String | Wajib; salah satu dari `sudah`, `belum`, `batal` |

Perilaku:
- Nomor SK yang sudah tercatat ditolak.
- Identitas pembuat diambil dari pengguna yang sedang login.
- Aktivitas pencatatan dicatat ke log tanpa menyimpan data sensitif.

Respons JSON berhasil (HTTP 201):

```json
{
  "pesan": "Data berhasil disimpan.",
  "id_surat_keputusan": 1
}
```

Pesan sukses mengikuti konstanta `PesanHasilSimpan::SUKSES`, yaitu `Data berhasil disimpan.`. Respons JSON berhasil menggunakan HTTP 201.

### 5.11 Pilihan Program Kerja untuk Tautan Surat

**Endpoint:** `GET /api/surat-masuk/program-kerja-pilihan`

Tidak memerlukan parameter.

Perilaku:
- Mengambil program kerja yang belum dihapus.
- Data diurutkan berdasarkan tanggal mulai dan ID program secara menurun.
- Setiap pilihan memuat ID program kerja, nama program, tanggal mulai, dan nama bidang.

Bentuk respons sukses berupa array JSON:

```json
[
  {
    "id_program_kerja": 1,
    "nama_program": "Nama Program",
    "tanggal_mulai": "2026-01-01",
    "nama_bidang": "Nama Bidang"
  }
]
```

### 5.12 Menautkan Surat Masuk ke Program Kerja

**Endpoint:** `PUT /api/surat-masuk/{id}/program-kerja`

Parameter URL:

| Parameter | Tipe | Ketentuan |
|---|---|---|
| `id` | Integer | ID surat masuk |

Parameter body:

| Parameter | Tipe | Ketentuan |
|---|---|---|
| `id_program_kerja` | Integer | Wajib, bilangan bulat minimal 1 dan harus merujuk program kerja aktif |

Perilaku:
- Surat masuk harus tersedia.
- Program kerja harus tersedia dan belum dihapus.
- Nilai program kerja bebas yang tidak terdaftar ditolak.
- Jika surat sudah tertaut ke program yang sama, sistem mengembalikan pesan bahwa tautan sudah ada tanpa melakukan perubahan.
- Perubahan tautan dicatat di log.
- Melepas atau mengganti tautan tidak menghapus catatan surat.

Respons JSON sukses:

```json
{
  "pesan": "Data berhasil disimpan.",
  "id_surat_masuk": 1,
  "id_program_kerja": 2
}
```


Jika tautan berhasil dibuat atau diubah, pesan sukses adalah `Data berhasil disimpan.`. Jika surat sudah tertaut ke program yang sama, respons tetap berhasil dengan pesan `Surat sudah tertaut ke program kerja ini.` tanpa perubahan data.

Surat yang tidak ditemukan menghasilkan 404. Program kerja yang tidak tersedia menghasilkan validasi 422. Kegagalan penyimpanan menghasilkan HTTP 500 dengan pesan `Data gagal disimpan. Silakan coba lagi.` untuk request JSON.

### 5.13 Melepas Tautan Surat Masuk

**Endpoint:** `DELETE /api/surat-masuk/{id}/program-kerja`

Parameter URL:

| Parameter | Tipe | Ketentuan |
|---|---|---|
| `id` | Integer | ID surat masuk |

Tidak memerlukan parameter body.

Perilaku:
- Surat masuk harus tersedia.
- Sistem mengubah `id_program_kerja` menjadi `null`.
- Catatan surat masuk tidak dihapus.
- Jika surat belum tertaut, sistem mengembalikan pesan bahwa surat belum tertaut tanpa melakukan perubahan.
- Aktivitas pelepasan tautan dicatat di log.

Respons JSON sukses:

```json
{
  "pesan": "Tautan surat ke program kerja dilepas.",
  "id_surat_masuk": 1,
  "id_program_kerja": null
}
```

Jika surat belum tertaut, respons tetap berhasil dengan pesan `Surat belum tertaut ke program kerja.`. Jika surat tidak ditemukan, respons 404. Kegagalan penyimpanan menghasilkan HTTP 500 dengan pesan `Tautan belum bisa dilepas. Silakan coba lagi.` untuk request JSON.

## 6. Ringkasan Penanganan Error

| Kondisi | Perilaku |
|---|---|
| Validasi request gagal | Respons validasi Laravel; umumnya HTTP 422 untuk request JSON |
| Tidak terautentikasi | Ditangani middleware `auth` |
| Tidak memiliki hak akses | HTTP 403 |
| Data atau program tidak ditemukan | HTTP 404 |
| Kegagalan penyimpanan yang ditangani controller | HTTP 500 untuk request yang mengharapkan JSON |
| Penyimpanan berhasil membuat data baru | HTTP 201 pada endpoint yang menerapkan status tersebut |

Pesan error yang diberikan kepada pengguna tidak boleh memuat stack trace, query SQL, kata sandi, token, atau detail internal aplikasi.

## 7. Catatan Implementasi

1. Seluruh endpoint pada dokumen ini terdaftar pada route API dengan middleware `web`.
2. Endpoint laporan kegiatan dan tautan surat mendukung respons JSON serta perilaku redirect untuk request browser biasa.
3. Endpoint surat keputusan mengembalikan daftar dengan pembungkus properti `data`.
4. Endpoint pencarian keahlian dan laporan kegiatan menggunakan pagination.
5. Hak akses harus tetap diperiksa oleh middleware server.
6. Contoh nilai pada dokumentasi merupakan ilustrasi struktur respons, bukan data produksi.
7. Dokumentasi ini mengikuti implementasi controller dan route yang diperiksa. Perubahan implementasi harus diikuti pembaruan dokumen.

## 8. Pengujian

Jalankan pengujian aplikasi dengan:

```bash
php artisan test
```

Periksa daftar endpoint dan middleware dengan:

```bash
php artisan route:list --path=api -v
```

## 9. Riwayat Perubahan

| Perubahan | Keterangan |
|---|---|
| Sprint 3 | Dokumentasi 13 endpoint JSON berdasarkan route dan controller aplikasi |
