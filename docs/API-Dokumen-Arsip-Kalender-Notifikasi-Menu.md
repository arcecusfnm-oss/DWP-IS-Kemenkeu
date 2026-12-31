# API Dokumen, Arsip, Kalender, Notifikasi, dan Menu (T-179, B-119)

Diambil dari kode `main`. Semua rute memakai sesi login; tanpa sesi diarahkan ke halaman masuk (permintaan JSON mendapat 401). Permintaan ubah data wajib token CSRF (`X-CSRF-TOKEN`), tanpa token 419. Kunci pesan JSON: `pesan`.

## 1. Dokumen

| Metode | Rute | Akses | Keterangan |
|---|---|---|---|
| GET | `/dokumen` | semua peran | Halaman dokumen |
| GET | `/api/dokumen?cari=` | semua peran | Daftar dan cari judul |
| GET | `/dokumen/{id}/berkas` | semua peran | Buka berkas; tidak ada 404 |
| POST | `/admin/dokumen/{jenis}` | Admin | Unggah: `judul` (maks. 255), `berkas` |
| DELETE | `/admin/dokumen/{id}` | Admin | Hapus (soft delete) |

`{jenis}` dan format yang diterima: `ad_art` (PDF), `notulen` (PDF, DOCX), `kebijakan` (PDF, DOCX), `dokumentasi_lama` (JPG, PNG). Maksimal 5 MB, isi berkas diperiksa; tidak sah 422.

`cari` maksimal 100 karakter. Respons: `cari`, `total`, `pesan` ("Data tidak ditemukan" / "Belum ada dokumen" / null), `data[]` berisi `id_dokumen`, `jenis`, `label_jenis`, `judul`, `nama_file_asli`, `ukuran_file`, `nama_pengunggah`, `diunggah_pada`, `url_berkas`.

## 2. Arsip

| Metode | Rute | Akses | Keterangan |
|---|---|---|---|
| GET | `/admin/arsip-data-lama` | Admin | Halaman arsipkan |
| GET | `/admin/arsip-data-lama/ringkasan` | Admin | `batas_tanggal`, `jumlah_program_kerja`, `jumlah_laporan_kegiatan` |
| POST | `/admin/arsip-data-lama` | Admin | `jenis` opsional: `semua`, `program_kerja`, `laporan_kegiatan` |
| GET | `/admin/arsip-data` | Admin | Daftar data terarsip |
| GET | `/admin/arsip-data/{jenis}/{id}` | Admin | Detail data terarsip |

Respons arsipkan: `pesan`, `batas_tanggal`, `diarsipkan_pada`, `jumlah_program_kerja_diarsipkan`, `jumlah_laporan_diarsipkan`. Batas usia arsip 1 tahun (asumsi tim).

## 3. Kalender

| Metode | Rute | Akses |
|---|---|---|
| GET | `/kalender-acara` | semua peran |
| GET | `/api/kalender-acara?bulan=TTTT-BB` | semua peran |

Tanpa `bulan` memakai bulan berjalan. Respons: `bulan`, `bulan_sebelumnya`, `bulan_berikutnya`, `total`, `pesan`, `bidang[]` (`id_bidang`, `nama_bidang`, `warna`), `data[]` (`id_kegiatan`, `nama_kegiatan`, `tanggal_mulai`, `tanggal_selesai`, `deskripsi`, `tempat`, `id_program_kerja`, `nama_program`, `status_program`, `id_bidang`, `nama_bidang`, `warna`). Kegiatan terhapus dan program terarsip tidak ikut.

## 4. Notifikasi

Hanya notifikasi milik pengguna yang login.

| Metode | Rute | Keterangan |
|---|---|---|
| GET | `/notifikasi?status=` | `belum-dibaca` atau `sudah-dibaca`; 15 per halaman; `data`, `total` |
| GET | `/notifikasi/daftar` | Halaman daftar |
| GET | `/notifikasi/jumlah-belum-dibaca` | `jumlah_belum_dibaca` |
| PATCH | `/notifikasi/{id}/dibaca` | Milik orang lain 403, tidak ada 404 |

