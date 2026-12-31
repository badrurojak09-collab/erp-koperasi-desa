<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountingController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AssetCategoryController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetDepreciationController;
use App\Http\Controllers\AssetMutationController;
use App\Http\Controllers\AssetReportController;
use App\Http\Controllers\AssetTripController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BankReconciliationController;
use App\Http\Controllers\BusinessUnitController;
use App\Http\Controllers\CashBankController;
use App\Http\Controllers\CashDepositController;
use App\Http\Controllers\CashFlowController;
use App\Http\Controllers\CashTransferController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeSalaryController;
use App\Http\Controllers\IncomingLetterController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\LetterAgendaController;
use App\Http\Controllers\LetterArchiveController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\LetterTypeController;
use App\Http\Controllers\LoanCollateralController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoanDisbursementController;
use App\Http\Controllers\LoanPaymentController;
use App\Http\Controllers\LoanRestructuringController;
use App\Http\Controllers\MemberClosureController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfficeInventoryController;
use App\Http\Controllers\OfficeInventoryReportController;
use App\Http\Controllers\OfficeIssueController;
use App\Http\Controllers\OfficeReceiptController;
use App\Http\Controllers\OfficeRequestController;
use App\Http\Controllers\OfficeStockAdjustmentController;
use App\Http\Controllers\OutgoingLetterController;
use App\Http\Controllers\PayrollPeriodController;
use App\Http\Controllers\PayrollReportController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\RatController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalaryComponentController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SavingsController;
use App\Http\Controllers\SavingsCorrectionController;
use App\Http\Controllers\SettingCashBankController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SettingEmailController;
use App\Http\Controllers\SettingInventoryController;
use App\Http\Controllers\SettingPayrollController;
use App\Http\Controllers\SettingPersuratanController;
use App\Http\Controllers\SettingUserController;
use App\Http\Controllers\SettingWaController;
use App\Http\Controllers\ShuController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\UmkmController;
use App\Http\Controllers\UmkmGoodsReceiptController;
use App\Http\Controllers\UmkmPaymentController;
use App\Http\Controllers\UmkmProductController;
use App\Http\Controllers\UmkmReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dasbor');

