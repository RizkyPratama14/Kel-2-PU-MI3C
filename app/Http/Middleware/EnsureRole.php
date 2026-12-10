<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Task 4 (US-2001): Middleware fleksibel berbasis parameter peran (mis. role:admin, role:owner).
 */
class EnsureRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowedRoles = collect($roles)
            ->flatMap(fn (string $role) => explode('|', $role))
            ->map(fn (string $role) => strtolower(trim($role)))
            ->filter()
            ->values()
            ->all();

        $user = $request->user();
        $userRole = $user ? strtolower(trim((string) $user->role)) : null;

        $hasRole = $user && (empty($allowedRoles) || in_array($userRole, $allowedRoles, true));

        if (! $hasRole) {
            $isPanelRoute = $request->is('admin', 'admin/*', 'owner', 'owner/*')
                || ! in_array('penyewa', $allowedRoles, true);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $user
                        ? 'Akses ditolak. Peran akun Anda tidak sesuai untuk mengakses halaman ini.'
                        : 'Unauthenticated. Silakan login terlebih dahulu.',
                ], $user ? 403 : 401);
            }

            $targetLoginRoute = $isPanelRoute ? 'admin.login' : 'login';

            $roleLabel = collect($allowedRoles)
                ->map(fn (string $r) => ucfirst($r))
                ->implode(' / ');

            return redirect()->route($targetLoginRoute)
                ->with('error', $user
                    ? "Akses ditolak. Halaman ini khusus untuk peran {$roleLabel}."
                    : ($isPanelRoute
                        ? "Silakan login sebagai {$roleLabel} terlebih dahulu."
                        : 'Silakan masuk ke akun Anda terlebih dahulu.'));
        }

        return $next($request);
    }
}
