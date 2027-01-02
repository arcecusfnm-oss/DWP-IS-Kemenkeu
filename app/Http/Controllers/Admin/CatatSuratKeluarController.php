<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PesanHasilSimpan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class CatatSuratKeluarController extends Controller
{
    private const BULAN_ROMAWI = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
        5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
        9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
    ];

    public function create()
    {
        $bidang = DB::table('bidang')
            ->select('id_bidang', 'nama_bidang')
            ->orderBy('nama_bidang')
            ->get();

        // Perkiraan urutan berikutnya per tahun, untuk pratinjau di form.
        $urutanBerikutnya = array_map(fn ($n) => $n + 1, $this->urutanTerbesarPerTahun());

        return view('surat.catat-keluar', compact('bidang', 'urutanBerikutnya'));
    }

    public function store(Request $request)
    {
        $data =$request->validate([
            // R2: boleh dikosongkan, nomor dibuat otomatis saat disimpan.
            'nomor_surat' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('surat_keluar', 'nomor_surat'),
            ],
            'tanggal_surat' => [
                'required',
                'date_format:Y-m-d',
            ],
            'tujuan' => [
                'required',
                'string',
                'max:255',
            ],
            'perihal' => [
                'required',
                'string',
                'max:255',
            ],
            'id_bidang_terkait' => [
                'required',
                'integer',
                'exists:bidang,id_bidang',
            ],
            'status_terkirim' => [
                'required',
                Rule::in(['sudah', 'belum', 'batal']),
            ],
            'keterangan' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ], [
            'nomor_surat.unique' => 'Nomor surat sudah tercatat',
            'tanggal_surat.required' => 'Tanggal surat wajib diisi',
            'tanggal_surat.date_format' => 'Format tanggal surat tidak valid',
            'tujuan.required' => 'Tujuan wajib diisi',
            'perihal.required' => 'Perihal wajib diisi',
            'id_bidang_terkait.required' => 'Bidang terkait wajib dipilih',
            'id_bidang_terkait.integer' => 'Bidang terkait tidak valid',
            'id_bidang_terkait.exists' => 'Bidang terkait tidak ditemukan',
            'status_terkirim.required' => 'Status terkirim wajib dipilih',
            'status_terkirim.in' => 'Status terkirim tidak valid',
            'keterangan.max' => 'Keterangan maksimal 2000 karakter',
        ]);

        $nomorManual = $data['nomor_surat'] ?? null;
        $nomorSurat = $nomorManual;
        $tanggal = \Carbon\Carbon::createFromFormat('Y-m-d', $data['tanggal_surat']);
        $tahun = (int) $tanggal->format('Y');
        // Satu urutan untuk semua bidang, dikunci per tahun agar tidak kembar.
        $lockName = "nomor_surat_keluar_{$tahun}";
        $lockAcquired = false;

        try {
            $lock = DB::selectOne('SELECT GET_LOCK(?, 5) AS acquired', [$lockName]);

            if (! $lock || (int) $lock->acquired !== 1) {
                return back()->withInput()->with(
                    'galat',
                    'Pencatatan sedang sibuk. Silakan coba kembali.'
                );
            }

            $lockAcquired = true;

            $id = DB::transaction(function () use ($data, $tanggal, $tahun, &$nomorSurat) {
                $nomorSurat ??= $this->nomorBerikutnya($tahun, (int) $tanggal->format('n'));

                return DB::table('surat_keluar')->insertGetId([
                    'nomor_surat' => $nomorSurat,
                    'tanggal' => $data['tanggal_surat'],
                    'tujuan' => $data['tujuan'],
                    'perihal' => $data['perihal'],
                    'id_bidang_terkait' => $data['id_bidang_terkait'],
                    'status_terkirim' => $data['status_terkirim'],
                    'keterangan' => $data['keterangan'] ?? null,
                    'dibuat_oleh' => Auth::id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ], 'id_surat_keluar');
            });
        } catch (QueryException $e) {
            // Menangani kemungkinan nomor surat masuk bersamaan (race condition).
            $nomorSudahAda = DB::table('surat_keluar')
                ->where('nomor_surat', $nomorSurat)
                ->exists();

            if ($nomorSudahAda) {
                return back()->withInput()->withErrors([
                    'nomor_surat' => 'Nomor surat sudah tercatat',
                ]);
            }

            Log::error('Gagal mencatat surat keluar', [
                'pengguna_id' => Auth::id(),
                'kelas_galat' => get_class($e),
                'kode_galat'  => $e->getCode(),
            ]);

            return back()->withInput()->with(
                'galat',
                PesanHasilSimpan::GAGAL
            );

        } catch (Throwable $e) {
            Log::error('Kesalahan pencatatan surat keluar', [
                'pengguna_id' => Auth::id(),
                'kelas_galat' => get_class($e),
                'kode_galat'  => $e->getCode(),
            ]);

            return back()->withInput()->with(
                'galat',
                PesanHasilSimpan::GAGAL
            );
        } finally {
            if ($lockAcquired) {
                try {
                    DB::selectOne('SELECT RELEASE_LOCK(?) AS released', [$lockName]);
                } catch (Throwable $e) {
                    Log::warning('Gagal melepas lock nomor surat keluar', [
                        'lock' => $lockName,
                    ]);
                }
            }
        }

        Log::info('Surat keluar dicatat', [
            'pengguna_id' => Auth::id(),
            'pengguna_username' => Auth::user()->nama_pengguna,
            'peran' => Auth::user()->peran?->nama_peran,
            'id_surat_keluar' => $id,
            'nomor_surat' => $nomorSurat,
            'tanggal_surat' => $data['tanggal_surat'],
            'dicatat_pada' => now()->toDateTimeString(),
        ]);

        return redirect()
            ->route('surat.index', ['jenis' => 'keluar'])
            ->with('sukses', $nomorManual === null
                ? PesanHasilSimpan::SUKSES . " Nomor surat: {$nomorSurat}."
                : PesanHasilSimpan::SUKSES);
    }

    /**
     * Format: urut/bulan Romawi/tahun (contoh 1/I/2027). Urutan kembali ke 1
     * tiap tahun. Nomor manual yang sesuai format ikut dihitung, dan nomor
     * surat berstatus batal tidak dipakai ulang karena catatannya tetap ada.
     */
    private function nomorBerikutnya(int $tahun, int $bulan): string
    {
        $urutan = ($this->urutanTerbesarPerTahun($tahun)[$tahun] ?? 0) + 1;

        return sprintf('%d/%s/%d', $urutan, self::BULAN_ROMAWI[$bulan], $tahun);
    }

    /** @return array<int, int> tahun => urutan terbesar yang sudah dipakai */
    private function urutanTerbesarPerTahun(?int $tahun = null): array
    {
        $pola = '~^(\d{1,6})/(?:' . implode('|', self::BULAN_ROMAWI) . ')/(\d{4})$~i';
        $terbesar = [];

        $daftarNomor = DB::table('surat_keluar')
            ->where('nomor_surat', 'like', $tahun ? '%/' . $tahun : '%/%/%')
            ->pluck('nomor_surat');

        foreach ($daftarNomor as $nomor) {
            if (preg_match($pola, $nomor, $cocok)) {
                $t = (int) $cocok[2];
                $terbesar[$t] = max($terbesar[$t] ?? 0, (int) $cocok[1]);
            }
        }

        return $terbesar;
    }
}