<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LampiranPermintaanDanaController extends Controller
{
    private const MAX_SIZE_KB = 5120;

    private const ALLOWED_MIME = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    public function store(Request $request, int $idPermintaan): JsonResponse
    {
        $request->validate([
            'lampiran' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:' . self::MAX_SIZE_KB],
        ], [
            'lampiran.required' => 'Pilih berkas terlebih dahulu.',
            'lampiran.mimes' => 'Berkas harus berupa PDF, JPG, atau PNG.',
            'lampiran.max' => 'Ukuran berkas tidak boleh lebih dari 5 MB.',
            'lampiran.uploaded' => 'Berkas gagal diunggah. Ukurannya mungkin melebihi batas server.',
        ]);

        $permintaan = DB::table('permintaan_dana')
            ->where('id_permintaan_dana', $idPermintaan)
            ->first();

        if (! $permintaan) {
            return response()->json(['pesan' => 'Permintaan dana tidak ditemukan.'], 404);
        }

        $user = $request->user();
        $idBidangPengguna = $this->resolveIdBidangPengguna($user);

        if (! $idBidangPengguna || (int) $permintaan->id_bidang !== $idBidangPengguna) {
            return response()->json([
                'pesan' => 'Anda hanya dapat mengunggah lampiran untuk permintaan dana bidang Anda sendiri.',
            ], 403);
        }

        if (! in_array(strtolower((string) $permintaan->status), ['diajukan', 'dikembalikan'], true)) {
            return response()->json([
                'pesan' => 'Lampiran hanya bisa ditambah saat permintaan berstatus diajukan atau dikembalikan.',
            ], 422);
        }

        $file = $request->file('lampiran');
        $realPath = $file->getRealPath();

        if (! $realPath || ! is_file($realPath)) {
            return response()->json([
                'pesan' => 'Berkas lampiran tidak valid.',
            ], 422);
        }

        $detectedMime = $this->detectRealMimeType($realPath);

        if (! in_array($detectedMime, self::ALLOWED_MIME, true) || ! $this->hasValidFileSignature($realPath, $detectedMime)) {
            return response()->json(['pesan' => 'Isi berkas harus benar PDF, JPG, atau PNG.'], 422);
        }

        if ($detectedMime !== 'application/pdf' && $file->getSize() > 2 * 1024 * 1024) {
            return response()->json(['pesan' => 'Ukuran foto tidak boleh lebih dari 2 MB.'], 422);
        }

        $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][$detectedMime];
        $namaSimpan = now()->format('Ymd_His') . '_' . Str::uuid() . '.' . $ext;
        $relativePath = "lampiran-permintaan-dana/{$idPermintaan}/{$namaSimpan}";

        Storage::disk('local')->putFileAs(
            "lampiran-permintaan-dana/{$idPermintaan}",
            $file,
            $namaSimpan
        );

        $ukuranByte = (int) Storage::disk('local')->size($relativePath);
        $namaAsli = Str::limit((string) $file->getClientOriginalName(), 255, '');

        try {
            $idLampiran = DB::table('lampiran_permintaan_dana')->insertGetId([
                'id_permintaan_dana' => $idPermintaan,
                'nama_asli' => $namaAsli,
                'path_penyimpanan' => $relativePath,
                'mime_type' => $detectedMime,
                'ukuran_byte' => $ukuranByte,
                'diunggah_oleh' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_lampiran_permintaan_dana');
        } catch (QueryException $e) {
            Storage::disk('local')->delete($relativePath);

            Log::error('Gagal menyimpan metadata lampiran permintaan dana', [
                'id_permintaan_dana' => $idPermintaan,
                'pengguna_id' => Auth::id(),
                'kode_galat' => $e->getCode(),
            ]);

            return response()->json(['pesan' => 'Gagal menyimpan lampiran permintaan dana.'], 500);
        }

        Log::info('permintaan_dana.lampiran_diunggah', [
            'id_lampiran_permintaan_dana' => $idLampiran,
            'id_permintaan_dana' => $idPermintaan,
            'mime_type' => $detectedMime,
            'ukuran_byte' => $ukuranByte,
            'diunggah_oleh' => Auth::id(),
        ]);

        return response()->json([
            'pesan' => 'Lampiran permintaan dana berhasil diunggah.',
            'data' => [
                'id_lampiran_permintaan_dana' => $idLampiran,
                'id_permintaan_dana' => $idPermintaan,
                'nama_asli' => $namaAsli,
                'mime_type' => $detectedMime,
                'ukuran_byte' => $ukuranByte,
                'diunggah_oleh' => Auth::id(),
            ],
        ], 201);
    }

    public function show(Request $request, int $idPermintaan, int $idLampiran): StreamedResponse|JsonResponse
    {
        $permintaan = DB::table('permintaan_dana')
            ->where('id_permintaan_dana', $idPermintaan)
            ->first();

        if (! $permintaan) {
            return response()->json(['pesan' => 'Permintaan dana tidak ditemukan.'], 404);
        }

        $lampiran = DB::table('lampiran_permintaan_dana')
            ->where('id_lampiran_permintaan_dana', $idLampiran)
            ->where('id_permintaan_dana', $idPermintaan)
            ->first();

        if (! $lampiran) {
            return response()->json(['pesan' => 'Lampiran tidak ditemukan.'], 404);
        }

        $user = $request->user();
        $namaPeran = $user?->peran?->nama_peran ?? $user?->role ?? '';
        $isPengelolaLuas = $namaPeran === 'Bendahara' || \App\Support\PeranPemantau::adalah($namaPeran);

        if (! $isPengelolaLuas) {
            $idBidangPengguna = $this->resolveIdBidangPengguna($user);
            if (! $idBidangPengguna || (int) $permintaan->id_bidang !== $idBidangPengguna) {
                return response()->json([
                    'pesan' => 'Anda tidak memiliki hak akses untuk melihat lampiran ini.',
                ], 403);
            }
        }

        if (! Storage::disk('local')->exists($lampiran->path_penyimpanan)) {
            return response()->json(['pesan' => 'Berkas lampiran tidak ditemukan di penyimpanan.'], 404);
        }

        Log::info('permintaan_dana.lampiran_dilihat', [
            'id_lampiran_permintaan_dana' => $idLampiran,
            'id_permintaan_dana' => $idPermintaan,
            'dilihat_oleh' => Auth::id(),
            'peran' => $namaPeran,
        ]);

        $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $lampiran->nama_asli) ?: 'lampiran';

        return Storage::disk('local')->response($lampiran->path_penyimpanan, $safeFilename, [
            'Content-Type' => $lampiran->mime_type,
            'Content-Disposition' => 'inline; filename="' . $safeFilename . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, int $idPermintaan, int $idLampiran): JsonResponse
    {
        $permintaan = DB::table('permintaan_dana')
            ->where('id_permintaan_dana', $idPermintaan)
            ->first();

        if (! $permintaan) {
            return response()->json(['pesan' => 'Permintaan dana tidak ditemukan.'], 404);
        }

        if ((int) $permintaan->id_bidang !== $this->resolveIdBidangPengguna($request->user())) {
            return response()->json(['pesan' => 'Anda tidak berhak menghapus lampiran ini.'], 403);
        }

        if (! in_array(strtolower((string) $permintaan->status), ['diajukan', 'dikembalikan'], true)) {
            return response()->json(['pesan' => 'Lampiran tidak bisa dihapus pada status ini.'], 422);
        }

        $query = DB::table('lampiran_permintaan_dana')
            ->where('id_lampiran_permintaan_dana', $idLampiran)
            ->where('id_permintaan_dana', $idPermintaan);

        $lampiran = $query->first();

        if (! $lampiran) {
            return response()->json(['pesan' => 'Lampiran tidak ditemukan.'], 404);
        }

        $query->delete();
        Storage::disk('local')->delete($lampiran->path_penyimpanan);

        Log::info('permintaan_dana.lampiran_dihapus', [
            'id_lampiran_permintaan_dana' => $idLampiran,
            'id_permintaan_dana' => $idPermintaan,
            'dihapus_oleh' => Auth::id(),
        ]);

        return response()->json(['pesan' => 'Lampiran dihapus.']);
    }

    private function detectRealMimeType(string $path): ?string
    {
        if (! function_exists('finfo_open')) {
            return null;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if (! $finfo) {
            return null;
        }

        $mime = finfo_file($finfo, $path) ?: null;
        finfo_close($finfo);

        return $mime;
    }

    private function hasValidFileSignature(string $path, ?string $mime): bool
    {
        $handle = @fopen($path, 'rb');
        if (! $handle) {
            return false;
        }

        $header = fread($handle, 8);
        fclose($handle);

        if ($header === false || $header === '') {
            return false;
        }

        return match ($mime) {
            'application/pdf' => str_starts_with($header, '%PDF-'),
            'image/png' => str_starts_with($header, "\x89PNG\r\n\x1a\n"),
            'image/jpeg' => str_starts_with($header, "\xFF\xD8\xFF"),
            default => false,
        };
    }

    private function resolveIdBidangPengguna(mixed $user): ?int
    {
        if (! $user) {
            return null;
        }

        if (! empty($user->id_bidang)) {
            return (int) $user->id_bidang;
        }

        if (! empty($user->id_anggota) && Schema::hasTable('anggota')) {
            $idBidangAnggota = DB::table('anggota')
                ->where('id_anggota', $user->id_anggota)
                ->value('id_bidang');

            if ($idBidangAnggota) {
                return (int) $idBidangAnggota;
            }
        }

        if (Schema::hasTable('pengguna_bidang')) {
            $idBidangPivot = DB::table('pengguna_bidang')
                ->where('id_pengguna', $user->id_pengguna)
                ->value('id_bidang');

            if ($idBidangPivot) {
                return (int) $idBidangPivot;
            }
        }

        return null;
    }
}