<?php

namespace App\Http\Middleware;

use App\Support\PeranPemantau;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $pengguna = $request->user();

        if (! $pengguna) {
            abort(401, 'Silakan masuk terlebih dahulu.');
        }

        $namaPeran = $pengguna->peran?->nama_peran;

        // Ketua DWP dan Wakil Ketua boleh membuka apa pun yang boleh dibaca Penasihat,
        // tetapi tidak untuk permintaan yang mengubah data.
        $ikutPenasihat = $request->isMethodSafe()
            && in_array('Penasihat', $roles, true)
            && in_array($namaPeran, PeranPemantau::IKUT_PENASIHAT, true);

        if (! $namaPeran || ! (in_array($namaPeran, $roles, true) || $ikutPenasihat)) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        return $next($request);
    }
}
