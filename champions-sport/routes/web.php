<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\AuthController;

// --- HALAMAN PUBLIK ---
Route::get('/', function () { return view('index'); })->name('beranda');
Route::get('/katalog', [ProductController::class, 'index'])->name('katalog');
Route::get('/senar', function () { return view('senar'); })->name('senar');
Route::get('/toko-kami', function () { return view('toko-kami'); })->name('toko-kami');
Route::get('/detail-barang', function () { return view('detail-barang'); })->name('detail-barang');

// --- AUTENTIKASI ---
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// --- AREA ADMIN ---
Route::middleware('auth')->prefix('admin')->group(function () {

    // Halaman Dashboard
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('admin.dashboard');

    // ==========================================
    // HALAMAN PRODUK (CRUD)
    // ==========================================
    Route::get('/produk', [\App\Http\Controllers\AdminProductController::class, 'index'])->name('admin.produk');
    Route::post('/produk', [\App\Http\Controllers\AdminProductController::class, 'store'])->name('admin.produk.store');
    Route::put('/produk/{product}', [\App\Http\Controllers\AdminProductController::class, 'update'])->name('admin.produk.update');
    Route::delete('/produk/{product}', [\App\Http\Controllers\AdminProductController::class, 'destroy'])->name('admin.produk.destroy');
    // ==========================================

    // Kasir
    Route::get('/kasir', [\App\Http\Controllers\KasirController::class, 'index'])->name('admin.kasir');
    Route::post('/kasir', [\App\Http\Controllers\KasirController::class, 'store'])->name('admin.kasir.store');

    // ==========================================
    // HALAMAN STOK (stok masuk, opname, impor CSV)
    // ==========================================
    Route::get('/stok', [\App\Http\Controllers\StokController::class, 'index'])->name('admin.stok');
    Route::post('/stok/masuk', [\App\Http\Controllers\StokController::class, 'masuk'])->name('admin.stok.masuk');
    Route::post('/stok/opname', [\App\Http\Controllers\StokController::class, 'opname'])->name('admin.stok.opname');
    Route::post('/stok/impor', [\App\Http\Controllers\StokController::class, 'impor'])->name('admin.stok.impor');
    Route::patch('/stok/tagihan/{bill}/lunas', [\App\Http\Controllers\StokController::class, 'lunas'])->name('admin.stok.lunas');
    // ==========================================

    // ==========================================
    // HALAMAN PESANAN SENAR (antrean pasang senar)
    // ==========================================
    Route::get('/pesanan-senar', [\App\Http\Controllers\PesananSenarController::class, 'index'])->name('admin.pesanan-senar');
    Route::post('/pesanan-senar', [\App\Http\Controllers\PesananSenarController::class, 'store'])->name('admin.pesanan-senar.store');
    Route::put('/pesanan-senar/{order}', [\App\Http\Controllers\PesananSenarController::class, 'update'])->name('admin.pesanan-senar.update');
    Route::patch('/pesanan-senar/{order}/status', [\App\Http\Controllers\PesananSenarController::class, 'advance'])->name('admin.pesanan-senar.advance');
    // ==========================================

    // ==========================================
    // HALAMAN LAPORAN PENJUALAN
    // ==========================================
    Route::get('/laporan-penjualan', [\App\Http\Controllers\LaporanPenjualanController::class, 'index'])->name('admin.laporan-penjualan');
    Route::get('/laporan-penjualan/data', [\App\Http\Controllers\LaporanPenjualanController::class, 'data'])->name('admin.laporan-penjualan.data');
    // ==========================================

    // ==========================================
    // HALAMAN PIUTANG
    // ==========================================
    Route::get('/piutang', [\App\Http\Controllers\PiutangController::class, 'index'])->name('admin.piutang');
    Route::patch('/piutang/{debt}/lunas', [\App\Http\Controllers\PiutangController::class, 'lunas'])->name('admin.piutang.lunas');
    // ==========================================

    // ==========================================
    // HALAMAN PROFIL (data pribadi + kata sandi)
    // ==========================================
    Route::get('/profil', [\App\Http\Controllers\ProfilController::class, 'index'])->name('admin.profil');
    Route::put('/profil/data', [\App\Http\Controllers\ProfilController::class, 'updateData'])->name('admin.profil.data');
    Route::put('/profil/password', [\App\Http\Controllers\ProfilController::class, 'updatePassword'])
        ->middleware('throttle:6,1')
        ->name('admin.profil.password');
    // ==========================================
});