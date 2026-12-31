<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\EmailKoperasi;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Throwable;

class ForgotPasswordController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password', [
            'smtpAktif' => EmailKoperasi::aktif(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:100'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ], ['email' => 'email']);

        if (! EmailKoperasi::aktif()) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'Email/SMTP belum diatur. Super admin perlu mengisi Pengaturan > Email/SMTP terlebih dahulu, atau lakukan reset kata sandi manual lewat menu Pengguna.',
            ]);
        }

        $user = User::query()->where('email', $data['email'])->where('is_active', true)->first();
        if (! $user) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'Email tidak ditemukan pada akun pengguna yang aktif.',
            ]);
        }

        EmailKoperasi::konfigurasi();

        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (Throwable $e) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'Gagal mengirim email reset: '.$e->getMessage(),
            ]);
        }

        if ($status !== Password::RESET_LINK_SENT) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => $this->pesanStatus($status),
            ]);
        }

        return back()->with('status', 'Tautan reset kata sandi sudah dikirim ke '.$user->email.'. Periksa kotak masuk atau folder spam.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
            'smtpAktif' => EmailKoperasi::aktif(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $min = max(6, (int) Pengaturan::get('users_password_min', 8));

        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:100'],
            'password' => ['required', 'confirmed', PasswordRule::min($min)],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
            'password.min' => 'Kata sandi baru minimal '.$min.' karakter.',
        ], ['email' => 'email', 'password' => 'kata sandi baru']);

        EmailKoperasi::konfigurasi();

        $status = Password::reset(
            [
                'email' => $data['email'],
                'token' => $data['token'],
                'password' => $data['password'],
                'password_confirmation' => $request->input('password_confirmation'),
            ],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    'must_change_password' => false,
                ])->save();

                ActivityLogger::catat('reset_sandi', 'Reset kata sandi melalui email', $user, $user->id);
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => $this->pesanStatus($status),
            ]);
        }

        return redirect()->route('login')->with('status', 'Kata sandi berhasil direset. Silakan masuk dengan kata sandi baru.');
    }

    protected function pesanStatus(string $status): string
    {
        return match ($status) {
            Password::INVALID_TOKEN => 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa. Minta tautan baru.',
            Password::INVALID_USER => 'Email tidak ditemukan pada akun pengguna.',
            Password::RESET_THROTTLED => 'Permintaan reset terlalu sering. Tunggu sebentar lalu coba lagi.',
            default => 'Permintaan reset kata sandi gagal diproses. Coba lagi.',
        };
    }
}
