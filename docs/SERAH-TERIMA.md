# Sesi Serah Terima dan Pelatihan Singkat (T-075)

Panduan untuk tim saat gladi (T-078) dan sesi serah terima.

- **Disusun oleh:** Novi Dwi Aryani (Product Owner + Developer)
- **Status fitur per:** 3 Januari 2027. **Perbarui kolom Status sebelum gladi.**
- **Jadwal dan penerima:** belum ditentukan (pertanyaan 43).

---

## 1. Susunan sesi (usulan, 90 menit)

| Menit | Isi | Pembawa |
|---|---|---|
| 0–5 | Pembukaan, cakupan yang diserahkan, dan batasnya | Novi |
| 5–45 | Demo alur utama (bagian 4) | Tim |
| 45–65 | Pelatihan singkat per peran (bagian 5) | Tim |
| 65–75 | Pemasangan, penjadwal, dan cadangan (untuk tim teknis) | Tim |
| 75–90 | Pertanyaan (bagian 6), penyerahan (bagian 7), langkah berikutnya | Novi |

Pembawa bertuliskan "Tim" dibagi saat gladi.

---

## 2. Persiapan

- [ ] Server percobaan berjalan lewat HTTPS (T-046, T-045)
- [ ] Migration dan seeder selesai tanpa galat
- [ ] Data demo terisi (T-076)
- [ ] Penjadwal aktif (T-042)
- [ ] Smoke test lolos (T-068) dan cadangan sudah dicek (T-069)
- [ ] Akun tiap peran sudah dicoba masuk, di profil browser terpisah
- [ ] Satu ponsel atau emulator untuk menunjukkan tampilan ponsel
- [ ] Rekaman demo cadangan bila koneksi bermasalah

Jangan menjalankan `php artisan test` atau `migrate:fresh` pada basis data demo.

---

## 3. Akun uji per peran

**Hanya untuk lingkungan uji dan demo.** Server klien tidak boleh berisi akun contoh.

Kata sandi mengikuti `SEED_ADMIN_PASSWORD` (Admin) dan `SEED_USER_PASSWORD` (lainnya) di `.env` server. Diberikan tim saat sesi; **jangan ditulis di dokumen atau ditampilkan di layar**.

| Nama pengguna | Peran | Bidang | Dipakai untuk |
|---|---|---|---|
| `admin` | Admin | Sekretariat | Akun, bidang, anggota, persetujuan, surat, arsip |
| `pimpinan` | Pimpinan Bidang (Ketua Bidang) | Ekonomi | Program kerja, kegiatan, laporan, permintaan dana |
| `anggota` | Anggota Bidang | Pendidikan | Dasbor bidang, laporan realisasi |
| `bendahara` | Bendahara | Bendahara | Keuangan |
| `penanggungjawab` | Penanggung Jawab (Wakil Ketua) | Sekretariat | Tampilan pemantau bidang |
| `penasihat` | Penasihat | – | Tampilan pemantau |
| `nonaktif` | Anggota Bidang (nonaktif) | Sosial Budaya | Menunjukkan akun nonaktif ditolak |

- [ ] **Ketua DWP** tidak dibuat seeder. Buat satu akun lewat Admin → Kelola Akun sebelum gladi.

---

## 4. Alur demo

Status: ✅ halamannya ada di `main`, ⏳ belum, 🔍 perlu dicek saat gladi.

| No | Akun | Yang ditunjukkan | Status |
|---|---|---|---|
| 1 | Semua | Masuk, dasbor sesuai peran, menu berbeda per peran | ✅ |
| 2 | Admin | Buat akun anggota, cek otomatis masuk data anggota dan struktur organisasi | ✅ |
| 3 | Pimpinan | Ajukan program kerja | ✅ |
| 4 | Admin | Catat empat keputusan berurutan: Verifikasi Admin, Ketua Bidang, Wakil Ketua, Ketua DWP | ✅ |
| 5 | Pimpinan | Tambah kegiatan, lalu tampil di Kalender Acara dan dasbor | ✅ |
| 6 | Pimpinan, Admin | Isi dan periksa laporan kegiatan, unduh PDF | ✅ |
| 7 | Anggota | Laporan realisasi dengan foto | ✅ |
| 8 | Pimpinan, Bendahara | Ajukan permintaan dana, lalu diproses Bendahara | ✅ |
| 9 | Bendahara | Pemasukan, pengeluaran, posting, anggaran, alokasi dana | ✅ |
| 10 | Bendahara | Laporan keuangan dan unduh PDF | ✅ |
| 11 | Bendahara | Rekap rekonsiliasi (halaman: T-016) | ⏳ |
| 12 | Bendahara | Anggaran dibanding realisasi (halaman: T-023) | ⏳ |
| 13 | Pimpinan | Kartu ringkasan bidang di dasbor (T-009) | ⏳ |
| 14 | Admin | Surat masuk, surat keluar, Surat Keputusan | ✅ |
| 15 | Admin, Penasihat | Dokumen: unggah, cari, lihat | ✅ |
| 16 | Admin | Arsipkan data lama, lalu buka arsip | ✅ |
| 17 | Semua | Notifikasi dan pengingat | ✅ |
| 18 | Salah satu | Dipakai di ponsel 375 px | 🔍 |

