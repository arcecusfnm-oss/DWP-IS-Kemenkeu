<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Support\KetuaBidang;
use App\Support\PesanHasilSimpan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class BidangController extends Controller
{
    private const PESAN_UMUM = 'Nama bidang tidak dapat diubah.';

    // Menampilkan daftar bidang
    public function index()
    {
        $bidangs = Bidang::orderBy('nama_bidang')->get();

        // T-33: nama ketua per bidang (hanya yang aktif dan belum dihapus)
        $ketuaBidang = DB::table('anggota')
            ->where('jabatan_bidang', 'ketua')
            ->where('status', 'aktif')
            ->whereNull('dihapus_pada')
            ->pluck('nama_lengkap', 'id_bidang');

        // Nama wakil ketua per bidang (hanya yang aktif dan belum dihapus)
        $wakilKetuaBidang = DB::table('anggota')
            ->where('jabatan_bidang', 'wakil_ketua')
            ->where('status', 'aktif')
            ->whereNull('dihapus_pada')
            ->pluck('nama_lengkap', 'id_bidang');

        // Akun Pimpinan Bidang otomatis menjadi ketua.
        $akunKetua = KetuaBidang::akun();

        foreach ($akunKetua as $idBidang => $akun) {
            $ketuaBidang->put($idBidang, $akun->nama_lengkap);
        }

        // T-33: pilihan ketua per bidang. Syaratnya sama dengan validasi T-32:
        // anggota aktif, belum dihapus, dan akun terhubung (kalau ada) aktif.
        $anggotaBidang = DB::table('anggota')
            ->leftJoin('pengguna', 'pengguna.id_pengguna', '=', 'anggota.id_pengguna')
            ->where('anggota.status', 'aktif')
            ->whereNull('anggota.dihapus_pada')
            ->where(function ($w) {
                $w->whereNull('anggota.id_pengguna')
                    ->orWhere(function ($x) {
                        $x->whereNull('pengguna.dihapus_pada')
                            ->where('pengguna.status', 'aktif');
                    });
            })
            ->orderBy('anggota.nama_lengkap')
            ->get(['anggota.id_anggota', 'anggota.id_pengguna', 'anggota.id_bidang', 'anggota.nama_lengkap', 'anggota.jabatan_bidang'])
            ->groupBy('id_bidang')
            ->map(fn($g) => $g->map(function ($a) use ($akunKetua) {
                $pimpinan = $akunKetua->get($a->id_bidang);
                $ketua = $pimpinan
                    ? (int) $a->id_pengguna === (int) $pimpinan->id_pengguna
                    : $a->jabatan_bidang === 'ketua';

                return [
                    'id'    => $a->id_anggota,
                    'nama'  => $a->nama_lengkap,
                    'ketua' => $ketua,
                    'wakil' => ! $ketua && $a->jabatan_bidang === 'wakil_ketua',
                ];
            })->values())
            ->all();

        // T-011 (B-024): nama PJ Sistem dan kandidat per bidang.
        // PJ Sistem = ANGGOTA aktif di bidang itu (id anggota), tanpa syarat peran akun.
        // Syarat kandidat sama dengan validasi di PenanggungJawabController.
        $anggotaAktifPerBidang = DB::table('anggota')
            ->where('status', 'aktif')
            ->whereNull('dihapus_pada')
            ->whereNotNull('id_bidang')
            ->orderBy('nama_lengkap')
            ->get(['id_anggota', 'id_bidang', 'nama_lengkap'])
            ->groupBy('id_bidang');

        $namaPj = DB::table('anggota')
            ->whereIn('id_anggota', $bidangs->pluck('id_penanggung_jawab_sistem')->filter()->all())
            ->whereNull('dihapus_pada')
            ->pluck('nama_lengkap', 'id_anggota');

        $pjSistemBidang = [];
        $kandidatPjSistem = [];

        foreach ($bidangs as $bidang) {
            $idPj = $bidang->id_penanggung_jawab_sistem;

            $pjSistemBidang[$bidang->id_bidang] = $idPj ? ($namaPj[$idPj] ?? null) : null;

            $kandidatPjSistem[$bidang->id_bidang] = ($anggotaAktifPerBidang[$bidang->id_bidang] ?? collect())
                ->map(fn ($a) => [
                    'id'   => $a->id_anggota,
                    'nama' => $a->nama_lengkap,
                    'pj'   => (int) $a->id_anggota === (int) $idPj,
                ])->values()->all();
        }

        return view('admin.bidang.index', compact(
            'bidangs',
            'ketuaBidang',
            'akunKetua',
            'wakilKetuaBidang',
            'anggotaBidang',
            'pjSistemBidang',
            'kandidatPjSistem'
        ));
    }

    // Menampilkan form tambah bidang
    public function create()
    {
        return view('admin.bidang.create');
    }

    // Menyimpan bidang baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_bidang' => [
                'required',
                'string',
                'max:255',
                'unique:bidang,nama_bidang',
            ],
        ], [
            'nama_bidang.required' => 'Nama bidang wajib diisi.',
            'nama_bidang.string' => 'Nama bidang harus berupa teks.',
            'nama_bidang.max' => 'Nama bidang maksimal 255 karakter.',
            'nama_bidang.unique' => 'Nama bidang tersebut sudah tersedia.',
        ]);

        Bidang::create($validated);

        return redirect()
            ->route('admin.bidang.index')
            ->with('sukses', PesanHasilSimpan::SUKSES);
    }

    // B-025 T-014: form ubah nama bidang
    public function edit($id)
    {
        $bidang = DB::table('bidang')
            ->where('id_bidang', $id)
            ->first(['id_bidang', 'nama_bidang']);

        abort_if(! $bidang, 404);

        return view('admin.bidang.edit', [
            'bidang'  => $bidang,
            'dikunci' => $this->namaDikunci($bidang->nama_bidang),
        ]);
    }

    // B-025 T-014: simpan nama bidang baru
    public function update(Request $request, $id)
    {
        // AC: bidang tidak ada -> 404
        abort_if(! DB::table('bidang')->where('id_bidang', $id)->exists(), 404);

        // AC 5: pangkas spasi awal/akhir; yang hanya spasi jadi kosong -> ditolak 'required'
        $request->merge([
            'nama_bidang' => is_string($request->input('nama_bidang'))
                ? trim($request->input('nama_bidang'))
                : $request->input('nama_bidang'),
        ]);

        $request->validate([
            'nama_bidang' => [
                'required',
                'string',
                'max:100',
                Rule::unique('bidang', 'nama_bidang')->ignore($id, 'id_bidang'),
            ],
        ], [
            'nama_bidang.required' => 'Nama bidang wajib diisi.',
            'nama_bidang.string'   => 'Nama bidang harus berupa teks.',
            'nama_bidang.max'      => 'Nama bidang maksimal 100 karakter.',
            'nama_bidang.unique'   => 'Nama bidang tersebut sudah tersedia.',
        ]);

        $namaBaru = $request->input('nama_bidang');

        try {
            $hasil = DB::transaction(function () use ($id, $namaBaru) {
                $bidang = DB::table('bidang')
                    ->where('id_bidang', $id)
                    ->lockForUpdate()
                    ->first(['id_bidang', 'nama_bidang']);

                if (! $bidang) {
                    abort(404);
                }

                // Nama yang dipakai config (peran_bidang_tetap) tidak boleh berubah
                if ($this->namaDikunci($bidang->nama_bidang)) {
                    return ['status' => 'dikunci'];
                }

                if ($bidang->nama_bidang === $namaBaru) {
                    return ['status' => 'sama'];
                }

                DB::table('bidang')
                    ->where('id_bidang', $bidang->id_bidang)
                    ->update([
                        'nama_bidang' => $namaBaru,
                        'updated_at'  => now(),
                    ]);

                return ['status' => 'ok', 'bidang' => $bidang];
            });
        } catch (QueryException $e) {
            // Dua request bersamaan dengan nama sama: ditahan unique index di DB
            if ($e->getCode() === '23000') {
                return back()->withErrors(['nama_bidang' => 'Nama bidang tersebut sudah tersedia.'])->withInput();
            }
            throw $e;
        }

        if ($hasil['status'] === 'dikunci') {
            return back()->withErrors([
                'nama_bidang' => 'Nama bidang ini dipakai sistem dan tidak dapat diubah.',
            ])->withInput();
        }

        if ($hasil['status'] === 'ok') {
            // AC 4: waktu, pelaku, nama lama, nama baru; tanpa data sensitif
            Log::info('Admin mengubah nama bidang', [
                'admin_id'       => Auth::id(),
                'admin_username' => Auth::user()->nama_pengguna,
                'bidang_id'      => $hasil['bidang']->id_bidang,
                'nama_lama'      => $hasil['bidang']->nama_bidang,
                'nama_baru'      => $namaBaru,
                'dicatat_pada'   => now()->toDateTimeString(),
            ]);
        }

        // 'sama' = tidak ada perubahan, tidak ditulis dan tidak dilog
        return redirect()
            ->route('admin.bidang.index')
            ->with('sukses', PesanHasilSimpan::SUKSES);
    }

    // Hapus bidang. Yang wajib dipakai sistem atau sudah dipakai data lain ditolak.
    public function destroy($id)
    {
        try {
            $hasil = DB::transaction(function () use ($id) {
                $bidang = DB::table('bidang')
                    ->where('id_bidang', $id)
                    ->lockForUpdate()
                    ->first(['id_bidang', 'nama_bidang']);

                if (! $bidang) {
                    abort(404);
                }

                if ($this->namaDikunci($bidang->nama_bidang)) {
                    return ['galat' => "Bidang {$bidang->nama_bidang} wajib ada di sistem dan tidak bisa dihapus."];
                }

                $pemakai = $this->pemakaiBidang((int) $bidang->id_bidang);

                if ($pemakai !== []) {
                    return ['galat' => "Bidang {$bidang->nama_bidang} tidak bisa dihapus karena masih dipakai oleh: "
                        . implode(', ', $pemakai) . '.'];
                }

                DB::table('bidang')->where('id_bidang', $bidang->id_bidang)->delete();

                return ['galat' => null, 'bidang' => $bidang];
            });
        } catch (QueryException $e) {
            // Dipakai tabel yang belum tercantum di pemakaiBidang(): tetap ditahan foreign key
            if ($e->getCode() !== '23000') {
                throw $e;
            }

            $hasil = ['galat' => 'Bidang ini tidak bisa dihapus karena masih dipakai data lain.'];
        }

        if ($hasil['galat'] !== null) {
            return redirect()->route('admin.bidang.index')->with('galat', $hasil['galat']);
        }

        Log::info('Admin menghapus bidang', [
            'admin_id'       => Auth::id(),
            'admin_username' => Auth::user()->nama_pengguna,
            'bidang_id'      => $hasil['bidang']->id_bidang,
            'nama_bidang'    => $hasil['bidang']->nama_bidang,
            'dicatat_pada'   => now()->toDateTimeString(),
        ]);

        return redirect()
            ->route('admin.bidang.index')
            ->with('sukses', "Bidang {$hasil['bidang']->nama_bidang} berhasil dihapus.");
    }

    /** Jenis data yang masih menunjuk ke bidang ini, termasuk data yang sudah dihapus lunak. */
    private function pemakaiBidang(int $idBidang): array
    {
        $sumber = [
            'akun'                  => [['pengguna', 'id_bidang'], ['pengguna_bidang', 'id_bidang']],
            'anggota'               => [['anggota', 'id_bidang'], ['riwayat_perpindahan_bidang', 'id_bidang_lama'], ['riwayat_perpindahan_bidang', 'id_bidang_baru']],
            'program kerja'         => [['program_kerja', 'id_bidang']],
            'surat keluar'          => [['surat_keluar', 'id_bidang_terkait']],
            'laporan'               => [['laporan_kegiatan', 'id_bidang'], ['laporan_realisasi', 'id_bidang']],
            'data keuangan'         => [['transaksi_keuangan', 'id_bidang'], ['permintaan_dana', 'id_bidang'], ['alokasi_dana', 'id_bidang'], ['anggaran_program_kerja', 'id_bidang']],
        ];

        $pemakai = [];

        foreach ($sumber as $label => $tabel) {
            foreach ($tabel as [$nama, $kolom]) {
                if (DB::table($nama)->where($kolom, $idBidang)->exists()) {
                    $pemakai[] = $label;
                    break;
                }
            }
        }

        return $pemakai;
    }

    private function namaDikunci(string $nama): bool
    {
        return collect(config('dwp.peran_bidang_tetap', []))
            ->flatten()
            ->contains($nama);
    }
}