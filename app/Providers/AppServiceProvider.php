<?php

namespace App\Providers;

use App\Models\User;
use App\Support\EmailKoperasi;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Super admin selalu boleh; peran lain mengikuti config/akses.php.
        Gate::before(function (User $user) {
            return $user->isSuperAdmin() ? true : null;
        });

        foreach (array_keys(config('akses.izin', [])) as $izin) {
            Gate::define($izin, fn (User $user) => $user->hasPermission($izin));
        }

        // Data koperasi & variabel tampilan tersedia di semua view (termasuk section).
        View::composer('*', function ($view) {
            $view->with('koperasi', Pengaturan::semua());
            $view->with('variabelTampilan', Pengaturan::variabelTampilan());
        });

        // Terapkan pengaturan SMTP dari halaman Pengaturan bila sudah lengkap.
        try {
            EmailKoperasi::konfigurasi();
        } catch (\Throwable) {
            // Abaikan bila database atau tabel settings belum siap.
        }
    }
}