// Tamu (belum masuk)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    // Lupa dan reset kata sandi lewat email
    Route::get('/lupa-sandi', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/lupa-sandi', [ForgotPasswordController::class, 'store'])->name('password.email');
    Route::get('/reset-sandi/{token}', [ForgotPasswordController::class, 'edit'])->name('password.reset');
    Route::post('/reset-sandi', [ForgotPasswordController::class, 'update'])->name('password.store');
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

    // Penutupan keanggotaan (anggota keluar) dan aktivasi kembali
    Route::middleware('permission:savings.close')->group(function () {
        Route::get('/anggota/{member}/penutupan', [MemberClosureController::class, 'review'])->name('members.closure');
        Route::post('/anggota/{member}/penutupan', [MemberClosureController::class, 'store'])->name('members.closure.store');
        Route::post('/anggota/{member}/aktifkan-kembali', [MemberClosureController::class, 'aktifkan'])->name('members.reactivate');
    });
    Route::get('/anggota/{member}/penutupan/{closure}/cetak', [MemberClosureController::class, 'cetak'])
        ->middleware('permission:members.view')->whereNumber(['member', 'closure'])->name('members.closure.print');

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
            Route::get('/agunan/{collateral}/pengalihan/{transfer}/cetak', [LoanCollateralController::class, 'cetak'])
                ->whereNumber(['collateral', 'transfer'])->name('collateral.print');
        });

        // Pencairan penuh/bertahap
        Route::middleware('permission:loans.disburse')->group(function () {
            Route::post('/{loan}/pencairan', [LoanDisbursementController::class, 'store'])->whereNumber('loan')->name('disbursement.store');
        });

        // Agunan: tambah, alihkan, kembalikan
        Route::middleware('permission:loans.collateral')->group(function () {
            Route::post('/{loan}/agunan', [LoanCollateralController::class, 'store'])->whereNumber('loan')->name('collateral.store');
            Route::post('/agunan/{collateral}/alihkan', [LoanCollateralController::class, 'alihkan'])->whereNumber('collateral')->name('collateral.transfer');
            Route::post('/agunan/{collateral}/kembalikan', [LoanCollateralController::class, 'kembalikan'])->whereNumber('collateral')->name('collateral.return');
        });

        // Restrukturisasi pinjaman
        Route::middleware('permission:loans.restructure')->group(function () {
            Route::post('/{loan}/restrukturisasi', [LoanRestructuringController::class, 'store'])->whereNumber('loan')->name('restructure.store');
        });
        Route::middleware('permission:loans.restructure.approve')->group(function () {
            Route::post('/restrukturisasi/{restructuring}/setujui', [LoanRestructuringController::class, 'setujui'])->whereNumber('restructuring')->name('restructure.approve');
            Route::post('/restrukturisasi/{restructuring}/tolak', [LoanRestructuringController::class, 'tolak'])->whereNumber('restructuring')->name('restructure.reject');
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

    // Modul kas & akuntansi + SHU
    Route::prefix('akuntansi')->name('accounting.')->group(function () {
        Route::middleware('permission:accounting.view')->group(function () {
            Route::get('/', [AccountingController::class, 'index'])->name('index');
            Route::get('/buku-kas', [AccountingController::class, 'cashbook'])->name('cashbook');
            Route::get('/buku-kas/cetak', [AccountingController::class, 'cashbookPrint'])->name('cashbook.print');
            Route::get('/laporan', [AccountingController::class, 'reports'])->name('reports.index');
            Route::get('/laporan/{jenis}', [AccountingController::class, 'report'])->name('reports.show');
            Route::get('/laporan/{jenis}/cetak', [AccountingController::class, 'reportPrint'])->name('reports.print');
            Route::get('/shu', [ShuController::class, 'index'])->name('shu.index');
            Route::get('/shu/cetak', [ShuController::class, 'print'])->name('shu.print');
        });

        Route::middleware('permission:accounting.cash')->group(function () {
            Route::get('/kas/baru', [JournalController::class, 'cashCreate'])->name('cash.create');
            Route::post('/kas', [JournalController::class, 'cashStore'])->name('cash.store');
        });

        Route::middleware('permission:accounting.journal')->group(function () {
            Route::get('/jurnal/baru', [JournalController::class, 'create'])->name('journals.create');
            Route::post('/jurnal', [JournalController::class, 'store'])->name('journals.store');
            Route::post('/jurnal/{journal}/balik', [JournalController::class, 'reverse'])->name('journals.reverse');
            Route::get('/akun', [AccountController::class, 'index'])->name('accounts.index');
            Route::get('/akun/baru', [AccountController::class, 'create'])->name('accounts.create');
            Route::post('/akun', [AccountController::class, 'store'])->name('accounts.store');
            Route::get('/akun/{account}/ubah', [AccountController::class, 'edit'])->name('accounts.edit');
            Route::put('/akun/{account}', [AccountController::class, 'update'])->name('accounts.update');
            Route::get('/tutup-buku', [JournalController::class, 'closing'])->name('closing.index');
            Route::post('/tutup-buku', [JournalController::class, 'closingStore'])->name('closing.store');
            Route::post('/saldo-awal', [JournalController::class, 'openingStore'])->name('opening.store');
            Route::post('/shu/draf', [ShuController::class, 'draft'])->name('shu.draft');
        });

        Route::middleware('permission:accounting.shu_finalize')->group(function () {
            Route::post('/shu/{distribution}/finalisasi', [ShuController::class, 'finalize'])->name('shu.finalize');
        });

        Route::middleware('permission:accounting.view')->group(function () {
            Route::get('/jurnal', [JournalController::class, 'index'])->name('journals.index');
            Route::get('/jurnal/{journal}', [JournalController::class, 'show'])->name('journals.show');
        });
    });

    // Modul buku kas & bank (rekening, transfer, rekonsiliasi, arus kas)
    Route::prefix('kas-bank')->name('cashbank.')->group(function () {
        Route::middleware('permission:cashbank.view')->group(function () {
            Route::get('/', [CashBankController::class, 'index'])->name('index');
            Route::get('/buku', [CashBankController::class, 'book'])->name('book');
            Route::get('/buku/cetak', [CashBankController::class, 'bookPrint'])->name('book.print');
            Route::get('/akun', [CashBankController::class, 'accounts'])->name('accounts.index');
            Route::get('/transfer', [CashTransferController::class, 'index'])->name('transfers.index');
            Route::get('/transfer/{transfer}', [CashTransferController::class, 'show'])->whereNumber('transfer')->name('transfers.show');
            Route::get('/transfer/{transfer}/cetak', [CashTransferController::class, 'print'])->whereNumber('transfer')->name('transfers.print');
            Route::get('/rekonsiliasi', [BankReconciliationController::class, 'index'])->name('reconciliations.index');
            Route::get('/rekonsiliasi/{rekonsiliasi}/cetak', [BankReconciliationController::class, 'print'])->whereNumber('rekonsiliasi')->name('reconciliations.print');
            Route::get('/arus-kas', [CashFlowController::class, 'index'])->name('cashflow.index');
            Route::get('/arus-kas/cetak', [CashFlowController::class, 'print'])->name('cashflow.print');
        });

        Route::middleware('permission:cashbank.manage')->group(function () {
            Route::match(['put', 'post'], '/akun/{account}', [CashBankController::class, 'updateAccount'])->whereNumber('account')->name('accounts.update');
        });

        Route::middleware('permission:cashbank.transfer')->group(function () {
            Route::get('/transfer/baru', [CashTransferController::class, 'create'])->name('transfers.create');
            Route::post('/transfer', [CashTransferController::class, 'store'])->name('transfers.store');
        });

        Route::middleware('permission:cashbank.reconcile')->group(function () {
            Route::get('/rekonsiliasi/baru', [BankReconciliationController::class, 'create'])->name('reconciliations.create');
            Route::post('/rekonsiliasi', [BankReconciliationController::class, 'store'])->name('reconciliations.store');
            Route::get('/rekonsiliasi/{rekonsiliasi}/ubah', [BankReconciliationController::class, 'edit'])->whereNumber('rekonsiliasi')->name('reconciliations.edit');
            Route::match(['put', 'post'], '/rekonsiliasi/{rekonsiliasi}', [BankReconciliationController::class, 'update'])->whereNumber('rekonsiliasi')->name('reconciliations.update');
            Route::post('/rekonsiliasi/{rekonsiliasi}/selesai', [BankReconciliationController::class, 'complete'])->whereNumber('rekonsiliasi')->name('reconciliations.complete');
        });
    });

    Route::middleware('permission:settings.manage')->prefix('pengaturan/kas-bank')->name('settings.cashbank.')->group(function () {
        Route::get('/', [SettingCashBankController::class, 'index'])->name('index');
        Route::put('/', [SettingCashBankController::class, 'update'])->name('update');
    });

    // Modul unit usaha
    Route::prefix('unit-usaha')->name('business.')->group(function () {
        Route::middleware('permission:business.view')->group(function () {
            Route::get('/', [BusinessUnitController::class, 'index'])->name('index');
            Route::get('/penjualan', [SaleController::class, 'index'])->name('sales.index');
            Route::get('/penjualan/{sale}', [SaleController::class, 'show'])->whereNumber('sale')->name('sales.show');
            Route::get('/penjualan/{sale}/struk', [SaleController::class, 'struk'])->whereNumber('sale')->name('sales.struk');
            Route::get('/penjualan/{sale}/nota', [SaleController::class, 'nota'])->whereNumber('sale')->name('sales.nota');
            Route::get('/pembelian', [PurchaseController::class, 'index'])->name('purchases.index');
            Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
            Route::get('/stok', [StockAdjustmentController::class, 'index'])->name('adjustments.index');
            Route::get('/setoran', [CashDepositController::class, 'index'])->name('deposits.index');
        });

        Route::middleware('permission:business.manage')->group(function () {
            Route::get('/baru', [BusinessUnitController::class, 'create'])->name('create');
            Route::post('/', [BusinessUnitController::class, 'store'])->name('store');
            Route::get('/{businessUnit}/ubah', [BusinessUnitController::class, 'edit'])->name('edit');
            Route::put('/{businessUnit}', [BusinessUnitController::class, 'update'])->name('update');

            Route::get('/produk/baru', [ProductController::class, 'create'])->name('products.create');
            Route::post('/produk', [ProductController::class, 'store'])->name('products.store');
            Route::get('/produk/{product}/ubah', [ProductController::class, 'edit'])->name('products.edit');
            Route::put('/produk/{product}', [ProductController::class, 'update'])->name('products.update');

            Route::get('/penjualan/baru', [SaleController::class, 'create'])->name('sales.create');
            Route::post('/penjualan', [SaleController::class, 'store'])->name('sales.store');

            Route::get('/pembelian/baru', [PurchaseController::class, 'create'])->name('purchases.create');
            Route::post('/pembelian', [PurchaseController::class, 'store'])->name('purchases.store');

            Route::post('/stok', [StockAdjustmentController::class, 'store'])->name('adjustments.store');
            Route::post('/setoran', [CashDepositController::class, 'store'])->name('deposits.store');
        });

        Route::middleware('permission:business.void')->group(function () {
            Route::post('/penjualan/{sale}/void', [SaleController::class, 'voidPenjualan'])->name('sales.void');
        });
    });

    // Modul manajemen aset
    Route::prefix('aset')->name('assets.')->group(function () {
        Route::middleware('permission:assets.view')->group(function () {
            Route::get('/', [AssetController::class, 'index'])->name('index');
            Route::get('/laporan', [AssetReportController::class, 'index'])->name('report');
            Route::get('/laporan/cetak', [AssetReportController::class, 'cetak'])->name('report.print');
            Route::get('/penyusutan', [AssetDepreciationController::class, 'index'])->name('depreciations.index');
            Route::get('/mutasi', [AssetMutationController::class, 'index'])->name('mutations.index');
            Route::get('/kategori', [AssetCategoryController::class, 'index'])->name('categories.index');
        });

        Route::middleware('permission:assets.manage')->group(function () {
            Route::get('/baru', [AssetController::class, 'create'])->name('create');
            Route::post('/', [AssetController::class, 'store'])->name('store');
            Route::get('/{asset}/ubah', [AssetController::class, 'edit'])->name('edit');
            Route::put('/{asset}', [AssetController::class, 'update'])->name('update');
            Route::post('/penyusutan', [AssetDepreciationController::class, 'jalankan'])->name('depreciations.run');
            Route::post('/mutasi', [AssetMutationController::class, 'store'])->name('mutations.store');
            Route::post('/kategori', [AssetCategoryController::class, 'store'])->name('categories.store');
            Route::get('/kategori/{category}/ubah', [AssetCategoryController::class, 'edit'])->name('categories.edit');
            Route::put('/kategori/{category}', [AssetCategoryController::class, 'update'])->name('categories.update');
        });

        // Riwayat perjalanan kendaraan dan surat jalan
        Route::prefix('perjalanan')->name('trips.')->group(function () {
            Route::middleware('permission:assets.trips.view')->group(function () {
                Route::get('/', [AssetTripController::class, 'index'])->name('index');
                Route::get('/{trip}', [AssetTripController::class, 'show'])->whereNumber('trip')->name('show');
                Route::get('/{trip}/surat-jalan', [AssetTripController::class, 'suratJalan'])->whereNumber('trip')->name('surat');
            });

            Route::middleware('permission:assets.trips.manage')->group(function () {
                Route::get('/baru', [AssetTripController::class, 'create'])->name('create');
                Route::post('/', [AssetTripController::class, 'store'])->name('store');
                Route::post('/{trip}/selesai', [AssetTripController::class, 'selesai'])->whereNumber('trip')->name('selesai');
            });
        });

        Route::middleware('permission:assets.view')->group(function () {
            Route::get('/{asset}', [AssetController::class, 'show'])->whereNumber('asset')->name('show');
        });
    });

    // Modul UMKM binaan dan barang masuk dari pemasok UMKM
    Route::prefix('umkm')->name('umkm.')->group(function () {
        Route::middleware('permission:umkm.view')->group(function () {
            Route::get('/', [UmkmController::class, 'index'])->name('index');
            Route::get('/barang', [UmkmProductController::class, 'index'])->name('products.index');
            Route::get('/barang-masuk', [UmkmGoodsReceiptController::class, 'index'])->name('receipts.index');
            Route::get('/barang-masuk/{receipt}', [UmkmGoodsReceiptController::class, 'show'])->whereNumber('receipt')->name('receipts.show');
            Route::get('/barang-masuk/{receipt}/tanda-terima', [UmkmGoodsReceiptController::class, 'tandaTerima'])->whereNumber('receipt')->name('receipts.tanda_terima');
            Route::get('/pembayaran', [UmkmPaymentController::class, 'index'])->name('payments.index');
            Route::get('/pembayaran/{payment}/kwitansi', [UmkmPaymentController::class, 'kwitansi'])->whereNumber('payment')->name('payments.kwitansi');
        });

        Route::middleware('permission:umkm.receipt')->group(function () {
            Route::get('/barang-masuk/baru', [UmkmGoodsReceiptController::class, 'create'])->name('receipts.create');
            Route::post('/barang-masuk', [UmkmGoodsReceiptController::class, 'store'])->name('receipts.store');
        });

        // Salin barang UMKM menjadi produk Unit Usaha agar bisa dijual lewat kasir
        Route::post('/barang/{product}/jadikan-produk-unit', [UmkmProductController::class, 'jadikanProdukUnit'])
            ->whereNumber('product')
            ->middleware('permission:business.manage')
            ->name('products.to_business');

        Route::middleware('permission:umkm.manage')->group(function () {
            Route::get('/mitra/baru', [UmkmController::class, 'create'])->name('create');
            Route::post('/mitra', [UmkmController::class, 'store'])->name('store');
            Route::get('/mitra/{umkm}/ubah', [UmkmController::class, 'edit'])->name('edit');
            Route::put('/mitra/{umkm}', [UmkmController::class, 'update'])->name('update');
            Route::post('/mitra/{umkm}/status', [UmkmController::class, 'toggleStatus'])->name('status');

            Route::get('/barang/{product}/ubah', [UmkmProductController::class, 'edit'])->whereNumber('product')->name('products.edit');
            Route::put('/barang/{product}', [UmkmProductController::class, 'update'])->whereNumber('product')->name('products.update');
            Route::post('/barang/{product}/opname', [UmkmProductController::class, 'opname'])->whereNumber('product')->name('products.opname');

            Route::post('/barang-masuk/{receipt}/bayar', [UmkmPaymentController::class, 'store'])->whereNumber('receipt')->name('payments.store');
        });

        Route::middleware('permission:umkm.report')->group(function () {
            Route::get('/laporan', [UmkmReportController::class, 'index'])->name('report');
            Route::get('/laporan/cetak', [UmkmReportController::class, 'cetak'])->name('report.print');
        });
    });

    // Modul laporan & RAT
    Route::middleware('permission:reports.view')->group(function () {
        Route::prefix('laporan')->name('reports.')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');
            Route::get('/anggota', [ReportController::class, 'anggota'])->name('anggota');
            Route::get('/anggota/cetak', [ReportController::class, 'anggotaCetak'])->name('anggota.print');
            Route::get('/simpanan', [ReportController::class, 'simpanan'])->name('simpanan');
            Route::get('/simpanan/cetak', [ReportController::class, 'simpananCetak'])->name('simpanan.print');
            Route::get('/pinjaman', [ReportController::class, 'pinjaman'])->name('pinjaman');
            Route::get('/pinjaman/cetak', [ReportController::class, 'pinjamanCetak'])->name('pinjaman.print');
            Route::get('/tunggakan', [ReportController::class, 'tunggakan'])->name('tunggakan');
            Route::get('/tunggakan/cetak', [ReportController::class, 'tunggakanCetak'])->name('tunggakan.print');
        });

        Route::prefix('rat')->name('reports.rat.')->group(function () {
            Route::get('/', [RatController::class, 'index'])->name('index');
            Route::get('/cetak', [RatController::class, 'cetak'])->name('cetak');
            Route::middleware('permission:reports.manage')->group(function () {
                Route::post('/', [RatController::class, 'simpan'])->name('simpan');
            });
        });
    });

    // Manajemen pengguna
    Route::get('/pengguna', [UserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/pengguna/tambah', [UserController::class, 'create'])->name('users.create');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::get('/pengguna/{user}/ubah', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/pengguna/{user}/reset-sandi', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    // Manajemen peran dan matriks izin
    Route::middleware('permission:roles.view')->group(function () {
        Route::get('/peran', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/peran/tambah', [RoleController::class, 'create'])->name('roles.create');
        Route::get('/peran/{role}/ubah', [RoleController::class, 'edit'])->name('roles.edit');
        Route::get('/matriks-izin', [RoleController::class, 'matrix'])->name('roles.matrix');
    });
    Route::middleware('permission:roles.manage')->group(function () {
        Route::post('/peran', [RoleController::class, 'store'])->name('roles.store');
        Route::match(['put', 'post'], '/peran/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/peran/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        Route::match(['put', 'post'], '/matriks-izin', [RoleController::class, 'updateMatrix'])->name('roles.matrix.update');
    });

    Route::middleware('permission:users.manage')->prefix('pengaturan/pengguna')->name('settings.users.')->group(function () {
        Route::get('/', [SettingUserController::class, 'index'])->name('index');
        Route::put('/', [SettingUserController::class, 'update'])->name('update');
    });

    // Pengaturan koperasi
    Route::get('/pengaturan', [SettingController::class, 'index'])->middleware('permission:settings.view')->name('settings.index');
    Route::put('/pengaturan', [SettingController::class, 'update'])->middleware('permission:settings.manage')->name('settings.update');

    // Pengaturan email/SMTP (khusus super admin)
    Route::middleware('permission:settings.email')->group(function () {
        Route::get('/pengaturan/email', [SettingEmailController::class, 'index'])->name('settings.email.index');
        Route::put('/pengaturan/email', [SettingEmailController::class, 'update'])->name('settings.email.update');
        Route::post('/pengaturan/email/tes', [SettingEmailController::class, 'kirimTes'])->name('settings.email.test');
    });

    // Pengaturan persuratan (format nomor, template, penandatangan default, kaki surat)
    Route::middleware('permission:letters.settings')->prefix('pengaturan/persuratan')->name('settings.persuratan.')->group(function () {
        Route::get('/', [SettingPersuratanController::class, 'index'])->name('index');
        Route::put('/', [SettingPersuratanController::class, 'update'])->name('update');
    });

    // Pengaturan WhatsApp (template, nomor koperasi, aktif/nonaktif per kejadian)
    Route::middleware('permission:settings.manage')->prefix('pengaturan/whatsapp')->name('settings.wa.')->group(function () {
        Route::get('/', [SettingWaController::class, 'index'])->name('index');
        Route::put('/', [SettingWaController::class, 'update'])->name('update');
    });

    // Notifikasi WhatsApp (antrean dan riwayat pesan wa.me)
    Route::prefix('notifikasi')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->middleware('permission:wa.view')->name('index');
        Route::post('/pengingat', [NotificationController::class, 'pengingat'])->middleware('permission:wa.manage')->name('reminder');
        Route::post('/{waMessage}/terkirim', [NotificationController::class, 'tandaiTerkirim'])->middleware('permission:wa.manage')->whereNumber('waMessage')->name('sent');
    });

    // Backup database (khusus super admin)
    Route::middleware('permission:backup.manage')->prefix('pengaturan/backup')->name('settings.backup.')->group(function () {
        Route::get('/', [BackupController::class, 'index'])->name('index');
        Route::put('/', [BackupController::class, 'updateSettings'])->name('update');
        Route::post('/', [BackupController::class, 'store'])->name('store');
        Route::get('/{nama}/unduh', [BackupController::class, 'download'])->where('nama', '[^/]+')->name('download');
        Route::delete('/{nama}', [BackupController::class, 'destroy'])->where('nama', '[^/]+')->name('destroy');
    });

    // Log aktivitas (khusus super admin)
    Route::middleware('permission:logs.view')->prefix('log-aktivitas')->name('logs.')->group(function () {
        Route::get('/', [ActivityLogController::class, 'index'])->name('index');
        Route::delete('/', [ActivityLogController::class, 'destroy'])
            ->middleware('permission:logs.delete')->name('destroy');
        Route::get('/ekspor', [ActivityLogController::class, 'export'])->name('export');
        Route::match(['delete', 'post'], '/bersihkan', [ActivityLogController::class, 'destroy'])
            ->middleware('permission:logs.delete')->name('cleanup');
    });

    // Modul administrasi & persuratan
    Route::prefix('persuratan')->name('letters.')->middleware('permission:letters.view')->group(function () {
        Route::get('/', [LetterController::class, 'index'])->name('index');

        // Surat keluar
        Route::prefix('surat-keluar')->name('outgoing.')->group(function () {
            Route::get('/', [OutgoingLetterController::class, 'index'])->name('index');
            Route::get('/{surat}/cetak', [OutgoingLetterController::class, 'print'])->whereNumber('surat')->name('print');
            Route::get('/{surat}/lampiran', [OutgoingLetterController::class, 'attachment'])->whereNumber('surat')->name('attachment');
            Route::get('/{surat}', [OutgoingLetterController::class, 'show'])->whereNumber('surat')->name('show');

            Route::middleware('permission:letters.manage')->group(function () {
                Route::get('/baru', [OutgoingLetterController::class, 'create'])->name('create');
                Route::post('/', [OutgoingLetterController::class, 'store'])->name('store');
                Route::get('/{surat}/ubah', [OutgoingLetterController::class, 'edit'])->whereNumber('surat')->name('edit');
                Route::put('/{surat}', [OutgoingLetterController::class, 'update'])->whereNumber('surat')->name('update');
                Route::delete('/{surat}', [OutgoingLetterController::class, 'destroy'])->whereNumber('surat')->name('destroy');
                Route::post('/{surat}/kirim', [OutgoingLetterController::class, 'send'])->whereNumber('surat')->name('send');
                Route::post('/{surat}/arsipkan', [OutgoingLetterController::class, 'archive'])->whereNumber('surat')->name('archive');
            });

            Route::middleware('permission:letters.sign')->group(function () {
                Route::post('/{surat}/tandatangani', [OutgoingLetterController::class, 'sign'])->whereNumber('surat')->name('sign');
            });
        });

        // Surat masuk & disposisi
        Route::prefix('surat-masuk')->name('incoming.')->group(function () {
            Route::get('/', [IncomingLetterController::class, 'index'])->name('index');
            Route::get('/{masuk}/berkas', [IncomingLetterController::class, 'attachment'])->whereNumber('masuk')->name('attachment');
            Route::get('/{masuk}', [IncomingLetterController::class, 'show'])->whereNumber('masuk')->name('show');

            Route::middleware('permission:letters.manage')->group(function () {
                Route::get('/baru', [IncomingLetterController::class, 'create'])->name('create');
                Route::post('/', [IncomingLetterController::class, 'store'])->name('store');
                Route::get('/{masuk}/ubah', [IncomingLetterController::class, 'edit'])->whereNumber('masuk')->name('edit');
                Route::put('/{masuk}', [IncomingLetterController::class, 'update'])->whereNumber('masuk')->name('update');
                Route::delete('/{masuk}', [IncomingLetterController::class, 'destroy'])->whereNumber('masuk')->name('destroy');
                Route::post('/{masuk}/disposisi', [IncomingLetterController::class, 'storeDisposition'])->whereNumber('masuk')->name('disposition.store');
                Route::put('/{masuk}/disposisi/{disposisi}', [IncomingLetterController::class, 'updateDisposition'])->whereNumber(['masuk', 'disposisi'])->name('disposition.update');
                Route::delete('/{masuk}/disposisi/{disposisi}', [IncomingLetterController::class, 'destroyDisposition'])->whereNumber(['masuk', 'disposisi'])->name('disposition.destroy');
            });
        });

        // Arsip gabungan
        Route::prefix('arsip')->name('archive.')->group(function () {
            Route::get('/', [LetterArchiveController::class, 'index'])->name('index');
            Route::get('/ekspor', [LetterArchiveController::class, 'export'])->name('export');
            Route::post('/retensi', [LetterArchiveController::class, 'retention'])->middleware('permission:letters.manage')->name('retention');
        });

        // Buku agenda
        Route::prefix('buku-agenda')->name('agenda.')->group(function () {
            Route::get('/', [LetterAgendaController::class, 'index'])->name('index');
            Route::get('/cetak', [LetterAgendaController::class, 'print'])->name('print');
        });

        // Jenis surat
        Route::middleware('permission:letters.manage')->prefix('jenis')->name('types.')->group(function () {
            Route::get('/', [LetterTypeController::class, 'index'])->name('index');
            Route::post('/', [LetterTypeController::class, 'store'])->name('store');
            Route::get('/{jenis}/ubah', [LetterTypeController::class, 'edit'])->whereNumber('jenis')->name('edit');
            Route::put('/{jenis}', [LetterTypeController::class, 'update'])->whereNumber('jenis')->name('update');
            Route::delete('/{jenis}', [LetterTypeController::class, 'destroy'])->whereNumber('jenis')->name('destroy');
        });
    });

    // Pengaturan penggajian (komponen default, penandatangan, judul dokumen)
    Route::middleware('permission:payroll.manage')->prefix('pengaturan/penggajian')->name('settings.payroll.')->group(function () {
        Route::get('/', [SettingPayrollController::class, 'index'])->name('index');
        Route::put('/', [SettingPayrollController::class, 'update'])->name('update');
    });

    // Modul penggajian & honor
    Route::prefix('penggajian')->name('payroll.')->middleware('permission:payroll.view')->group(function () {
        // Pegawai
        Route::prefix('pegawai')->name('employees.')->group(function () {
            Route::get('/', [EmployeeController::class, 'index'])->name('index');
            Route::get('/{pegawai}', [EmployeeController::class, 'show'])->whereNumber('pegawai')->name('show');

            Route::middleware('permission:payroll.manage')->group(function () {
                Route::get('/baru', [EmployeeController::class, 'create'])->name('create');
                Route::post('/', [EmployeeController::class, 'store'])->name('store');
                Route::get('/{pegawai}/ubah', [EmployeeController::class, 'edit'])->whereNumber('pegawai')->name('edit');
                Route::put('/{pegawai}', [EmployeeController::class, 'update'])->whereNumber('pegawai')->name('update');
                Route::delete('/{pegawai}', [EmployeeController::class, 'destroy'])->whereNumber('pegawai')->name('destroy');
                Route::get('/{pegawai}/gaji', [EmployeeSalaryController::class, 'edit'])->whereNumber('pegawai')->name('salary.edit');
                Route::put('/{pegawai}/gaji', [EmployeeSalaryController::class, 'update'])->whereNumber('pegawai')->name('salary.update');
            });
        });

        // Komponen gaji master
        Route::prefix('komponen')->name('components.')->group(function () {
            Route::get('/', [SalaryComponentController::class, 'index'])->name('index');

            Route::middleware('permission:payroll.manage')->group(function () {
                Route::post('/', [SalaryComponentController::class, 'store'])->name('store');
                Route::get('/{komponen}/ubah', [SalaryComponentController::class, 'edit'])->whereNumber('komponen')->name('edit');
                Route::put('/{komponen}', [SalaryComponentController::class, 'update'])->whereNumber('komponen')->name('update');
                Route::delete('/{komponen}', [SalaryComponentController::class, 'destroy'])->whereNumber('komponen')->name('destroy');
            });
        });

        // Periode penggajian
        Route::prefix('periode')->name('periods.')->group(function () {
            Route::get('/', [PayrollPeriodController::class, 'index'])->name('index');
            Route::get('/{periode}', [PayrollPeriodController::class, 'show'])->whereNumber('periode')->name('show');
            Route::get('/{periode}/rekap/cetak', [PayrollPeriodController::class, 'recap'])->whereNumber('periode')->name('recap');
            Route::get('/{periode}/rekap/ekspor', [PayrollPeriodController::class, 'exportCsv'])->whereNumber('periode')->name('export');
            Route::get('/{periode}/item/{item}/slip', [PayrollPeriodController::class, 'slip'])->whereNumber(['periode', 'item'])->name('slip');

            Route::middleware('permission:payroll.manage')->group(function () {
                Route::get('/baru', [PayrollPeriodController::class, 'create'])->name('create');
                Route::post('/', [PayrollPeriodController::class, 'store'])->name('store');
                Route::post('/{periode}/hitung', [PayrollPeriodController::class, 'hitung'])->whereNumber('periode')->name('hitung');
                Route::post('/{periode}/finalisasi', [PayrollPeriodController::class, 'finalize'])->whereNumber('periode')->name('finalize');
                Route::delete('/{periode}', [PayrollPeriodController::class, 'destroy'])->whereNumber('periode')->name('destroy');
                Route::get('/{periode}/item/{item}/ubah', [PayrollPeriodController::class, 'editItem'])->whereNumber(['periode', 'item'])->name('items.edit');
                Route::put('/{periode}/item/{item}', [PayrollPeriodController::class, 'updateItem'])->whereNumber(['periode', 'item'])->name('items.update');
                Route::post('/{periode}/item/{item}/bayar', [PayrollPeriodController::class, 'payItem'])->whereNumber(['periode', 'item'])->name('items.pay');
                Route::post('/{periode}/bayar-massal', [PayrollPeriodController::class, 'payMassal'])->whereNumber('periode')->name('pay-massal');
            });
        });

        // Laporan penggajian
        Route::prefix('laporan')->name('reports.')->group(function () {
            Route::get('/', [PayrollReportController::class, 'index'])->name('index');
            Route::get('/cetak', [PayrollReportController::class, 'print'])->name('print');
        });
    });

    // Modul inventaris & permintaan barang kantor (ATK)
    Route::prefix('inventaris')->name('inventory.')->group(function () {
        Route::middleware('permission:inventory.view')->group(function () {
            Route::get('/', [OfficeInventoryController::class, 'index'])->name('index');
            Route::get('/barang', [OfficeInventoryController::class, 'itemsIndex'])->name('items.index');
            Route::get('/barang/{item}', [OfficeInventoryController::class, 'itemShow'])->whereNumber('item')->name('items.show');
            Route::get('/penerimaan', [OfficeReceiptController::class, 'index'])->name('receipts.index');
            Route::get('/permintaan', [OfficeRequestController::class, 'index'])->name('requests.index');
            Route::get('/permintaan/{officeRequest}', [OfficeRequestController::class, 'show'])->whereNumber('officeRequest')->name('requests.show');
            Route::get('/permintaan/{officeRequest}/cetak', [OfficeRequestController::class, 'print'])->whereNumber('officeRequest')->name('requests.print');
            Route::get('/permintaan/{officeRequest}/terima', [OfficeRequestController::class, 'printReceipt'])->whereNumber('officeRequest')->name('requests.receipt');
            Route::get('/pengeluaran', [OfficeIssueController::class, 'index'])->name('issues.index');
            Route::get('/koreksi', [OfficeStockAdjustmentController::class, 'index'])->name('adjustments.index');
            Route::get('/laporan/stok', [OfficeInventoryReportController::class, 'stock'])->name('reports.stock');
            Route::get('/laporan/stok/cetak', [OfficeInventoryReportController::class, 'stockPrint'])->name('reports.stock.print');
            Route::get('/laporan/stok/ekspor', [OfficeInventoryReportController::class, 'stockExport'])->name('reports.stock.export');
            Route::get('/laporan/mutasi', [OfficeInventoryReportController::class, 'mutation'])->name('reports.mutation');
            Route::get('/laporan/mutasi/cetak', [OfficeInventoryReportController::class, 'mutationPrint'])->name('reports.mutation.print');
            Route::get('/laporan/mutasi/ekspor', [OfficeInventoryReportController::class, 'mutationExport'])->name('reports.mutation.export');
        });

        Route::middleware('permission:inventory.manage')->group(function () {
            Route::get('/barang/baru', [OfficeInventoryController::class, 'itemCreate'])->name('items.create');
            Route::post('/barang', [OfficeInventoryController::class, 'itemStore'])->name('items.store');
            Route::get('/barang/{item}/ubah', [OfficeInventoryController::class, 'itemEdit'])->whereNumber('item')->name('items.edit');
            Route::put('/barang/{item}', [OfficeInventoryController::class, 'itemUpdate'])->whereNumber('item')->name('items.update');
            Route::delete('/barang/{item}', [OfficeInventoryController::class, 'itemDestroy'])->whereNumber('item')->name('items.destroy');

            Route::get('/penerimaan/baru', [OfficeReceiptController::class, 'create'])->name('receipts.create');
            Route::post('/penerimaan', [OfficeReceiptController::class, 'store'])->name('receipts.store');

            Route::get('/pengeluaran/baru', [OfficeIssueController::class, 'create'])->name('issues.create');
            Route::post('/pengeluaran', [OfficeIssueController::class, 'store'])->name('issues.store');

            Route::get('/koreksi/baru', [OfficeStockAdjustmentController::class, 'create'])->name('adjustments.create');
            Route::post('/koreksi', [OfficeStockAdjustmentController::class, 'store'])->name('adjustments.store');

            Route::post('/permintaan/{officeRequest}/serahkan', [OfficeRequestController::class, 'serahkan'])->whereNumber('officeRequest')->name('requests.deliver');
        });

        Route::middleware('permission:inventory.request')->group(function () {
            Route::get('/permintaan/baru', [OfficeRequestController::class, 'create'])->name('requests.create');
            Route::post('/permintaan', [OfficeRequestController::class, 'store'])->name('requests.store');
        });

        Route::middleware('permission:inventory.approve')->group(function () {
            Route::post('/permintaan/{officeRequest}/setujui', [OfficeRequestController::class, 'setujui'])->whereNumber('officeRequest')->name('requests.approve');
            Route::post('/permintaan/{officeRequest}/tolak', [OfficeRequestController::class, 'tolak'])->whereNumber('officeRequest')->name('requests.reject');
        });
    });

    Route::middleware('permission:settings.manage')->prefix('pengaturan/inventaris')->name('settings.inventory.')->group(function () {
        Route::get('/', [SettingInventoryController::class, 'index'])->name('index');
        Route::put('/', [SettingInventoryController::class, 'update'])->name('update');
    });

    // Menu modul potongan berikutnya (halaman siap isi)
    foreach (config('akses.modul', []) as $slug => $definisi) {
        Route::get('/modul/'.$slug, [ModuleController::class, 'show'])
            ->defaults('modul', $slug)
            ->middleware('permission:'.$definisi['izin'])
            ->name('modul.'.$slug);
    }
});
