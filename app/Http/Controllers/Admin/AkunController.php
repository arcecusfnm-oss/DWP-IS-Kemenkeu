<?php

namespace App\Http\Controllers\Admin;

use App\Rules\BidangSesuaiPeran;
use App\Http\Controllers\Controller;
use App\Rules\KataSandiKuat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\Peran;
use App\Support\JabatanDwp;
use App\Support\DataAnggotaAkun;
use App\Support\KetuaBidang;
use App\Support\LogKeamanan;
use App\Support\PesanHasilSimpan;

class AkunController extends Controller
{
    // Allowlist format input (Tugas 2: Validasi Input)
    private const POLA_NAMA     = '/^[\p{L}\p{M}][\p{L}\p{M}\s.,\'-]*$/u';
    private const POLA_USERNAME = '/^[A-Za-z0-9._-]+$/';

    public function index(Request $request)
    {
        // Filter dari query string juga input: periksa sebelum dipakai.
        $cek = Validator::make($request->query(), [
            'peran'  => ['nullable', 'string', 'max:50'],
            'bidang' => ['nullable', 'string', 'max:100'],
            'q'      => ['nullable', 'string', 'max:100'],
        ], [
            'peran.string'  => 'Filter peran tidak valid',
            'peran.max'     => 'Filter peran tidak valid',
            'bidang.string' => 'Filter bidang tidak valid',
            'bidang.max'    => 'Filter bidang tidak valid',
            'q.string'      => 'Kata kunci tidak valid',
            'q.max'         => 'Kata kunci terlalu panjang',
        ]);

        if ($cek->fails()) {
            return redirect()->route('admin.akun.index')
                ->with('galat', $cek->errors()->first());
        }

        $query = DB::table('pengguna')
            ->join('peran', 'pengguna.id_peran', '=', 'peran.id_peran')
            ->leftJoin('bidang', 'pengguna.id_bidang', '=', 'bidang.id_bidang')
            ->whereNull('pengguna.dihapus_pada')
            ->select(
                'pengguna.id_pengguna',
                'pengguna.id_bidang',
                'pengguna.nama_lengkap',
                'pengguna.nama_pengguna',
                'pengguna.status',
                'peran.nama_peran'
            )
            // Bidang tunggal dari kolom biasa, atau gabungan bidang dari pivot (PJ)
            ->selectRaw("COALESCE(bidang.nama_bidang, (
                SELECT GROUP_CONCAT(b.nama_bidang ORDER BY b.id_bidang SEPARATOR ', ')
                FROM pengguna_bidang pb
                JOIN bidang b ON b.id_bidang = pb.id_bidang
                WHERE pb.id_pengguna = pengguna.id_pengguna
            )) AS nama_bidang");

