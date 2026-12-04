<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureAdmin;
use Illuminate\Http\Request;

class AkunController extends Controller
{
    /**
     * Halaman akun untuk pembeli (login lewat Google).
     *
     * Admin dan keluarga tetap memakai halaman profil admin.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if (EnsureAdmin::bolehMasukAdmin($user)) {
            return redirect()->route('profil');
        }

        return view('akun', [
            'user' => $user,
        ]);
    }

    /**
     * Simpan nama dan nomor WhatsApp pembeli.
     *
     * Email tidak ikut diubah karena mengikuti akun Google yang sedang login.
     */
    public function updateData(Request $request)
    {
        $user = $request->user();

        if (EnsureAdmin::bolehMasukAdmin($user)) {
            return response()->json([
                'message' => 'Halaman ini untuk akun pembeli.',
            ], 403);
        }

        // Rapikan nomor HP: buang spasi dan tanda minus sebelum divalidasi.
        // Nilai array (hp[]) dibiarkan apa adanya supaya ditolak validasi,
        // bukan memicu "Array to string conversion".
        $hp = $request->input('hp');
        $request->merge([
            'hp' => is_string($hp) ? preg_replace('/[\s-]/', '', $hp) : $hp,
        ]);

        $v = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'hp' => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
        ], [
            'nama.required' => 'Nama belum diisi.',
            'nama.max' => 'Nama terlalu panjang (maksimal 255 karakter).',
            'hp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
        ]);

        $user->name = trim($v['nama']);
        $user->phone = filled($v['hp'] ?? null) ? $v['hp'] : null;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Data berhasil disimpan.',
            'user' => [
                'nama' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
        ]);
    }
}
