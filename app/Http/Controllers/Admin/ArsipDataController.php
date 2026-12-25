<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProgramKerja;
use App\Models\LaporanKegiatan;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;

class ArsipDataController extends Controller
{
    private function pastikanAdmin(Request $request): void
    {
        $pengguna = $request->user();
        $peran = $pengguna?->peran?->nama_peran;

        if ($peran !== 'Admin') {
            Log::warning('Akses daftar/detail arsip data ditolak.', [
                'id_pengguna' => $pengguna?->id_pengguna,
                'peran' => $peran,
                'rute' => $request->path(),
                'metode' => $request->method(),
            ]);

            abort(403, 'Akses ditolak');
        }
    }

    public function index(Request $request): View
    {
        $this->pastikanAdmin($request);

        $programKerja = ProgramKerja::query()
            ->whereNotNull('diarsipkan_pada')
            ->orderByDesc('diarsipkan_pada')
            ->get();

        $laporanKegiatan = LaporanKegiatan::query()
            ->whereNotNull('diarsipkan_pada')
            ->orderByDesc('diarsipkan_pada')
            ->get();

        return view('admin.arsip-data.index', compact(
            'programKerja',
            'laporanKegiatan'
        ));
    }

    public function detail(Request $request, string $jenis, int $id): View
    {
        $this->pastikanAdmin($request);

        abort_unless(
            in_array($jenis, ['program-kerja', 'laporan-kegiatan'], true),
            404
        );

        if ($jenis === 'program-kerja') {
            $data = ProgramKerja::query()
                ->whereNotNull('diarsipkan_pada')
                ->findOrFail($id);

            $judul = 'Detail Arsip Program Kerja';
            $jenisLabel = 'Program Kerja';
        } else {
            $data = LaporanKegiatan::query()
                ->whereNotNull('diarsipkan_pada')
                ->findOrFail($id);

            $judul = 'Detail Arsip Laporan Kegiatan';
            $jenisLabel = 'Laporan Kegiatan';
        }

        return view('admin.arsip-data.detail', compact(
            'data',
            'judul',
            'jenis',
            'jenisLabel'
        ));
    }
}
