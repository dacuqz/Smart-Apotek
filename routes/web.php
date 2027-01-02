<?php

use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashFlowController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DrugCategoryController;
use App\Http\Controllers\DrugClassController;
use App\Http\Controllers\DosageFormController;
use App\Http\Controllers\DrugMakerController;
use App\Http\Controllers\DrugController;
use App\Http\Controllers\DrugUnitController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\SalesReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockCardController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\SupplierController;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureSingleWebSession;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/recovery', [AuthController::class, 'recoverPassword'])->name('password.recover');

Route::middleware(['auth', EnsureSingleWebSession::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/profile/avatar', [AuthController::class, 'uploadAvatar'])->name('profile.avatar');
    Route::post('/profile/recovery-email', [AuthController::class, 'updateRecoveryEmail'])->name('profile.recovery-email');

    Route::get('/', [DashboardController::class, 'index'])
        ->middleware(CheckPermission::class . ':dashboard')
        ->name('dashboard');

    Route::middleware(CheckPermission::class . ':pos')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/pos', [PosController::class, 'store'])->name('pos.store');
        Route::get('/pos/receipt/{sale}', [PosController::class, 'receipt'])->name('pos.receipt');
    });

    Route::get('/sales-reports', [SalesReportController::class, 'index'])
        ->middleware(CheckPermission::class . ':reports')
        ->name('reports.index');

    Route::get('/ai-assistant', [AiAssistantController::class, 'index'])->name('ai-assistant.index');
    Route::post('/ai-assistant/ask', [AiAssistantController::class, 'ask'])->name('ai-assistant.ask');

    Route::get('/drugs', [DrugController::class, 'index'])
        ->middleware(CheckPermission::class . ':drugs_view')
        ->name('drugs.index');

    Route::get('/drug-categories', [DrugCategoryController::class, 'index'])
        ->middleware(CheckPermission::class . ':drugs_view')
        ->name('drug-categories.index');

    Route::get('/drug-units', [DrugUnitController::class, 'index'])
        ->middleware(CheckPermission::class . ':drugs_view')
        ->name('drug-units.index');

    Route::get('/drug-classes', [DrugClassController::class, 'index'])
        ->middleware(CheckPermission::class . ':drugs_view')
        ->name('drug-classes.index');

    Route::get('/dosage-forms', [DosageFormController::class, 'index'])
        ->middleware(CheckPermission::class . ':drugs_view')
        ->name('dosage-forms.index');

    Route::get('/drug-makers', [DrugMakerController::class, 'index'])
        ->middleware(CheckPermission::class . ':drugs_view')
        ->name('drug-makers.index');

    Route::get('/stock-cards', [StockCardController::class, 'index'])
        ->middleware(CheckPermission::class . ':drugs_view')
        ->name('stock-cards.index');

    Route::middleware(CheckPermission::class . ':drugs_manage')->group(function () {
        Route::post('/drugs', [DrugController::class, 'store'])->name('drugs.store');
        Route::post('/drugs/import', [DrugController::class, 'import'])->name('drugs.import');
        Route::put('/drugs/{drug}', [DrugController::class, 'update'])->name('drugs.update');
        Route::delete('/drugs/{drug}', [DrugController::class, 'destroy'])->name('drugs.destroy');
        Route::post('/drugs/{drug}/batches', [DrugController::class, 'storeBatch'])->name('drugs.batches.store');
        Route::post('/drugs/{drug}/transfer-channel', [DrugController::class, 'transferChannel'])->name('drugs.transfer-channel');
        Route::post('/drugs/{drug}/tiers', [DrugController::class, 'storeTier'])->name('drugs.tiers.store');
        Route::delete('/drug-tiers/{drugPriceTier}', [DrugController::class, 'destroyTier'])->name('drugs.tiers.destroy');
        Route::post('/drug-categories', [DrugCategoryController::class, 'store'])->name('drug-categories.store');
        Route::put('/drug-categories/{drugCategory}', [DrugCategoryController::class, 'update'])->name('drug-categories.update');
        Route::delete('/drug-categories/{drugCategory}', [DrugCategoryController::class, 'destroy'])->name('drug-categories.destroy');
        Route::post('/drug-categories/reset', [DrugCategoryController::class, 'reset'])->name('drug-categories.reset');
        Route::post('/drug-units', [DrugUnitController::class, 'store'])->name('drug-units.store');
        Route::put('/drug-units/{drugUnit}', [DrugUnitController::class, 'update'])->name('drug-units.update');
        Route::delete('/drug-units/{drugUnit}', [DrugUnitController::class, 'destroy'])->name('drug-units.destroy');
        Route::post('/drug-units/reset', [DrugUnitController::class, 'reset'])->name('drug-units.reset');
        Route::post('/drug-makers', [DrugMakerController::class, 'store'])->name('drug-makers.store');
        Route::put('/drug-makers/{drugMaker}', [DrugMakerController::class, 'update'])->name('drug-makers.update');
        Route::delete('/drug-makers/{drugMaker}', [DrugMakerController::class, 'destroy'])->name('drug-makers.destroy');
        Route::post('/drug-classes', [DrugClassController::class, 'store'])->name('drug-classes.store');
        Route::put('/drug-classes/{drugClass}', [DrugClassController::class, 'update'])->name('drug-classes.update');
        Route::delete('/drug-classes/{drugClass}', [DrugClassController::class, 'destroy'])->name('drug-classes.destroy');
        Route::post('/drug-classes/reset', [DrugClassController::class, 'reset'])->name('drug-classes.reset');
        Route::post('/dosage-forms', [DosageFormController::class, 'store'])->name('dosage-forms.store');
        Route::put('/dosage-forms/{dosageForm}', [DosageFormController::class, 'update'])->name('dosage-forms.update');
        Route::delete('/dosage-forms/{dosageForm}', [DosageFormController::class, 'destroy'])->name('dosage-forms.destroy');
        Route::post('/dosage-forms/reset', [DosageFormController::class, 'reset'])->name('dosage-forms.reset');
        Route::post('/drug-makers/reset', [DrugMakerController::class, 'reset'])->name('drug-makers.reset');
    });

    Route::middleware(CheckPermission::class . ':patients')->group(function () {
        Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
        Route::get('/patients/{patient}', [PatientController::class, 'show'])->name('patients.show');
        Route::post('/patients', [PatientController::class, 'store'])->name('patients.store');
        Route::put('/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
    });

    Route::middleware(CheckPermission::class . ':receivables')->group(function () {
        Route::get('/receivables', [PosController::class, 'receivables'])->name('receivables.index');
        Route::post('/receivables/settle', [PosController::class, 'settleReceivables'])->name('receivables.settle');
    });

    Route::middleware(CheckPermission::class . ':purchases')->group(function () {
        Route::get('/purchases', [PurchaseOrderController::class, 'index'])->name('purchases.index');
        Route::post('/suppliers', [PurchaseOrderController::class, 'storeSupplier'])->name('suppliers.store');
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
        Route::post('/suppliers/reset', [SupplierController::class, 'reset'])->name('suppliers.reset');
        Route::get('/purchases/create', [PurchaseOrderController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseOrderController::class, 'store'])->name('purchases.store');
        Route::get('/purchases/{purchase}', [PurchaseOrderController::class, 'show'])->name('purchases.show');
        Route::get('/purchases/{purchase}/edit', [PurchaseOrderController::class, 'edit'])->name('purchases.edit');
        Route::put('/purchases/{purchase}', [PurchaseOrderController::class, 'update'])->name('purchases.update');
        Route::delete('/purchases/{purchase}', [PurchaseOrderController::class, 'destroy'])->name('purchases.destroy');
        Route::get('/purchases/{purchase}/print-sp', [PurchaseOrderController::class, 'printSp'])->name('purchases.print-sp');
        Route::post('/purchases/{purchase}/receive', [PurchaseOrderController::class, 'receive'])->name('purchases.receive');
        Route::post('/purchases/{purchase}/pay', [PurchaseOrderController::class, 'markAsPaid'])->name('purchases.pay');
    });

    Route::middleware(CheckPermission::class . ':opnames')->group(function () {
        Route::get('/opnames', [StockOpnameController::class, 'index'])->name('opnames.index');
        Route::get('/opnames/lookup', [StockOpnameController::class, 'lookup'])->name('opnames.lookup');
        Route::post('/opnames', [StockOpnameController::class, 'store'])->name('opnames.store');
    });

    Route::middleware(CheckPermission::class . ':expenses')->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('/expenses/{cashFlow}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::post('/expense-categories', [ExpenseController::class, 'storeCategory'])->name('expense-categories.store');
        Route::delete('/expense-categories/{expenseCategory}', [ExpenseController::class, 'destroyCategory'])->name('expense-categories.destroy');
    });

    Route::middleware(CheckPermission::class . ':cashflows')->group(function () {
        Route::get('/cashflows', [CashFlowController::class, 'index'])->name('cashflows.index');
        Route::post('/cashflows', [CashFlowController::class, 'store'])->name('cashflows.store');
    });

    Route::middleware(CheckPermission::class . ':settings')->group(function () {
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/logo', [SettingController::class, 'uploadLogo'])->name('settings.logo.upload');
        Route::post('/users', [AuthController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [AuthController::class, 'updateUser'])->name('users.update');
        Route::delete('/users/{user}', [AuthController::class, 'destroyUser'])->name('users.destroy');
    });
});

// Halaman & File Download APK Maranatha POS
Route::get('/downloads/maranatha-pos', [\App\Http\Controllers\AppDownloadController::class, 'index'])->name('app.download');
Route::get('/downloads/maranatha-pos/file', [\App\Http\Controllers\AppDownloadController::class, 'download'])->name('app.download.file');

// Menu Reset Database Obat (Khusus Admin)
Route::middleware(['auth'])->group(function () {
    Route::get('/admin/reset-obat', [\App\Http\Controllers\DrugResetController::class, 'index'])->name('drugs.reset.index');
    Route::post('/admin/reset-obat', [\App\Http\Controllers\DrugResetController::class, 'reset'])->name('drugs.reset.execute');
});

// Menu Import Database Obat Excel/CSV (Khusus Admin)
Route::middleware(['auth'])->group(function () {
    Route::get('/admin/import-obat', [\App\Http\Controllers\DrugImportController::class, 'index'])->name('drugs.import.index');
    Route::post('/admin/import-obat', [\App\Http\Controllers\DrugImportController::class, 'import'])->name('drugs.import.process');
    Route::get('/admin/import-obat/template', [\App\Http\Controllers\DrugImportController::class, 'downloadTemplate'])->name('drugs.import.template');
});
