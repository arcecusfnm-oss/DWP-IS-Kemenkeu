<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
}