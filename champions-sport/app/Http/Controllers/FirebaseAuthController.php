<?php

namespace App\Http\Controllers;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FirebaseAuthController extends Controller
{
    private const CERTS_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    /**
     * Login/daftar memakai Google lewat Firebase Authentication.
     *
     * Alur: tombol Google di halaman login memanggil signInWithPopup()
     * (Firebase JS SDK), lalu mengirim Firebase ID token ke endpoint ini.
     * Token diverifikasi memakai public key Google, jadi tidak butuh
     * service account maupun API key di sisi server.
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_token' => ['required', 'string'],
        ], [
            'id_token.required' => 'Token Google tidak ditemukan.',
        ]);

        $projectId = (string) config('services.firebase.project_id');

        if ($projectId === '') {
            return response()->json([
                'message' => 'Login Google belum dikonfigurasi. Isi FIREBASE_PROJECT_ID di .env.',
            ], 422);
        }

        try {
            $payload = $this->verifyToken($data['id_token'], $projectId);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Sesi Google tidak valid atau sudah kedaluwarsa. Silakan coba lagi.',
            ], 422);
        }

        $email = trim((string) ($payload->email ?? ''));
        $googleId = (string) ($payload->user_id ?? $payload->sub ?? '');

        if ($email === '' || $googleId === '') {
            return response()->json([
                'message' => 'Akun Google tidak mengirimkan email. Coba akun Google lain.',
            ], 422);
        }

        if (($payload->email_verified ?? false) !== true) {
            return response()->json([
                'message' => 'Email akun Google belum terverifikasi.',
            ], 422);
        }

        $user = User::where('google_id', $googleId)->first()
            ?? User::where('email', $email)->first();

        // Akun admin tetap harus masuk lewat form email + kata sandi.
        if ($user && $user->role === 'admin') {
            return response()->json([
                'message' => 'Akun admin harus masuk lewat form login biasa.',
            ], 403);
        }

        if ($user) {
            // Akun lama (email/password) yang pertama kali login Google:
            // tautkan UID Firebase-nya tanpa mengubah kata sandi.
            $user->google_id = $googleId;
            $user->avatar = $payload->picture ?? $user->avatar;
            $user->email_verified_at = $user->email_verified_at ?? now();
            $user->save();
        } else {
            $user = new User;
            $user->name = trim((string) ($payload->name ?? 'Pengguna Google'));
            $user->email = $email;
            // Kata sandi acak: akun ini hanya masuk lewat Google.
            $user->password = Str::random(64);
            $user->role = 'pembeli';
            $user->google_id = $googleId;
            $user->avatar = $payload->picture ?? null;
            $user->email_verified_at = now();
            $user->save();
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Berhasil masuk dengan Google.',
            'redirect' => in_array($user->role, ['admin', 'keluarga'], true)
                ? route('admin.dashboard')
                : route('akun'),
        ]);
    }

    /**
     * Verifikasi Firebase ID token (RS256) memakai public key Google.
     */
    private function verifyToken(string $idToken, string $projectId): object
    {
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            throw new \UnexpectedValueException('Format token tidak valid.');
        }

        $header = json_decode($this->base64UrlDecode($parts[0]), true);
        $kid = $header['kid'] ?? null;
        if (! $kid) {
            throw new \UnexpectedValueException('Token tidak punya key ID.');
        }

        $certs = $this->googleCerts();
        if (! isset($certs[$kid])) {
            // Key bisa berganti; paksa ambil ulang sekali.
            Cache::forget('firebase_google_certs');
            $certs = $this->googleCerts();
        }

        if (! isset($certs[$kid])) {
            throw new \UnexpectedValueException('Public key Google tidak ditemukan.');
        }

        $payload = JWT::decode($idToken, new Key($certs[$kid], 'RS256'));

        $expectedIssuer = 'https://securetoken.google.com/'.$projectId;

        if (($payload->aud ?? null) !== $projectId) {
            throw new \UnexpectedValueException('Audience token tidak cocok.');
        }

        if (($payload->iss ?? null) !== $expectedIssuer) {
            throw new \UnexpectedValueException('Issuer token tidak cocok.');
        }

        if (($payload->exp ?? 0) < time()) {
            throw new \UnexpectedValueException('Token sudah kedaluwarsa.');
        }

        if (($payload->iat ?? 0) > time() + 60) {
            throw new \UnexpectedValueException('Waktu token tidak valid.');
        }

        if (($payload->auth_time ?? 0) > time() + 60) {
            throw new \UnexpectedValueException('Waktu autentikasi tidak valid.');
        }

        return $payload;
    }

    /**
     * Ambil sertifikat public key Firebase dari Google (di-cache 1 jam).
     *
     * @return array<string, string>
     */
    private function googleCerts(): array
    {
        return Cache::remember('firebase_google_certs', now()->addHour(), function () {
            try {
                $response = Http::timeout(10)->get(self::CERTS_URL);
            } catch (ConnectionException $e) {
                throw new \RuntimeException('Gagal menghubungi server Google.', 0, $e);
            }

            if (! $response->successful()) {
                throw new \RuntimeException('Gagal mengambil public key Google.');
            }

            return (array) $response->json();
        });
    }

    private function base64UrlDecode(string $value): string
    {
        return base64_decode(strtr($value, '-_', '+/')) ?: '';
    }
}