        if ($request->filled('peran')) {
            $query->where('peran.nama_peran', $request->peran);
        }
        if ($request->filled('bidang')) {
            $namaBidang = $request->bidang;
            $query->where(function ($w) use ($namaBidang) {
                $w->where('bidang.nama_bidang', $namaBidang)
                    ->orWhereExists(function ($s) use ($namaBidang) {
                        $s->select(DB::raw(1))
                            ->from('pengguna_bidang as pb')
                            ->join('bidang as b2', 'b2.id_bidang', '=', 'pb.id_bidang')
                            ->whereColumn('pb.id_pengguna', 'pengguna.id_pengguna')
                            ->where('b2.nama_bidang', $namaBidang);
                    });
            });
        }
        if ($request->filled('q')) {
            // Escape wildcard LIKE supaya "%" dan "_" dicari sebagai teks biasa.
            $q = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($request->q));
            $query->where(function ($w) use ($q) {
                $w->where('pengguna.nama_lengkap', 'like', "%{$q}%")
                    ->orWhere('pengguna.nama_pengguna', 'like', "%{$q}%");
            });
        }

        $akun = $query->orderBy('pengguna.id_pengguna')->paginate(10)->withQueryString();

        $akun->getCollection()->transform(function ($a) {
            $a->bidang_terpilih = $this->bidangAkun(
                (int) $a->id_pengguna,
                $a->id_bidang
            );

            return $a;
        });

        // Statistik (dihitung dari seluruh akun, tidak ikut filter)
        $dasar = DB::table('pengguna')->whereNull('dihapus_pada');
        $stat = [
            'total'    => (clone $dasar)->count(),
            'aktif'    => (clone $dasar)->where('status', 'aktif')->count(),
            'nonaktif' => (clone $dasar)->where('status', 'nonaktif')->count(),
            'admin'    => DB::table('pengguna')
                ->join('peran', 'pengguna.id_peran', '=', 'peran.id_peran')
                ->whereNull('pengguna.dihapus_pada')
                ->where('peran.nama_peran', 'Admin')
                ->count(),
        ];

        $daftarPeran  = DB::table('peran')->orderBy('id_peran')->pluck('nama_peran');
        $daftarBidang = DB::table('bidang')->orderBy('nama_bidang')->pluck('nama_bidang');

        $tujuanAlih = DB::table('pengguna')
            ->join('peran', 'pengguna.id_peran', '=', 'peran.id_peran')
            ->whereNull('pengguna.dihapus_pada')
            ->where('pengguna.status', 'aktif')
            ->where('peran.nama_peran', '!=', 'Admin')
            ->where('pengguna.id_pengguna', '!=', Auth::id())
            ->orderBy('pengguna.nama_lengkap')
            ->get(['pengguna.id_pengguna', 'pengguna.nama_lengkap', 'peran.nama_peran']);

        $peranTurun = config('dwp.peran_ubah');
        $petaBidang = [];
        foreach ($peranTurun as $p) {
            $petaBidang[$p] = BidangSesuaiPeran::bidangBoleh($p);
        }
        $penuh       = $this->slotPenuh();
        $tanpaBidang = config('dwp.peran_tanpa_bidang');
        $peranMulti  = config('dwp.peran_multi_bidang', []);

        return view('admin.akun.index', compact(
            'akun',
            'stat',
            'daftarPeran',
            'daftarBidang',
            'tujuanAlih',
            'peranTurun',
            'petaBidang',
            'penuh',
            'tanpaBidang',
            'peranMulti'
        ));
    }

    // =====================================================================
    // HELPER
    // =====================================================================

    private function slotPenuh(): array
    {
        $penuh = [];
        $daftarBidang = DB::table('bidang')->orderBy('id_bidang')->pluck('nama_bidang');

        foreach (config('dwp.peran_satu_per_slot') as $p) {
            foreach ($daftarBidang as $b) {
                if (BidangSesuaiPeran::slotTerisi($p, $b)) {
                    $penuh[$p][] = $b;
                }
            }
        }
        return $penuh;
    }

    /** Aturan validasi untuk field bidang[] (array). */
    private function aturanBidang(?string $peran, ?int $kecualiId = null): array
    {
        if (BidangSesuaiPeran::tanpaBidang($peran)) {
            return ['bidang' => ['nullable']];
        }

        $multi = BidangSesuaiPeran::multiBidang($peran);

        return [
            'bidang'   => $multi
                ? ['bail', 'required', 'array', 'min:1']
                : ['bail', 'required', 'array', 'size:1'],
            'bidang.*' => array_filter([
                'bail',
                'string',
                $multi ? 'distinct' : null,
                Rule::exists('bidang', 'nama_bidang'),
                new BidangSesuaiPeran($peran, $kecualiId),
            ]),
        ];
    }

    private function pesanBidang(): array
    {
        return [
            'bidang.required'          => 'Bidang wajib dipilih',
            'bidang.array'             => 'Format bidang tidak valid',
            'bidang.min'               => 'Pilih minimal satu bidang',
            'bidang.size'              => 'Peran ini hanya boleh memiliki satu bidang',
            'bidang.*.exists'          => 'Bidang tidak valid',
            'bidang.*.distinct'        => 'Bidang tidak boleh dipilih dua kali',
        ];
    }

    /**
    * Simpan bidang akun sesuai jenis peran.
    * Peran multi-bidang (PJ): disimpan di pivot, kolom pengguna.id_bidang null.
    * - Peran biasa: kolom pengguna.id_bidang (nilainya DIKEMBALIKAN, caller yang menyimpan).
    * - Peran tanpa bidang: null.
     */
    private function simpanBidang(int $idPengguna, ?string $peran, array $namaBidang): ?int
    {
        DB::table('pengguna_bidang')->where('id_pengguna', $idPengguna)->delete();

        if (BidangSesuaiPeran::tanpaBidang($peran) || empty($namaBidang)) {
            return null;
        }

        $ids = DB::table('bidang')
            ->whereIn('nama_bidang', $namaBidang)
            ->orderBy('id_bidang')
            ->pluck('id_bidang');

        if (BidangSesuaiPeran::multiBidang($peran)) {
            DB::table('pengguna_bidang')->insert(
                $ids->map(fn($b) => ['id_pengguna' => $idPengguna, 'id_bidang' => $b])->all()
            );
            return null;
        }

        return $ids->first();
    }

    /** Wakil Ketua wajib dipilih untuk Penanggung Jawab, dan belum dipegang akun lain. */
    private function aturanJabatan(?string $peran, ?int $kecualiId = null): array
    {
        if ($peran !== JabatanDwp::PERAN['wakil_ketua']) {
            return ['jabatan' => ['nullable']];
        }

        $wakil = JabatanDwp::wakil();

        return ['jabatan' => [
            $wakil->isEmpty() ? 'nullable' : 'required',
            'integer',
            function ($attribute, $value, $fail) use ($wakil, $kecualiId) {
                $pilihan = $wakil->firstWhere('id_jabatan', (int) $value);

                if (! $pilihan) {
                    $fail('Jabatan DWP tidak valid.');
                } elseif ($pilihan->id_pengguna && (int) $pilihan->id_pengguna !== (int) $kecualiId) {
                    $fail("{$pilihan->nama_jabatan} sudah dipegang {$pilihan->nama_lengkap}.");
                }
            },
        ]];
    }

    /** Nama pemegang peran yang hanya boleh satu akun (Ketua DWP), null bila masih kosong. */
    private function pemegangTunggal(?string $peran, ?int $kecualiId = null): ?string
    {
        if (! in_array($peran, config('dwp.peran_satu_akun', []), true)) {
            return null;
        }

        return DB::table('pengguna')
            ->join('peran', 'pengguna.id_peran', '=', 'peran.id_peran')
            ->whereNull('pengguna.dihapus_pada')
            ->where('peran.nama_peran', $peran)
            ->when($kecualiId, fn ($q) => $q->where('pengguna.id_pengguna', '!=', $kecualiId))
            ->value('pengguna.nama_lengkap');
    }

    private function aturanSatuAkun(?int $kecualiId = null): \Closure
    {
        return function ($attribute, $value, $fail) use ($kecualiId) {
            $pemegang = $this->pemegangTunggal($value, $kecualiId);

            if ($pemegang !== null) {
                $fail("Peran {$value} sudah dipegang {$pemegang}.");
            }
        };
    }

    private function peranTerisi(?int $kecualiId = null): array
    {
        return array_values(array_filter(
            config('dwp.peran_satu_akun', []),
            fn ($p) => $this->pemegangTunggal($p, $kecualiId) !== null
        ));
    }

    private function pesanJabatan(): array
    {
        $penuh = JabatanDwp::wakil()->every(fn ($j) => $j->id_pengguna !== null);

        return [
            'jabatan.required' => $penuh ? 'Semua jabatan Wakil Ketua sudah terisi.' : 'Jabatan DWP wajib dipilih',
            'jabatan.integer'  => 'Jabatan DWP tidak valid.',
        ];
    }

    /** Pesan bila semua bidang akun ini sudah punya Pimpinan lain, null bila masih bisa. */
    private function pimpinanTerisi(array $bidang, int $idPengguna): ?string
    {
        if (! $bidang) {
            return null;
        }

        foreach ($bidang as $nama) {
            if (! BidangSesuaiPeran::slotTerisi('Pimpinan Bidang', $nama, $idPengguna)) {
                return null;
            }
        }

        return "Bidang {$bidang[0]} sudah punya Pimpinan. Ganti ketuanya lewat Kelola Bidang.";
    }

    /**
     * Ketua manual yang akan tergantikan. Selama Admin belum mencentang persetujuan,
     * formulir dikembalikan dengan peringatan.
     */
    private function periksaKetuaManual(Request $request, ?string $peran, array $namaBidang, ?int $idPengguna = null): ?object
    {
        if ($peran !== 'Pimpinan Bidang' || ! ($ketua = KetuaBidang::manual($namaBidang, $idPengguna))) {
            return null;
        }

        if (! $request->boolean('ganti_ketua')) {
            throw ValidationException::withMessages(['ganti_ketua' => $this->pesanKetuaManual($ketua)]);
        }

        return $ketua;
    }

    private function pesanKetuaManual(object $ketua): string
    {
        return "Bidang {$ketua->nama_bidang} sudah punya ketua: {$ketua->nama_lengkap}. "
            . 'Centang "Ganti ketua" lalu simpan lagi untuk menggantinya.';
    }

    /** Daftar nama bidang suatu akun (pivot dulu, kalau kosong pakai kolom id_bidang). */
    private function bidangAkun(int $idPengguna, ?int $idBidang): array
    {
        $pivot = DB::table('pengguna_bidang')
            ->join('bidang', 'bidang.id_bidang', '=', 'pengguna_bidang.id_bidang')
            ->where('pengguna_bidang.id_pengguna', $idPengguna)
            ->orderBy('bidang.id_bidang')
            ->pluck('bidang.nama_bidang')
            ->all();

        if ($pivot) {
            return $pivot;
        }

        $satu = $idBidang
            ? DB::table('bidang')->where('id_bidang', $idBidang)->value('nama_bidang')
            : null;

        return $satu ? [$satu] : [];
    }

    // =====================================================================
    // CREATE / STORE
    // =====================================================================

    public function create()
    {
        $peta = [];
        foreach (config('dwp.peran_dipilih') as $p) {
            $peta[$p] = BidangSesuaiPeran::bidangBoleh($p);
        }

        return view('admin.akun.create', [
            'daftarPeran' => config('dwp.peran_dipilih'),
            'peranTerisi' => $this->peranTerisi(),
            'wakil'       => JabatanDwp::wakil(),
            'petaBidang'  => $peta,
            'penuh'       => $this->slotPenuh(),
            'tanpaBidang' => config('dwp.peran_tanpa_bidang'),
            'peranMulti'  => config('dwp.peran_multi_bidang', []),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama'     => ['required', 'string', 'max:255', 'regex:' . self::POLA_NAMA],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:' . self::POLA_USERNAME,
                Rule::unique('pengguna', 'nama_pengguna'),
            ],
            'peran'    => ['bail', 'required', Rule::in(config('dwp.peran_dipilih')), $this->aturanSatuAkun()],
            'password' => ['required', 'string', 'min:8', 'max:100', new KataSandiKuat()],
            ...$this->aturanBidang($request->input('peran')),
            ...$this->aturanJabatan($request->input('peran')),
        ], [
            'nama.required'     => 'Nama lengkap wajib diisi',
            'nama.regex'        => 'Nama hanya boleh berisi huruf, spasi, titik, koma, apostrof, dan tanda hubung',
            'username.required' => 'Nama pengguna wajib diisi',
            'username.min'      => 'Nama pengguna minimal 3 karakter',
            'username.regex'    => 'Nama pengguna hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung',
            'username.unique'   => 'Nama pengguna sudah digunakan',
            'peran.required'    => 'Peran wajib dipilih',
            'peran.in'          => 'Peran tidak valid',
            'password.required' => 'Kata sandi awal wajib diisi',
            'password.min'      => 'Kata sandi awal minimal 8 karakter',
        ] + $this->pesanBidang() + $this->pesanJabatan());

        $ketuaManual = $this->periksaKetuaManual($request, $request->peran, (array) $request->input('bidang', []));

        $idBaru = DB::transaction(function () use ($request) {
            $idPeran = Peran::firstOrCreate(['nama_peran' => $request->peran])->id_peran;

            $idBaru = DB::table('pengguna')->insertGetId([
                'nama_lengkap'           => $request->nama,
                'nama_pengguna'          => $request->username,
                'kata_sandi_hash'        => Hash::make($request->password),
                'status'                 => 'aktif',
                'perlu_ganti_kata_sandi' => 1,
                'id_peran'               => $idPeran,
                'id_bidang'              => null,
                'created_at'             => now(),
                'updated_at'             => now(),
            ], 'id_pengguna');

            $idBidang = $this->simpanBidang($idBaru, $request->peran, $request->input('bidang', []));

            DB::table('pengguna')->where('id_pengguna', $idBaru)->update(['id_bidang' => $idBidang]);

            JabatanDwp::tetapkan($idBaru, $request->peran, $request->integer('jabatan') ?: null);

            return $idBaru;
        });

        if ($ketuaManual) {
            KetuaBidang::lepasManual((int) $ketuaManual->id_bidang, (int) $idBaru);
        }

        DataAnggotaAkun::pastikan((int) $idBaru, (int) Auth::id());
        KetuaBidang::ikutAkun((int) $idBaru);

        LogKeamanan::catat('buat_akun', 'berhasil', $request, (int) Auth::id(), [
            'akun' => LogKeamanan::idAnonim((int) $idBaru),
        ]);

        return redirect()->route('admin.akun.index')
            ->with('sukses', PesanHasilSimpan::SUKSES);
    }

    // =====================================================================
    // EDIT / UPDATE
    // =====================================================================

    public function edit($id)
    {
        $akun = DB::table('pengguna')
            ->join('peran', 'pengguna.id_peran', '=', 'peran.id_peran')
            ->whereNull('pengguna.dihapus_pada')
            ->where('pengguna.id_pengguna', $id)
            ->select(
                'pengguna.id_pengguna',
                'pengguna.id_bidang',
                'pengguna.nama_lengkap',
                'pengguna.nama_pengguna',
                'peran.nama_peran'
            )
            ->first();

        abort_if(!$akun, 404);

        return view('admin.akun.edit', [
            'akun'           => $akun,
            'daftarBidang'   => BidangSesuaiPeran::tanpaBidang($akun->nama_peran)
                ? [] : BidangSesuaiPeran::bidangBoleh($akun->nama_peran),
            'bidangPenuh'    => array_values(array_filter(
                BidangSesuaiPeran::bidangBoleh($akun->nama_peran),
                fn ($b) => BidangSesuaiPeran::slotTerisi($akun->nama_peran, $b, (int) $akun->id_pengguna)
            )),
            'wakil'          => JabatanDwp::wakil(),
            'jabatanSaya'    => JabatanDwp::milik((int) $akun->id_pengguna)?->id_jabatan,
            'bidangTerpilih' => $this->bidangAkun((int) $akun->id_pengguna, $akun->id_bidang),
            'multi'          => BidangSesuaiPeran::multiBidang($akun->nama_peran),
        ]);
    }

    public function update(Request $request, $id)
    {
        $akun = DB::table('pengguna')
            ->join('peran', 'pengguna.id_peran', '=', 'peran.id_peran')
            ->whereNull('pengguna.dihapus_pada')
            ->where('pengguna.id_pengguna', $id)
            ->select('pengguna.id_pengguna', 'peran.nama_peran')
            ->first();

        abort_if(!$akun, 404);

        $request->validate([
            'nama'     => ['required', 'string', 'max:255', 'regex:' . self::POLA_NAMA],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:' . self::POLA_USERNAME,
                Rule::unique('pengguna', 'nama_pengguna')->ignore($id, 'id_pengguna'),
            ],
            ...$this->aturanBidang($akun->nama_peran, (int) $akun->id_pengguna),
            ...$this->aturanJabatan($akun->nama_peran, (int) $akun->id_pengguna),
        ], [
            'nama.required'     => 'Nama lengkap wajib diisi',
            'nama.regex'        => 'Nama hanya boleh berisi huruf, spasi, titik, koma, apostrof, dan tanda hubung',
            'username.required' => 'Nama pengguna wajib diisi',
            'username.min'      => 'Nama pengguna minimal 3 karakter',
            'username.regex'    => 'Nama pengguna hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung',
            'username.unique'   => 'Nama pengguna sudah digunakan',
        ] + $this->pesanBidang() + $this->pesanJabatan());

        $ketuaManual = $this->periksaKetuaManual($request, $akun->nama_peran, (array) $request->input('bidang', []), (int) $id);

        DB::transaction(function () use ($request, $akun, $id, $ketuaManual) {
            if ($ketuaManual) {
                KetuaBidang::lepasManual((int) $ketuaManual->id_bidang, (int) $id);
            }

            $idBidang = $this->simpanBidang((int) $id, $akun->nama_peran, $request->input('bidang', []));

            DB::table('pengguna')->where('id_pengguna', $id)->update([
                'nama_lengkap'  => $request->nama,
                'nama_pengguna' => $request->username,
                'id_bidang'     => $idBidang,
                'updated_at'    => now(),
            ]);

            JabatanDwp::tetapkan((int) $id, $akun->nama_peran, $request->integer('jabatan') ?: null);
            DataAnggotaAkun::pastikan((int) $id, (int) Auth::id());
            KetuaBidang::ikutAkun((int) $id);
        });

        return redirect()->route('admin.akun.index')
            ->with('sukses', PesanHasilSimpan::SUKSES);
    }

    public function updateBidang(Request $request, $id)
    {
        $akun = DB::table('pengguna')
            ->join('peran', 'pengguna.id_peran', '=', 'peran.id_peran')
            ->whereNull('pengguna.dihapus_pada')
            ->where('pengguna.id_pengguna', $id)
            ->select('pengguna.id_pengguna', 'peran.nama_peran')
            ->first();

        abort_if(!$akun, 404);

        if (BidangSesuaiPeran::tanpaBidang($akun->nama_peran)) {
            return back()->withErrors(['bidang' => 'Peran ini tidak memiliki bidang.']);
        }

        $request->validate(
            $this->aturanBidang($akun->nama_peran, (int) $akun->id_pengguna),
            $this->pesanBidang()
        );

        $ketuaManual = $akun->nama_peran === 'Pimpinan Bidang'
            ? KetuaBidang::manual((array) $request->input('bidang', []), (int) $id)
            : null;

        if ($ketuaManual && ! $request->boolean('ganti_ketua')) {
            return redirect()->route('admin.akun.edit', $id)
                ->withErrors(['ganti_ketua' => $this->pesanKetuaManual($ketuaManual)])
                ->withInput($request->only('bidang'));
        }

        DB::transaction(function () use ($request, $akun, $id, $ketuaManual) {
            if ($ketuaManual) {
                KetuaBidang::lepasManual((int) $ketuaManual->id_bidang, (int) $id);
            }

            $idBidang = $this->simpanBidang((int) $id, $akun->nama_peran, $request->input('bidang', []));

            DB::table('pengguna')->where('id_pengguna', $id)->update([
                'id_bidang'  => $idBidang,
                'updated_at' => now(),
            ]);

            DB::table('anggota')
                ->where('id_pengguna', $id)
                ->update([
                    'id_bidang'      => $idBidang,
                    'jabatan_bidang' => null,
                    'updated_at'     => now(),
                ]);

            DataAnggotaAkun::pastikan((int) $id, (int) Auth::id());

            // B-024 AC 5: PJ sistem melekat ke ANGGOTA. Kalau anggota yang terhubung ke akun ini
            // pindah dari bidang yang dipegangnya, kosongkan PJ di bidang itu.
            $idAnggota = DB::table('anggota')->where('id_pengguna', $id)->value('id_anggota');

            if ($idAnggota) {
                DB::table('bidang')
                    ->where('id_penanggung_jawab_sistem', $idAnggota)
                    ->when($idBidang !== null, fn ($q) => $q->where('id_bidang', '!=', $idBidang))
                    ->update([
                        'id_penanggung_jawab_sistem' => null,
                        'updated_at'                 => now(),
                    ]);
            }

            KetuaBidang::ikutAkun((int) $id);
        });

        return redirect()->route('admin.akun.index')
            ->with('sukses', PesanHasilSimpan::SUKSES);
    }

    // =====================================================================
    // UBAH PERAN
    // =====================================================================

    public function alihAdmin(Request $request)
    {
        $idAsal   = (int) Auth::id();
        $idTujuan = (int) $request->input('id_tujuan');

        if ($idTujuan === $idAsal) {
            return back()->with('galat', 'Tidak bisa mengalihkan peran Admin ke akun sendiri.');
        }

        $peranTurunBoleh = config('dwp.peran_ubah');

        $request->validate([
            'id_tujuan'   => ['required', 'integer'],
            'peran_turun' => ['bail', 'required', Rule::in($peranTurunBoleh), $this->aturanSatuAkun($idTujuan)],
            // kecualiId = akun tujuan: dia akan jadi Admin, jadi slot lamanya kosong
            ...$this->aturanBidang($request->input('peran_turun'), $idTujuan),
        ], [
            'id_tujuan.required'   => 'Akun tujuan wajib dipilih',
            'peran_turun.required' => 'Peran baru untuk akun Anda wajib dipilih',
            'peran_turun.in'       => 'Peran tidak valid',
        ] + $this->pesanBidang());

        $namaPeranTurun = $request->peran_turun;

        if ($namaPeranTurun === 'Pimpinan Bidang'
            && ($ketua = KetuaBidang::manual((array) $request->input('bidang', []), $idAsal))) {
            return back()->with('galat', "Bidang {$ketua->nama_bidang} sudah punya ketua: {$ketua->nama_lengkap}. "
                . 'Pilih peran atau bidang lain, lalu ganti ketuanya lewat Kelola Bidang.')->withInput();
        }
        $idAdmin        = DB::table('peran')->where('nama_peran', 'Admin')->value('id_peran');
        $idPeranTurun   = Peran::firstOrCreate(['nama_peran' => $namaPeranTurun])->id_peran;

        try {
            DB::transaction(function () use ($idAsal, $idTujuan, $idAdmin, $idPeranTurun, $namaPeranTurun, $request) {
                // kunci kedua baris supaya dua request bersamaan tidak saling menimpa
                $baris = DB::table('pengguna')
                    ->whereIn('id_pengguna', [$idAsal, $idTujuan])
                    ->whereNull('dihapus_pada')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_pengguna');

                $asal   = $baris->get($idAsal);
                $tujuan = $baris->get($idTujuan);

                if (! $asal || (int) $asal->id_peran !== (int) $idAdmin) {
                    throw new \DomainException('Hanya Admin yang dapat mengalihkan peran Admin.');
                }
                if (! $tujuan) {
                    throw new \DomainException('Akun tujuan tidak ditemukan.');
                }
                if ($tujuan->status !== 'aktif') {
                    throw new \DomainException('Akun tujuan harus berstatus aktif.');
                }
                if ((int) $tujuan->id_peran === (int) $idAdmin) {
                    throw new \DomainException('Akun tujuan sudah berperan Admin.');
                }

                // Tujuan -> Admin (bidang tetap dari config; pivot PJ ikut dibersihkan)
                $bidangAdmin = $this->simpanBidang($idTujuan, 'Admin', BidangSesuaiPeran::bidangBoleh('Admin'));
                DB::table('pengguna')->where('id_pengguna', $idTujuan)->update([
                    'id_peran'   => $idAdmin,
                    'id_bidang'  => $bidangAdmin,
                    'updated_at' => now(),
                ]);

                // Asal -> peran pilihan Admin
                $bidangTurun = $this->simpanBidang($idAsal, $namaPeranTurun, (array) $request->input('bidang', []));
                DB::table('pengguna')->where('id_pengguna', $idAsal)->update([
                    'id_peran'   => $idPeranTurun,
                    'id_bidang'  => $bidangTurun,
                    'updated_at' => now(),
                ]);

                // Akun tujuan yang tadinya Pimpinan melepas jabatan ketuanya.
                $peranTujuan = DB::table('peran')->where('id_peran', $tujuan->id_peran)->value('nama_peran');
                KetuaBidang::ikutAkun($idTujuan, $peranTujuan);
                DataAnggotaAkun::pastikan($idAsal, $idAsal);
                KetuaBidang::ikutAkun($idAsal);

                JabatanDwp::tetapkan($idTujuan, 'Admin');
                JabatanDwp::tetapkan($idAsal, $namaPeranTurun);
            });
        } catch (\DomainException $e) {
            return back()->with('galat', $e->getMessage())->withInput();
        }

        LogKeamanan::catat('perubahan_peran', 'berhasil', $request, (int) $idAsal, [
            'jenis'                 => 'alih_admin',
            'admin_baru'            => LogKeamanan::idAnonim((int) $idTujuan),
            'peran_baru_admin_lama' => $namaPeranTurun,
        ]);

        $rute = $namaPeranTurun === 'Penasihat' ? 'penasihat.dashboard' : 'beranda';

        return redirect()->route($rute)
            ->with('sukses', 'Peran Admin berhasil dialihkan.');
    }

    public function editPeran($id)
    {
        $akun = DB::table('pengguna')
            ->join('peran', 'pengguna.id_peran', '=', 'peran.id_peran')
            ->whereNull('pengguna.dihapus_pada')
            ->where('pengguna.id_pengguna', $id)
            ->select(
                'pengguna.id_pengguna',
                'pengguna.nama_lengkap',
                'pengguna.nama_pengguna',
                'peran.nama_peran'
            )
            ->first();

        abort_if((int) $id === (int) Auth::id(), 403);
        abort_if(!$akun, 404);

        $daftarPeran = config('dwp.peran_ubah');
        $peranTerisi = $this->peranTerisi((int) $akun->id_pengguna);
        $wakil       = JabatanDwp::wakil();
        $infoPimpinan = $this->pimpinanTerisi(
            $this->bidangAkun((int) $akun->id_pengguna, DB::table('pengguna')->where('id_pengguna', $id)->value('id_bidang')),
            (int) $akun->id_pengguna
        );

        return view('admin.akun.peran', compact('akun', 'daftarPeran', 'peranTerisi', 'wakil', 'infoPimpinan'));
    }

    public function updatePeran(Request $request, $id)
    {
        // Admin tidak boleh mengubah peran akunnya sendiri
        abort_if((int) $id === (int) Auth::id(), 403);

        $akun = DB::table('pengguna')
            ->join('peran', 'pengguna.id_peran', '=', 'peran.id_peran')
            ->whereNull('pengguna.dihapus_pada')
            ->where('pengguna.id_pengguna', $id)
            ->select(
                'pengguna.id_pengguna',
                'pengguna.id_peran',
                'pengguna.id_bidang',
                'peran.nama_peran'
            )
            ->first();

        abort_if(!$akun, 404);

        $request->validate([
            'peran' => ['bail', 'required', Rule::in(config('dwp.peran_ubah')), $this->aturanSatuAkun((int) $akun->id_pengguna)],
            ...$this->aturanJabatan($request->input('peran'), (int) $akun->id_pengguna),
        ], [
            'peran.required' => 'Peran wajib dipilih',
            'peran.in'       => 'Peran tidak valid',
        ] + $this->pesanJabatan());

        $namaPeranBaru = $request->peran;

        if ($namaPeranBaru === $akun->nama_peran) {
            return back()
                ->withErrors(['peran' => 'Peran baru tidak boleh sama dengan peran saat ini'])
                ->withInput();
        }

        $bidangLama = $this->bidangAkun((int) $akun->id_pengguna, $akun->id_bidang);

        // Bidang asal yang sudah punya Pimpinan tidak boleh diganti diam-diam ke bidang lain.
        if ($namaPeranBaru === 'Pimpinan Bidang'
            && ($pesanPimpinan = $this->pimpinanTerisi($bidangLama, (int) $akun->id_pengguna))) {
            return back()->withErrors(['peran' => $pesanPimpinan])->withInput();
        }

        if (BidangSesuaiPeran::tanpaBidang($namaPeranBaru)) {
            $bidangBaru = [];
        } else {
            // Utamakan bidang lama yang masih cocok, lalu sisanya.
            $boleh    = BidangSesuaiPeran::bidangBoleh($namaPeranBaru);
            $kandidat = array_values(array_unique(array_merge(array_intersect($bidangLama, $boleh), $boleh)));

            // Buang bidang yang slotnya sudah terisi (hanya berlaku untuk peran satu-per-slot).
            $bebas = array_values(array_filter(
                $kandidat,
                fn($b) => ! BidangSesuaiPeran::slotTerisi($namaPeranBaru, $b, (int) $akun->id_pengguna)
            ));

            if (empty($bebas)) {
                return back()
                    ->withErrors(['peran' => "Semua slot peran {$namaPeranBaru} sudah terisi."])
                    ->withInput();
            }

            if (BidangSesuaiPeran::multiBidang($namaPeranBaru)) {
                // PJ: pertahankan semua bidang lama yang masih bebas, kalau tidak ada ambil satu.
                $dipertahankan = array_values(array_filter($bebas, fn($b) => in_array($b, $bidangLama, true)));
                $bidangBaru    = $dipertahankan ?: [$bebas[0]];
            } else {
                $bidangBaru = [$bebas[0]];
            }
        }

        $ketuaManual = $this->periksaKetuaManual($request, $namaPeranBaru, $bidangBaru, (int) $id);

        $idPeranBaru = Peran::firstOrCreate(['nama_peran' => $namaPeranBaru])->id_peran;
        $idJabatan = $request->integer('jabatan') ?: null;

        DB::transaction(function () use ($id, $idPeranBaru, $namaPeranBaru, $bidangBaru, $idJabatan) {
            $idBidang = $this->simpanBidang((int) $id, $namaPeranBaru, $bidangBaru);

            DB::table('pengguna')->where('id_pengguna', $id)->update([
                'id_peran'   => $idPeranBaru,
                'id_bidang'  => $idBidang,
                'updated_at' => now(),
            ]);

            JabatanDwp::tetapkan((int) $id, $namaPeranBaru, $idJabatan);
        });

        if ($ketuaManual) {
            KetuaBidang::lepasManual((int) $ketuaManual->id_bidang, (int) $id);
        }

        DataAnggotaAkun::pastikan((int) $id, (int) Auth::id());
        KetuaBidang::ikutAkun((int) $id, $akun->nama_peran);

        LogKeamanan::catat('perubahan_peran', 'berhasil', $request, (int) Auth::id(), [
            'jenis'      => 'ubah_peran',
            'akun'       => LogKeamanan::idAnonim((int) $id),
            'peran_lama' => $akun->nama_peran,
            'peran_baru' => $namaPeranBaru,
        ]);

        return redirect()->route('admin.akun.index')
            ->with('sukses', PesanHasilSimpan::SUKSES);
    }

    // =====================================================================
    // HAPUS / RESET / NONAKTIF
    // =====================================================================

    public function destroy($id)
    {
        // Admin tidak boleh menghapus akunnya sendiri
        if ((int) $id === (int) Auth::id()) {
            abort(403, 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $akun = DB::table('pengguna')
            ->where('id_pengguna', $id)
            ->whereNull('dihapus_pada')
            ->first(['id_pengguna', 'nama_pengguna']);

        abort_if(!$akun, 404);

        DB::table('pengguna')->where('id_pengguna', $id)->update([
            'dihapus_pada' => now(),
            'updated_at'   => now(),
        ]);

        JabatanDwp::tetapkan((int) $id, null);

        LogKeamanan::catat('hapus_akun', 'berhasil', null, (int) Auth::id(), [
            'akun' => LogKeamanan::idAnonim((int) $akun->id_pengguna),
        ]);

        return redirect()->route('admin.akun.index')
            ->with('sukses', 'Akun berhasil dihapus.');
    }

    public function resetPassword($id)
    {
        // Admin tidak boleh mereset kata sandi akunnya sendiri
        if ((int) $id === (int) Auth::id()) {
            return back()->with('galat', 'Anda tidak dapat mereset kata sandi akun sendiri.');
        }

        $akun = DB::table('pengguna')
            ->where('id_pengguna', $id)
            ->whereNull('dihapus_pada')
            ->first();

        abort_if(!$akun, 404);

        $kataSandiSementara = Str::password(12);

        DB::table('pengguna')
            ->where('id_pengguna', $id)
            ->update([
                'kata_sandi_hash'        => Hash::make($kataSandiSementara),
                'perlu_ganti_kata_sandi' => 1,
                'updated_at'             => now(),
            ]);

        LogKeamanan::catat('reset_kata_sandi', 'berhasil', null, (int) Auth::id(), [
            'akun' => LogKeamanan::idAnonim((int) $id),
        ]);

        return redirect()->route('admin.akun.index')
            ->with('sukses', 'Kata sandi berhasil direset.')
            ->with('kata_sandi_sementara', $kataSandiSementara);
    }

    public function nonaktifkan($id)
    {
        // Admin tidak boleh menonaktifkan akunnya sendiri.
        if ((int) $id === (int) Auth::id()) {
            return back()->with('galat', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $akun = DB::transaction(function () use ($id) {
            $akun = DB::table('pengguna')
                ->where('id_pengguna', $id)
                ->whereNull('dihapus_pada')
                ->lockForUpdate()
                ->first(['id_pengguna', 'nama_pengguna', 'status']);

            if (!$akun) {
                abort(404, 'Akun tidak ditemukan.');
            }

            if ($akun->status !== 'aktif') {
                return null;
            }

            DB::table('pengguna')
                ->where('id_pengguna', $id)
                ->update([
                    'status'     => 'nonaktif',
                    'updated_at' => now(),
                ]);

            // Cabut seluruh sesi aktif milik akun tersebut.
            DB::table('sessions')
                ->where('user_id', $id)
                ->delete();

            return $akun;
        });

        if (!$akun) {
            return back()->with('galat', 'Akun tersebut sudah nonaktif.');
        }

        LogKeamanan::catat('nonaktifkan_akun', 'berhasil', null, (int) Auth::id(), [
            'akun' => LogKeamanan::idAnonim((int) $akun->id_pengguna),
        ]);

        return back()->with('sukses', 'Akun berhasil dinonaktifkan.');
    }

    public function aktifkan($id)
    {
        $akun = DB::transaction(function () use ($id) {
            $akun = DB::table('pengguna')
                ->where('id_pengguna', $id)
                ->whereNull('dihapus_pada')
                ->lockForUpdate()
                ->first(['id_pengguna', 'nama_pengguna', 'status']);

            if (!$akun) {
                abort(404, 'Akun tidak ditemukan.');
            }

            // Akun yang sudah aktif tidak perlu diubah.
            if ($akun->status === 'aktif') {
                return null;
            }

            DB::table('pengguna')
                ->where('id_pengguna', $id)
                ->update([
                    'status'     => 'aktif',
                    'updated_at' => now(),
                ]);

            return $akun;
        });

        if (!$akun) {
            return back()->with('galat', 'Akun tersebut sudah aktif.');
        }

        DataAnggotaAkun::pastikan((int) $id, (int) Auth::id());
        KetuaBidang::ikutAkun((int) $id);

        LogKeamanan::catat('aktifkan_akun', 'berhasil', null, (int) Auth::id(), [
            'akun' => LogKeamanan::idAnonim((int) $akun->id_pengguna),
        ]);;

        return back()->with('sukses', 'Akun berhasil diaktifkan kembali.');
    }
}