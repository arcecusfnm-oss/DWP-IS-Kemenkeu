<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * T-130 (B-071 / US-173): laporan keuangan organisasi untuk Bendahara dan Penasihat.
 *
 * Akses  : hanya Bendahara dan Penasihat (middleware 'role:Bendahara,Penasihat' di routes/web.php).
 * Aturan :
 * - Hanya baca (Penasihat baca saja, US-097).
 * - Total pemasukan, total pengeluaran, dan saldo dihitung hanya dari transaksi berstatus 'diposting'
 *   yang belum dihapus (transaksi 'belum_diposting' dan 'batal' tidak ikut dihitung).
 * - Dirinci per rekening dan jumlah seluruh rincian sama dengan total.
 * - Permintaan dana berstatus Paid ('dicairkan') tampil terpisah pada bagian 'dana_dicairkan'
 *   dan tidak dijumlahkan sebagai pengeluaran (US-166 AC 2).
 * - Bila belum ada transaksi terposting, mengembalikan nilai 0 dan pesan 'Belum ada transaksi'.
 */
class LaporanKeuanganController extends Controller
{
    public const PESAN_KOSONG = 'Belum ada transaksi';

    public function index(Request $request)
    {
        $periode = $this->periodeDariRequest($request);

        try {
            // AC 1, 2, 3: agregasi transaksi berstatus 'diposting' dan belum dihapus per rekening.
            $agregatRekening = DB::table('transaksi_keuangan')
                ->where('status_posting', 'diposting')
                ->whereNull('dihapus_pada')
                ->when($periode, fn ($query) => $query->whereBetween('tanggal', $periode))
                ->selectRaw("
                    id_rekening,
                    COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE 0 END), 0) AS total_pemasukan,
                    COALESCE(SUM(CASE WHEN jenis = 'keluar' THEN nominal ELSE 0 END), 0) AS total_pengeluaran,
                    COUNT(*) AS jumlah_transaksi
                ")
                ->groupBy('id_rekening')
                ->get()
                ->keyBy('id_rekening');

            $daftarRekening = DB::table('rekening')
                ->where(function ($query) use ($agregatRekening) {
                    $query->where('aktif', true);

                    if ($agregatRekening->isNotEmpty()) {
                        $query->orWhereIn('id_rekening', $agregatRekening->keys()->all());
                    }
                })
                ->orderBy('id_rekening')
                ->get(['id_rekening', 'nama_rekening', 'jenis', 'aktif']);

            // AC 4: permintaan dana berstatus Paid ('dicairkan') terpisah dan bukan pengeluaran.
            $danaDicairkan = DB::table('permintaan_dana as p')
                ->join('bidang as b', 'b.id_bidang', '=', 'p.id_bidang')
                ->leftJoin('kegiatan as k', 'k.id_kegiatan', '=', 'p.id_kegiatan')
                ->leftJoin('rekening as r', 'r.id_rekening', '=', 'p.id_rekening_asal')
                ->leftJoin('kategori_keuangan as kk', 'kk.id_kategori_keuangan', '=', 'p.id_kategori_keuangan')
                ->where('p.status', 'dicairkan')
                ->when($periode, fn ($query) => $query->whereBetween('p.tanggal_pencairan', $periode))
                ->orderByDesc('p.tanggal_pencairan')
                ->orderByDesc('p.id_permintaan_dana')
                ->get([
                    'p.id_permintaan_dana',
                    'p.nomor_nota',
                    'p.tanggal',
                    'p.nominal',
                    'p.jumlah_dicairkan',
                    'p.tanggal_pencairan',
                    'p.peruntukan',
                    'b.id_bidang',
                    'b.nama_bidang',
                    'k.id_kegiatan',
                    'k.nama_kegiatan',
                    'r.id_rekening as id_rekening_asal',
                    'r.nama_rekening as nama_rekening_asal',
                    'kk.id_kategori_keuangan',
                    'kk.nama_kategori',
                ]);
        } catch (QueryException $e) {
            Log::error('Gagal memuat laporan keuangan', [
                'pelaku_id'    => Auth::id(),
                'kode_galat'   => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['pesan' => 'Laporan keuangan belum bisa dimuat. Silakan coba lagi.'], 500);
            }

            abort(500, 'Laporan keuangan belum bisa dimuat. Silakan coba lagi.');
        }

        $totalPemasukan = 0.0;
        $totalPengeluaran = 0.0;
        $jumlahTransaksi = 0;

