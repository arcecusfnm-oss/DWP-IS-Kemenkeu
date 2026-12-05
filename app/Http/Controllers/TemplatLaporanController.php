<?php

namespace App\Http\Controllers;

use App\Support\PesanHasilSimpan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class TemplatLaporanController extends Controller
{
    private const LABEL = [
        'label_judul_kegiatan',
        'label_tanggal_kegiatan',
        'label_penjelasan_singkat',
        'label_dokumentasi',
    ];

    private function aturanValidasi(): array
    {
        return [
            'label_judul_kegiatan' => ['required', 'string', 'max:255'],
            'label_tanggal_kegiatan' => ['required', 'string', 'max:255'],
            'label_penjelasan_singkat' => ['required', 'string', 'max:255'],
            'label_dokumentasi' => ['required', 'string', 'max:255'],
        ];
    }

    private function pesanValidasi(): array
    {
        return [
            'label_judul_kegiatan.required' => 'Kolom Judul Kegiatan wajib ada, labelnya tidak boleh dikosongkan',
            'label_judul_kegiatan.string' => 'Label Judul Kegiatan tidak valid',
            'label_judul_kegiatan.max' => 'Label Judul Kegiatan maksimal 255 karakter',
            'label_tanggal_kegiatan.required' => 'Kolom Tanggal Kegiatan wajib ada, labelnya tidak boleh dikosongkan',
            'label_tanggal_kegiatan.string' => 'Label Tanggal Kegiatan tidak valid',
            'label_tanggal_kegiatan.max' => 'Label Tanggal Kegiatan maksimal 255 karakter',
            'label_penjelasan_singkat.required' => 'Label Penjelasan Singkat wajib diisi',
            'label_penjelasan_singkat.string' => 'Label Penjelasan Singkat tidak valid',
            'label_penjelasan_singkat.max' => 'Label Penjelasan Singkat maksimal 255 karakter',
            'label_dokumentasi.required' => 'Label Dokumentasi wajib diisi',
            'label_dokumentasi.string' => 'Label Dokumentasi tidak valid',
            'label_dokumentasi.max' => 'Label Dokumentasi maksimal 255 karakter',
        ];
    }

    public function index()
    {
        try {
            $templat = $this->templat();
        } catch (QueryException $e) {
            Log::error('Gagal memuat daftar template laporan kegiatan', [
                'pengguna_id' => Auth::id(),
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return redirect()->route('admin.laporan.templat')
                ->with('galat', 'Templat laporan belum bisa dimuat. Silakan coba lagi.');
        }

        return view('admin.template-laporan.index', compact('templat'));
    }

    public function edit()
    {
        return view('admin.template-laporan.edit', [
            'templat' => $this->templat(),
        ]);
    }

    public function show()
    {
        try {
            $templat = $this->templat();
        } catch (QueryException $e) {
            Log::error('Gagal memuat template laporan kegiatan', [
                'pengguna_id' => Auth::id(),
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return response()->json([
                'pesan' => 'Template belum bisa dimuat. Silakan coba lagi.',
            ], 500);
        }

        if (! $templat) {
            return response()->json([
                'pesan' => 'Template laporan kegiatan belum tersedia.',
            ], 404);
        }

        return response()->json($this->susunRespons($templat));
    }

    public function store(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            $this->aturanValidasi(),
            $this->pesanValidasi()
        );

        if ($validator->fails()) {
            return $this->gagalValidasi($request, $validator);
        }

        try {
            if ($this->templat()) {
                return $this->gagal(
                    $request,
                    'Templat laporan sudah tersedia. Silakan ubah templat yang ada.',
                    409
                );
            }

            $data = $validator->validated();

            $id = DB::table('template_laporan')->insertGetId(array_merge($data, [
                'diubah_oleh' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $templat = DB::table('template_laporan')
                ->where('id_template_laporan', $id)
                ->first();
        } catch (QueryException $e) {
            Log::error('Gagal membuat template laporan kegiatan', [
                'pengguna_id' => Auth::id(),
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, PesanHasilSimpan::GAGAL, 500);
        }

        Log::info('Template laporan kegiatan dibuat', [
            'pengubah_id' => Auth::id(),
            'id_template' => $id,
            'kolom_berubah' => self::LABEL,
            'dicatat_pada' => now()->toDateTimeString(),
        ]);

        return $this->berhasil($request, $templat, 'Templat laporan berhasil ditambahkan.');
    }

    public function update(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            $this->aturanValidasi(),
            $this->pesanValidasi()
        );

        if ($validator->fails()) {
            return $this->gagalValidasi($request, $validator);
        }

        $data = $validator->validated();

        try {
            $templat = $this->templat();

            if (! $templat) {
                return $this->gagal(
                    $request,
                    'Template laporan kegiatan belum tersedia.',
                    404
                );
            }

            $berubah = array_values(array_filter(
                self::LABEL,
                fn ($kolom) => (string) $templat->$kolom !== $data[$kolom]
            ));

            if ($berubah === []) {
                return $this->berhasil(
                    $request,
                    $templat,
                    'Tidak ada perubahan pada template laporan kegiatan.'
                );
            }

            DB::table('template_laporan')
                ->where('id_template_laporan', $templat->id_template_laporan)
                ->update(array_merge($data, [
                    'diubah_oleh' => Auth::id(),
                    'updated_at' => now(),
                ]));

            $terbaru = $this->templat();
        } catch (QueryException $e) {
            Log::error('Gagal menyimpan template laporan kegiatan', [
                'pengubah_id' => Auth::id(),
                'kode_galat' => $e->getCode(),
                'dicatat_pada' => now()->toDateTimeString(),
            ]);

            return $this->gagal($request, PesanHasilSimpan::GAGAL, 500);
        }

        Log::info('Template laporan kegiatan diubah', [
            'pengubah_id' => Auth::id(),
            'pengubah_username' => Auth::user()->nama_pengguna,
            'peran' => Auth::user()->peran?->nama_peran,
            'id_template' => $templat->id_template_laporan,
            'kolom_berubah' => $berubah,
            'dicatat_pada' => now()->toDateTimeString(),
        ]);

        return $this->berhasil($request, $terbaru, PesanHasilSimpan::SUKSES);
    }

    private function gagalValidasi(Request $request, $validator)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data yang diberikan tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        return redirect()->route('admin.laporan.templat')
            ->withErrors($validator)
            ->with('galat', $validator->errors()->first());
    }

    private function templat(): ?object
    {
        return DB::table('template_laporan')
            ->orderBy('id_template_laporan')
            ->first();
    }

    private function susunRespons(object $templat): array
    {
        return [
            'id_template_laporan' => $templat->id_template_laporan,
            'label_judul_kegiatan' => $templat->label_judul_kegiatan,
            'label_tanggal_kegiatan' => $templat->label_tanggal_kegiatan,
            'label_penjelasan_singkat' => $templat->label_penjelasan_singkat,
            'label_dokumentasi' => $templat->label_dokumentasi,
            'diperbarui_pada' => $templat->updated_at,
        ];
    }

    private function berhasil(Request $request, object $templat, string $pesan)
    {
        if ($request->expectsJson()) {
            return response()->json(array_merge(
                ['pesan' => $pesan],
                $this->susunRespons($templat)
            ));
        }

        return redirect()->route('admin.laporan.templat')->with('sukses', $pesan);
    }

    private function gagal(Request $request, string $pesan, int $status)
    {
        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan], $status);
        }

        return redirect()->route('admin.laporan.templat')->with('galat', $pesan);
    }
}
