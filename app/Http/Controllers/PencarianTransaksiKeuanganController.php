<?php

namespace App\Http\Controllers;

use App\Support\LogKeamanan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PencarianTransaksiKeuanganController extends Controller
{
    /**
     * B-095 (T-156): Cari transaksi keuangan berdasarkan keterangan.
     * Akses: Bendahara dan Penasihat (middleware route).
     */
    public function index(Request $request)
    {
        $data = $request->validate([
            'cari' => ['bail', 'required', 'string', 'max:100'],
        ], [
            'cari.required' => 'Kata kunci pencarian wajib diisi.',
            'cari.string'   => 'Kata kunci pencarian tidak valid.',
            'cari.max'      => 'Kata kunci maksimal 100 karakter.',
        ]);

        $kataKunci = trim($data['cari']);

        if ($kataKunci === '') {
            return response()->json([
                'pesan' => 'Kata kunci pencarian wajib diisi.',
            ], 422);
        }

        // Gunakan karakter ESCAPE khusus agar %, _, dan ! dicari literal.
        $aman = str_replace(
            ['!', '%', '_'],
            ['!!', '!%', '!_'],
            $kataKunci
        );

        try {
            $hasil = DB::table('transaksi_keuangan as t')
                ->join('rekening as r', 'r.id_rekening', '=', 't.id_rekening')
                ->leftJoin('bidang as b', 'b.id_bidang', '=', 't.id_bidang')
                ->leftJoin(
                    'kategori_keuangan as k',
                    'k.id_kategori_keuangan',
                    '=',
                    't.id_kategori_keuangan'
                )
                ->whereNull('t.dihapus_pada')
                ->where('t.status_posting', '!=', 'batal')
                ->whereRaw(
                    "t.keterangan LIKE ? ESCAPE '!'",
                    ['%' . $aman . '%']
                )
                ->select([
                    't.id_transaksi_keuangan',
                    't.tanggal',
                    't.jenis',
                    't.keterangan',
                    't.nominal',
                    't.nomor_nota',
                    't.status_posting',
                    't.status_pembayaran',
                    'r.id_rekening',
                    'r.nama_rekening',
                    'b.id_bidang',
                    'b.nama_bidang',
                    'k.id_kategori_keuangan',
                    'k.nama_kategori',
                ])
                ->orderByDesc('t.tanggal')
                ->orderByDesc('t.id_transaksi_keuangan')
                ->paginate(15)
                ->withQueryString();

            LogKeamanan::catat(
                'pencarian_transaksi_keuangan',
                'berhasil',
                $request,
                (int) Auth::id(),
                [
                    'panjang_kata_kunci' => mb_strlen($kataKunci),
                    'jumlah_hasil' => $hasil->total(),
                    'halaman' => $hasil->currentPage(),
                ]
            );
        } catch (QueryException $e) {
            LogKeamanan::catat(
                'pencarian_transaksi_keuangan',
                'gagal',
                $request,
                (int) Auth::id(),
                [
                    'panjang_kata_kunci' => mb_strlen($kataKunci),
                    'kode_galat' => (string) $e->getCode(),
                ]
            );

            abort(500, 'Pencarian transaksi belum bisa dilakukan. Silakan coba lagi.');
        }

        return response()->json([
            'data' => $hasil->items(),
            'total' => $hasil->total(),
            'halaman' => $hasil->currentPage(),
            'per_halaman' => $hasil->perPage(),
        ]);
    }
}
