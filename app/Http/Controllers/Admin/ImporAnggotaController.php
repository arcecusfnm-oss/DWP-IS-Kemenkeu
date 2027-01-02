<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ImporAnggotaService;
use App\Support\LogKeamanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class ImporAnggotaController extends Controller
{
    private const MIME_CSV = [
        'text/plain',
        'text/csv',
        'text/x-csv',
        'application/csv',
        'application/vnd.ms-excel',
    ];

    private const MIME_XLSX = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
    ];

    public function store(Request $request, ImporAnggotaService $service)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ], [
            'file.required' => 'Silakan pilih file yang akan diimpor.',
            'file.file' => 'File yang diunggah tidak valid.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $file = $request->file('file');
        $ekstensi = strtolower($file->getClientOriginalExtension());
        $mime = strtolower((string) $file->getMimeType());

        $namaFile = preg_replace(
            '/[\x00-\x1F\x7F]/',
            '',
            basename($file->getClientOriginalName())
        );
        $namaFile = mb_substr($namaFile, 0, 150);

        $mimeValid = match ($ekstensi) {
            'csv' => in_array($mime, self::MIME_CSV, true),
            'xlsx' => in_array($mime, self::MIME_XLSX, true),
            default => false,
        };

        if (! $mimeValid) {
            Log::warning('Impor anggota ditolak karena format file tidak sesuai.', [
                'waktu' => now()->toIso8601String(),
                'id_aktor' => Auth::id(),
                'nama_file' => $namaFile,
                'ekstensi' => $ekstensi,
                'mime' => $mime,
            ]);

            return back()
                ->withErrors([
                    'file' => 'Format atau tipe file tidak sesuai. Gunakan file CSV atau XLSX yang valid.',
                ])
                ->withInput();
        }

        // Setiap akun baru butuh hash kata sandi, jadi berkas besar bisa lebih lama dari 30 detik.
        set_time_limit(300);

        try {
            $hasil = $service->impor($file, (int) Auth::id());

            foreach ($hasil['akun_dibuat'] as $akun) {
                LogKeamanan::catat('buat_akun', 'berhasil', $request, (int) Auth::id(), [
                    'akun' => LogKeamanan::idAnonim((int) $akun['id_pengguna']),
                ]);
            }

            Log::info('Impor anggota berhasil diproses.', [
                'waktu' => now()->toIso8601String(),
                'id_aktor' => Auth::id(),
                'nama_file' => $namaFile,
                'jumlah_total' => $hasil['total'] ?? 0,
                'jumlah_berhasil' => $hasil['berhasil'] ?? 0,
                'jumlah_gagal' => $hasil['gagal'] ?? 0,
                'jumlah_akun_dibuat' => count($hasil['akun_dibuat']),
            ]);

            return redirect()
                ->route('admin.anggota.index')
                ->with('hasil_impor', $hasil);
        } catch (RuntimeException $e) {
            Log::warning('Impor anggota gagal diproses.', [
                'waktu' => now()->toIso8601String(),
                'id_aktor' => Auth::id(),
                'nama_file' => $namaFile,
                'jumlah_berhasil' => 0,
                'jumlah_gagal' => 1,
                'jenis_kegagalan' => 'validasi_atau_pemrosesan',
            ]);

            return back()
                ->withErrors(['file' => $e->getMessage()])
                ->withInput();
        } catch (Throwable $e) {
            Log::error('Terjadi kesalahan saat memproses impor anggota.', [
                'waktu' => now()->toIso8601String(),
                'id_aktor' => Auth::id(),
                'nama_file' => $namaFile,
                'jumlah_berhasil' => 0,
                'jumlah_gagal' => 1,
                'jenis_kegagalan' => 'kesalahan_internal',
            ]);

            return back()
                ->withErrors([
                    'file' => 'Terjadi kesalahan saat memproses file. Periksa format file dan coba kembali.',
                ])
                ->withInput();
        }
    }
}
