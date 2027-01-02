<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AnggaranProgramKerjaController extends Controller
{
    /** Halaman Anggaran (T-104); datanya diambil dari index(). */
    public function halaman(): View
    {
        $peran = Auth::user()->peran?->nama_peran;
        $bolehBuat = $peran === 'Bendahara';

        return view('keuangan.anggaran.index', [
            'bolehBuat' => $bolehBuat,
            'adalahPenasihat' => \App\Support\PeranPemantau::adalah($peran),
            // Pilihan formulir hanya dikirim kepada yang boleh membuat anggaran.
            'daftarBidang' => $bolehBuat
                ? DB::table('bidang')->orderBy('nama_bidang')->get(['id_bidang', 'nama_bidang'])
                : collect(),
            'daftarProgram' => $bolehBuat
                ? DB::table('program_kerja')
                    ->whereNull('dihapus_pada')
                    ->whereNull('diarsipkan_pada')
                    ->orderBy('nama_program')
                    ->get(['id_program_kerja', 'nama_program', 'id_bidang'])
                : collect(),
            'daftarKategori' => $bolehBuat
                ? DB::table('kategori_keuangan')
                    ->where('aktif', true)
                    ->whereIn('jenis', ['keluar', 'keduanya'])
                    ->orderBy('nama_kategori')
                    ->get(['id_kategori_keuangan', 'nama_kategori'])
                : collect(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $namaPeran = $user?->peran?->nama_peran ?? $user?->role ?? '';
        $isPengelolaLuas = $namaPeran === 'Bendahara' || \App\Support\PeranPemantau::adalah($namaPeran);

        $query = DB::table('anggaran_program_kerja as apk')
            ->join('bidang as b', 'b.id_bidang', '=', 'apk.id_bidang')
            ->join('program_kerja as pk', 'pk.id_program_kerja', '=', 'apk.id_program_kerja')
            ->leftJoin('kategori_keuangan as kk', 'kk.id_kategori_keuangan', '=', 'apk.id_kategori_keuangan')            
            ->select(
                'apk.id_anggaran_program_kerja',
                'apk.id_bidang',
                'b.nama_bidang',
                'apk.id_program_kerja',
                'pk.nama_program',
                'apk.tahun_anggaran',
                'apk.nominal',
                'apk.keterangan',
                'apk.dibuat_oleh',
                'apk.id_kategori_keuangan',
                'kk.nama_kategori',
                'apk.created_at'
            )
            ->orderByDesc('apk.id_anggaran_program_kerja');

        if ($isPengelolaLuas) {
            if ($request->filled('id_bidang')) {
                $query->where('apk.id_bidang', (int) $request->input('id_bidang'));
            }
        } else {
            $idBidangPengguna = $this->resolveIdBidangPengguna($user);
            if (! $idBidangPengguna) {
                return response()->json([
                    'pesan' => 'Akun Anda belum terhubung dengan bidang.',
                ], 403);
            }

            $query->where('apk.id_bidang', $idBidangPengguna);
        }

        if ($request->filled('id_program_kerja')) {
            $query->where('apk.id_program_kerja', (int) $request->input('id_program_kerja'));
        }

        if ($request->filled('tahun_anggaran')) {
            $query->where('apk.tahun_anggaran', (int) $request->input('tahun_anggaran'));
        }

        $items = $query->get()->map(function ($row) {
            return [
                'id_anggaran_program_kerja' => (int) $row->id_anggaran_program_kerja,
                'id_bidang' => (int) $row->id_bidang,
                'nama_bidang' => $row->nama_bidang,
                'id_program_kerja' => (int) $row->id_program_kerja,
                'nama_program' => $row->nama_program,
                'tahun_anggaran' => $row->tahun_anggaran !== null ? (int) $row->tahun_anggaran : null,
                'nominal' => number_format((float) $row->nominal, 2, '.', ''),
                'keterangan' => $row->keterangan,
                'dibuat_oleh' => (int) $row->dibuat_oleh,
                'dibuat_pada' => $row->created_at,
                'id_kategori_keuangan' => $row->id_kategori_keuangan !== null ? (int) $row->id_kategori_keuangan : null,
                'nama_kategori' => $row->nama_kategori,
            ];
        })->values();

        Log::info('keuangan.anggaran_program_kerja_dilihat', [
            'pengguna_id' => $user?->id_pengguna,
            'peran' => $namaPeran,
            'jumlah_data' => $items->count(),
            'filter_bidang' => $request->input('id_bidang'),
        ]);

        return response()->json([
            'total' => $items->count(),
            'data' => $items,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_bidang' => ['required', 'integer', 'exists:bidang,id_bidang'],
            'id_program_kerja' => ['required', 'integer', 'exists:program_kerja,id_program_kerja'],
            'nominal' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'tahun_anggaran' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'id_kategori_keuangan' => ['nullable', 'integer', Rule::exists('kategori_keuangan', 'id_kategori_keuangan')->where('aktif', true)->whereIn('jenis', ['keluar', 'keduanya'])],
        ], [
            'nominal.required' => 'Nominal wajib diisi.',
            'nominal.numeric' => 'Nominal harus berupa angka.',
            'nominal.decimal' => 'Nominal maksimal 2 angka di belakang koma.',
            'nominal.min' => 'Nominal harus lebih besar dari 0.',
            'id_kategori_keuangan.exists' => 'Mata anggaran harus aktif dan berjenis pengeluaran.',
        ]);

        $idBidang = (int) $validated['id_bidang'];
        $idProgramKerja = (int) $validated['id_program_kerja'];

        $prokerQuery = DB::table('program_kerja')
            ->where('id_program_kerja', $idProgramKerja);

        if (Schema::hasColumn('program_kerja', 'dihapus_pada')) {
            $prokerQuery->whereNull('dihapus_pada');
        }

        if (Schema::hasColumn('program_kerja', 'diarsipkan_pada')) {
            $prokerQuery->whereNull('diarsipkan_pada');
        }

        $programKerja = $prokerQuery->first();

        if (! $programKerja) {
            return response()->json([
                'pesan' => 'Program kerja tidak ditemukan atau sudah tidak aktif.',
            ], 422);
        }

        if ((int) $programKerja->id_bidang !== $idBidang) {
            return response()->json([
                'pesan' => 'Program kerja tidak sesuai dengan bidang terpilih.',
            ], 422);
        }

        $tahunAnggaran = $validated['tahun_anggaran'] ?? (
            ! empty($programKerja->tanggal_mulai)
                ? (int) substr((string) $programKerja->tanggal_mulai, 0, 4)
                : (int) date('Y')
        );

        $nominalBulat = round((float) $validated['nominal'], 2);

        try {
            $idAnggaran = DB::table('anggaran_program_kerja')->insertGetId([
                'id_bidang' => $idBidang,
                'id_program_kerja' => $idProgramKerja,
                'tahun_anggaran' => $tahunAnggaran,
                'nominal' => $nominalBulat,
                'keterangan' => $validated['keterangan'] ?? null,
                'dibuat_oleh' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
                'id_kategori_keuangan' => $validated['id_kategori_keuangan'] ?? null,
            ], 'id_anggaran_program_kerja');
        } catch (QueryException $e) {
            Log::error('Gagal membuat anggaran program kerja', [
                'pembuat_id' => Auth::id(),
                'id_bidang' => $idBidang,
                'id_program_kerja' => $idProgramKerja,
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json([
                'pesan' => 'Gagal menyimpan anggaran program kerja.',
            ], 500);
        }

        $namaBidang = DB::table('bidang')->where('id_bidang', $idBidang)->value('nama_bidang');

        Log::info('keuangan.anggaran_program_kerja_dibuat', [
            'id_anggaran_program_kerja' => $idAnggaran,
            'id_bidang' => $idBidang,
            'id_program_kerja' => $idProgramKerja,
            'tahun_anggaran' => $tahunAnggaran,
            'nominal' => $nominalBulat,
            'dibuat_oleh' => Auth::id(),
        ]);

        return response()->json([
            'pesan' => 'Anggaran program kerja berhasil dibuat.',
            'data' => [
                'id_anggaran_program_kerja' => $idAnggaran,
                'id_bidang' => $idBidang,
                'nama_bidang' => $namaBidang,
                'id_program_kerja' => $idProgramKerja,
                'nama_program' => $programKerja->nama_program,
                'tahun_anggaran' => (int) $tahunAnggaran,
                'nominal' => number_format($nominalBulat, 2, '.', ''),
                'keterangan' => $validated['keterangan'] ?? null,
                'dibuat_oleh' => Auth::id(),
                'id_kategori_keuangan' => $validated['id_kategori_keuangan'] ?? null,                
            ],
        ], 201);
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