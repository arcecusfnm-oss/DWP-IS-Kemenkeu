<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Repositories\LogLoginRepository;
use App\Repositories\PenggunaRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Support\LogKeamanan;

class LoginController extends Controller
{
    public function __construct(
        private readonly PenggunaRepository $penggunaRepository,
        private readonly LogLoginRepository $logLoginRepository // T-13
    ) {}

    public function beranda()
    {
        if (Auth::check()) {
            $tujuan = $this->arahkanSetelahLogin(Auth::user());

            // Peran tanpa dasbor tujuannya beranda, jadi jangan di-redirect (bisa loop)
            if ($tujuan->getTargetUrl() !== route('beranda')) {
                return $tujuan->with('konfirmasi_keluar', true);
            }
        }

        return view('landing');
    }

    public function showLogin(Request $request)
    {
        // Sudah login tapi membuka /login (mis. tombol Back): kembali ke dasbor + konfirmasi keluar
        if (Auth::check()) {
            return $this->arahkanSetelahLogin(Auth::user())
                ->with('konfirmasi_keluar', true);
        }

        $username = $request->session()->get('login_throttle_username');

        if ($username) {
            $ip = $request->ip();

            $key = 'login|' . $username . '|' . $ip;
            $lockKey = $key . '|locked';

            $lockedUntil = Cache::get($lockKey);

            if (
                $lockedUntil !== null &&
                (int) $lockedUntil > now()->timestamp
            ) {
                $request->session()->put(
                    'login_throttle_until',
                    (int) $lockedUntil
                );
            } else {
                $request->session()->forget([
                    'login_throttle_username',
                    'login_throttle_until',
                ]);
            }
        }

        return response()
            ->view('auth.login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:100'],
        ]);

        $username = mb_strtolower(trim($credentials['username']));
        $ip = $request->ip();

        // Key berdasarkan kombinasi username dan IP.
        $key = 'login|' . $username . '|' . $ip;
        $lockKey = $key . '|locked';

        // Periksa apakah akun sedang dalam masa lockout.
        $lockedUntil = Cache::get($lockKey);

        if ($lockedUntil !== null) {
            $remaining = max(0, (int) $lockedUntil - now()->timestamp);

            if ($remaining > 0) {
                $request->session()->put(
                    'login_throttle_until',
                    (int) $lockedUntil
                );

                $request->session()->put(
                    'login_throttle_username',
                    $username
                );

                $request->session()->put(
                    '_old_input',
                    $request->only('username')
                );

                $errors = new \Illuminate\Support\ViewErrorBag();

                $errors->put(
                    'default',
                    new \Illuminate\Support\MessageBag([
                        'throttle' => 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam 15 menit.',
                    ])
                );

                return response()
                    ->view('auth.login', ['errors' => $errors], 429)
                    ->header('Retry-After', (string) $remaining);
            }

            Cache::forget($lockKey);
            Cache::forget($key);
        }

        $pengguna = $this->penggunaRepository
            ->findByNamaPengguna($credentials['username']);

        // Periksa password terlebih dahulu.
        if (
            !$pengguna ||
            !Hash::check(
                $credentials['password'],
                $pengguna->kata_sandi_hash
            )
        ) {
            $this->catatLog(
                $request,
                $pengguna,
                $credentials['username'],
                false,
                LogLoginRepository::ALASAN_KREDENSIAL_SALAH
            );

            // Tambahkan hitungan kegagalan.
            Cache::add($key, 0, now()->addMinutes(15));

            $attempts = Cache::increment($key);

            // Kegagalan kelima langsung mengaktifkan lockout.
            if ($attempts >= 5) {
                $lockedUntil = now()->addMinutes(15)->timestamp;

                Cache::put(
                    $lockKey,
                    $lockedUntil,
                    now()->addMinutes(15)
                );

                $request->session()->put(
                    'login_throttle_until',
                    $lockedUntil
                );

                $request->session()->put(
                    'login_throttle_username',
                    $username
                );

                return redirect()
                    ->route('login')
                    ->withErrors([
                        'throttle' =>
                        'Terlalu banyak percobaan masuk. Silakan coba lagi dalam 15 menit.',
                    ])
                    ->withInput($request->only('username'));
            }

            throw ValidationException::withMessages([
                'login' => 'Nama pengguna atau kata sandi salah.',
            ]);
        }

        // Password benar, baru periksa status akun.
        if ($pengguna->status !== 'aktif') {
            $this->catatLog(
                $request,
                $pengguna,
                $credentials['username'],
                false,
                LogLoginRepository::ALASAN_AKUN_NONAKTIF
            );

            throw ValidationException::withMessages([
                'login' => 'Akun tidak aktif',
            ]);
        }

        // Perbarui hash jika masih menggunakan konfigurasi lama.
        if (Hash::needsRehash($pengguna->kata_sandi_hash)) {
            $pengguna->kata_sandi_hash = $credentials['password'];
            $pengguna->save();
        }

        // Login berhasil: hapus hitungan kegagalan.
        Cache::forget($key);
        Cache::forget($lockKey);
        $request->session()->forget([
            'login_throttle_until',
            'login_throttle_username',
            'sukses',
            'galat',
        ]);

        Auth::login($pengguna);
        $request->session()->regenerate();

        $this->catatLog(
            $request,
            $pengguna,
            $credentials['username'],
            true,
            null
        );

        return $this->arahkanSetelahLogin($pengguna);
    }

    public function logout(Request $request): RedirectResponse
    {
        LogKeamanan::catat(
            'logout',
            'berhasil',
            $request,
            Auth::id() !== null ? (int) Auth::id() : null
        );

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Cookie::queue(
            Cookie::forget(config('session.cookie'))
        );

        if ($request->input('tujuan') === 'beranda') {
            return redirect()->route('beranda');
        }

        return redirect()->route('login');
    }

    /**
     * Halaman tujuan setelah login, sesuai peran.
     */
    private function arahkanSetelahLogin(Pengguna $pengguna): RedirectResponse
    {
        return match ($pengguna->peran->nama_peran) {
            'Admin'            => redirect()->route('admin.dashboard'),
            'Penasihat', 'Ketua DWP', 'Penanggung Jawab'
                               => redirect()->route('penasihat.program-kerja.index'),
            'Pimpinan Bidang'  => redirect()->route('program-kerja.bidang-saya'),
            'Anggota Bidang'   => redirect()->route('dasbor.bidang'),
            'Bendahara' => redirect('/struktur-organisasi'),
            default            => redirect()->route('beranda'),
        };
    }

    /**
     * Catat log login. Kegagalan mencatat tidak boleh
     * menggagalkan proses login itu sendiri.
     */
    private function catatLog(
        Request $request,
        ?Pengguna $pengguna,
        string $namaPengguna,
        bool $berhasil,
        ?string $alasan
    ): void {
        try {
            $this->logLoginRepository->catat(
                $pengguna?->getKey(),
                null,
                $berhasil,
                $alasan,
                $request->ip(),
                $request->userAgent()
            );
        } catch (\Throwable $e) {
            report($e);
        }

        LogKeamanan::catat(
            'login',
            $berhasil ? 'berhasil' : 'gagal',
            $request,
            $pengguna?->getKey(),
            ['alasan' => $alasan]
        );
    }
}