<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CameraController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// ── Fallback Serve File Storage Publik (jika symlink public/storage tidak tersedia) ─
Route::get('/storage/cameras/{filename}', function (string $filename) {
    $safeName = basename($filename);
    $path = 'cameras/' . $safeName;
    if ($safeName === '' || ! Storage::disk('public')->exists($path)) {
        abort(404);
    }

    $mime = Storage::disk('public')->mimeType($path) ?: 'application/octet-stream';

    return response(Storage::disk('public')->get($path), 200, [
        'Content-Type'  => $mime,
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('filename', '[A-Za-z0-9._-]+')->name('storage.cameras.serve');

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

// ── Ulasan, Kritik & Saran (US-1007) ────────────────────────────────────────
Route::get('/ulasan', [ReviewController::class, 'index'])->name('ulasan.index');
Route::post('/ulasan', [ReviewController::class, 'store'])
    ->name('ulasan.store')
    ->middleware('auth');

// ── Autentikasi Penyewa (US-1008) ───────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// ── Panel Login Admin & Owner (US-2001) ─────────────────────────────────────
// Tidak menggunakan middleware 'guest' agar pengguna yang sudah login dengan peran
// berbeda (penyewa / admin / owner) yang diarahkan ke halaman login panel tidak terjebak loop redirect.
Route::prefix('admin')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout')->middleware('auth');

    // Grup rute khusus peran Admin
    Route::middleware(['auth', 'admin_or_owner', 'role:admin'])->group(function () {
        Route::get('/', function () {
            $rekapBulanIni = \App\Models\Booking::hitungRekapBulanan();
            return view('admin.dashboard', [
                'totalKamera'      => \App\Models\Camera::count(),
                'kameraTersedia'   => \App\Models\Camera::where('status', \App\Models\Camera::STATUS_TERSEDIA)->count(),
                'kameraPerbaikan'  => \App\Models\Camera::where('status', \App\Models\Camera::STATUS_PERBAIKAN)->count(),
                'kameraTersewa'    => \App\Models\Camera::whereIn('status', [\App\Models\Camera::STATUS_TERSEWA, 'disewa'])->count(),
                'menungguVerif'    => \App\Models\Booking::where('status_booking', 'Menunggu Verifikasi')->count(),
                'disetujuiAktif'   => \App\Models\Booking::whereIn('status_booking', ['Disetujui', 'Aktif'])->count(),
                'rekapBulanIni'    => $rekapBulanIni,
                'antreanTerbaru'   => \App\Models\Booking::with(['user', 'unit'])
                    ->where('status_booking', 'Menunggu Verifikasi')
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get(),
            ]);
        })->name('admin.dashboard');

        // Manajemen Unit Kamera (US-2002)
        Route::get('/cameras', [CameraController::class, 'adminIndex'])->name('admin.cameras.index');
        Route::get('/cameras/create', [CameraController::class, 'create'])->name('admin.cameras.create');
        Route::post('/cameras', [CameraController::class, 'store'])->name('admin.cameras.store');
        Route::get('/cameras/{camera}/edit', [CameraController::class, 'edit'])->name('admin.cameras.edit');
        Route::put('/cameras/{camera}', [CameraController::class, 'update'])->name('admin.cameras.update');
        Route::patch('/cameras/{camera}/status', [CameraController::class, 'updateStatus'])->name('admin.cameras.update-status');
        Route::delete('/cameras/{camera}', [CameraController::class, 'destroy'])->name('admin.cameras.destroy');

        // Manajemen & Verifikasi Transaksi Masuk (US-2003)
        Route::get('/transactions', [BookingController::class, 'adminIndex'])->name('admin.transactions.index');
        Route::match(['patch', 'put', 'post'], '/transactions/{booking}/verify', [BookingController::class, 'verify'])
            ->name('admin.transactions.verify');

        // Moderasi Ulasan, Kritik & Saran (US-1007)
        Route::get('/ulasan', [ReviewController::class, 'adminIndex'])->name('admin.ulasan.index');
        Route::patch('/ulasan/{review}/status', [ReviewController::class, 'updateStatus'])->name('admin.ulasan.status');
        Route::delete('/ulasan/{review}', [ReviewController::class, 'destroy'])->name('admin.ulasan.destroy');
    });
});

// ── Grup Rute Khusus Peran Owner (US-2001, US-2004, & US-2005) ──────────────
Route::prefix('owner')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('owner.login');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('owner.logout')->middleware('auth');

    Route::middleware(['auth', 'admin_or_owner', 'role:owner'])->group(function () {
        Route::get('/', [OwnerController::class, 'dashboard'])->name('owner.dashboard');
        Route::get('/laporan', [OwnerController::class, 'dashboard'])->name('owner.laporan');
        Route::get('/laporan/rekap', [OwnerController::class, 'rekap'])->name('owner.laporan.rekap');
        Route::get('/laporan/export-pdf', [OwnerController::class, 'exportPdf'])->name('owner.laporan.export-pdf');
    });
});
