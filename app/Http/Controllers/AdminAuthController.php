<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Task 3 (US-2001): Controller autentikasi khusus panel pengelolaan (Admin & Owner).
 */
class AdminAuthController extends Controller
{
    /**
     * Menampilkan halaman login panel Admin & Owner.
     */
    public function showLogin()
    {
        // Hanya redirect otomatis ke dashboard bila tidak sedang membawa pesan penolakan akses,
        // sehingga tidak terjadi redirect loop saat admin membuka /owner atau owner membuka /admin.
        if (Auth::check() && ! session()->has('error')) {
            $user = Auth::user();

            if ($this->hasAdminRole($user)) {
                return redirect()->route('admin.dashboard');
            }

            if ($this->hasOwnerRole($user)) {
                return redirect()->route('owner.dashboard');
            }
        }

        if (view()->exists('auth.admin-login')) {
            return view('auth.admin-login');
        }

        return view('admin.login');
    }

    /**
     * Memproses autentikasi login Admin & Owner.
     *
     * Proteksi rate limiting diatur melalui middleware throttle:5,1 di route.
     */
    public function login(Request $request)
    {
        $loginField = $request->has('login')
            ? 'login'
            : ($request->has('username') && ! $request->has('email') ? 'username' : 'email');

        $validated = $request->validate([
            $loginField => ['required', 'string'],
            'password'  => ['required', 'string'],
        ], [
            "{$loginField}.required" => 'Email atau username wajib diisi.',
            'password.required'      => 'Password wajib diisi.',
        ]);

        $identity = trim((string) $validated[$loginField]);
        $password = (string) $validated['password'];
        $remember = $request->boolean('remember');

        $authenticated = $this->attemptPanelLogin($identity, $password, $remember);

        if ($authenticated) {
            $user = Auth::user();
            $isAdmin = $this->hasAdminRole($user);
            $isOwner = $this->hasOwnerRole($user);

            if (! $isAdmin && ! $isOwner) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withInput($request->only($loginField, 'remember'))
                    ->withErrors([
                        $loginField => 'Akses ditolak. Akun ini tidak memiliki peran Admin atau Owner.',
                    ]);
            }

            $request->session()->regenerate();

            if ($isOwner && ! $isAdmin) {
                return redirect()->route('owner.dashboard')
                    ->with('success', 'Selamat datang, Owner ' . $user->name . '!');
            }

            return redirect()->route('admin.dashboard')
                ->with('success', 'Selamat datang, Admin ' . $user->name . '!');
        }

        // Pastikan akun penyewa yang sempat aktif tidak tetap terbawa saat gagal login panel
        if (Auth::check() && ! $this->hasAdminRole(Auth::user()) && ! $this->hasOwnerRole(Auth::user())) {
            Auth::logout();
        }

        return back()
            ->withInput($request->only($loginField, 'remember'))
            ->withErrors([
                $loginField => 'Email/username atau password yang Anda masukkan salah.',
            ]);
    }

    /**
     * Memproses logout dari panel Admin & Owner.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with('success', 'Anda berhasil keluar dari panel pengelola.');
    }

    /**
     * Mendukung login via email (utama) maupun nama pengguna (username).
     */
    private function attemptPanelLogin(string $identity, string $password, bool $remember): bool
    {
        if (filter_var($identity, FILTER_VALIDATE_EMAIL)) {
            return Auth::attempt(['email' => $identity, 'password' => $password], $remember);
        }

        if (Auth::attempt(['email' => $identity, 'password' => $password], $remember)) {
            return true;
        }

        $userByName = User::where('name', $identity)
            ->whereIn('role', ['admin', 'owner'])
            ->first();

        if ($userByName && Auth::attempt(['email' => $userByName->email, 'password' => $password], $remember)) {
            return true;
        }

        return Auth::attempt(['name' => $identity, 'password' => $password], $remember);
    }

    private function hasAdminRole(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return strtolower((string) $user->role) === 'admin'
            || (method_exists($user, 'isAdmin') && $user->isAdmin());
    }

    private function hasOwnerRole(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return strtolower((string) $user->role) === 'owner'
            || (method_exists($user, 'isOwner') && $user->isOwner());
    }
}
