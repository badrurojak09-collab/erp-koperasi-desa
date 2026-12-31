<?php

namespace App\Http\Middleware;

use App\Support\Pengaturan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionIdle
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $menit = (int) Pengaturan::angka('users_session_idle_minutes');
            $kunci = 'auth.terakhir_aktif';
            $sekarang = time();

            if ($menit > 0 && $request->session()->has($kunci)) {
                $terakhir = (int) $request->session()->get($kunci);
                if (($sekarang - $terakhir) >= ($menit * 60)) {
                    auth()->logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return redirect()->route('login')->withErrors([
                        'login' => 'Sesi Anda berakhir karena tidak ada aktivitas. Silakan masuk kembali.',
                    ]);
                }
            }

            $request->session()->put($kunci, $sekarang);
        }

        return $next($request);
    }
}
