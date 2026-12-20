# Bukti Smoke Test Lingkungan Uji — Sprint 4 (T-175)

Dokumen ini menjadi bukti pemenuhan **Definition of Done butir 15** untuk tugas **T-175** (lintas PBI, tercantum di Lembar Tugas `B-023`).

- **Tanggal uji:** 20 Desember 2026 (console: 22:04–22:25 WIB)
- **Penguji / Pemilik tugas:** Novi Dwi Aryani (Product Owner + Developer)
- **Lingkungan uji:** Laravel Herd lokal (Windows), `https://dwp-is-kemenkeu.test`
- **Basis kode:** repositori `arcecusfnm-oss/DWP-IS-Kemenkeu`, branch `main` (perubahan terakhir yang diverifikasi: `78e694e`, dilanjutkan pembaruan README `8b1a655`)
- **Keputusan:** **LOLOS DENGAN CATATAN** (tidak ditemukan kegagalan pada pemeriksaan konfigurasi, migrasi, seeder, BOM, log, kontrol akses per peran, dan pemuatan foto dokumentasi; terdapat temuan lingkungan non-blokir yang perlu ditindaklanjuti setelah Sprint Review)

---

## 1. Pemeriksaan PowerShell (`smoke-t175.ps1`)

- **Hasil:** **40 LULUS, 0 GAGAL, 8 PERINGATAN**
- **Komponen yang lolos:** versi PHP dan ekstensi, status migrasi (`migrate:status`), jumlah baris seeder dan akun uji, izin tulis direktori penyimpanan (`storage`), pemindaian byte mentah UTF-8 BOM pada **369 berkas PHP** (bersih; pasca-perbaikan `routes/web.php` di PR #282 / commit `a237d61` & `db832d7`), status git, dan pendaftaran route modul Sprint 4.
- **Peringatan yang tercatat (sebagian besar wajar untuk lokal, perlu dibedakan di server klien):**
  - `DB_DATABASE` di `.env` lokal bernilai `dwp_is_kemenkeu_test` (sama dengan `phpunit.xml` tanpa `force="true"`). Menjalankan `php artisan test` berisiko menghapus data aplikasi/demo karena berkas test memakai `RefreshDatabase`.
  - Terdapat 6 berkas di folder foto dokumentasi sementara database hanya mencatat 2 baris foto (indikasi berkas lama yatim akibat reset database sebelumnya).
  - `NAMA_SISTEM` tidak disetel di `.env` (aplikasi menggunakan nilai bawaan `"DWP-IS Kemenkeu"`).
  - `APP_DEBUG=true`, `LOG_LEVEL=debug`, dan `DB_PASSWORD` kosong (wajar di Herd lokal; wajib diperketat di server klien/produksi).

> Catatan keamanan: tidak ada nilai kata sandi, `APP_KEY`, maupun token yang dicetak atau disimpan pada dokumen ini.

---

## 2. Pemeriksaan Log (`storage/logs/*.log`)

- **Error kanal `testing`:** 176 entri `testing.ERROR` berasal dari eksekusi pengujian otomatis (19 Desember 2026).
- **Error kanal `local` sejak 7 Desember 2026 (24 entri):**
  - 15 entri merupakan `ParseErrorException` dari salah ketik perintah Laravel Tinker (terakhir 20 Desember 2026 pukul 13:40).
  - 8–9 Desember 2026: error pengembangan (`QueryException`, `ReflectionException`, `FatalError`).
  - 15 Desember 2026: `ViewCompilationException` dan `QueryException` kode 2002 (MySQL sempat mati).
  - Tidak ada error baru dari aplikasi setelah 18 Desember 2026 (selain perintah Tinker).
- **Pengecekan kebocoran data sensitif:**
  - 2 baris berpola hash bcrypt berasal dari pesan error SQL lama sebelum Sprint 4 (6 November 2026 dan 18 November 2026). Bukan kata sandi mentah; berkas `*.log` sudah di-`.gitignore` dan tidak boleh dibagikan ke luar tim.
  - Sebaran pola `*token*` pada log: `VerifyCsrfToken` (176), `parseToken` (2), `token` (2). Tidak ditemukan nilai token yang tercetak.
  - Kemunculan kata `password` / `kata_sandi` berasal dari kanal `testing` (nama kolom/pesan validasi pengujian).

---

## 3. Smoke Test Console Browser (`smoke-t175-console.js`)

Seluruh permintaan bersifat **GET (*read-only*)** dan tidak mengubah data. Skrip memvalidasi deteksi peran otomatis, status HTTP `200`/`403`/`401` atau redirect `/login`, ketiadaan BOM UTF-8 pada awal respons, validitas JSON API, pengecekan string `"Bidang tidak ditemukan"` pada HTML terlihat halaman bidang, serta pemuatan foto dokumentasi (magic bytes JPEG/PNG, `content-type`, dan `Image.onload`).

**Ringkasan seluruh sesi:** **250 LULUS, 0 GAGAL, 0 PERINGATAN, 6 SKIP/BELUM** (3 `DILEWATI`, 3 `BELUM TERUJI`)

| Peran Terdeteksi | Waktu (WIB) | Lulus | Gagal | Peringatan | Skip/Belum | Catatan Hasil |
|---|---|---:|---:|---:|---:|---|
| Penasihat | 22:04:27 | 29 | 0 | 0 | 0 | `/bidang/1–3` HTTP 200 (string hanya di `<script>`); `laporan 7` foto 1 (JPEG) & foto 2 (PNG) termuat |
| Admin | 22:05:27 | 30 | 0 | 0 | 0 | `/bidang/1–3` HTTP 200 (string hanya di `<script>`); `laporan 7` foto 1 (JPEG) & foto 2 (PNG) termuat (foto 1 tercek 2x karena dibaca dari 2 endpoint sumber) |
| Penanggung Jawab | 22:13:57 | 27 | 0 | 0 | 1 | `/bidang/1–3` HTTP 200 (string hanya di `<script>`); foto `DILEWATI` (peran tidak punya daftar laporan) |
| Pimpinan Bidang | 22:14:35 | 27 | 0 | 0 | 1 | `/bidang/1–3` HTTP 200; `/api/laporan-kegiatan/formulir` HTTP 200; foto `BELUM TERUJI` (tidak ada laporan berfoto yang terlihat) |
| Anggota Bidang (sesi 1) | 22:16:44 | 29 | 0 | 0 | 0 | `/bidang/1–3` HTTP 200; `/api/laporan-kegiatan/formulir` HTTP 200; `laporan 7` foto 1 (JPEG) & foto 2 (PNG) termuat |
| Anggota Bidang (sesi 2) | 22:19:27 | 27 | 0 | 0 | 1 | `/bidang/1–3` HTTP 200; `/api/laporan-kegiatan/formulir` HTTP 200; foto `BELUM TERUJI` (tidak ada laporan berfoto yang terlihat) |
| Anggota Bidang (sesi 3) | 22:21:55 | 27 | 0 | 0 | 1 | `/bidang/1–3` HTTP 200; `/api/laporan-kegiatan/formulir` HTTP 200; foto `BELUM TERUJI` (tidak ada laporan berfoto yang terlihat) |
| Bendahara | 22:25:04 | 27 | 0 | 0 | 1 | `/bidang/1–3` HTTP 200 (string hanya di `<script>`); foto `DILEWATI` (peran tidak punya daftar laporan) |
| Tamu (tanpa login) | 22:25:36 | 27 | 0 | 0 | 1 | Semua API HTTP 401 & halaman diarahkan ke `/login`; foto `DILEWATI` |

### Bukti Pemuatan Foto Dokumentasi

| Objek | Status | Content-Type | Ukuran | Byte Awal | Termuat (`Image.onload`) | BOM |
|---|---|---|---:|---|---|---|
| `laporan 7`, foto 1 | 200 | `image/jpeg` | 3812 byte | `ff d8 ff e0` | `true` | Tidak ada |
| `laporan 7`, foto 2 | 200 | `image/png` | 5358 byte | `89 50 4e 47` | `true` | Tidak ada |

---

## 4. Batasan & Celah Bukti

1. **Hanya menguji permintaan GET (*read-only*):** operasi tulis (`POST`/`PUT`/`PATCH`/`DELETE`) seperti unggah foto, kirim laporan, pengajuan/verifikasi/pembayaran permintaan dana, dan posting transaksi tidak diuji ulang di T-175 (tercakup pengujian fitur/UAT dan regresi `T-183` / gladi `T-185`).
2. **Pengujian foto pada Pimpinan Bidang & 2 akun Anggota Bidang lain (`BELUM TERUJI`):** ketiga sesi tersebut tidak melihat laporan berfoto saat pengujian. Perlu dipastikan saat persiapan data demo (`T-184`) / gladi (`T-185`) bila akun tersebut memang perlu menampilkan laporan berfoto.
3. **Verifikasi visual JavaScript `/bidang/1–3`:** skrip memeriksa HTML statis sebelum JavaScript berjalan (string `"Bidang tidak ditemukan"` hanya ditemukan di `<script>`). Pastikan tampilan akhir ketiga halaman bidang terbuka normal saat gladi demo (`T-185`).
4. **Akun `nonaktif`:** tidak dijalankan dalam smoke test console (yang diuji adalah 6 peran aktif dan sesi tanpa login).
5. **Cakupan lingkungan:** pengujian ini membuktikan lingkungan lokal Laravel Herd; untuk deployment ke server klien nantinya, smoke test serupa wajib diulang dengan pengaturan produksi (`APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL` lebih tinggi, database terpisah dari test).

---

## 5. Tindak Lanjut Tim

- **Sebelum Sprint Review (wajib):** jangan menjalankan `php artisan test` selama `.env` masih mengarah ke `dwp_is_kemenkeu_test` agar data demo tidak terhapus.
- **Setelah Sprint Review (tim dev):** pisahkan database lokal dan database pengujian (`phpunit.xml` sebaiknya memakai `force="true"` atau `.env.testing` khusus), serta bersihkan 4 berkas foto yatim bila sudah tidak diperlukan.