<?php

namespace App\Http\Controllers;

use App\Support\LogKeamanan;
use App\Support\PesanHasilSimpan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * T-133 (B-097, US-189): tambah dan daftar vendor.
 * T-138 (B-098, US-190): ubah seluruh kolom vendor.
 *
 * Akses  : hanya Bendahara (middleware role:Bendahara di routes/web.php).
 * Aturan : nama dan kontak wajib; nama vendor tidak boleh sama agar data tidak ganda.
 */
class VendorController extends Controller
{
    private const PESAN_NAMA_SUDAH_ADA = 'Nama vendor sudah ada.';

    /** Halaman Data Vendor (T-134); datanya diambil dari index(). */
    public function halaman(): View
    {
        return view('keuangan.vendor.index');
    }

    /** Seluruh vendor menurut abjad; dipakai halaman Data Vendor. */
    public function index(): JsonResponse
    {
        $vendor = DB::table('vendor')
            ->orderBy('nama_vendor')
            ->get(['id_vendor', 'nama_vendor', 'kontak']);

        return response()->json([
            'total' => $vendor->count(),
            'pesan' => $vendor->isEmpty() ? 'Belum ada vendor' : null,
            'data' => $vendor,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validasi($request);

        $waktu = now();

        try {
            $idVendor = DB::table('vendor')->insertGetId([
                'nama_vendor' => $data['nama_vendor'],
                'kontak' => $data['kontak'],
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ], 'id_vendor');
        } catch (UniqueConstraintViolationException) {
            // Dua permintaan bersamaan dengan nama sama: indeks unik menolak yang kedua.
            throw ValidationException::withMessages(['nama_vendor' => self::PESAN_NAMA_SUDAH_ADA]);
        }

        // Nama dan kontak tidak ditulis di log.
        LogKeamanan::catat('tambah_vendor', 'berhasil', $request, Auth::id(), [
            'id_vendor' => $idVendor,
        ]);

        return response()->json([
            'pesan' => PesanHasilSimpan::SUKSES,
            'data' => [
                'id_vendor' => $idVendor,
                'nama_vendor' => $data['nama_vendor'],
                'kontak' => $data['kontak'],
            ],
        ], 201);
    }

    /** Ubah nama dan kontak vendor. Pilihan di formulir pengeluaran ikut berubah. */
    public function update(Request $request, int $id): JsonResponse
    {
        $lama = DB::table('vendor')->where('id_vendor', $id)->first(['nama_vendor', 'kontak']);

        if (! $lama) {
            return response()->json(['pesan' => 'Vendor tidak ditemukan.'], 404);
        }

        $data = $this->validasi($request, $id);

        try {
            DB::table('vendor')->where('id_vendor', $id)->update([
                'nama_vendor' => $data['nama_vendor'],
                'kontak' => $data['kontak'],
                'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nama_vendor' => self::PESAN_NAMA_SUDAH_ADA]);
        }

        // Yang dicatat hanya kolom yang berubah, bukan isinya.
        LogKeamanan::catat('ubah_vendor', 'berhasil', $request, Auth::id(), [
            'id_vendor' => $id,
            'kolom_berubah' => array_keys(array_diff_assoc($data, (array) $lama)),
        ]);

        return response()->json([
            'pesan' => PesanHasilSimpan::SUKSES,
            'data' => [
                'id_vendor' => $id,
                'nama_vendor' => $data['nama_vendor'],
                'kontak' => $data['kontak'],
            ],
        ]);
    }

    /** Aturan yang sama untuk tambah dan ubah; saat ubah, namanya sendiri tidak dianggap ganda. */
    private function validasi(Request $request, ?int $kecualiId = null): array
    {
        return $request->validate([
            'nama_vendor' => [
                'bail', 'required', 'string', 'max:150',
                Rule::unique('vendor', 'nama_vendor')->ignore($kecualiId, 'id_vendor'),
            ],
            'kontak' => ['bail', 'required', 'string', 'max:100'],
        ], [
            'nama_vendor.required' => 'Nama vendor wajib diisi.',
            'nama_vendor.string' => 'Nama vendor tidak valid.',
            'nama_vendor.max' => 'Nama vendor maksimal 150 karakter.',
            'nama_vendor.unique' => self::PESAN_NAMA_SUDAH_ADA,
            'kontak.required' => 'Kontak wajib diisi.',
            'kontak.string' => 'Kontak tidak valid.',
            'kontak.max' => 'Kontak maksimal 100 karakter.',
        ]);
    }
}
