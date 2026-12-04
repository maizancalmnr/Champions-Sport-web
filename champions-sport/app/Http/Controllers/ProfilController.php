<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $roleLabel = match ($user->role) {
            'admin' => 'Admin',
            'keluarga' => 'Keluarga',
            default => 'Akun',
        };

        return view('admin.profil', [
            'user' => $user,
            'roleLabel' => $roleLabel,
        ]);
    }

    public function updateData(Request $request)
    {
        $user = $request->user();

        // Rapikan nomor HP: buang spasi dan tanda minus sebelum divalidasi.
        // Nilai array (hp[]) dibiarkan apa adanya supaya ditolak validasi,
        // bukan memicu "Array to string conversion".
        $hp = $request->input('hp');
        $request->merge([
            'hp' => is_string($hp) ? preg_replace('/[\s-]/', '', $hp) : $hp,
        ]);

        $v = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'hp' => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'email_toko' => ['nullable', 'email', 'max:255'],
        ], [
            'nama.required' => 'Nama belum diisi.',
            'nama.max' => 'Nama terlalu panjang (maksimal 255 karakter).',
            'email.required' => 'Email belum diisi.',
            'email.email' => 'Email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'hp.required' => 'Nomor WhatsApp belum diisi.',
            'hp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'email_toko.email' => 'Email toko tidak valid.',
        ]);

        // Penugasan properti langsung (phone/store_email belum ada di $fillable)
        $user->name = trim($v['nama']);
        $user->email = trim($v['email']);
        $user->phone = $v['hp'];
        $user->store_email = isset($v['email_toko']) && $v['email_toko'] !== ''
            ? trim($v['email_toko'])
            : null;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Data berhasil disimpan.',
            'user' => [
                'nama' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password_baru' => ['required', 'string', 'min:8', 'confirmed', 'different:password_lama'],
        ], [
            'password_lama.required' => 'Kata sandi saat ini belum diisi.',
            'password_lama.current_password' => 'Kata sandi saat ini salah.',
            'password_baru.required' => 'Kata sandi baru belum diisi.',
            'password_baru.min' => 'Kata sandi baru minimal 8 karakter.',
            'password_baru.confirmed' => 'Kata sandi baru dan ulangannya tidak sama.',
            'password_baru.different' => 'Kata sandi baru tidak boleh sama dengan yang lama.',
        ]);

        // Cast 'hashed' di model User otomatis meng-hash saat disimpan
        $user->password = $request->input('password_baru');
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diubah.',
        ]);
    }
}
