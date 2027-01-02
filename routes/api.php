<?php

use App\Http\Controllers\Api\ApiAuthController;
use App\Http\Controllers\Api\ApiDrugController;
use App\Http\Controllers\Api\ApiPatientController;
use App\Http\Controllers\Api\ApiPosController;
use App\Http\Controllers\Api\ApiPurchaseOrderController;
use App\Http\Controllers\Api\ApiReportController;
use App\Http\Controllers\Api\ApiStockCardController;
use App\Http\Controllers\Api\ApiStockOpnameController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [ApiAuthController::class, 'login']);
Route::get('/app-logo', [\App\Http\Controllers\AppDownloadController::class, 'apiLogo']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [ApiAuthController::class, 'me']);
    Route::post('/logout', [ApiAuthController::class, 'logout']);
    Route::post('/me/avatar', [ApiAuthController::class, 'uploadAvatar']);

    // Stock Opname
    Route::get('/opnames', [ApiStockOpnameController::class, 'index']);
    Route::get('/opnames/lookup', [ApiStockOpnameController::class, 'lookup']);
    Route::post('/opnames', [ApiStockOpnameController::class, 'store']);

    // Point of Sales & Laporan Penjualan
    Route::get('/pos/drugs', [ApiPosController::class, 'drugs']);
    Route::get('/pos/patients', [ApiPosController::class, 'patients']);
    Route::post('/pos/checkout', [ApiPosController::class, 'checkout']);
    Route::get('/reports/sales', [ApiReportController::class, 'sales']);

    // Master Obat, Batch, & Harga Bertingkat
    Route::get('/drugs/meta', [ApiDrugController::class, 'meta']);
    Route::get('/drugs', [ApiDrugController::class, 'index']);
    Route::post('/drugs', [ApiDrugController::class, 'store']);
    Route::post('/drugs/{drug}/update', [ApiDrugController::class, 'update']);
    Route::post('/drugs/{drug}/batches', [ApiDrugController::class, 'storeBatch']);
    Route::post('/drugs/{drug}/transfer-channel', [ApiDrugController::class, 'transferChannel']);
    Route::delete('/drugs/{drug}', [ApiDrugController::class, 'destroy']);
    Route::post('/drugs/{drug}/tiers', [ApiDrugController::class, 'storeTier']);
    Route::post('/drug-tiers/{drugPriceTier}/delete', [ApiDrugController::class, 'destroyTier']);

    // Kartu Stok
    Route::get('/stock-cards', [ApiStockCardController::class, 'index']);

    // Data Pasien
    Route::get('/patients', [ApiPatientController::class, 'index']);
    Route::post('/patients', [ApiPatientController::class, 'store']);
    Route::post('/patients/{patient}/update', [ApiPatientController::class, 'update']);

    // Pemesanan (PO)
    Route::get('/purchases', [ApiPurchaseOrderController::class, 'index']);
    Route::post('/purchases', [ApiPurchaseOrderController::class, 'store']);
    Route::post('/purchases/{purchase}/receive', [ApiPurchaseOrderController::class, 'receive']);
    Route::post('/purchases/{purchase}/update', [ApiPurchaseOrderController::class, 'update']);
    Route::post('/purchases/{purchase}/pay', [ApiPurchaseOrderController::class, 'markAsPaid']);
    Route::delete('/purchases/{purchase}', [ApiPurchaseOrderController::class, 'destroy']);

    // Asisten AI
    Route::post('/ai-assistant/ask', [\App\Http\Controllers\Api\ApiAiAssistantController::class, 'ask']);
});

// Endpoint Cek Versi APK Maranatha POS (auto-update Android)
Route::get('/app-version', [\App\Http\Controllers\AppDownloadController::class, 'apiVersion']);
Route::get('/app/version', [\App\Http\Controllers\AppDownloadController::class, 'apiVersion']);
