<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    /**
     * Arahkan pelanggan ke halaman persetujuan Google.
     */
    public function redirect()
    {
        if (! $this->konfigurasiLengkap()) {
            return redirect()->route('login')->withErrors([
                'google' => 'Login Google belum dikonfigurasi. Hubungi admin toko.',
            ]);
        }

        try {
            return Socialite::driver('google')->redirect();
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors([
                'google' => 'Login Google belum dikonfigurasi. Hubungi admin toko.',
            ]);
        }
    }

    /**
     * Pastikan ketiga nilai OAuth Google sudah diisi di .env.
     */
    private function konfigurasiLengkap(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    /**
     * Proses balikan dari Google: login pembeli atau buat akun baru.
     */
    public function callback(Request $request)
    {
        if (! $this->konfigurasiLengkap()) {
            return redirect()->route('login')->withErrors([
                'google' => 'Login Google belum dikonfigurasi. Hubungi admin toko.',
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors([
                'google' => 'Login Google gagal atau dibatalkan. Silakan coba lagi.',
            ]);
        }

        $email = trim((string) $googleUser->getEmail());
        $dataGoogle = $googleUser->user ?? [];
        $emailTerverifikasi = filter_var(
            $dataGoogle['email_verified'] ?? $dataGoogle['verified_email'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->route('login')->withErrors([
                'google' => 'Akun Google tidak mengirimkan email. Coba akun Google lain.',
            ]);
        }

        if (! $emailTerverifikasi) {
            return redirect()->route('login')->withErrors([
                'google' => 'Email akun Google belum terverifikasi.',
            ]);
        }

        $user = User::where('email', $email)->first();

        // Akun admin tetap harus masuk lewat form email + kata sandi.
        if ($user && $user->role === 'admin') {
            return redirect()->route('login')->withErrors([
                'google' => 'Akun admin harus masuk lewat form login biasa.',
            ]);
        }

        if (! $user) {
            $user = new User;
            $user->name = trim((string) $googleUser->getName()) ?: 'Pengguna Google';
            $user->email = $email;
            $user->password = Str::random(40);
            $user->role = 'pembeli';
            $user->email_verified_at = now();
            $user->save();
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        // Kalau tidak ada url.intended, pembeli ke beranda dan staf ke
        // dashboard. Admin sendiri sudah ditolak di atas.
        $staf = in_array($user->role, ['admin', 'keluarga'], true);
        $default = $staf ? route('admin.dashboard') : route('beranda');

        return redirect($this->tujuanAman($default, $staf));
    }

    /**
     * Ambil url.intended hanya kalau tujuannya masih di dalam aplikasi.
     * Pembeli tidak boleh diarahkan ke halaman admin.
     */
    private function tujuanAman(string $default, bool $bolehAdmin): string
    {
        $tujuan = session()->pull('url.intended');

        if (! is_string($tujuan) || $tujuan === '') {
            return $default;
        }

        $url = parse_url($tujuan);
        if ($url === false) {
            return $default;
        }

        $path = $url['path'] ?? '';
        if (! $bolehAdmin && str_starts_with($path, '/admin')) {
            return $default;
        }

        // Path relatif, misalnya /senar#cek-pesanan.
        if (! isset($url['host'])) {
            if (str_starts_with($tujuan, '/')
                && ! str_starts_with($tujuan, '//')
                && ! str_contains($tujuan, '\\')) {
                return $tujuan;
            }

            return $default;
        }

        // URL absolut hanya boleh host, skema, dan port yang sama.
        $skema = $url['scheme'] ?? '';
        $port = $url['port'] ?? ($skema === 'https' ? 443 : 80);

        if (in_array($skema, ['http', 'https'], true)
            && $url['host'] === request()->getHost()
            && (int) $port === (int) request()->getPort()) {
            return $tujuan;
        }

        return $default;
    }
}
