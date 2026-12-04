<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('login-register'); // Sementara pakai view yang sudah kamu buat
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            // password[]=x akan membuat Hash::check error 500;
            // pastikan selalu string.
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();

            // Admin/keluarga tetap ke dashboard atau halaman yang tadi dituju.
            if (in_array($user->role, ['admin', 'keluarga'], true)) {
                return redirect($this->tujuanSetelahLogin('/admin/dashboard', true));
            }

            // Pembeli ke beranda, bukan dashboard admin.
            return redirect($this->tujuanSetelahLogin('/', false));
        }

        return back()->withErrors([
            'email' => 'Email atau password yang kamu masukkan salah.',
        ])->onlyInput('email');
    }

    /**
     * Ambil url.intended hanya kalau tujuannya masih di dalam aplikasi.
     * Pembeli juga tidak boleh diarahkan ke /admin.
     */
    private function tujuanSetelahLogin(string $default, bool $bolehAdmin): string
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

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
