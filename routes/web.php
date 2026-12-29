<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoanPaymentController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\SavingsController;
use App\Http\Controllers\SavingsCorrectionController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dasbor');

// Tamu (belum masuk)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// Wajib masuk
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dasbor', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::get('/ganti-sandi', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/ganti-sandi', [PasswordController::class, 'update'])->name('password.update');

    // Master anggota
    Route::get('/anggota', [MemberController::class, 'index'])->middleware('permission:members.view')->name('members.index');
    Route::get('/anggota/tambah', [MemberController::class, 'create'])->middleware('permission:members.create')->name('members.create');
    Route::post('/anggota', [MemberController::class, 'store'])->middleware('permission:members.create')->name('members.store');
    Route::get('/anggota/ekspor', [MemberController::class, 'export'])->middleware('permission:members.export')->name('members.export');
    Route::get('/anggota/impor', [MemberController::class, 'importForm'])->middleware('permission:members.import')->name('members.import.form');
    Route::post('/anggota/impor', [MemberController::class, 'import'])->middleware('permission:members.import')->name('members.import');
    Route::get('/anggota/template', [MemberController::class, 'template'])->middleware('permission:members.import')->name('members.template');
    Route::get('/anggota/{member}', [MemberController::class, 'show'])->middleware('permission:members.view')->name('members.show');
    Route::get('/anggota/{member}/ubah', [MemberController::class, 'edit'])->middleware('permission:members.update')->name('members.edit');
    Route::put('/anggota/{member}', [MemberController::class, 'update'])->middleware('permission:members.update')->name('members.update');
    Route::delete('/anggota/{member}', [MemberController::class, 'destroy'])->middleware('permission:members.delete')->name('members.destroy');

    // Modul simpanan
    Route::prefix('simpanan')->name('savings.')->group(function () {
        Route::middleware('permission:savings.view')->group(function () {
            Route::get('/', [SavingsController::class, 'index'])->name('index');
            Route::get('/anggota/{member}', [SavingsController::class, 'member'])->name('member');
            Route::get('/koreksi', [SavingsCorrectionController::class, 'index'])->name('corrections.index');
            Route::get('/{savings}/cetak', [SavingsController::class, 'print'])->name('print');
        });

        Route::middleware('permission:savings.manage')->group(function () {
            Route::get('/baru', [SavingsController::class, 'create'])->name('create');
            Route::post('/', [SavingsController::class, 'store'])->name('store');
            Route::get('/wajib-massal', [SavingsController::class, 'wajibForm'])->name('wajib.form');
            Route::post('/wajib-massal', [SavingsController::class, 'wajibStore'])->name('wajib.store');
        });

        Route::middleware('permission:savings.correct')->group(function () {
            Route::get('/{savings}/koreksi', [SavingsCorrectionController::class, 'create'])->name('corrections.create');
            Route::post('/{savings}/koreksi', [SavingsCorrectionController::class, 'store'])->name('corrections.store');
        });

        Route::middleware('permission:savings.approve')->group(function () {
            Route::post('/koreksi/{correction}/setujui', [SavingsCorrectionController::class, 'approve'])->name('corrections.approve');
            Route::post('/koreksi/{correction}/tolak', [SavingsCorrectionController::class, 'reject'])->name('corrections.reject');
        });
    });

    // Modul pinjaman
    Route::prefix('pinjaman')->name('loans.')->group(function () {
        Route::middleware('permission:loans.view')->group(function () {
            Route::get('/', [LoanController::class, 'index'])->name('index');
            Route::get('/angsuran', [LoanController::class, 'installments'])->name('installments');
            Route::get('/simulasi', [LoanController::class, 'simulasi'])->name('simulasi');
            Route::get('/pembayaran/{payment}/kwitansi', [LoanPaymentController::class, 'kwitansi'])->name('payment.kwitansi');
        });

        Route::middleware('permission:loans.manage')->group(function () {
            Route::get('/ajukan', [LoanController::class, 'create'])->name('create');
            Route::post('/', [LoanController::class, 'store'])->name('store');
            Route::get('/{loan}/bayar', [LoanPaymentController::class, 'create'])->name('payment.create');
            Route::post('/{loan}/bayar', [LoanPaymentController::class, 'store'])->name('payment.store');
        });

        Route::middleware('permission:loans.view')->group(function () {
            Route::get('/{loan}/kartu', [LoanController::class, 'kartu'])->name('kartu');
            Route::get('/{loan}', [LoanController::class, 'show'])->name('show');
        });

        Route::middleware('permission:loans.review')->group(function () {
            Route::post('/{loan}/periksa', [LoanController::class, 'periksa'])->name('periksa');
        });

        Route::middleware('permission:loans.approve')->group(function () {
            Route::post('/{loan}/setujui', [LoanController::class, 'setujui'])->name('setujui');
            Route::post('/{loan}/tolak', [LoanController::class, 'tolak'])->name('tolak');
        });

        Route::middleware('permission:loans.correct')->group(function () {
            Route::post('/pembayaran/{payment}/batalkan', [LoanPaymentController::class, 'batalkan'])->name('payment.batalkan');
        });
    });

    // Manajemen pengguna
    Route::get('/pengguna', [UserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/pengguna/tambah', [UserController::class, 'create'])->name('users.create');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::get('/pengguna/{user}/ubah', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    // Pengaturan koperasi
    Route::get('/pengaturan', [SettingController::class, 'index'])->middleware('permission:settings.view')->name('settings.index');
    Route::put('/pengaturan', [SettingController::class, 'update'])->middleware('permission:settings.manage')->name('settings.update');

    // Menu modul potongan berikutnya (halaman siap isi)
    foreach (config('akses.modul', []) as $slug => $definisi) {
        Route::get('/modul/'.$slug, [ModuleController::class, 'show'])
            ->defaults('modul', $slug)
            ->middleware('permission:'.$definisi['izin'])
            ->name('modul.'.$slug);
    }
});
