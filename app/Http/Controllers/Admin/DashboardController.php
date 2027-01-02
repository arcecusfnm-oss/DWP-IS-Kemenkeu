<?php

namespace App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Support\JabatanDwp;

class DashboardController extends Controller
{
    public function index()
    {
        $user = request()->user();

        $namaUser  = 'Ny. ' . $user->nama_lengkap;
        $peranUser = DB::table('peran')->where('id_peran', $user->id_peran)->value('nama_peran');

        // Dari data anggota, sama dengan daftar di Kelola Anggota (bukan jumlah akun).
        $totalAnggota = DB::table('anggota')->whereNull('dihapus_pada')->count();

        // Sama dengan daftar di halaman Program Kerja (seluruhBidang): join ke bidang, tanpa filter status.
        $totalProgramKerja = DB::table('program_kerja')
            ->join('bidang', 'bidang.id_bidang', '=', 'program_kerja.id_bidang')
            ->whereNull('program_kerja.dihapus_pada')
            ->whereNull('program_kerja.diarsipkan_pada')
            ->count();

        $totalSuratMasuk = DB::table('surat_masuk')->count();

        // Laporan yang menunggu diperiksa, sama dengan antrean di halaman Pemeriksaan Laporan.
        $totalLaporanMenunggu = DB::table('laporan_kegiatan')
            ->where('status', 'Terkirim')
            ->whereNull('diarsipkan_pada')
            ->count();

        // Ketua DWP: sumbernya sama dengan bagan struktur (akun pemegang jabatan).
        $ketua = JabatanDwp::daftar()->firstWhere('jenis', 'ketua');

        $ketuaDwp = [
            'jabatan' => $ketua->nama_jabatan ?? 'Ketua DWP',
            'nama'    => $ketua && $ketua->status === 'aktif' ? $ketua->nama_lengkap : null,
        ];

        return view('admin.dashboard', compact(
            'namaUser',
            'peranUser',
            'totalAnggota',
            'totalProgramKerja',
            'totalSuratMasuk',
            'totalLaporanMenunggu',
            'ketuaDwp'
        ));
    }
}