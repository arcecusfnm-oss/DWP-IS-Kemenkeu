<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PencarianKeahlianController extends Controller
{
    public function cari(Request $request)
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $kataKunci = str_replace(
            ['!', '%', '_'],
            ['!!', '!%', '!_'],
            trim($validated['q'])
        );

        $query = DB::table('anggota')
            ->leftJoin('bidang', 'anggota.id_bidang', '=', 'bidang.id_bidang')
            ->leftJoin('unit_kerja', 'anggota.id_unit_kerja', '=', 'unit_kerja.id_unit_kerja')
            ->where('anggota.status', 'aktif')
            ->whereNull('anggota.dihapus_pada')
            ->whereRaw(
                "anggota.keahlian LIKE ? ESCAPE '!'",
                ['%' . $kataKunci . '%']
            )
            ->select(
                'anggota.nama_lengkap',
                'bidang.nama_bidang',
                'unit_kerja.nama_unit_kerja'
            )
            ->orderBy('anggota.nama_lengkap');

        $paginasi = $query->paginate(10);

        return response()->json([
            'hasil' => $paginasi->items(),
            'pagination' => [
                'current_page' => $paginasi->currentPage(),
                'last_page' => $paginasi->lastPage(),
                'per_page' => $paginasi->perPage(),
                'total' => $paginasi->total(),
            ],
        ]);
    }
}
