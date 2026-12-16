<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class HalamanBidangController extends Controller
{
    public function show(int $idBidang)
    {
        $peran = Auth::user()->peran?->nama_peran;

        // [layout, tujuan breadcrumb "Dasbor"], sama dengan redirect login
        [$layout, $urlDasbor] = match ($peran) {
            'Admin'     => ['layouts.admin', route('admin.dashboard')],
            'Penasihat' => ['layouts.penasihat', route('penasihat.program-kerja.index')],
            'Bendahara' => ['layouts.bendahara', url('/struktur-organisasi')],
            'Anggota Bidang' => ['layouts.bidang', route('dasbor.bidang')],
            default     => ['layouts.bidang', route('program-kerja.bidang-saya')],
        };

        return view('bidang.halaman', [
            'idBidang'  => $idBidang,
            'layout'    => $layout,
            'urlDasbor' => $urlDasbor,
        ]);
    }
}