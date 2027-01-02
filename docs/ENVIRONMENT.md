Rancangan Panduan Environment Variable

1. Tujuan
Environment variable digunakan untuk mengatur konfigurasi aplikasi tanpa menyimpan informasi sensitif langsung di dalam kode program.


### 2. Teknologi
- **Framework:** Laravel
- **Database:** MySQL
- **File Konfigurasi Lokal:** `.env`
- **Contoh Konfigurasi:** `.env.example`


### 3. Konfigurasi Database
Variabel yang diperlukan untuk koneksi database Laravel:
- `DB_CONNECTION`: Jenis database, yaitu `mysql`
- `DB_HOST`: Alamat server database
- `DB_PORT`: Port database
- `DB_DATABASE`: Nama database proyek
- `DB_USERNAME`: Username database
- `DB_PASSWORD`: Password database

*Nilai aktual disesuaikan dengan konfigurasi lingkungan pengembangan masing-masing anggota tim.*


### 4. Ketentuan Keamanan
1. File `.env` **tidak boleh** diunggah ke repository.
2. Informasi password, token, dan API key tidak boleh dimasukkan ke kode atau commit.
3. File `.env.example` digunakan sebagai contoh nama variabel tanpa memuat password atau data rahasia yang sebenarnya.
4. Setiap anggota membuat konfigurasi `.env` lokal sesuai lingkungan pengembangan masing-masing.
5. Konfigurasi produksi harus menggunakan nilai yang aman dan dikelola sesuai kebijakan tim.


### 5. Status
Struktur proyek Laravel telah disiapkan dan konfigurasi database MySQL telah diuji pada lingkungan pengembangan lokal. Setiap anggota tim tetap perlu menyiapkan file .env sesuai konfigurasi lokal masing-masing. File .env.example menjadi acuan variabel konfigurasi tanpa menyimpan informasi rahasia.


### 6. Konfigurasi Produksi (B-034)
Salin `.env.example` menjadi `.env` di server, lalu sesuaikan:

| Variabel | Nilai produksi |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false`, agar rincian galat tidak tampil ke pengguna |
| `APP_KEY` | dibuat di server dengan `php artisan key:generate`, jangan disalin dari laptop |
| `APP_URL` | alamat HTTPS server |
| `LOG_STACK`, `LOG_LEVEL` | `daily`, `info` |
| `DB_*` | pengguna basis data khusus (bukan root) dengan kata sandi kuat |
| `SESSION_LIFETIME` | `30` |
| `SESSION_SECURE_COOKIE`, `SESSION_HTTP_ONLY` | `true` |
| `SEED_ADMIN_PASSWORD`, `SEED_USER_PASSWORD` | diisi di server hanya saat seeding, diserahkan lewat jalur pribadi |

Setelah mengubah `.env`, jalankan `php artisan config:cache`.
