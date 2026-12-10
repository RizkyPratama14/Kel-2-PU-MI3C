<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Task 4 (US-2001): Middleware untuk membatasi akses hanya bagi Admin atau Owner.
 */
class EnsureAdminOrOwner
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $isAdmin = $user && (
            strtolower((string) $user->role) === 'admin'
            || (method_exists($user, 'isAdmin') && $user->isAdmin())
        );

        $isOwner = $user && (
            strtolower((string) $user->role) === 'owner'
            || (method_exists($user, 'isOwner') && $user->isOwner())
        );

        if (! $isAdmin && ! $isOwner) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $user
                        ? 'Akses ditolak. Halaman ini hanya dapat diakses oleh Admin atau Owner.'
                        : 'Silakan login sebagai Admin atau Owner terlebih dahulu.',
                ], $user ? 403 : 401);
            }

            return redirect()->route('admin.login')
                ->with('error', $user
                    ? 'Akses ditolak. Akun Anda tidak memiliki hak akses Admin atau Owner.'
                    : 'Silakan login sebagai Admin atau Owner terlebih dahulu.');
        }

        return $next($request);
    }
}
