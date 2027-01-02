<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Admin\BidangController;
use App\Http\Controllers\BidangDetailController;
use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Penasihat\DashboardController as PenasihatDashboardController;
use App\Support\PeranProgramKerja;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\NoCache;
use App\Http\Controllers\ProgramKerjaController;
use App\Http\Controllers\Admin\AnggotaController;
use App\Http\Controllers\Admin\ImporAnggotaController;
use App\Http\Controllers\Admin\KetuaBidangController;
use App\Http\Middleware\AksesPersuratan;
use App\Http\Controllers\Admin\PencarianSuratController;
use App\Http\Controllers\AnggotaBidangController;
use App\Http\Controllers\Admin\UbahSuratController;
use App\Http\Controllers\Admin\CatatSuratMasukController;
use App\Http\Controllers\Admin\CatatSuratKeluarController;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\Admin\WakilKetuaBidangController;
use App\Http\Controllers\UbahKegiatanController;
use App\Http\Controllers\HapusKegiatanController;
use App\Http\Controllers\Admin\PenanggungJawabController;
use App\Http\Controllers\StrukturOrganisasiController;
use App\Http\Controllers\ProfilSayaController;
use App\Http\Controllers\LaporanKegiatanController;
use App\Http\Controllers\TemplatLaporanController;
use App\Http\Controllers\Admin\TautanSuratProgramController;
use App\Http\Controllers\Admin\SuratKeputusanController;
use App\Http\Controllers\Admin\UnggahBerkasSuratController;
use App\Http\Controllers\Admin\BukaBerkasSuratController;
use App\Http\Controllers\Admin\RevisiProgramKerjaController;
use App\Http\Controllers\Admin\SetujuiProgramKerjaController;
use App\Http\Controllers\ProgramKerjaSekretariatController;
use App\Http\Controllers\PemasukanController;
use App\Http\Controllers\KategoriKeuanganController;
use App\Http\Controllers\UbahTransaksiKeuanganController;
use App\Http\Controllers\PengeluaranController;
use App\Http\Controllers\DaftarPermintaanDanaController;
use App\Http\Controllers\PostingTransaksiKeuanganController;
use App\Http\Controllers\BuktiTransaksiController;
use App\Http\Controllers\VerifikasiPermintaanDanaController;
use App\Http\Controllers\StatusPermintaanDanaController;
use App\Http\Controllers\KembalikanPermintaanDanaController;
use App\Http\Controllers\TolakPermintaanDanaController;
use App\Http\Controllers\AjukanPermintaanDanaController;
use App\Http\Controllers\BatalkanPermintaanDanaController;
use App\Http\Controllers\CairkanPermintaanDanaController;
use App\Http\Controllers\LaporanKeuanganController;
use App\Http\Controllers\BatalkanTransaksiKeuanganController;
use App\Http\Controllers\Admin\PemeriksaanLaporanController;
use App\Http\Controllers\Admin\CatatanLaporanController;
use App\Http\Controllers\DokumentasiLaporanController;


// Halaman utama: tamu lihat landing, yang sudah login dikembalikan ke dasbor
Route::get('/', [LoginController::class, 'beranda'])
    ->middleware(NoCache::class)
    ->name('beranda');

// Halaman login (tanpa 'guest': akun yang sudah masuk ditangani di showLogin)
Route::get('/login', [LoginController::class, 'showLogin'])
    ->name('login');

// Proses login (tetap pakai 'guest')
Route::post('/login', [LoginController::class, 'login'])
    ->middleware('guest')
    ->name('login.process');

// Logout
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Dhawa Fest - placeholder statis B-119
Route::get('/dhawa-fest', function () {
    abort_unless(
        \App\Support\PeranProgramKerja::bolehLihatDhawaFest(auth()->user()),
        403
    );

    return view('dhawa-fest.index');
})
    ->middleware(['auth', NoCache::class])
    ->name('dhawa-fest.index');

