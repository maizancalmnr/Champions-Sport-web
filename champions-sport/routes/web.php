<?php

use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FirebaseAuthController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\KasirQrisController;
use App\Http\Controllers\LaporanPenjualanController;
use App\Http\Controllers\PesananSenarController;
use App\Http\Controllers\PiutangController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SenarStatusController;
use App\Http\Controllers\StokController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

// --- HALAMAN PUBLIK ---
Route::get('/', [ProductController::class, 'beranda'])->name('beranda');
Route::get('/katalog', [ProductController::class, 'index'])->name('katalog');
Route::get('/senar', function () {
    return view('senar');
})->name('senar');

// Cek status pesanan senar untuk pelanggan yang sudah login.
Route::post('/senar/cek', [SenarStatusController::class, 'cek'])
    ->middleware(['auth', 'throttle:senar-cek'])
    ->name('senar.cek');

// Simpan tujuan setelah login, lalu lempar ke halaman login.
Route::get('/senar/masuk', function () {
    // Simpan path relatif supaya tetap cocok walau aplikasi dibuka lewat
    // localhost, 127.0.0.1, atau port yang berbeda.
    session(['url.intended' => '/senar#cek-pesanan']);

    return redirect()->route('login');
})->name('senar.masuk');

Route::get('/toko-kami', function () {
    return view('toko-kami');
})->name('toko-kami');
Route::get('/detail-barang', [ProductController::class, 'show'])->name('detail-barang');

// --- AUTENTIKASI ---
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// --- LOGIN GOOGLE (Laravel Socialite) ---
Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->name('auth.google.callback');

// --- LOGIN GOOGLE (Firebase Authentication) ---
Route::post('/auth/firebase', [FirebaseAuthController::class, 'login'])
    ->middleware('throttle:20,1')
    ->name('auth.firebase');

// --- PROFIL (khusus admin/keluarga; pembeli diarahkan ke beranda) ---
Route::middleware(['auth', EnsureAdmin::class])->group(function () {
    Route::get('/profil', [ProfilController::class, 'index'])->name('profil');
});

// --- AKUN PEMBELI (login Google; admin dialihkan ke halaman profil) ---
Route::middleware('auth')->group(function () {
    Route::get('/akun', [AkunController::class, 'index'])->name('akun');
    Route::put('/akun/data', [AkunController::class, 'updateData'])->name('akun.data');
});

// --- WEBHOOK MIDTRANS (tanpa login, divalidasi lewat tanda tangan) ---
Route::post('/midtrans/notifikasi', [KasirQrisController::class, 'notifikasi'])->name('midtrans.notifikasi');

// --- AREA ADMIN ---
Route::middleware(['auth', EnsureAdmin::class])->prefix('admin')->group(function () {

    // Halaman Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    // ==========================================
    // HALAMAN PRODUK (CRUD)
    // ==========================================
    Route::get('/produk', [AdminProductController::class, 'index'])->name('admin.produk');
    Route::post('/produk', [AdminProductController::class, 'store'])->name('admin.produk.store');
    Route::put('/produk/{product}', [AdminProductController::class, 'update'])->name('admin.produk.update');
    Route::delete('/produk/{product}', [AdminProductController::class, 'destroy'])->name('admin.produk.destroy');
    // ==========================================

    // Kasir
    Route::get('/kasir', [KasirController::class, 'index'])->name('admin.kasir');
    Route::post('/kasir', [KasirController::class, 'store'])->name('admin.kasir.store');

    // ==========================================
    // HALAMAN STOK (stok masuk, opname, impor CSV)
    // ==========================================
    Route::get('/stok', [StokController::class, 'index'])->name('admin.stok');
    Route::post('/stok/masuk', [StokController::class, 'masuk'])->name('admin.stok.masuk');
    Route::post('/stok/opname', [StokController::class, 'opname'])->name('admin.stok.opname');
    Route::post('/stok/impor', [StokController::class, 'impor'])->name('admin.stok.impor');
    Route::patch('/stok/tagihan/{bill}/lunas', [StokController::class, 'lunas'])->name('admin.stok.lunas');
    // ==========================================

    // ==========================================
    // HALAMAN PESANAN SENAR (antrean pasang senar)
    // ==========================================
    Route::get('/pesanan-senar', [PesananSenarController::class, 'index'])->name('admin.pesanan-senar');
    Route::post('/pesanan-senar', [PesananSenarController::class, 'store'])->name('admin.pesanan-senar.store');
    Route::put('/pesanan-senar/{order}', [PesananSenarController::class, 'update'])->name('admin.pesanan-senar.update');
    Route::patch('/pesanan-senar/{order}/status', [PesananSenarController::class, 'advance'])->name('admin.pesanan-senar.advance');
    Route::post('/pesanan-senar/{order}/bayar', [PesananSenarController::class, 'bayar'])->name('admin.pesanan-senar.bayar');
    // ==========================================

    // ==========================================
    // HALAMAN LAPORAN PENJUALAN
    // ==========================================
    Route::get('/laporan-penjualan', [LaporanPenjualanController::class, 'index'])->name('admin.laporan-penjualan');
    Route::get('/laporan-penjualan/data', [LaporanPenjualanController::class, 'data'])->name('admin.laporan-penjualan.data');
    // ==========================================

    // ==========================================
    // HALAMAN PIUTANG (pelunasan hanya lewat Tunai atau QRIS)
    // ==========================================
    Route::get('/piutang', [PiutangController::class, 'index'])->name('admin.piutang');
    Route::post('/piutang/bereskan', [PiutangController::class, 'bereskan'])->name('admin.piutang.bereskan');
    Route::post('/piutang/{debt}/bayar', [PiutangController::class, 'bayar'])->name('admin.piutang.bayar');
    Route::get('/piutang/{debt}/status', [PiutangController::class, 'status'])->name('admin.piutang.status');
    Route::post('/piutang/{debt}/batal', [PiutangController::class, 'batal'])->name('admin.piutang.batal');
    // ==========================================

    // ==========================================
    // HALAMAN PROFIL (data pribadi + kata sandi)
    // ==========================================
    Route::get('/profil', [ProfilController::class, 'index'])->name('admin.profil');
    Route::put('/profil/data', [ProfilController::class, 'updateData'])->name('admin.profil.data');
    Route::put('/profil/password', [ProfilController::class, 'updatePassword'])
        ->middleware('throttle:6,1')
        ->name('admin.profil.password');
    Route::get('/kasir/qris/{sale}/status', [KasirQrisController::class, 'status'])->name('admin.kasir.qris.status');
    Route::post('/kasir/qris/{sale}/batal', [KasirQrisController::class, 'batal'])->name('admin.kasir.qris.batal');
    Route::post('/kasir/qris/bereskan', [KasirQrisController::class, 'bereskan'])->name('admin.kasir.qris.bereskan');
    // ==========================================
});
