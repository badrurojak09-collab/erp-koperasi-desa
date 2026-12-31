<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $kredensial = $request->validate([
            'login' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:200'],
        ], [
            'login.required' => 'Email atau nama pengguna wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ], [
            'login' => 'email atau nama pengguna',
            'password' => 'kata sandi',
        ]);

        $kunci = 'login:'.Str::lower($kredensial['login']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $detik = RateLimiter::availableIn($kunci);

            throw ValidationException::withMessages([
                'login' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.$detik.' detik.',
            ]);
        }

        $login = trim($kredensial['login']);
        $user = User::query()
            ->where('email', $login)
            ->orWhere('username', $login)
            ->first();

        if (! $user || ! Hash::check($kredensial['password'], $user->password)) {
            RateLimiter::hit($kunci, 60);
            ActivityLogger::catat(
                'gagal_login',
                'Gagal masuk sebagai '.$login.' dari IP '.$request->ip(),
                null,
                $user?->id,
                'auth',
            );

            throw ValidationException::withMessages([
                'login' => 'Email/nama pengguna atau kata sandi salah.',
            ]);
        }

        if (! $user->is_active) {
            ActivityLogger::catat(
                'gagal_login',
                'Percobaan masuk akun nonaktif '.$user->username.' dari IP '.$request->ip(),
                null,
                $user->id,
                'auth',
            );

            throw ValidationException::withMessages([
                'login' => 'Akun Anda sedang nonaktif. Hubungi super admin koperasi.',
            ]);
        }

        RateLimiter::clear($kunci);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLogger::catat('login', 'Masuk ke aplikasi', null, $user->id);

        if ($user->must_change_password) {
            return redirect()->route('password.edit')->with('status', 'Anda harus mengganti kata sandi terlebih dahulu sebelum melanjutkan.');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            ActivityLogger::catat('logout', 'Keluar dari aplikasi');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dengan aman.');
    }
}
