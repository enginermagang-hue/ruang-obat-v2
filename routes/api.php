<?php

use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BastController;
use App\Http\Controllers\Api\V1\BudgetController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DestructionController;
use App\Http\Controllers\Api\V1\DistributionController;
use App\Http\Controllers\Api\V1\DrugController;
use App\Http\Controllers\Api\V1\DrugImportController;
use App\Http\Controllers\Api\V1\DrugPackagingController;
use App\Http\Controllers\Api\V1\DrugPriceController;
use App\Http\Controllers\Api\V1\DrugReturnController;
use App\Http\Controllers\Api\V1\FacilityController;
use App\Http\Controllers\Api\V1\ForecastController;
use App\Http\Controllers\Api\V1\FundSourceController;
use App\Http\Controllers\Api\V1\LplpoController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\PurchaseOrderController;
use App\Http\Controllers\Api\V1\QuarantineLotController;
use App\Http\Controllers\Api\V1\ReceiptController;
use App\Http\Controllers\Api\V1\RkoController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\StockLotController;
use App\Http\Controllers\Api\V1\StockOpnameController;
use App\Http\Controllers\Api\V1\StockRequestController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\SupplierImportController;
use App\Http\Controllers\Api\V1\UsageController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function (): void {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);

        // Global search lintas modul untuk palette Ctrl/Cmd+K
        Route::get('search', [SearchController::class, 'index']);

        // Gelombang 11: notifikasi (database + broadcast Reverb)
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
        Route::post('notifications/{notification}/read', [NotificationController::class, 'read']);

        // Gelombang 10i: pengguna & audit trail
        Route::apiResource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);

        // Modul Peran & Izin (Admin Dinas): role custom + assignment permission existing
        Route::get('permissions', [PermissionController::class, 'index']);
        Route::apiResource('roles', RoleController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::put('roles/{role}/permissions', [RoleController::class, 'syncPermissions']);
        Route::apiResource('audit-logs', AuditLogController::class)
            ->parameters(['audit-logs' => 'audit_log'])
            ->only(['index', 'show']);

        // Gelombang 1: auth & master data
        Route::apiResource('facilities', FacilityController::class);
        Route::apiResource('fund-sources', FundSourceController::class)
            ->parameters(['fund-sources' => 'fund_source']);
        Route::post('suppliers/import', [SupplierImportController::class, 'store']);
        Route::apiResource('suppliers', SupplierController::class);
        Route::get('drugs/categories', [DrugController::class, 'categories']);
        Route::post('drugs/import', [DrugImportController::class, 'store']);
        Route::apiResource('drugs', DrugController::class);
        Route::apiResource('drugs.packagings', DrugPackagingController::class)
            ->parameters(['drugs' => 'drug', 'packagings' => 'packaging']);
        Route::apiResource('drug-prices', DrugPriceController::class)
            ->parameters(['drug-prices' => 'drug_price']);
        Route::apiResource('budgets', BudgetController::class);

        // Gelombang 2: pengadaan & penerimaan
        Route::apiResource('purchase-orders', PurchaseOrderController::class)
            ->parameters(['purchase-orders' => 'purchase_order']);
        Route::post('purchase-orders/{purchase_order}/submit', [PurchaseOrderController::class, 'submit']);
        Route::post('purchase-orders/{purchase_order}/approve', [PurchaseOrderController::class, 'approve']);
        Route::post('purchase-orders/{purchase_order}/reject', [PurchaseOrderController::class, 'reject']);
        Route::post('purchase-orders/{purchase_order}/cancel', [PurchaseOrderController::class, 'cancel']);

        Route::apiResource('receipts', ReceiptController::class)->only(['index', 'store', 'show', 'destroy']);
        Route::post('receipts/{receipt}/verify', [ReceiptController::class, 'verify']);
        Route::post('receipts/{receipt}/void', [ReceiptController::class, 'void']);

        // Gelombang 3: permintaan, distribusi/SBBK, BAST
        Route::apiResource('stock-requests', StockRequestController::class)
            ->parameters(['stock-requests' => 'stock_request'])
            ->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::post('stock-requests/{stock_request}/submit', [StockRequestController::class, 'submit']);
        Route::post('stock-requests/{stock_request}/approve', [StockRequestController::class, 'approve']);
        Route::post('stock-requests/{stock_request}/reject', [StockRequestController::class, 'reject']);

        Route::apiResource('distributions', DistributionController::class)->only(['index', 'store', 'show']);
        Route::apiResource('bast', BastController::class)->only(['index', 'store', 'show']);
        Route::get('bast/{bast}/signed-file', [BastController::class, 'signedFile']);

        // Gelombang 4: pemakaian & opname
        Route::apiResource('usages', UsageController::class)->only(['index', 'store', 'show']);
        Route::post('usages/batch', [UsageController::class, 'batch']);
        Route::post('usages/{usage}/void', [UsageController::class, 'void']);
        Route::apiResource('stock-opnames', StockOpnameController::class)
            ->parameters(['stock-opnames' => 'stock_opname'])
            ->only(['index', 'store', 'update', 'show', 'destroy']);
        Route::get('stock-opnames/{stock_opname}/lines/{line}/photo', [StockOpnameController::class, 'photo']);
        Route::post('stock-opnames/{stock_opname}/submit', [StockOpnameController::class, 'submit']);
        Route::post('stock-opnames/{stock_opname}/approve', [StockOpnameController::class, 'approve']);
        Route::post('stock-opnames/{stock_opname}/reject', [StockOpnameController::class, 'reject']);

        // Gelombang 5: LPLPO
        Route::apiResource('lplpo-reports', LplpoController::class)
            ->parameters(['lplpo-reports' => 'lplpo_report'])
            ->only(['index', 'store', 'show']);
        Route::post('lplpo-reports/{lplpo_report}/submit', [LplpoController::class, 'submit']);
        Route::post('lplpo-reports/{lplpo_report}/approve', [LplpoController::class, 'approve']);

        // Gelombang 6: RKO
        Route::apiResource('rkos', RkoController::class)
            ->parameters(['rkos' => 'rko'])
            ->only(['index', 'store', 'show']);
        Route::post('rkos/{rko}/submit', [RkoController::class, 'submit']);
        Route::post('rkos/{rko}/verify', [RkoController::class, 'verify']);
        Route::post('rkos/{rko}/reject', [RkoController::class, 'reject']);
        Route::post('rkos/{rko}/send', [RkoController::class, 'send']);

        // Gelombang 7: karantina, retur PBF, pemusnahan
        Route::apiResource('quarantine-lots', QuarantineLotController::class)
            ->parameters(['quarantine-lots' => 'quarantine_lot'])
            ->only(['index', 'store']);

        Route::apiResource('returns', DrugReturnController::class)->only(['index', 'store', 'show']);
        Route::post('returns/{return}/approve', [DrugReturnController::class, 'approve']);
        Route::post('returns/{return}/ship', [DrugReturnController::class, 'ship']);
        Route::post('returns/{return}/complete', [DrugReturnController::class, 'complete']);

        Route::apiResource('destructions', DestructionController::class)->only(['index', 'store', 'show']);
        Route::post('destructions/{destruction}/approve', [DestructionController::class, 'approve']);
        Route::post('destructions/{destruction}/execute', [DestructionController::class, 'execute']);

        // Gelombang 8: forecast ANN
        Route::apiResource('forecast-models', ForecastController::class)
            ->parameters(['forecast-models' => 'forecast_model'])
            ->only(['index', 'store', 'show']);
        Route::post('forecast-models/{forecast_model}/predict', [ForecastController::class, 'predict']);
        Route::get('forecast-runs', [ForecastController::class, 'runs']);

        // Gelombang 10: dashboard & saldo stok per lot
        Route::get('dashboard/summary', [DashboardController::class, 'summary']);
        Route::get('stock-lots', [StockLotController::class, 'index']);
        Route::get('stock-lots/{stock_lot}', [StockLotController::class, 'show']);
        Route::get('stock-summary', [StockLotController::class, 'summary']);
        Route::get('stock-summary/{drug}', [StockLotController::class, 'drug']);
    });
});
