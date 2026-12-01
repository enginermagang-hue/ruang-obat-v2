<?php

use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\MasterDataPageController;
use App\Http\Controllers\Web\PurchaseOrderPageController;
use App\Http\Controllers\Web\ReceiptPageController;
use App\Http\Controllers\Web\StockPageController;
use App\Models\Drug;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/stok', [StockPageController::class, 'index'])->name('stock.index');
    Route::get('/stok/{stock_lot}', [StockPageController::class, 'show'])->name('stock.show');

    Route::get('/obat', [MasterDataPageController::class, 'drugs'])->name('master.drugs');
    Route::get('/supplier', [MasterDataPageController::class, 'suppliers'])->name('master.suppliers');
    Route::get('/sumber-dana', [MasterDataPageController::class, 'fundSources'])->name('master.fund-sources');
    Route::get('/fasilitas', [MasterDataPageController::class, 'facilities'])->name('master.facilities');

    Route::get('/purchase-order', [PurchaseOrderPageController::class, 'index'])->name('procurement.purchase-orders.index');
    Route::get('/purchase-order/buat', [PurchaseOrderPageController::class, 'create'])->name('procurement.purchase-orders.create');
    Route::get('/purchase-order/{purchase_order}', [PurchaseOrderPageController::class, 'show'])->name('procurement.purchase-orders.show');
    Route::get('/purchase-order/{purchase_order}/ubah', [PurchaseOrderPageController::class, 'edit'])->name('procurement.purchase-orders.edit');

    Route::get('/penerimaan', [ReceiptPageController::class, 'index'])->name('procurement.receipts.index');
    Route::get('/penerimaan/buat', [ReceiptPageController::class, 'create'])->name('procurement.receipts.create');
    Route::get('/penerimaan/{receipt}', [ReceiptPageController::class, 'show'])->name('procurement.receipts.show');
});

if (app()->environment(['local', 'testing'])) {
    Route::middleware('auth')->group(function (): void {
        Route::get('/dev/components', fn () => view('dev.components', [
            'demoDrugs' => Drug::query()
                ->where('is_active', true)
                ->orderBy('generic_name')
                ->limit(5)
                ->get(['id', 'generic_name', 'strength', 'dosage_form']),
        ]))->name('dev.components');

        Route::post('/dev/components/demo-form', function (Request $request) {
            $data = $request->validate([
                'name' => ['required', 'string', 'min:3', 'max:100'],
                'email' => ['required', 'email:rfc', 'max:255'],
                'type' => ['required', 'in:PKM,RS'],
            ]);

            return response()->json(['data' => ['id' => random_int(1000, 9999)] + $data], 201);
        })->name('dev.components.demo-form');
    });
}