// Dashboard admin
Route::get('/admin/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'role:Admin', NoCache::class])
    ->name('admin.dashboard');

// Kelola Bidang
Route::middleware(['auth', 'role:Admin', NoCache::class])
    ->prefix('admin/bidang')
    ->name('admin.bidang.')
    ->group(function () {
        Route::get('/', [BidangController::class, 'index'])->name('index');
        Route::get('/tambah', [BidangController::class, 'create'])->name('create');
        Route::post('/', [BidangController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [BidangController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [BidangController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [BidangController::class, 'destroy'])->name('destroy');
        Route::put('/{id}/ketua', [KetuaBidangController::class, 'update'])
            ->whereNumber('id')
            ->name('ketua.update');
        Route::put('/{id}/wakil-ketua', [WakilKetuaBidangController::class, 'update'])
            ->whereNumber('id')
            ->name('wakil-ketua.update');
        Route::put('/{id}/penanggung-jawab-sistem', [PenanggungJawabController::class, 'update'])
            ->whereNumber('id')
            ->name('penanggung-jawab-sistem.update');
    });

// Pemeriksaan laporan kegiatan: antrean Terkirim dan tandai Diperiksa (hanya Admin) - B-060 (T-070)
Route::middleware(['auth', 'role:Admin', NoCache::class])
    ->prefix('api/pemeriksaan-laporan')
    ->name('api.pemeriksaan-laporan.')
    ->group(function () {
        Route::get('/', [PemeriksaanLaporanController::class, 'index'])->name('index');
        Route::get('/kegiatan-belum-terkirim', [
            PemeriksaanLaporanController::class,
            'kegiatanBelumLaporanTerkirim',
        ])->name('kegiatan-belum-terkirim');

        Route::get('/{id}', [PemeriksaanLaporanController::class, 'show'])
            ->whereNumber('id')
            ->name('show');
        Route::post('/{id}/periksa', [PemeriksaanLaporanController::class, 'periksa'])
            ->whereNumber('id')
            ->name('periksa');
        Route::post('/{id}/kembalikan', [PemeriksaanLaporanController::class, 'kembalikan'])
            ->whereNumber('id')
            ->name('kembalikan');
        Route::post('/{id}/catatan', [CatatanLaporanController::class, 'store'])
            ->whereNumber('id')
            ->name('catatan.store');
    });

// Halaman kegiatan yang belum dilaporkan untuk Admin (T-162)
Route::view('/admin/kegiatan-belum-dilaporkan', 'admin.kegiatan-belum-dilaporkan.index')
    ->middleware(['auth', 'role:Admin', NoCache::class])
    ->name('admin.kegiatan-belum-dilaporkan.index');

// Halaman pemeriksaan laporan kegiatan Admin (B-060 / B-073, T-098)
Route::view('/admin/pemeriksaan-laporan', 'admin.pemeriksaan-laporan.index')
    ->middleware(['auth', 'role:Admin', NoCache::class])
    ->name('admin.pemeriksaan-laporan.index');

// Halaman profil admin (tambahan)
Route::view('/admin/profil', 'admin.profil')
    ->middleware(['auth', 'role:Admin', NoCache::class])
    ->name('admin.profil');

// Proses ubah kata sandi
Route::post('/ubah-kata-sandi', [ChangePasswordController::class, 'update'])
    ->middleware(['auth', NoCache::class])
    ->name('password.update');

// Profil Saya: semua peran yang login, tanpa parameter ID (B-031, T-045)
Route::get('/profil-saya', [ProfilSayaController::class, 'index'])
    ->middleware(['auth', NoCache::class])
    ->name('profil-saya');

// T-051 (B-032): halaman formulir ubah profil
Route::get('/profil-saya/ubah', [ProfilSayaController::class, 'ubah'])
    ->middleware(['auth', NoCache::class])
    ->name('profil-saya.ubah');

// Foto Profil Saya: upload dan tampil milik sendiri, tanpa parameter ID
Route::post('/profil-saya/foto', [ProfilSayaController::class, 'simpanFoto'])
    ->middleware(['auth', NoCache::class])
    ->name('profil-saya.foto.simpan');

Route::get('/profil-saya/foto', [ProfilSayaController::class, 'foto'])
    ->middleware(['auth', NoCache::class])
    ->name('profil-saya.foto');
    
Route::put('/profil-saya', [ProfilSayaController::class, 'update'])
    ->middleware(['auth', NoCache::class])
    ->name('profil-saya.update');

// Layar wajib ganti kata sandi (setelah reset), untuk semua peran
Route::view('/ganti-kata-sandi', 'auth.ganti-kata-sandi')
    ->middleware(['auth', NoCache::class])
    ->name('password.edit');

// Kelola Akun
Route::middleware(['auth', 'role:Admin', NoCache::class])
    ->prefix('admin/akun')
    ->name('admin.akun.')
    ->group(function () {
        Route::get('/', [AkunController::class, 'index'])->name('index');
        Route::get('/tambah', [AkunController::class, 'create'])->name('create');
        Route::post('/', [AkunController::class, 'store'])->name('store');

        Route::get('/{id}/edit', [AkunController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [AkunController::class, 'update'])->whereNumber('id')->name('update');

        // Endpoint penetapan bidang
        Route::put('/{id}/bidang', [AkunController::class, 'updateBidang'])->whereNumber('id')->name('bidang.update');

        Route::delete('/{id}', [AkunController::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::post('/{id}/nonaktifkan', [AkunController::class, 'nonaktifkan'])->whereNumber('id')->name('nonaktifkan');
        Route::post('/{id}/aktifkan', [AkunController::class, 'aktifkan'])->whereNumber('id')->name('aktifkan');
        Route::get('/{id}/peran', [AkunController::class, 'editPeran'])->whereNumber('id')->name('peran.edit');
        Route::put('/{id}/peran', [AkunController::class, 'updatePeran'])->whereNumber('id')->name('peran.update');

        Route::post('/{id}/reset-password', [AkunController::class, 'resetPassword'])->whereNumber('id')->name('reset-password');

        // Endpoint alih admin
        Route::post('/alih-admin', [AkunController::class, 'alihAdmin'])->name('alih-admin');
    });

// Dashboard Penasihat
Route::middleware(['auth', 'role:Penasihat', NoCache::class])
    ->prefix('penasihat')
    ->name('penasihat.')
    ->group(function () {
        Route::get('/dashboard', fn() => redirect()->route('dasbor.index'))
            ->name('dashboard');

        Route::get('/anggota-bidang', fn() => view('penasihat.anggota-bidang.index'))
            ->name('anggota-bidang.index');
    });
    
// Pencatatan dan daftar pemasukan organisasi (hanya Bendahara) - B-067 (T-162)
Route::middleware(['auth', 'role:Bendahara', NoCache::class])
    ->prefix('keuangan/pemasukan')
    ->name('keuangan.pemasukan.')
    ->group(function () {
        Route::get('/', [PemasukanController::class, 'index'])->name('index');
        Route::get('/tambah', [PemasukanController::class, 'create'])->name('create');
        Route::post('/', [PemasukanController::class, 'store'])->name('store');
    });

// Pencatatan dan daftar pengeluaran (hanya Bendahara) - B-068 (T-024)
Route::middleware(['auth', 'role:Bendahara', NoCache::class])
    ->prefix('keuangan/pengeluaran')
    ->name('keuangan.pengeluaran.')
    ->group(function () {
        Route::get('/', [PengeluaranController::class, 'index'])->name('index');
        Route::get('/tambah', [PengeluaranController::class, 'create'])->name('create');
        Route::post('/', [PengeluaranController::class, 'store'])->name('store');
    });

// Daftar permintaan dana seluruh bidang (Bendahara dan Penasihat) - B-064 (T-054)
Route::get('/permintaan-dana', [DaftarPermintaanDanaController::class, 'index'])
    ->middleware(['auth', 'role:Bendahara,Penasihat', NoCache::class])
    ->name('permintaan-dana.index');

// Tambah dan daftar kategori transaksi / mata anggaran (hanya Bendahara) - B-092 (T-003)
Route::middleware(['auth', 'role:Bendahara', NoCache::class])
    ->prefix('keuangan/kategori')
    ->name('keuangan.kategori.')
    ->group(function () {
        Route::get('/', [KategoriKeuanganController::class, 'index'])->name('index');
        Route::post('/', [KategoriKeuanganController::class, 'store'])->name('store');
    });

// Form edit transaksi keuangan yang belum diposting (B-069, T-060)
Route::get('/keuangan/transaksi/{idTransaksi}/edit', [UbahTransaksiKeuanganController::class, 'edit'])
    ->whereNumber('idTransaksi')
    ->middleware(['auth', 'role:Bendahara', NoCache::class])
    ->name('keuangan.transaksi.edit');

// Ubah transaksi keuangan yang belum diposting (hanya Bendahara) - B-069 (T-059)
Route::put('/keuangan/transaksi/{idTransaksi}', [UbahTransaksiKeuanganController::class, 'update'])
    ->whereNumber('idTransaksi')
    ->middleware(['auth', 'role:Bendahara', NoCache::class])
    ->name('keuangan.transaksi.update');

// Posting transaksi keuangan (hanya Bendahara) - B-070 (T-092)
Route::post('/keuangan/transaksi/{idTransaksi}/posting', [PostingTransaksiKeuanganController::class, 'store'])
    ->whereNumber('idTransaksi')
    ->middleware(['auth', 'role:Bendahara', NoCache::class])
    ->name('keuangan.transaksi.posting');

// Halaman bukti transaksi (B-094, T-152)
Route::get('/keuangan/transaksi/{idTransaksi}/bukti', [BuktiTransaksiController::class, 'halaman'])
    ->whereNumber('idTransaksi')
    ->middleware(['auth', 'role:Bendahara,Penasihat', NoCache::class])
    ->name('keuangan.transaksi.bukti.index');

// Unggah bukti transaksi belum diposting (B-094)
Route::post('/keuangan/transaksi/{idTransaksi}/bukti', [BuktiTransaksiController::class, 'store'])
    ->whereNumber('idTransaksi')
    ->middleware(['auth', 'role:Bendahara', NoCache::class])
    ->name('keuangan.transaksi.bukti.store');

// Baca bukti transaksi (Bendahara dan Penasihat) - B-094
Route::get('/keuangan/transaksi/{idTransaksi}/bukti/{idBukti}', [BuktiTransaksiController::class, 'buka'])
    ->whereNumber('idTransaksi')
    ->whereNumber('idBukti')
    ->middleware(['auth', 'role:Bendahara,Penasihat', NoCache::class])
    ->name('keuangan.transaksi.bukti.buka');

// Batalkan (hapus) transaksi keuangan yang belum diposting (hanya Bendahara) - B-091 (T-150)
Route::delete('/keuangan/transaksi/{idTransaksi}', [BatalkanTransaksiKeuanganController::class, 'destroy'])
    ->whereNumber('idTransaksi')
    ->middleware(['auth', 'role:Bendahara', NoCache::class])
    ->name('keuangan.transaksi.destroy');

Route::post('/keuangan/transaksi/{idTransaksi}/batal', [BatalkanTransaksiKeuanganController::class, 'destroy'])
    ->whereNumber('idTransaksi')
    ->middleware(['auth', 'role:Bendahara', NoCache::class])
    ->name('keuangan.transaksi.batal');

// Pencarian transaksi berdasarkan keterangan (B-095, T-156)
Route::get('/api/keuangan/transaksi/cari', [
    \App\Http\Controllers\PencarianTransaksiKeuanganController::class,
    'index',
])
    ->middleware(['auth', 'role:Bendahara,Penasihat', NoCache::class])
    ->name('api.keuangan.transaksi.cari');

// Laporan keuangan organisasi (Bendahara dan Penasihat) - B-071 (T-130)
Route::get('/keuangan/laporan', [LaporanKeuanganController::class, 'index'])
    ->middleware(['auth', 'role:Bendahara,Penasihat', NoCache::class])
    ->name('keuangan.laporan.index');

// Unduh laporan keuangan semester dalam PDF (B-096, T-027)
Route::get('/keuangan/laporan/pdf', [LaporanKeuanganController::class, 'unduhPdf'])
    ->middleware(['auth', 'role:Bendahara,Penasihat', NoCache::class])
    ->name('keuangan.laporan.pdf');

// Rekap rekonsiliasi pemasukan dengan pengeluaran, baca untuk Bendahara dan Penasihat (US-182, B-093, T-015)
Route::get('/api/keuangan/rekonsiliasi', [\App\Http\Controllers\RekapRekonsiliasiController::class, 'index'])
    ->middleware(['auth', 'role:Bendahara,Penasihat', NoCache::class])
    ->name('api.keuangan.rekonsiliasi.index');

// Form ajukan permintaan dana (hanya Anggota Bidang) - B-061 (T-011)
Route::get('/permintaan-dana/tambah', [AjukanPermintaanDanaController::class, 'create'])
    ->middleware(['auth', 'role:Anggota Bidang', NoCache::class])
    ->name('permintaan-dana.create');

// Ajukan permintaan dana (hanya Anggota Bidang) - B-061 (T-010)
Route::post('/permintaan-dana', [AjukanPermintaanDanaController::class, 'store'])
    ->middleware(['auth', 'role:Anggota Bidang', NoCache::class])
    ->name('permintaan-dana.store');

// Batalkan permintaan dana milik bidang sendiri - B-087 (T-135)
Route::post('/permintaan-dana/{idPermintaan}/batalkan', [BatalkanPermintaanDanaController::class, 'store'])
    ->whereNumber('idPermintaan')
    ->middleware(['auth', 'role:Anggota Bidang', NoCache::class])
    ->name('permintaan-dana.batalkan');

Route::put('/permintaan-dana/{idPermintaan}', [AjukanPermintaanDanaController::class, 'update'])
    ->whereNumber('idPermintaan')
    ->middleware(['auth', 'role:Anggota Bidang', NoCache::class])
    ->name('permintaan-dana.update');

Route::get('/permintaan-dana/{idPermintaan}/ubah', [StatusPermintaanDanaController::class, 'edit'])
    ->whereNumber('idPermintaan')
    ->middleware(['auth', 'role:Anggota Bidang', NoCache::class])
    ->name('permintaan-dana.edit');

// Verifikasi permintaan dana (hanya Bendahara) - B-065 (T-076)
Route::post('/permintaan-dana/{idPermintaan}/verifikasi', [VerifikasiPermintaanDanaController::class, 'store'])
    ->whereNumber('idPermintaan')
    ->middleware(['auth', 'role:Bendahara', NoCache::class])
    ->name('permintaan-dana.verifikasi');

// Tolak permintaan dana oleh Bendahara - B-089 (T-140)
Route::post('/permintaan-dana/{idPermintaan}/tolak', [TolakPermintaanDanaController::class, 'store'])
    ->whereNumber('idPermintaan')
    ->middleware(['auth', 'role:Bendahara', NoCache::class])
    ->name('permintaan-dana.tolak');

// Kembalikan permintaan dana ke pengaju dengan catatan (hanya Bendahara) - B-090 (T-145)
Route::post('/permintaan-dana/{idPermintaan}/kembalikan', [KembalikanPermintaanDanaController::class, 'store'])
    ->whereNumber('idPermintaan')
    ->middleware(['auth', 'role:Bendahara', NoCache::class])
    ->name('permintaan-dana.kembalikan');

// Tandai permintaan dana Paid / dicairkan (hanya Bendahara) - B-066 (T-113)
Route::post('/permintaan-dana/{idPermintaan}/cairkan', [CairkanPermintaanDanaController::class, 'store'])
    ->whereNumber('idPermintaan')
    ->middleware(['auth', 'role:Bendahara', NoCache::class])
    ->name('permintaan-dana.cairkan');

// Daftar permintaan dana bidang sendiri (Pimpinan Bidang dan Anggota Bidang) - B-062 (T-049)
Route::get('/permintaan-dana/saya', [StatusPermintaanDanaController::class, 'index'])
    ->middleware(['auth', 'role:Pimpinan Bidang,Anggota Bidang', NoCache::class])
    ->name('permintaan-dana.saya');

Route::get('/permintaan-dana/{idPermintaan}', [StatusPermintaanDanaController::class, 'show'])
    ->whereNumber('idPermintaan')
    ->middleware(['auth', 'role:Anggota Bidang,Pimpinan Bidang', NoCache::class])
    ->name('permintaan-dana.detail');
    
// Riwayat status permintaan dana bidang sendiri (Anggota Bidang dan Pimpinan Bidang) - B-063 (T-108)
Route::get('/permintaan-dana/{idPermintaan}/riwayat', [StatusPermintaanDanaController::class, 'riwayat'])
    ->whereNumber('idPermintaan')
    ->middleware(['auth', 'role:Anggota Bidang,Pimpinan Bidang', NoCache::class])
    ->name('permintaan-dana.riwayat');
    
// Riwayat persetujuan program kerja dan tanggapan Ketua Bidang
Route::middleware(['auth', NoCache::class])
    ->prefix('program-kerja')
    ->name('program-kerja.')
    ->group(function () {
        Route::get('/{id}/persetujuan', [\App\Http\Controllers\PersetujuanProgramKerjaController::class, 'show'])
            ->whereNumber('id')
            ->name('persetujuan');
        Route::post('/{id}/tanggapan', [\App\Http\Controllers\PersetujuanProgramKerjaController::class, 'tanggapan'])
            ->middleware('role:Pimpinan Bidang')
            ->whereNumber('id')
            ->name('tanggapan');
    });

// Program Kerja: tambah, ubah, dan hapus (Pimpinan Bidang dan Anggota Bidang) - T-81, T-82, T-103, T-104, T-085
Route::middleware(['auth', PeranProgramKerja::middleware(PeranProgramKerja::KELOLA_PROGRAM), NoCache::class])
    ->prefix('program-kerja')
    ->name('program-kerja.')
    ->group(function () {
        Route::get('/tambah', [ProgramKerjaController::class, 'create'])->name('create');
        Route::get('/{id}/edit', [ProgramKerjaController::class, 'edit'])
            ->whereNumber('id')
            ->name('edit');
        Route::post('/', [ProgramKerjaController::class, 'store'])->name('store');
        Route::match(['put', 'patch'], '/{id}', [ProgramKerjaController::class, 'update'])
            ->whereNumber('id')
            ->name('update');
        Route::delete('/{id}', [ProgramKerjaController::class, 'destroy'])
            ->whereNumber('id')
            ->name('destroy');
    });

// Program Kerja Sekretariat (Admin dan pengisi proker Sekretariat) - B-125 (T-118), B-126 (T-123)
Route::middleware(['auth', NoCache::class])
    ->prefix('program-kerja/sekretariat')
    ->name('program-kerja.sekretariat.')
    ->group(function () {
        Route::get('/', [ProgramKerjaSekretariatController::class, 'index'])->name('index');
        Route::get('/tambah', [ProgramKerjaSekretariatController::class, 'create'])->name('create');
        Route::post('/', [ProgramKerjaSekretariatController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [ProgramKerjaSekretariatController::class, 'edit'])
            ->whereNumber('id')
            ->name('edit');
        Route::match(['put', 'patch'], '/{id}', [ProgramKerjaSekretariatController::class, 'update'])
            ->whereNumber('id')
            ->name('update');

        Route::delete('/{id}', [ProgramKerjaSekretariatController::class, 'destroy'])
            ->whereNumber('id')
            ->name('destroy');
    });

// Kegiatan: daftar & tambah (hanya Anggota Bidang, ikut user story) - T-109, T-110
Route::middleware(['auth', PeranProgramKerja::middleware(PeranProgramKerja::KELOLA_KEGIATAN), NoCache::class])
    ->group(function () {
        // Halaman daftar kegiatan (dari sidebar)
        Route::get('/kegiatan', [KegiatanController::class, 'index'])
            ->name('kegiatan.index');

        // Jalur tambah dari halaman Daftar Kegiatan (pilih program kerja lewat dropdown)
        Route::get('/kegiatan/tambah', [KegiatanController::class, 'createDariSidebar'])
            ->name('kegiatan.create');
        Route::post('/kegiatan', [KegiatanController::class, 'storeDariSidebar'])
            ->name('kegiatan.store');
        
        Route::match(['put', 'patch'], '/kegiatan/{id}', [UbahKegiatanController::class, 'update'])
            ->whereNumber('id')
            ->name('kegiatan.update');
        
        Route::delete('/kegiatan/{id}', [HapusKegiatanController::class, 'destroy'])
            ->whereNumber('id')
            ->name('kegiatan.destroy');

        // Jalur tambah dari baris tabel Program Kerja (program kerja terkunci)
        Route::prefix('program-kerja')
            ->name('program-kerja.')
            ->group(function () {
                Route::get('/{id}/kegiatan/tambah', [KegiatanController::class, 'create'])
                    ->whereNumber('id')
                    ->name('kegiatan.create');
                Route::post('/{id}/kegiatan', [KegiatanController::class, 'store'])
                    ->whereNumber('id')
                    ->name('kegiatan.store');
            });
    });

// Program kerja bidang lain & riwayat (hanya baca, semua peran yang masuk) - T-88, T-89, T-080
Route::middleware(['auth', NoCache::class])
    ->prefix('program-kerja')
    ->name('program-kerja.')
    ->group(function () {
        Route::get('/bidang-lain', [ProgramKerjaController::class, 'bidangLain'])->name('bidang-lain');
        Route::get('/riwayat', [ProgramKerjaController::class, 'riwayat'])->name('riwayat');
    });

// Kelola Anggota (hanya Admin)
Route::middleware(['auth', 'role:Admin', NoCache::class])
    ->prefix('admin/anggota')
    ->name('admin.anggota.')
    ->group(function () {
        Route::get('/', [AnggotaController::class, 'index'])->name('index');
        Route::get('/tambah', [AnggotaController::class, 'create'])->name('create');
        Route::post('/', [AnggotaController::class, 'store'])->name('store');
        Route::view('/impor', 'admin.anggota.impor')->name('impor.form');
        Route::post('/impor', [ImporAnggotaController::class, 'store'])->name('impor');

        Route::get('/{id}/edit', [AnggotaController::class, 'edit'])->name('edit');
        Route::put('/{id}', [AnggotaController::class, 'update'])->name('update');

        Route::put('/{id}/pindah-bidang', [AnggotaController::class, 'pindahBidang'])
            ->name('pindah-bidang');

        Route::get('/riwayat-perpindahan', [AnggotaController::class, 'riwayatPerpindahan'])
            ->name('riwayat');
        // Hapus anggota (B-027, T-023/T-024)
        Route::delete('/{id}', [AnggotaController::class, 'destroy'])
            ->whereNumber('id')
            ->name('destroy');
    });

// Daftar program kerja seluruh bidang & aksi revisi (Admin) - T-93, T-108
Route::middleware(['auth', 'role:Admin', NoCache::class])
    ->prefix('admin/program-kerja')
    ->name('admin.program-kerja.')
    ->group(function () {
        Route::get('/', [ProgramKerjaController::class, 'seluruhBidang'])
            ->name('index');
        Route::get('/diajukan', [ProgramKerjaController::class, 'diajukan'])
            ->name('diajukan');
        Route::post('/{id}/setujui', [SetujuiProgramKerjaController::class, 'setujui'])
            ->whereNumber('id')
            ->name('setujui');
        Route::match(['post', 'put', 'patch'], '/{id}/revisi', [RevisiProgramKerjaController::class, 'revisi'])
            ->whereNumber('id')
            ->name('revisi');
        Route::post('/{id}/tolak', [\App\Http\Controllers\Admin\TolakProgramKerjaController::class, 'tolak'])
            ->whereNumber('id')
            ->name('tolak');
    });

// Penasihat: /penasihat/program-kerja
Route::middleware(['auth', 'role:Penasihat', NoCache::class])
    ->prefix('penasihat/program-kerja')
    ->name('penasihat.program-kerja.')
    ->group(function () {
        Route::get('/', [ProgramKerjaController::class, 'seluruhBidang'])
            ->name('index');
    });

// Halaman khusus setiap bidang (B-023, T-168)
Route::get('/api/bidang/{idBidang}', [BidangDetailController::class, 'show'])
    ->whereNumber('idBidang')
    ->middleware(['auth', NoCache::class])
    ->name('api.bidang.show');

Route::get('/bidang/{idBidang}', [\App\Http\Controllers\HalamanBidangController::class, 'show'])
    ->whereNumber('idBidang')
    ->middleware(['auth', NoCache::class])
    ->name('bidang.halaman');

// Beranda/Dasbor bidang (Pimpinan Bidang dan Anggota Bidang)
Route::middleware(['auth', PeranProgramKerja::middleware(PeranProgramKerja::LIHAT_BIDANG_SENDIRI), NoCache::class])
    ->get('/dasbor-bidang', [\App\Http\Controllers\DasborBidangController::class, 'index'])
    ->name('dasbor.bidang');

// Daftar program kerja bidang sendiri (Pimpinan Bidang dan Anggota Bidang) - T-98
Route::middleware(['auth', PeranProgramKerja::middleware(PeranProgramKerja::LIHAT_BIDANG_SENDIRI), NoCache::class])
    ->prefix('program-kerja')
    ->name('program-kerja.')
    ->group(function () {
        Route::get('/bidang-saya', [ProgramKerjaController::class, 'bidangSaya'])
            ->name('bidang-saya');
    });

Route::middleware(['auth', AksesPersuratan::class, NoCache::class])
    ->prefix('surat')
    ->name('surat.')
    ->group(function () {
        Route::get('/', [PencarianSuratController::class, 'cari'])->name('index');
    });

// Daftar anggota bidang saya (Pimpinan Bidang dan Anggota Bidang) - T-52
Route::middleware(['auth', 'role:Pimpinan Bidang,Anggota Bidang', NoCache::class])
    ->prefix('anggota')
    ->name('anggota.')
    ->group(function () {
        Route::get('/bidang-saya', [AnggotaBidangController::class, 'index'])->name('bidang-saya');
    });

// Ubah data surat masuk/keluar (Admin dan Sekretariat) - B-038, T-69, T-70
Route::middleware(['auth', AksesPersuratan::class, NoCache::class])
    ->prefix('surat')
    ->name('surat.')
    ->group(function () {
        // Catat surat masuk (B-035, T-59)
        Route::get('/catat-masuk', [CatatSuratMasukController::class, 'create'])
            ->name('catat-masuk');

        Route::post('/catat-masuk', [CatatSuratMasukController::class, 'store'])
            ->name('simpan-masuk');
        // Form catat surat keluar (B-036, T-65)
        Route::get('/keluar/tambah', [CatatSuratKeluarController::class, 'create'])
            ->name('keluar.create');

        // Simpan surat keluar (B-036, T-64)
        Route::post('/keluar', [CatatSuratKeluarController::class, 'store'])
            ->name('keluar.store');
        Route::get('/{jenis}/{id}/edit', [UbahSuratController::class, 'edit'])
            ->whereIn('jenis', ['masuk', 'keluar'])
            ->whereNumber('id')
            ->name('edit');

        Route::put('/{jenis}/{id}', [UbahSuratController::class, 'update'])
            ->whereIn('jenis', ['masuk', 'keluar'])
            ->whereNumber('id')
            ->name('update');
    });

// Surat keputusan - B-128, T-075. Daftar untuk semua peran (revisi S2), mencatat hanya Admin.
Route::middleware(['auth', NoCache::class])
    ->prefix('api/surat-keputusan')
    ->name('api.surat-keputusan.')
    ->group(function () {
        Route::get('/', [SuratKeputusanController::class, 'index'])->name('index');
        Route::post('/', [SuratKeputusanController::class, 'store'])->middleware('role:Admin')->name('store');
    });

// Statistik jumlah anggota aktif per bidang (B-026, T-019)
Route::get('/api/statistik/anggota-per-bidang', [\App\Http\Controllers\StatistikAnggotaController::class, 'jumlahPerBidang'])
    ->middleware(['auth', 'role:Admin,Penasihat', NoCache::class])
    ->name('api.statistik.anggota-per-bidang');

// Pengujian error 500 khusus lingkungan lokal
if (app()->environment(['local', 'testing'])) {
    Route::get('/_test-error-500', function () {
        throw new \RuntimeException('RAHASIA_UJI_ERROR_500');
    });
}

// Pencarian anggota berdasarkan keahlian (B-033, T-055)
Route::get('/api/anggota/cari-keahlian', [\App\Http\Controllers\PencarianKeahlianController::class, 'cari'])
    ->middleware(['auth', 'role:Admin,Penasihat,Pimpinan Bidang,Anggota Bidang', NoCache::class])
    ->name('api.anggota.cari-keahlian');

// Daftar ringkas anggota seluruh bidang (B-030, T-040)
Route::get('/api/anggota/ringkas-seluruh-bidang', [\App\Http\Controllers\AnggotaRingkasController::class, 'index'])
    ->middleware(['auth', 'role:Admin,Penasihat', NoCache::class])
    ->name('api.anggota.ringkas-seluruh-bidang');

// Halaman bagan struktur organisasi (T-003)
Route::get('/struktur-organisasi', function () {
    return view('struktur-organisasi.index', [
        'layout' => PeranProgramKerja::layoutHalaman(request()->user()),
    ]);
})
    ->middleware(['auth', NoCache::class])
    ->name('struktur-organisasi');

// Hierarki struktur organisasi, semua peran yang login (B-018, T-003)
Route::get('/api/struktur-organisasi', [StrukturOrganisasiController::class, 'index'])
    ->middleware(['auth', NoCache::class])
    ->name('api.struktur-organisasi');

// Halaman pencarian anggota berdasarkan keahlian (B-033, T-056)
Route::get('/anggota/cari-keahlian', fn () => view('anggota.cari-keahlian', [
    'layout' => PeranProgramKerja::layoutHalaman(request()->user()),
]))
    ->middleware(['auth', 'role:Admin,Penasihat,Pimpinan Bidang,Anggota Bidang', NoCache::class])
    ->name('anggota.cari-keahlian');

// Laporan bidang lain, hanya baca, semua peran yang masuk (B-054, T-081)
Route::get('/api/laporan-kegiatan/bidang-lain', [LaporanKegiatanController::class, 'bidangLain'])
    ->middleware(['auth', NoCache::class])
    ->name('api.laporan-kegiatan.bidang-lain');

// Riwayat laporan kegiatan berdasarkan tahun sesuai hak lihat (B-055, T-124)
Route::get('/api/laporan-kegiatan/riwayat', [LaporanKegiatanController::class, 'riwayat'])
    ->middleware(['auth', NoCache::class])
    ->name('api.laporan-kegiatan.riwayat');

// Buka foto dokumentasi laporan, hanya yang berhak melihat laporan (B-058, T-017)
Route::get('/api/laporan-kegiatan/{id}/dokumentasi/{idFoto}', [DokumentasiLaporanController::class, 'buka'])
    ->whereNumber(['id', 'idFoto'])
    ->middleware(['auth', NoCache::class])
    ->name('api.laporan-kegiatan.dokumentasi.buka');

// Laporan seluruh bidang, hanya baca, Penasihat dan Admin (B-056, T-086)
Route::middleware(['auth', 'role:Penasihat,Admin', NoCache::class])
    ->prefix('api/laporan-kegiatan/seluruh-bidang')
    ->name('api.laporan-kegiatan.seluruh-bidang.')
    ->group(function () {
        Route::get('/', [LaporanKegiatanController::class, 'seluruhBidang'])->name('index');
        Route::get('/{id}', [LaporanKegiatanController::class, 'detailSeluruhBidang'])
            ->whereNumber('id')
            ->name('show');
    });

// Isi laporan kegiatan: Pimpinan Bidang dan Anggota Bidang pemilik bidang (B-053, T-154)
Route::middleware(['auth', 'role:Pimpinan Bidang,Anggota Bidang', NoCache::class])
    ->prefix('api/laporan-kegiatan')
    ->name('api.laporan-kegiatan.')
    ->group(function () {
        Route::get('/formulir', [LaporanKegiatanController::class, 'formulir'])->name('formulir');
        Route::get('/', [LaporanKegiatanController::class, 'index'])->name('index');
        Route::get('/{id}/pdf', [LaporanKegiatanController::class, 'unduhPdf'])
            ->whereNumber('id')
            ->name('pdf');
        Route::get('/{id}', [LaporanKegiatanController::class, 'show'])
            ->whereNumber('id')
            ->name('show');
        Route::post('/', [LaporanKegiatanController::class, 'store'])->name('store');
        Route::put('/{id}', [LaporanKegiatanController::class, 'update'])
            ->whereNumber('id')
            ->middleware('role:Anggota Bidang')
            ->name('update');

        Route::post('/{id}/kirim', [LaporanKegiatanController::class, 'kirim'])
            ->whereNumber('id')
            ->name('kirim');

        // Unggah foto dokumentasi pada laporan Draf, hanya Anggota Bidang pemilik (B-058, T-017)
        Route::post('/{id}/dokumentasi', [DokumentasiLaporanController::class, 'store'])
            ->whereNumber('id')
            ->middleware('role:Anggota Bidang')
            ->name('dokumentasi.store');
        Route::delete('/{id}/dokumentasi/{idFoto}', [DokumentasiLaporanController::class, 'hapus'])
            ->whereNumber(['id', 'idFoto'])
            ->middleware('role:Anggota Bidang')
            ->name('dokumentasi.hapus');

        // Kirim ulang laporan Dikembalikan setelah revisi (B-083, T-161)
        Route::post('/{id}/kirim-ulang', [LaporanKegiatanController::class, 'kirimUlang'])
            ->whereNumber('id')
            ->name('kirim-ulang');
    });

// Halaman daftar templat laporan kegiatan Admin (T-135)
Route::get('/admin/laporan-kegiatan', [TemplatLaporanController::class, 'index'])
    ->middleware(['auth', 'role:Admin', NoCache::class])
    ->name('admin.laporan.templat');

// Template laporan kegiatan (B-052, T-131), mengikuti DESAIN-SPRINT3 bagian 5
Route::get('/template-laporan', [TemplatLaporanController::class, 'show'])
    ->middleware(['auth', NoCache::class])
    ->name('template-laporan.show');

Route::middleware(['auth', 'role:Admin', NoCache::class])
    ->prefix('admin/template-laporan')
    ->name('admin.template-laporan.')
    ->group(function () {
        Route::get('/', [TemplatLaporanController::class, 'show'])->name('show');
        Route::get('/edit', [TemplatLaporanController::class, 'edit'])->name('edit');
        Route::post('/', [TemplatLaporanController::class, 'store'])->name('store');
        Route::put('/', [TemplatLaporanController::class, 'update'])->name('update');
    });

// Tautan surat masuk ke program kerja (B-040, T-068)
// Melihat surat terkait pada halaman program: Admin dan Sekretariat (AC 2)
Route::middleware(['auth', AksesPersuratan::class, NoCache::class])
    ->prefix('api')
    ->name('api.tautan-surat-program.')
    ->group(function () {
        Route::get('/program-kerja/{idProgram}/surat-terkait', [TautanSuratProgramController::class, 'suratTerkait'])
            ->whereNumber('idProgram')->name('terkait');
    });

// Menautkan dan melepas tautan: hanya Admin (AC 5)
Route::middleware(['auth', 'role:Admin', NoCache::class])
    ->prefix('api')
    ->name('api.tautan-surat-program.')
    ->group(function () {
        Route::get('/surat-masuk/program-kerja-pilihan', [TautanSuratProgramController::class, 'pilihan'])
            ->name('pilihan');
        Route::put('/surat-masuk/{id}/program-kerja', [TautanSuratProgramController::class, 'tautkan'])
            ->whereNumber('id')->name('tautkan');
        Route::delete('/surat-masuk/{id}/program-kerja', [TautanSuratProgramController::class, 'lepas'])
            ->whereNumber('id')->name('lepas');
    });

// Berkas surat (B-037, T-062): unggah PDF, hanya Admin (AC B-037 no. 4)
Route::middleware(['auth', 'role:Admin', NoCache::class])
    ->prefix('surat')
    ->name('surat.berkas.')
    ->group(function () {
        Route::post('/{jenis}/{id}/berkas', [UnggahBerkasSuratController::class, 'simpan'])
            ->whereIn('jenis', ['masuk', 'keluar'])
            ->whereNumber('id')
            ->name('simpan');
    });

// Berkas surat (B-037, T-063): buka berkas, hanya Admin (AC B-037 no. 4)
Route::middleware(['auth', 'role:Admin', NoCache::class])
    ->prefix('surat')
    ->name('surat.berkas.')
    ->group(function () {
        Route::get('/{jenis}/{id}/berkas', BukaBerkasSuratController::class)
            ->whereIn('jenis', ['masuk', 'keluar'])
            ->whereNumber('id')
            ->name('buka');
    });

// Halaman SK (B-128, T-076): semua peran melihat, formulir catat hanya tampil untuk Admin
Route::view('/admin/surat-keputusan', 'admin.surat-keputusan.index')
    ->middleware(['auth', NoCache::class])
    ->name('admin.surat-keputusan.index');

// Halaman isi laporan kegiatan (B-053, T-157): Pimpinan Bidang dan Anggota Bidang
Route::view('/laporan-kegiatan', 'laporan-kegiatan.index')
    ->middleware(['auth', 'role:Pimpinan Bidang,Anggota Bidang', NoCache::class])
    ->name('laporan-kegiatan.index');

// Halaman ubah laporan Draf (B-081, T-065)
Route::get('/laporan-kegiatan/{id}/ubah', [LaporanKegiatanController::class, 'halamanUbah'])
    ->whereNumber('id')
    ->middleware(['auth', 'role:Anggota Bidang', NoCache::class])
    ->name('laporan-kegiatan.ubah');

// Halaman laporan seluruh bidang mode baca (B-056, T-087): Penasihat dan Admin
Route::view('/laporan-kegiatan/seluruh-bidang', 'laporan-kegiatan.seluruh-bidang')
    ->middleware(['auth', 'role:Penasihat,Admin', NoCache::class])
    ->name('laporan-kegiatan.seluruh-bidang');

// Halaman laporan bidang lain, mode baca (B-054, T-082)
Route::view('/laporan-kegiatan/bidang-lain', 'laporan-kegiatan.bidang-lain')
    ->middleware(['auth', NoCache::class])
    ->name('laporan-kegiatan.bidang-lain');

// Halaman riwayat laporan kegiatan, semua peran yang masuk (B-055, T-125)
Route::get('/laporan-kegiatan/riwayat', [LaporanKegiatanController::class, 'halamanRiwayat'])
    ->middleware(['auth', NoCache::class])
    ->name('laporan-kegiatan.riwayat');
// Detail permintaan dana untuk Bendahara
Route::get('/keuangan/permintaan-dana/{idPermintaan}', [\App\Http\Controllers\DetailPermintaanDanaController::class, 'show'])
    ->whereNumber('idPermintaan')
    ->middleware(['auth', 'role:Bendahara', \App\Http\Middleware\NoCache::class])
    ->name('keuangan.permintaan-dana.show');

// Notifikasi pengingat di dalam sistem (US-013, B-114, T-008)
Route::middleware(['auth', \App\Http\Middleware\NoCache::class])
    ->prefix('notifikasi')
    ->name('notifikasi.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\NotifikasiController::class, 'index'])->name('index');
        Route::get('/daftar', [\App\Http\Controllers\NotifikasiController::class, 'halamanDaftar'])->name('halaman');
        Route::get('/jumlah-belum-dibaca', [\App\Http\Controllers\NotifikasiController::class, 'unreadCount'])->name('unread-count');

        Route::patch('/{idNotifikasi}/dibaca', [
            \App\Http\Controllers\NotifikasiController::class,
            'tandaiDibaca',
        ])
            ->whereNumber('idNotifikasi')
            ->name('tandai-dibaca');

    });

// Tautkan transaksi ke program kerja & tampilkan transaksi pada program terkait (US-185, B-104, T-126)
Route::middleware(['auth', \App\Http\Middleware\NoCache::class])
    ->group(function () {
        Route::put('/keuangan/transaksi/{idTransaksi}/program-kerja', [\App\Http\Controllers\TautanTransaksiProgramKerjaController::class, 'tautkan'])
            ->whereNumber('idTransaksi')
            ->middleware('role:Bendahara')
            ->name('keuangan.transaksi.tautkan-program-kerja');

        Route::get('/program-kerja/{idProgramKerja}/transaksi', [\App\Http\Controllers\TautanTransaksiProgramKerjaController::class, 'transaksiProgramKerja'])
            ->whereNumber('idProgramKerja')
            ->name('program-kerja.transaksi.index');
    });

// Unduh rekap laporan kegiatan semester dalam PDF (US-061, B-077, T-061)
Route::get('/laporan-kegiatan/rekap-semester/pdf', [\App\Http\Controllers\RekapLaporanSemesterController::class, 'unduhPdf'])
    ->middleware(['auth', 'role:Admin,Penasihat', \App\Http\Middleware\NoCache::class])
    ->name('laporan-kegiatan.rekap-semester.pdf');
// Mode baca rekap laporan kegiatan per semester untuk Penasehat & Admin (US-101, B-078, T-066)
Route::get('/api/laporan-kegiatan/rekap-semester', [\App\Http\Controllers\RekapLaporanSemesterController::class, 'rekapSemester'])
    ->middleware(['auth', 'role:Penasihat,Admin', \App\Http\Middleware\NoCache::class])
    ->name('api.laporan-kegiatan.rekap-semester');

Route::get('/laporan-kegiatan/rekap-semester', [\App\Http\Controllers\RekapLaporanSemesterController::class, 'halaman'])
    ->middleware(['auth', 'role:Penasihat,Admin', \App\Http\Middleware\NoCache::class])
    ->name('laporan-kegiatan.rekap-semester');

// Arsipkan data program kerja & laporan berusia lebih dari 1 tahun oleh Admin (US-062, B-105, T-078)
Route::post('/admin/arsip-data-lama', [\App\Http\Controllers\ArsipDataLamaController::class, 'arsipkan'])
    ->middleware(['auth', 'role:Admin', \App\Http\Middleware\NoCache::class])
    ->name('admin.arsip-data-lama');
// Catat alokasi dana ke bidang oleh Bendahara tanpa buku kas bidang (US-183, B-102, T-115)
Route::post('/bendahara/alokasi-dana', [\App\Http\Controllers\AlokasiDanaController::class, 'store'])
    ->middleware(['auth', 'role:Bendahara', \App\Http\Middleware\NoCache::class])
    ->name('bendahara.alokasi-dana.store');
// Buat anggaran program kerja (Bendahara) & daftar anggaran seragam per bidang (US-179, B-099, T-103)
Route::post('/bendahara/anggaran-program-kerja', [\App\Http\Controllers\AnggaranProgramKerjaController::class, 'store'])
    ->middleware(['auth', 'role:Bendahara', \App\Http\Middleware\NoCache::class])
    ->name('bendahara.anggaran-program-kerja.store');

Route::get('/keuangan/anggaran-program-kerja', [\App\Http\Controllers\AnggaranProgramKerjaController::class, 'index'])
    ->middleware(['auth', 'role:Bendahara,Penasihat,Pimpinan Bidang,Anggota Bidang', \App\Http\Middleware\NoCache::class])
    ->name('keuangan.anggaran-program-kerja.index');
// Unggah lampiran permintaan dana oleh Anggota Bidang (US-140, B-088, T-145)
Route::post('/permintaan-dana/{idPermintaan}/lampiran', [\App\Http\Controllers\LampiranPermintaanDanaController::class, 'store'])
    ->whereNumber('idPermintaan')
    ->middleware(['auth', 'role:Anggota Bidang', \App\Http\Middleware\NoCache::class])
    ->name('permintaan-dana.lampiran.store');

// Lihat lampiran permintaan dana secara non-publik sesuai hak akses (US-140, B-088, T-145)
Route::get('/permintaan-dana/{idPermintaan}/lampiran/{idLampiran}', [\App\Http\Controllers\LampiranPermintaanDanaController::class, 'show'])
    ->whereNumber(['idPermintaan', 'idLampiran'])
    ->middleware(['auth', \App\Http\Middleware\NoCache::class])
    ->name('permintaan-dana.lampiran.show');

Route::delete('/permintaan-dana/{idPermintaan}/lampiran/{idLampiran}', [\App\Http\Controllers\LampiranPermintaanDanaController::class, 'destroy'])
    ->whereNumber(['idPermintaan', 'idLampiran'])
    ->middleware(['auth', 'role:Anggota Bidang', \App\Http\Middleware\NoCache::class])
    ->name('permintaan-dana.lampiran.destroy');

// Dokumen organisasi (US-064, B-107, T-025): daftar dan buka untuk semua peran, unggah hanya Admin
Route::get('/api/dokumen', [\App\Http\Controllers\DokumenController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\NoCache::class])
    ->name('api.dokumen.index');

Route::get('/dokumen/{id}/berkas', [\App\Http\Controllers\DokumenController::class, 'berkas'])
    ->whereNumber('id')
    ->middleware(['auth', \App\Http\Middleware\NoCache::class])
    ->name('dokumen.berkas');

Route::post('/admin/dokumen/{jenis}', [\App\Http\Controllers\DokumenController::class, 'store'])
    ->middleware(['auth', 'role:Admin', \App\Http\Middleware\NoCache::class])
    ->name('admin.dokumen.store');

Route::delete('/admin/dokumen/{id}', [\App\Http\Controllers\DokumenController::class, 'hapus'])
    ->whereNumber('id')
    ->middleware(['auth', 'role:Admin', \App\Http\Middleware\NoCache::class])
    ->name('admin.dokumen.hapus');

// Acara kalender dari kegiatan program kerja untuk semua peran (US-012, B-113, T-002)
Route::get('/api/kalender-acara', [\App\Http\Controllers\KalenderAcaraController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\NoCache::class])
    ->name('api.kalender-acara.index');


// Rekap alokasi dana per bidang dengan total, baca untuk Bendahara dan Penasihat (US-184, B-103, T-120)
Route::get('/keuangan/alokasi-dana/rekap', [\App\Http\Controllers\RekapAlokasiDanaController::class, 'index'])
    ->middleware(['auth', 'role:Bendahara,Penasihat', \App\Http\Middleware\NoCache::class])
    ->name('keuangan.alokasi-dana.rekap');

// Ubah nilai anggaran beserta riwayatnya, hanya Bendahara (US-180, B-100, T-108)
Route::put('/bendahara/anggaran-program-kerja/{id}', [\App\Http\Controllers\UbahAnggaranProgramKerjaController::class, 'update'])
    ->whereNumber('id')
    ->middleware(['auth', 'role:Bendahara', \App\Http\Middleware\NoCache::class])
    ->name('bendahara.anggaran-program-kerja.update');

Route::get('/bendahara/anggaran-program-kerja/{id}/riwayat', [\App\Http\Controllers\UbahAnggaranProgramKerjaController::class, 'riwayat'])
    ->whereNumber('id')
    ->middleware(['auth', 'role:Bendahara', \App\Http\Middleware\NoCache::class])
    ->name('bendahara.anggaran-program-kerja.riwayat');

// Tautan laporan kegiatan ke laporan realisasi bidang sendiri (US-152, B-085, T-096)

Route::get('/laporan-realisasi', [\App\Http\Controllers\LaporanRealisasiController::class, 'halaman'])
    ->middleware(['auth', 'role:Anggota Bidang', \App\Http\Middleware\NoCache::class])
    ->name('laporan-realisasi.index');

// B-084 / T-090: Laporan Realisasi
Route::middleware(['auth'])->group(function () {
    Route::get('/api/laporan-realisasi',
        [\App\Http\Controllers\LaporanRealisasiController::class, 'index']
    )->name('api.laporan-realisasi.index');

    Route::post('/api/laporan-realisasi',
        [\App\Http\Controllers\LaporanRealisasiController::class, 'store']
    )->name('api.laporan-realisasi.store');

    Route::get('/api/laporan-realisasi/{id}',
        [\App\Http\Controllers\LaporanRealisasiController::class, 'show']
    )->whereNumber('id')->name('api.laporan-realisasi.show');

    Route::post('/api/laporan-realisasi/{id}/dokumentasi',
        [\App\Http\Controllers\LaporanRealisasiController::class, 'unggahDokumentasi']
    )->whereNumber('id')->name('api.laporan-realisasi.dokumentasi.store');

    Route::get('/api/laporan-realisasi/{id}/dokumentasi/{idFoto}',
        [\App\Http\Controllers\LaporanRealisasiController::class, 'bukaDokumentasi']
    )->whereNumber('id')->whereNumber('idFoto')
    ->name('api.laporan-realisasi.dokumentasi.buka');
});

Route::get('/api/laporan-kegiatan/{id}/laporan-realisasi', [\App\Http\Controllers\TautanLaporanRealisasiController::class, 'show'])
    ->whereNumber('id')
    ->middleware(['auth', 'role:Pimpinan Bidang,Anggota Bidang,Admin,Penasihat', \App\Http\Middleware\NoCache::class])
    ->name('api.laporan-kegiatan.laporan-realisasi.show');

Route::put('/api/laporan-kegiatan/{id}/laporan-realisasi', [\App\Http\Controllers\TautanLaporanRealisasiController::class, 'update'])
    ->whereNumber('id')
    ->middleware(['auth', 'role:Anggota Bidang', \App\Http\Middleware\NoCache::class])
    ->name('api.laporan-kegiatan.laporan-realisasi.update');

// Halaman Kalender Acara untuk semua peran (US-012, B-113, T-003)
Route::get('/kalender-acara', [\App\Http\Controllers\KalenderAcaraController::class, 'halaman'])
    ->middleware(['auth', \App\Http\Middleware\NoCache::class])
    ->name('kalender-acara.index');

// Halaman Dokumen untuk semua peran, formulir unggah hanya Admin (US-064, B-107, T-026)
Route::get('/dokumen', [\App\Http\Controllers\DokumenController::class, 'halaman'])
    ->middleware(['auth', \App\Http\Middleware\NoCache::class])
    ->name('dokumen.index');

// Halaman Alokasi Dana per bidang, baca untuk Bendahara dan Penasihat (US-184, B-103, T-121)
Route::get('/keuangan/alokasi-dana', [\App\Http\Controllers\RekapAlokasiDanaController::class, 'halaman'])
    ->middleware(['auth', 'role:Bendahara,Penasihat', \App\Http\Middleware\NoCache::class])
    ->name('keuangan.alokasi-dana.index');

Route::get('/keuangan/alokasi-dana/tambah', [\App\Http\Controllers\AlokasiDanaController::class, 'create'])
    ->middleware(['auth', 'role:Bendahara', \App\Http\Middleware\NoCache::class])
    ->name('keuangan.alokasi-dana.create');

// Tambah, daftar, dan ubah vendor, hanya Bendahara (US-189, US-190, T-133, T-138)
Route::middleware(['auth', 'role:Bendahara', \App\Http\Middleware\NoCache::class])
    ->prefix('api/vendor')
    ->name('api.vendor.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\VendorController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\VendorController::class, 'store'])->name('store');
        Route::put('/{id}', [\App\Http\Controllers\VendorController::class, 'update'])->whereNumber('id')->name('update');
    });

// Halaman Data Vendor, hanya Bendahara (US-189, B-097, T-134)
Route::get('/keuangan/vendor', [\App\Http\Controllers\VendorController::class, 'halaman'])
    ->middleware(['auth', 'role:Bendahara', \App\Http\Middleware\NoCache::class])
    ->name('keuangan.vendor.index');

// Halaman Anggaran: Bendahara membuat, Penasihat dan bidang hanya baca (US-179, B-099, T-104)
Route::get('/keuangan/anggaran', [\App\Http\Controllers\AnggaranProgramKerjaController::class, 'halaman'])
    ->middleware(['auth', 'role:Bendahara,Penasihat,Pimpinan Bidang,Anggota Bidang', \App\Http\Middleware\NoCache::class])
    ->name('keuangan.anggaran.index');

// Laporan anggaran dibanding realisasi per program kerja (US-181, B-101, T-022)
Route::get('/api/keuangan/anggaran-realisasi', [\App\Http\Controllers\LaporanAnggaranRealisasiController::class, 'index'])
    ->middleware(['auth', 'role:Bendahara,Penasihat,Pimpinan Bidang,Anggota Bidang', NoCache::class])
    ->name('api.keuangan.anggaran-realisasi.index');

// B-106 (T-083): Daftar dan detail data yang sudah diarsipkan.
Route::get('/admin/arsip-data', [\App\Http\Controllers\Admin\ArsipDataController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\NoCache::class])
    ->name('admin.arsip-data.index');

Route::get('/admin/arsip-data/{jenis}/{id}', [\App\Http\Controllers\Admin\ArsipDataController::class, 'detail'])
    ->whereIn('jenis', ['program-kerja', 'laporan-kegiatan'])
    ->whereNumber('id')
    ->middleware(['auth', \App\Http\Middleware\NoCache::class])
    ->name('admin.arsip-data.detail');

// Halaman Arsipkan Data beserta ringkasannya, hanya Admin (US-062, B-105, T-079)
Route::get('/admin/arsip-data-lama', [\App\Http\Controllers\ArsipDataLamaController::class, 'halaman'])
    ->middleware(['auth', 'role:Admin', \App\Http\Middleware\NoCache::class])
    ->name('admin.arsip-data-lama.index');

Route::get('/admin/arsip-data-lama/ringkasan', [\App\Http\Controllers\ArsipDataLamaController::class, 'ringkasan'])
    ->middleware(['auth', 'role:Admin', \App\Http\Middleware\NoCache::class])
    ->name('admin.arsip-data-lama.ringkasan');

// Halaman dasbor untuk semua peran (US-011, B-120, T-003)
Route::get('/dasbor', [\App\Http\Controllers\DasborDataController::class, 'halaman'])
    ->middleware(['auth', \App\Http\Middleware\NoCache::class])
    ->name('dasbor.index');

// Data dasbor untuk semua peran (US-011, B-120, T-002)
Route::get('/api/dasbor', [\App\Http\Controllers\DasborDataController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\NoCache::class])
    ->name('api.dasbor.index');

// Ringkasan data khusus bidang milik pengguna yang sedang login (T-008, B-121).
Route::get('/api/dasbor-bidang/ringkasan', \App\Http\Controllers\RingkasanBidangController::class)
    ->middleware([
        'auth',
        \App\Support\PeranProgramKerja::middleware(\App\Support\PeranProgramKerja::LIHAT_BIDANG_SENDIRI),
        \App\Http\Middleware\NoCache::class,
    ])
    ->name('api.dasbor-bidang.ringkasan');
