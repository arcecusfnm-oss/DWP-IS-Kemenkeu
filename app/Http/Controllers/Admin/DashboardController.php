<?php

namespace App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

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

        // Ketua DWP: query sama dengan StrukturOrganisasiController.
        // leftJoin supaya slot kosong tetap muncul dengan nama null.
        $ketua = DB::table('jabatan_dwp as j')
            ->leftJoin('anggota as a', function ($join) {
                $join->on('a.id_anggota', '=', 'j.id_anggota')
                    ->whereNull('a.dihapus_pada')
                    ->where('a.status', 'aktif');
            })
            ->where('j.jenis', 'ketua')
            ->orderBy('j.urutan')
            ->orderBy('j.id_jabatan')
            ->first(['j.nama_jabatan', 'a.nama_lengkap']);

        $ketuaDwp = [
            'jabatan' => $ketua->nama_jabatan ?? 'Ketua DWP',
            'nama'    => $ketua->nama_lengkap ?? null,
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