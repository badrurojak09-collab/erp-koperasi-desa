<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware izin: permission:members.create
 * Daftar izin dan peran ada di config/akses.php.
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$izin): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['login' => 'Akun Anda nonaktif.']);
        }

        foreach ($izin as $satu) {
            if (! $user->hasPermission($satu)) {
                abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
            }
        }

        return $next($request);
    }
}