Catatan:

- Fitur berstatus ⏳ **tidak didemokan** dan tidak disebut selesai.
- Langkah 16 tidak bisa dibatalkan dari aplikasi. Bila sudah dipakai saat gladi, siapkan data lama yang baru.
- Dhawa Fest hanya halaman placeholder dan tidak termasuk cakupan.

---

## 5. Pelatihan singkat per peran

Peserta mencoba sendiri; tim hanya mendampingi.

| Peran | Latihan |
|---|---|
| Admin | Buat akun, reset kata sandi, catat surat masuk, periksa laporan, catat keputusan program kerja |
| Ketua dan Anggota Bidang | Ajukan program kerja, tambah kegiatan, isi laporan, ajukan permintaan dana |
| Bendahara | Catat dan posting pemasukan serta pengeluaran, proses permintaan dana, unduh laporan keuangan |
| Penasihat, Ketua DWP, Wakil Ketua | Lihat program kerja, laporan, dan kalender (tanpa mengubah data) |

Panduan pengguna per peran: T-072.

---

## 6. Daftar pertanyaan

Nomor mengikuti sheet **Risiko** pada Excel Sprint Planning. Hapus yang sudah dijawab klien sebelum sesi.

### 6.1 Serah terima (ditanyakan lebih dulu)

| No | Pertanyaan | Jawaban |
|---|---|---|
| 43 | Siapa penerima serah terima (nama dan jabatan), kapan jadwalnya, dan apakah perlu pelatihan per peran? | |
| 35 | Kapan tim teknis klien bisa dihubungi, dan apa versi PHP, database, serta web servernya? | |
| 44 | Apakah server klien tersedia sebelum akhir Sprint 6? Bila tidak, apakah hosting percobaan tim cukup? | |
| 45 | Akun Admin awal memakai kata sandi sementara yang wajib diganti dan diserahkan langsung ke penerima. Sesuai? | |
| 46 | Siapa yang bertanggung jawab atas cadangan berkala dan pemeliharaan, dan bagaimana masalah dilaporkan? | |
| 47 | Panduan pengguna berupa PDF dengan tangkapan layar. Cukup, atau perlu video? | |
| 42 | Siapa kontak untuk pertanyaan cepat setelah serah terima? | |

### 6.2 Fitur Sprint 6

| No | Pertanyaan | Jawaban |
|---|---|---|
| 36 | Rekonsiliasi = pemasukan, pengeluaran, dan selisih per program kerja, bukan pencocokan rekening koran. Sesuai? | |
| 37 | Apakah PDF laporan keuangan perlu kop, periode, dan tanda tangan Ketua? | |
| 38 | Anggaran dibandingkan realisasi per program kerja; yang melebihi hanya diberi tanda. Sesuai? | |
| 39 | Apa yang perlu tampil di dasbor Bendahara dan Penasihat selain acara, kegiatan, dan menu? | |
| 40 | Browser apa yang dipakai pengguna? | |

### 6.3 Pertanyaan sprint sebelumnya

Yang belum dijawab klien ada di [PANDUAN-DEMO-SPRINT5.md](PANDUAN-DEMO-SPRINT5.md) bagian 6. Sebagian sudah berubah karena revisi (misalnya alur persetujuan program kerja dan peran Wakil Ketua), jadi cek dulu sebelum ditanyakan.

---

## 7. Yang diserahkan

| Barang | Sumber | Sudah |
|---|---|---|
| Kode sumber dan akses repositori, tag rilis 1.0 | T-077 | [ ] |
| Panduan instalasi dan serah terima | T-047 | [ ] |
| Panduan pengguna per peran | T-072 | [ ] |
| Dokumentasi API dan tabel hak akses | T-071 | [ ] |
| Ringkasan akhir proyek dan rencana pemeliharaan | T-073, T-074 | [ ] |
| Prosedur cadangan dan pemulihan | T-044 | [ ] |
| Akun Admin awal (diserahkan langsung, bukan lewat dokumen) | T-039 | [ ] |
