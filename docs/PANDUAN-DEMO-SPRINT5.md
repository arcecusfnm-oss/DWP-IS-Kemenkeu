# Panduan Demo dan Daftar Asumsi: Sprint 5 (T-180)

Dokumen ini dipakai tim saat gladi demo (T-183) dan Sprint Review. Bagian 1 sampai 5 adalah panduan demo. Bagian 6 adalah daftar asumsi yang perlu dijawab klien.

- **Sprint Review:** Jumat, 1 Januari 2027 (1 jam)
- **Disusun oleh:** Novi Dwi Aryani (Product Owner + Developer)
- **Status fitur per:** 25 Desember 2026. **Perbarui kolom Status di bagian 3 sebelum gladi demo.**

**Sprint Goal:** pengguna dapat melengkapi pelaporan dan pemantauan kegiatan, Bendahara mengelola anggaran, vendor, dan alokasi dana, Admin menyimpan dokumen dan arsip, dan semua peran dibantu kalender, notifikasi, serta menu sesuai peran.

---

## 1. Pembagian waktu

| Menit | Isi |
|---|---|
| 0–5 | Pembukaan, Sprint Goal, dan batas cakupan |
| 5–40 | Demo empat alur (bagian 3) |
| 40–55 | Pertanyaan prioritas untuk klien (bagian 6.1) dan umpan balik |
| 55–60 | Ringkasan jawaban dan langkah berikutnya |

---

## 2. Persiapan sebelum demo

### 2.1 Lingkungan

1. Ambil `main` terbaru, lalu jalankan `php artisan migrate` dan `php artisan db:seed`.
2. Pastikan `DB_DATABASE` di `.env` **bukan** `dwp_is_kemenkeu_test`. Bila sama dengan database test, `php artisan test` akan mengosongkan data demo.
3. Jangan menjalankan `php artisan test` atau `migrate:fresh` di lingkungan demo setelah data disiapkan.
4. Pastikan cadangan basis data sudah dicek (T-175) dan smoke test lolos (T-174).
5. Siapkan rekaman demo cadangan bila koneksi atau lingkungan uji bermasalah.

### 2.2 Akun

Akun berikut dibuat oleh seeder. Kata sandi mengikuti `SEED_ADMIN_PASSWORD` dan `SEED_USER_PASSWORD` di `.env`; **jangan ditulis di dokumen atau ditampilkan di layar**.

| Nama pengguna | Peran | Bidang |
|---|---|---|
| `admin` | Admin | Sekretariat |
| `bendahara` | Bendahara | Bendahara |
| `pimpinan` | Pimpinan Bidang | Ekonomi |
| `anggota` | Anggota Bidang | Pendidikan |
| `penasihat` | Penasihat | – |

Buka tiap akun di profil browser yang berbeda agar tidak perlu keluar masuk saat demo.

### 2.3 Data uji (T-182)

| Data | Dipakai untuk |
|---|---|
| Templat laporan sudah dibuat Admin | Mengisi laporan kegiatan |
| Minimal 2 program kerja **Disetujui** dari bidang berbeda, masing-masing dengan kegiatan bulan ini | Kalender, anggaran, laporan |
| 1 kegiatan tepat 2 bulan dan 1 kegiatan tepat 1 bulan setelah tanggal demo | Notifikasi pengingat |
| 1 kegiatan yang sudah lewat dan belum ada laporannya | Kegiatan belum dilaporkan, pengingat laporan |
| Laporan berstatus Diperiksa pada kedua semester | Rekap semester |
| 1 program kerja dan 1 laporan bertanggal lebih dari 1 tahun lalu | Arsip |
| 1 transaksi pengeluaran yang belum diposting | Tautan program kerja, bukti transaksi |

### 2.4 Berkas

Siapkan di satu folder: 1 PDF asli, 1 DOCX asli, 1 foto JPG, dan 1 berkas `.txt` yang namanya diubah menjadi `.pdf` untuk menunjukkan penolakan berkas palsu. Gunakan berkas contoh, bukan dokumen asli klien.

---

## 3. Alur demo

Status: ✅ halamannya sudah bisa didemokan, ⏳ belum selesai.

### Alur 1: Pelaporan kegiatan (10 menit)

