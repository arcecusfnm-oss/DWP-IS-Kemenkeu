<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class AlokasiDanaController extends Controller
{
    /** Formulir Catat Alokasi Dana (T-116, B-102). */
    public function create(): View
    {
        return view('keuangan.alokasi-dana.tambah', [
            'daftarBidang' => DB::table('bidang')->orderBy('nama_bidang')->get(['id_bidang', 'nama_bidang']),
            'daftarRekening' => DB::table('rekening')->where('aktif', true)
                ->orderBy('nama_rekening')->get(['id_rekening', 'nama_rekening']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_bidang' => ['bail', 'required', 'integer', 'exists:bidang,id_bidang'],
            'nominal' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            'id_rekening_asal' => ['bail', 'required', 'integer',
                Rule::exists('rekening', 'id_rekening')->where('aktif', true)],
            'tanggal' => ['bail', 'required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ], [
            'id_bidang.required' => 'Bidang wajib dipilih.',
            'id_bidang.exists' => 'Bidang tidak tersedia.',
            'nominal.required' => 'Nominal wajib diisi.',
            'nominal.numeric' => 'Nominal harus berupa angka.',
            'nominal.decimal' => 'Nominal maksimal dua angka di belakang koma.',
            'nominal.min' => 'Nominal harus lebih dari 0.',
            'nominal.max' => 'Nominal terlalu besar.',
            'id_rekening_asal.required' => 'Rekening asal wajib dipilih.',
            'id_rekening_asal.exists' => 'Rekening asal tidak aktif atau tidak ditemukan.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak sah.',
            'keterangan.max' => 'Keterangan maksimal 2000 karakter.',
        ]);

        $data = [
            'id_bidang' => (int) $validated['id_bidang'],
            'nominal' => round((float) $validated['nominal'], 2),
            'id_rekening_asal' => (int) $validated['id_rekening_asal'],
            'tanggal' => $validated['tanggal'],
            // Kolom keterangan tidak boleh null, jadi kosong disimpan sebagai string kosong.
            'keterangan' => $validated['keterangan'] ?? '',
            'dicatat_oleh' => Auth::id(),
        ];

        try {
            $idAlokasi = DB::table('alokasi_dana')->insertGetId(
                $data + ['created_at' => now(), 'updated_at' => now()],
                'id_alokasi_dana'
            );
        } catch (QueryException $e) {
            Log::error('Gagal mencatat alokasi dana ke bidang', [
                'pencatat_id' => Auth::id(),
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['pesan' => 'Gagal mencatat alokasi dana.'], 500);
            }

            return back()->withInput()->with('galat_alokasi', 'Gagal mencatat alokasi dana. Silakan coba lagi.');
        }

        Log::info('keuangan.alokasi_dana_dicatat', [
            'id_alokasi_dana' => $idAlokasi,
            'id_bidang' => $data['id_bidang'],
            'id_rekening_asal' => $data['id_rekening_asal'],
            'dicatat_oleh' => $data['dicatat_oleh'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan' => 'Alokasi dana ke bidang berhasil dicatat.',
                'data' => ['id_alokasi_dana' => $idAlokasi] + array_merge($data, [
                    'nominal' => number_format($data['nominal'], 2, '.', ''),
                ]),
            ], 201);
        }

        return redirect()->route('keuangan.alokasi-dana.index')
            ->with('sukses_alokasi', 'Alokasi dana berhasil dicatat.');
    }
}