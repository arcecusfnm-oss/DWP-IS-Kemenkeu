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

        $totalAnggota = DB::table('pengguna')->whereNull('dihapus_pada')->count();

        // Sama dengan daftar di halaman Program Kerja (seluruhBidang): join ke bidang, tanpa filter status.
        $totalProgramKerja = DB::table('program_kerja')
            ->join('bidang', 'bidang.id_bidang', '=', 'program_kerja.id_bidang')
            ->whereNull('program_kerja.diarsipkan_pada')
            ->count();

        $totalSuratMasuk = DB::table('surat_masuk')->count();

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
            'ketuaDwp'
        ));
    }
}