        $perRekening = $daftarRekening->map(function ($rek) use (
            $agregatRekening,
            &$totalPemasukan,
            &$totalPengeluaran,
            &$jumlahTransaksi
        ) {
            $baris = $agregatRekening->get($rek->id_rekening);
            $masuk = $baris ? round((float) $baris->total_pemasukan, 2) : 0.0;
            $keluar = $baris ? round((float) $baris->total_pengeluaran, 2) : 0.0;
            $saldoRekening = round($masuk - $keluar, 2);
            $jumlah = $baris ? (int) $baris->jumlah_transaksi : 0;

            $totalPemasukan = round($totalPemasukan + $masuk, 2);
            $totalPengeluaran = round($totalPengeluaran + $keluar, 2);
            $jumlahTransaksi += $jumlah;

            return [
                'id_rekening'       => (int) $rek->id_rekening,
                'nama_rekening'     => $rek->nama_rekening,
                'jenis'             => $rek->jenis,
                'aktif'             => (bool) $rek->aktif,
                'total_pemasukan'   => $masuk,
                'total_pengeluaran' => $keluar,
                'saldo'             => $saldoRekening,
                'jumlah_transaksi'  => $jumlah,
            ];
        })->values()->all();

        $saldo = round($totalPemasukan - $totalPengeluaran, 2);

        $totalDanaDicairkan = round((float) $danaDicairkan->sum(
            fn ($item) => (float) ($item->jumlah_dicairkan ?? $item->nominal)
        ), 2);

        // AC 5: bila belum ada transaksi terposting, tampilkan nilai 0 dan pesan 'Belum ada transaksi'.
        $pesan = $jumlahTransaksi === 0 ? self::PESAN_KOSONG : null;

        $payload = [
            'ringkasan' => [
                'total_pemasukan'            => $totalPemasukan,
                'total_pengeluaran'          => $totalPengeluaran,
                'saldo'                      => $saldo,
                'jumlah_transaksi_diposting' => $jumlahTransaksi,
            ],
            'total_pemasukan'   => $totalPemasukan,
            'total_pengeluaran' => $totalPengeluaran,
            'saldo'             => $saldo,
            'per_rekening'      => $perRekening,
            'dana_dicairkan'    => [
                'total'             => $totalDanaDicairkan,
                'jumlah_permintaan' => $danaDicairkan->count(),
                'data'              => $danaDicairkan,
            ],
            'pesan'             => $pesan,
        ];

        // Selama view Blade (T-131) belum tersedia, balas JSON.
        if ($request->expectsJson() || ! view()->exists('keuangan.laporan.index')) {
            return response()->json($payload);
        }

        return view('keuangan.laporan.index', $payload);
    }

    /**
     * Mengunduh laporan keuangan PDF untuk periode semester terpilih.
     * Data diambil melalui index() agar perhitungan sama dengan laporan di layar.
     */
    public function unduhPdf(Request $request)
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'semester' => ['required', 'integer', 'in:1,2'],
        ]);

        $tahun = (int) $validated['tahun'];
        $semester = (int) $validated['semester'];

        $requestLaporan = Request::create(
            route('keuangan.laporan.index'),
            'GET',
            [
                'tahun' => $tahun,
                'semester' => $semester,
            ],
            [],
            [],
            ['HTTP_ACCEPT' => 'application/json']
        );

        $requestLaporan->setUserResolver(fn () => $request->user());

        $respons = $this->index($requestLaporan);
        $payload = $respons->getData(true);

        if ($respons->getStatusCode() !== 200) {
            abort(500, 'Laporan keuangan belum bisa dibuat.');
        }

        $tanggalMulai = $semester === 1 ? "{$tahun}-01-01" : "{$tahun}-07-01";
        $tanggalSelesai = $semester === 1 ? "{$tahun}-06-30" : "{$tahun}-12-31";

        Log::info('keuangan.laporan_pdf_diunduh', [
            'tahun' => $tahun,
            'semester' => $semester,
            'pengguna_id' => $request->user()?->id_pengguna,
            'jumlah_transaksi' => $payload['ringkasan']['jumlah_transaksi_diposting'],
        ]);

        $pdf = Pdf::loadView('keuangan.laporan.pdf', array_merge($payload, [
            'tahun' => $tahun,
            'semester' => $semester,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
        ]))->setPaper('a4', 'portrait');

        return $pdf->download("laporan-keuangan-{$tahun}-semester-{$semester}.pdf");
    }

    /**
     * Menghasilkan rentang tanggal semester jika parameter periode diberikan.
     */
    private function periodeDariRequest(Request $request): ?array
    {
        $validated = $request->validate([
            'tahun' => ['required_with:semester', 'nullable', 'integer', 'min:2000', 'max:2100'],
            'semester' => ['required_with:tahun', 'nullable', 'integer', 'in:1,2'],
        ]);

        if (! isset($validated['tahun'], $validated['semester'])) {
            return null;
        }

        $tahun = (int) $validated['tahun'];
        $semester = (int) $validated['semester'];

        return $semester === 1
            ? ["{$tahun}-01-01", "{$tahun}-06-30"]
            : ["{$tahun}-07-01", "{$tahun}-12-31"];
    }

}
