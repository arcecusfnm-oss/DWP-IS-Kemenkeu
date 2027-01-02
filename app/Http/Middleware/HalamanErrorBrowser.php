<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * B-118: sebagian controller membalas error sebagai JSON. Bila alamatnya dibuka
 * langsung di browser, balasan itu ditampilkan sebagai halaman error.
 * Permintaan dari kode (fetch, tes JSON) dan selain GET tidak diubah.
 */
class HalamanErrorBrowser
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $dibukaDiBrowser = $request->isMethod('GET')
            && ! $request->expectsJson()
            && str_contains((string) $request->header('Accept'), 'text/html');

        if ($dibukaDiBrowser && $response instanceof JsonResponse && $response->getStatusCode() >= 400) {
            abort($response->getStatusCode());
        }

        return $response;
    }
}
