<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    /**
     * Role yang boleh masuk area admin.
     *
     * Akun admin yang sudah ada memakai role 'admin'. 'keluarga' tetap
     * diizinkan karena layout dan AuthController lama juga menganggapnya
     * sebagai staf toko.
     */
    private const ROLE_DIIZINKAN = ['admin', 'keluarga'];

    /**
     * Cek apakah user boleh masuk area admin.
     *
     * Dipakai middleware dan header publik supaya daftar role tidak
     * disalin ke banyak tempat.
     */
    public static function bolehMasukAdmin($user): bool
    {
        return $user !== null
            && in_array($user->role, self::ROLE_DIIZINKAN, true);
    }

    /**
     * Tolak pembeli yang mencoba membuka halaman admin.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! self::bolehMasukAdmin($user)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Halaman ini khusus admin.',
                ], 403);
            }

            return redirect('/')->with('error', 'Halaman ini khusus admin.');
        }

        return $next($request);
    }
}
