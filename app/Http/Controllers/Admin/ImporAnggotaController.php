<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ImporAnggotaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class ImporAnggotaController extends Controller
{
    public function store(Request $request, ImporAnggotaService $service)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $file = $request->file('file');
        $ekstensi = strtolower($file->getClientOriginalExtension());

        if (! in_array($ekstensi, ['csv', 'xlsx'], true)) {
            return back()
                ->withErrors(['file' => 'Format file harus CSV atau XLSX.'])
                ->withInput();
        }

        try {
            $hasil = $service->impor($file, (int) Auth::id());

            return redirect()
                ->route('admin.anggota.index')
                ->with('hasil_impor', $hasil);
        } catch (RuntimeException $e) {
            return back()
                ->withErrors(['file' => $e->getMessage()])
                ->withInput();
        }
    }
}
