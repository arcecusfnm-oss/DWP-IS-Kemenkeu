<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class NotifikasiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Notifikasi::where('id_pengguna', $request->user()->id_pengguna)
            ->orderByDesc('id_notifikasi');

        if ($request->input('status') === 'belum-dibaca') {
            $query->whereNull('dibaca_pada');
        } elseif ($request->input('status') === 'sudah-dibaca') {
            $query->whereNotNull('dibaca_pada');
        }

        $data = $query->paginate(15);

        return response()->json([
            'data' => $data->items(),
            'total' => $data->total(),
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $jumlah = Notifikasi::where('id_pengguna', $request->user()->id_pengguna)
            ->whereNull('dibaca_pada')
            ->count();

        return response()->json([
            'jumlah_belum_dibaca' => $jumlah,
        ]);
    }

    /**
     * T-018: Menandai notifikasi milik pengguna sebagai sudah dibaca.
     */
    public function tandaiDibaca(Request $request, int $idNotifikasi): JsonResponse
    {
        $penggunaId = $request->user()->id_pengguna;

        $notifikasi = Notifikasi::where('id_notifikasi', $idNotifikasi)
            ->firstOrFail();

        if ((int) $notifikasi->id_pengguna !== (int) $penggunaId) {
            abort(403, 'Anda tidak berhak mengakses notifikasi ini.');
        }

        if ($notifikasi->dibaca_pada === null) {
            $notifikasi->dibaca_pada = Carbon::now();
            $notifikasi->save();

            Log::info('notifikasi.ditandai_dibaca', [
                'notifikasi_id' => $notifikasi->id_notifikasi,
                'pengguna_id' => $penggunaId,
            ]);
        }

        return response()->json([
            'pesan' => 'Notifikasi berhasil ditandai sebagai dibaca.',
            'data' => $notifikasi,
        ]);
    }


    /**
     * T-009: Menampilkan halaman daftar notifikasi pengguna.
     */
    public function halamanDaftar(Request $request)
    {
        $pengguna = $request->user();

        $status = $request->query('status', 'semua');

        if (!in_array($status, ['semua', 'belum-dibaca', 'sudah-dibaca'], true)) {
            $status = 'semua';
        }

        $query = Notifikasi::where('id_pengguna', $pengguna->id_pengguna);

        if ($status === 'belum-dibaca') {
            $query->whereNull('dibaca_pada');
        } elseif ($status === 'sudah-dibaca') {
            $query->whereNotNull('dibaca_pada');
        }

        $notifikasi = $query
            ->orderByDesc('id_notifikasi')
            ->paginate(15)
            ->withQueryString();

        $jumlahBelumDibaca = Notifikasi::where(
            'id_pengguna',
            $pengguna->id_pengguna
        )->whereNull('dibaca_pada')->count();

        $layout = \App\Support\PeranProgramKerja::layoutHalaman($pengguna);

        return view('notifikasi.daftar', compact(
            'notifikasi',
            'status',
            'jumlahBelumDibaca',
            'layout'
        ));
    }

}
