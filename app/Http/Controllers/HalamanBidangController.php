<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HalamanBidangController extends Controller
{
    public function show(int $idBidang)
    {
        $peran = Auth::user()->peran?->nama_peran;

        // [layout, tujuan breadcrumb "Dasbor"], sama dengan redirect login
        [$layout, $urlDasbor] = match ($peran) {
            'Admin'           => ['layouts.admin', route('admin.dashboard')],
            'Penasihat', 'Ketua DWP', 'Penanggung Jawab'
                              => ['layouts.penasihat', route('dasbor.index')],
            'Bendahara'       => ['layouts.bendahara', route('dasbor.index')],
            'Anggota Bidang'  => ['layouts.bidang', route('dasbor.bidang')],
            'Pimpinan Bidang' => ['layouts.bidang', route('dasbor.index')],
            default           => ['layouts.bidang', url('/struktur-organisasi')],
        };

        $statusHttp = DB::table('bidang')->where('id_bidang', $idBidang)->exists() ? 200 : 404;

        return response()->view('bidang.halaman', [
            'idBidang'  => $idBidang,
            'layout'    => $layout,
            'urlDasbor' => $urlDasbor,
        ], $statusHttp);
    }
}