| Langkah | Akun | Yang ditunjukkan | PBI | Status |
|---|---|---|---|---|
| 1 | Admin | Pilih tahun dan semester, rekap laporan tampil | B-076 | ⏳ |
| 2 | Admin | Unduh rekap dalam PDF, isinya sama dengan layar | B-077 | ⏳ |
| 3 | Penasihat | Rekap yang sama dalam mode baca | B-078 | ⏳ |
| 4 | Admin | Daftar kegiatan yang sudah lewat dan belum dilaporkan | B-075 | ⏳ |
| 5 | Anggota Bidang | Isi laporan realisasi beserta foto | B-084 | ⏳ |
| 6 | Anggota Bidang | Tautkan laporan kegiatan ke laporan realisasi | B-085 | ⏳ |
| 7 | Anggota Bidang | Unduh laporan bidang sendiri dalam PDF | B-079 | ⏳ |

### Alur 2: Keuangan (10 menit)

| Langkah | Akun | Yang ditunjukkan | PBI | Status |
|---|---|---|---|---|
| 1 | Bendahara | **Anggaran:** buat anggaran, lihat daftar dan total per tahun | B-099 | ✅ |
| 2 | Bendahara | **Ubah** nominal, lalu buka **Riwayat**: nilai lama, nilai baru, tanggal, pengubah | B-100 | ✅ (setelah PR T-109 di-merge) |
| 3 | Pimpinan Bidang | Hanya melihat anggaran bidangnya, tanpa tombol Ubah | B-099 | ✅ |
| 4 | Bendahara | **Data Vendor:** tambah vendor, coba nama yang sama (ditolak) | B-097 | ✅ |
| 5 | Bendahara | Ubah vendor | B-098 | ⏳ |
| 6 | Bendahara | **Alokasi Dana:** catat alokasi, total per bidang ikut berubah | B-102, B-103 | ✅ |
| 7 | Bendahara | Tautkan transaksi ke program kerja | B-104 | ⏳ |
| 8 | Bendahara | Unggah bukti transaksi | B-094 | ⏳ |
| 9 | Anggota Bidang | Unggah lampiran permintaan dana | B-088 | ⏳ |
| 10 | Bendahara | Cari transaksi, kata kunci tanpa hasil menampilkan pesan | B-095 | ⏳ |

### Alur 3: Dokumen dan arsip (8 menit)

| Langkah | Akun | Yang ditunjukkan | PBI | Status |
|---|---|---|---|---|
| 1 | Admin | **Dokumen:** unggah AD/ART (PDF), lalu coba berkas palsu (ditolak) | B-107 | ✅ |
| 2 | Admin | Unggah Dokumen Kebijakan (PDF atau DOCX) | B-110 | ✅ |
| 3 | Penasihat | Cari dokumen; tidak ada formulir unggah | B-108 | ✅ |
| 4 | Admin | Unggah Notulen Rapat | B-109 | ⏳ |
| 5 | Admin | Hapus dokumen dengan konfirmasi | B-111 | ⏳ |
| 6 | Admin | Unggah dokumentasi lama terpilih | B-112 | ⏳ |
| 7 | Admin | **Arsip Data Lama:** lihat jumlah, arsipkan, daftar biasa berubah, riwayat tetap ada | B-105 | ✅ |
| 8 | Admin | Buka arsip dalam mode baca | B-106 | ⏳ |

> Langkah 7 mengarsipkan **semua** data yang lebih dari 1 tahun dan tidak ada tombol untuk mengembalikannya. Jalankan sekali saja saat demo. Bila sudah dipakai saat gladi, siapkan data lama yang baru.

### Alur 4: Kalender, notifikasi, dan menu (7 menit)

| Langkah | Akun | Yang ditunjukkan | PBI | Status |
|---|---|---|---|---|
| 1 | Penasihat | **Kalender Acara:** pindah bulan, warna per bidang, ketuk acara untuk detail | B-113 | ✅ |
| 2 | Admin | Lonceng notifikasi: pengingat 2 bulan dan 1 bulan sebelum kegiatan | B-114 | ⏳ |
| 3 | Admin | Tandai notifikasi sudah dibaca, angka lonceng berkurang | B-116 | ⏳ |
| 4 | Anggota Bidang | Pengingat laporan dan sisa hari menuju batas 14 hari | B-115 | ⏳ |
| 5 | Semua | Menu berbeda sesuai peran, halaman Dhawa Fest sebagai placeholder | B-119 | ⏳ |

Notifikasi agenda berjalan otomatis setiap hari. Untuk demo, perintahnya dapat dijalankan manual dengan tanggal simulasi:

```bash
php artisan notifikasi:agenda-harian --tanggal=2027-01-01
```

---

## 4. Bila ada fitur yang belum selesai