Pengingat dibuat oleh `php artisan notifikasi:agenda-harian [--tanggal=YYYY-MM-DD]`, dijadwalkan setiap hari pukul 07.00 waktu server (UTC, sama dengan 14.00 WIB). Tidak mengirim email atau WA.

## 5. Menu

Daftar menu dibentuk di server dari `config/menu.php`. Penyembunyian menu bukan pengaman; hak akses tetap diperiksa di rute.

| Menu | Peran yang memakai | Isi |
|---|---|---|
| `admin` | Admin, Penanggung Jawab | Dasbor, Kalender Acara, Struktur Organisasi, Kelola Akun, Kelola Anggota, Cari Keahlian, Kelola Bidang, Kelola Program Kerja, Riwayat Program Kerja, Laporan Kegiatan, Dokumen, Persuratan, Arsip Data Lama, Daftar Arsip Data, Dhawa Fest |
| `admin_penasihat` | Admin pada unit Penasihat | Dasbor, Struktur Organisasi, Cari Keahlian, Riwayat Program Kerja, Dhawa Fest |
| `bendahara` | Bendahara | Dasbor, Kalender Acara, Struktur Organisasi, Mata Anggaran, Anggaran, Pemasukan, Pengeluaran, Data Vendor, Alokasi Dana, Laporan Keuangan, Permintaan Dana, Dokumen, Dhawa Fest |
| `bidang` | Pimpinan Bidang, Anggota Bidang | Dasbor, Kalender Acara, Struktur Organisasi, Anggota Bidang, Cari Keahlian, Program Kerja, Anggaran, Program Bidang Lain, Kegiatan, Laporan Kegiatan, Laporan Realisasi, Laporan Bidang Lain, Dokumen, Permintaan Dana, Dhawa Fest |
| `penasihat` | Penasihat | Dasbor, Kalender Acara, Struktur Organisasi, Anggota Bidang, Program Kerja, Anggaran, Riwayat Program Kerja, Laporan Kegiatan, Alokasi Dana, Dokumen, Dhawa Fest |

Sebagian item pada menu bidang tampil nonaktif sesuai peran.

| Metode | Rute | Akses saat ini |
|---|---|---|
| GET | `/dhawa-fest` | semua peran (halaman "Under Construction") |

## 6. Hak akses per peran

L = lihat, U = ubah/tambah, - = ditolak (403). PJ = Penanggung Jawab, PB = Pimpinan Bidang, AB = Anggota Bidang.

| Fitur | Admin | PJ | PB | AB | Bendahara | Penasihat |
|---|---|---|---|---|---|---|
| Dokumen | L, U | L | L | L | L | L |
| Arsip data | L, U | - | - | - | - | - |
| Kalender acara | L | L | L | L | L | L |
| Notifikasi (milik sendiri) | L, U | L, U | L, U | L, U | L, U | L, U |
| Rekap semester | L | - | - | - | - | L |
| Pemasukan, pengeluaran, vendor | - | - | - | - | L, U | - |
| Bukti transaksi | - | - | - | - | L, U | L |
| Laporan realisasi | L (API) | - | - | L, U (bidang sendiri) | - | L (API) |
| Transaksi per program kerja | L | - | L (bidang sendiri) | L (bidang sendiri) | L | L |

## 7. Catatan yang belum selesai (saat dokumen ditulis)

- Dhawa Fest: keputusan PO hanya Pimpinan dan Anggota Bidang Ekonomi (peran lain 403). Belum diterapkan; perlu konfirmasi klien.
- Halaman `/dhawa-fest` merender empat tata letak sekaligus.
- Penanggung Jawab mendapat menu Admin, padahal sebagian besar tautannya ditolak 403.
