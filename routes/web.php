<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CameraController;
use Illuminate\Support\Facades\Route;

// ── Halaman Publik ──────────────────────────────────────────────────────────
Route::view('/', 'home')->name('home');
Route::get('/katalog', [CameraController::class, 'index'])->name('katalog');
Route::get('/katalog/{camera}', [CameraController::class, 'show'])->name('katalog.show');
Route::view('/price-list', 'price_list')->name('price');
Route::view('/aturan-sewa', 'aturan')->name('aturan');

// ── Cek Ketersediaan (US-1003 & US-1004) ───────────────────────────────────
Route::get('/cek-ketersediaan', [CameraController::class, 'checkAvailability'])->name('cek');
Route::post('/cek-ketersediaan', [CameraController::class, 'validateSchedule'])
    ->name('cek.validate')
    ->middleware('auth');

// ── Booking (US-1005 & US-1006) ────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/booking/form', [BookingController::class, 'form'])->name('booking.form');
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
});

// ── Autentikasi (US-1008) ───────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// ── Admin Routes ────────────────────────────────────────────────────────────
Route::prefix('admin')->group(function () {
    // Login admin (tanpa middleware admin, karena belum login)
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
        Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1');
    });

    // Logout admin
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout')->middleware('auth');

    // Halaman admin yang diproteksi middleware admin
    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', fn () => view('admin.dashboard'))->name('admin.dashboard');

        // Manajemen Unit Kamera (US-2002)
        Route::get('/cameras', [CameraController::class, 'adminIndex'])->name('admin.cameras.index');
        Route::get('/cameras/create', [CameraController::class, 'create'])->name('admin.cameras.create');
        Route::post('/cameras', [CameraController::class, 'store'])->name('admin.cameras.store');
        Route::get('/cameras/{camera}/edit', [CameraController::class, 'edit'])->name('admin.cameras.edit');
        Route::put('/cameras/{camera}', [CameraController::class, 'update'])->name('admin.cameras.update');
        Route::delete('/cameras/{camera}', [CameraController::class, 'destroy'])->name('admin.cameras.destroy');
    });
});