- Fitur berstatus ⏳ **tidak didemokan** dan tidak disebut selesai. Sampaikan apa adanya beserta rencananya.
- Fitur yang baru ada endpoint tanpa halaman dihitung belum selesai.
- Bila lingkungan uji bermasalah, putar rekaman demo cadangan.

---

## 5. Batas cakupan yang perlu disampaikan di awal

Hal berikut ada di Proposal Keuangan tetapi **tidak ada di user story**, sehingga tidak termasuk kontrak:

- buku kas bidang atau cash advance
- arus kas bulanan dan saldo awal rekening
- persetujuan laporan oleh Ketua
- unggah mutasi bank dan tutup buku bulanan
- unduhan Excel

Fungsi khusus Dhawa Fest (transaksi bazar, sewa stan, donatur, dan laporannya) juga di luar cakupan. Yang tersedia hanya halaman placeholder.

---

## 6. Daftar asumsi dan pertanyaan untuk klien

Nomor mengikuti sheet **Risiko** pada Excel Sprint Planning. Nomor 10 (nama sistem) sudah terjawab, jadi tidak dicantumkan. Tulis jawaban di kolom terakhir saat Sprint Review, lalu catat tindak lanjutnya di Trello.

### 6.1 Ditanyakan lebih dulu

Bila jawabannya berbeda dari asumsi, bagian ini paling banyak mengubah pekerjaan.

| No | Yang dipakai sekarang | Pertanyaan | Dijawab oleh | Jawaban |
|---|---|---|---|---|
| 41 | Fitur Proposal Keuangan di luar user story tidak dibuat (bagian 5) | Apakah batas cakupan ini disetujui? | Bu Sri, Bendahara | |
| 17 | Anggaran diisi terpisah oleh Bendahara per tahun, bidang, program kerja, dan mata anggaran | Apakah angkanya diisi terpisah atau diambil dari anggaran program kerja yang disetujui? | Bendahara, Bu Sri | |
| 14 | Laporan realisasi berisi penjelasan singkat dan foto | Apakah perlu angka realisasi biaya atau nota? Adakah contoh templatnya? | Bu Sri, Bendahara | |
| 20 | Data lebih dari 1 tahun, hanya program kerja dan laporan, dijalankan manual oleh Admin | Berapa batas usia arsip yang diinginkan? | Bu Sri, Admin | |
| 27 | Dhawa Fest hanya halaman placeholder. Tim sedang mengusulkan menunya tampil untuk Bidang Ekonomi saja; asumsi awal untuk semua peran | Benarkah tidak dikerjakan semester ini? Siapa yang perlu melihat menunya? | Bu Sri | |
| 4 | Mata anggaran contoh: Donasi dan Biaya Operasional. Rekening memakai 11 nama dari proposal, termasuk DhawaFest IN dan OUT | Bagaimana daftar mata anggaran yang resmi? Apakah kedua rekening Dhawa Fest tetap ditampilkan? | Bendahara | |

### 6.2 Fitur Sprint 5 lainnya

| No | Yang dipakai sekarang | Pertanyaan | Dijawab oleh | Jawaban |
|---|---|---|---|---|
| 11 | Semester 1 Januari–Juni, semester 2 Juli–Desember | Apakah pembagiannya sesuai? Kolom apa yang perlu tampil, dan apakah laporan Terkirim ikut atau hanya yang sudah Diperiksa? | Bu Sri | |
| 12 | Laporan Draf dihitung belum punya laporan | Apakah sesuai? | Bu Sri | |
| 13 | PDF tanpa kop. Foto ikut pada laporan kegiatan, tidak pada rekap | Apakah perlu kop surat atau format baku? | Bu Sri | |
| 15 | Lampiran, bukti, dan dokumen maksimal 5 MB. Lampiran dan bukti opsional | Apakah ukurannya cukup? Apakah ada yang harus wajib? | Bendahara | |
| 9 | Foto dokumentasi maksimal 5 MB per foto | Apakah cukup? | Bu Sri | |
| 16 | Vendor berisi nama dan kontak, opsional saat mencatat pengeluaran | Apakah sesuai? | Bendahara | |
| 18 | Alokasi dana: tanggal, rekening asal, bidang tujuan, nominal, keterangan, tanpa buku kas bidang | Apakah versi sederhana ini cukup? | Bendahara, Bu Sri | |
| 19 | Satu transaksi ditautkan ke satu program kerja, opsional | Apakah sesuai? | Bendahara | |
| 21 | Hanya Admin yang mengunggah dokumen, semua peran dapat melihat. Dokumen yang dihapus hanya ditandai | Apakah sesuai? Boleh kami minta salinan AD/ART? | Bu Sri | |
| 22 | Admin memilih foto lama yang diunggah, foto lengkap tetap di hard disk eksternal | Apakah sesuai? | Bu Sri | |
| 23 | Isi kalender dari kegiatan program kerja, warna per bidang | Apakah rapat pengurus juga perlu tampil? | Bu Sri | |
| 24 | Pengingat agenda diterima Admin serta Pimpinan dan Anggota Bidang pemilik kegiatan | Apakah penerimanya sesuai? | Bu Sri | |
| 25 | Pengingat laporan pada hari ke-7, batas hari ke-14, diterima bidang pemilik | Apakah penerimanya sesuai? | Bu Sri | |
| 26 | Menu hanya berisi halaman sesuai peran, maksimal 2 klik dari dasbor | Apakah sesuai? | Bu Sri | |

