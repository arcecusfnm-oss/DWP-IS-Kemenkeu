<?php

use App\Support\PesanHasilSimpan;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\WajibGantiKataSandi::class,
            \App\Http\Middleware\HalamanErrorBrowser::class,
        ]);

        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // JSON untuk permintaan dari kode (fetch, tes JSON). Alamat /api/ yang
        // dibuka langsung di browser (Accept memuat text/html) mendapat halaman
        // biasa: 403/404/500 bergaya aplikasi, atau diarahkan ke halaman masuk.
        $mauJson = fn (Request $request): bool => $request->expectsJson()
            || ($request->is('api/*') && ! str_contains((string) $request->header('Accept'), 'text/html'));

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, \Throwable $e): bool => $mauJson($request)
        );

        // Jangan perlakukan validasi, autentikasi, dan HTTP 4xx
        // sebagai kesalahan server.
        $bukanErrorServer = function (\Throwable $e): bool {
            return $e instanceof ValidationException
                || $e instanceof AuthenticationException
                || ($e instanceof HttpExceptionInterface
                    && $e->getStatusCode() < 500);
        };

        // Catat kesalahan server.
        $exceptions->report(function (\Throwable $e) use ($bukanErrorServer): ?bool {
            if ($bukanErrorServer($e)) {
                return null;
            }

            $incidentId = (string) Str::uuid();

            request()->attributes->set('incident_id', $incidentId);

            Log::error('Terjadi kesalahan pada aplikasi.', [
                'incident_id' => $incidentId,
                'exception' => get_class($e),
                'code' => $e->getCode(),
            ]);

            // Mencegah pencatatan otomatis kedua kali.
            return false;
        });

                // Catat akses ditolak (403) secara terpusat.
        $exceptions->render(function (
            HttpExceptionInterface $e,
            Request $request
        ) {
            if (in_array($e->getStatusCode(), [403, 419], true)) {
                $idPengguna = $request->user()?->getKey();

                \App\Support\LogKeamanan::catat(
                    $e->getStatusCode() === 419 ? 'csrf_ditolak' : 'akses_ditolak',
                    'ditolak',
                    $request,
                    $idPengguna !== null ? (int) $idPengguna : null,
                    ['rute' => $request->path(), 'metode' => $request->method()]
                );
            }

            return null; // biar render bawaan tetap jalan
        });

        // B-118 (T-167): validasi gagal pada permintaan JSON memakai pesan umum
        // berbahasa Indonesia; rincian per kolom tetap di "errors".
        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null; // form biasa: redirect + $errors bawaan
            }

            return response()->json([
                'message' => PesanHasilSimpan::VALIDASI,
                'pesan'   => PesanHasilSimpan::VALIDASI,
                'errors'  => $e->errors(),
            ], $e->status);
        });

        // Tampilkan pesan umum hanya untuk kesalahan server.
        $exceptions->render(function (
            \Throwable $e,
            Request $request
        ) use ($bukanErrorServer, $mauJson) {
            if ($bukanErrorServer($e)) {
                return null;
            }

            $incidentId = $request->attributes->get('incident_id');

            if (!is_string($incidentId)) {
                $incidentId = (string) Str::uuid();

                Log::error('Terjadi kesalahan pada aplikasi.', [
                    'incident_id' => $incidentId,
                    'exception' => get_class($e),
                    'code' => $e->getCode(),
                ]);
            }

            $status = $e instanceof HttpExceptionInterface
                ? $e->getStatusCode()
                : 500;

            if ($mauJson($request)) {
                return response()->json([
                    'message'     => PesanHasilSimpan::KESALAHAN_SISTEM,
                    'pesan'       => PesanHasilSimpan::KESALAHAN_SISTEM,
                    'incident_id' => $incidentId,
                ], $status);
            }

            return response()->view('errors.500', [
                'incidentId' => $incidentId,
            ], $status);
        });
    })->create();