### 6.3 Belum terjawab dari sprint sebelumnya

| No | Yang dipakai sekarang | Pertanyaan | Dijawab oleh | Jawaban |
|---|---|---|---|---|
| 1 | Laporan keuangan: pemasukan, pengeluaran, saldo, rincian per rekening, dan dana dicairkan terpisah | Apakah isinya cukup? | Bendahara | |
| 2 | Dana yang dicairkan belum dihitung sebagai pengeluaran; dicatat manual oleh Bendahara | Apakah setuju? | Bendahara | |
| 3 | Permintaan dana diproses akun Bendahara | Siapa PIC yang menyetujui nota pada proposal? | Bendahara | |
| 5 | Pemasukan lama dianggap Lunas; Belum Lunas tidak dapat diposting | Apakah setuju? | Bendahara | |
| 6 | Nomor nota diketik manual dan harus unik | Apakah perlu dibuat otomatis? | Bendahara | |
| 7 | Permintaan dana hanya untuk kegiatan dari program kerja yang Disetujui | Apakah sesuai? | Bu Sri | |
| 8 | Pimpinan Bidang ikut mengisi laporan; pemeriksanya Admin | Apakah sesuai? | Bu Sri | |
| 28 | Berkas surat diunggah sebagai PDF ke sistem, disposisi teks bebas | Apakah sesuai? Bagaimana format nomor surat keluar? | Bu Sri, Sekretariat | |
| 29 | Program kerja disetujui oleh Admin | Siapa yang berhak menyetujui, karena templat memuat tiga tanda tangan? | Bu Sri | |
| 30 | Program dan kegiatan dihapus oleh bidang pemilik; program Disetujui tidak dapat dihapus | Apakah sesuai? | Bu Sri | |
| 31 | SK dicatat dan dilihat Admin | Apakah sesuai? | Bu Sri | |
| 32 | Impor anggota memakai aturan tim untuk nama ganda dan ukuran berkas | Bagaimana perlakuan nama yang sudah ada? | Bu Sri, Sekretariat | |
| 33 | Satu ketua dan satu wakil per bidang; bagan diambil dari data bidang dan akun | Apakah sesuai? | Bu Sri | |
| 34 | Aturan PJ sistem mengikuti B-024 | Apakah satu orang bisa menjadi PJ di 2 bidang? Apa hubungannya dengan Wakil Ketua? | Bu Sri | |

### 6.4 Untuk persiapan Sprint 6

| No | Yang dipakai sekarang | Pertanyaan | Dijawab oleh | Jawaban |
|---|---|---|---|---|
| 35 | Belum ada spesifikasi server | Kapan tim teknis dapat dihubungi, dan apa versi PHP, database, serta web servernya? | Bu Sri | |
| 36 | Rekonsiliasi = pemasukan, pengeluaran, dan selisih per program kerja (US-182) | Apakah ini yang dimaksud, atau pencocokan dengan rekening koran? | Bendahara | |
| 37 | Laporan keuangan diunduh sebagai PDF tanpa kop | Apakah perlu kop, periode, dan tanda tangan Ketua? | Bendahara | |
| 38 | Anggaran dibandingkan dengan realisasi per program kerja, melebihi anggaran hanya diberi peringatan | Apakah setuju? | Bendahara | |
| 39 | Isi dasbor mengikuti US-011 dan US-117 | Apa yang perlu tampil di dasbor Bendahara dan Penasihat? | Bu Sri, Bendahara | |
| 40 | Tampilan responsif, diuji di Chrome terbaru | Browser apa yang dipakai pengguna? | Bu Sri | |
