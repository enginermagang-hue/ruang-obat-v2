<?php

use App\Http\Controllers\Web\AuditPageController;
use App\Http\Controllers\Web\BastPageController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DistributionPageController;
use App\Http\Controllers\Web\DocumentExportController;
use App\Http\Controllers\Web\DrugExportController;
use App\Http\Controllers\Web\ForecastPageController;
use App\Http\Controllers\Web\LplpoPageController;
use App\Http\Controllers\Web\MasterDataPageController;
use App\Http\Controllers\Web\NotificationPageController;
use App\Http\Controllers\Web\ProfilePageController;
use App\Http\Controllers\Web\PurchaseOrderPageController;
use App\Http\Controllers\Web\ReceiptPageController;
use App\Http\Controllers\Web\RkoPageController;
use App\Http\Controllers\Web\RolePageController;
use App\Http\Controllers\Web\SettingsPageController;
use App\Http\Controllers\Web\StockOpnamePageController;
use App\Http\Controllers\Web\StockPageController;
use App\Http\Controllers\Web\StockRequestPageController;
use App\Http\Controllers\Web\SupplierExportController;
use App\Http\Controllers\Web\UsagePageController;
use App\Http\Controllers\Web\UserPageController;
use App\Models\Drug;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/notifikasi', [NotificationPageController::class, 'index'])->name('notifications.index');

    Route::get('/profil', [ProfilePageController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfilePageController::class, 'update'])->name('profile.update');
    Route::post('/profil/avatar', [ProfilePageController::class, 'avatar'])->name('profile.avatar.upload');
    Route::delete('/profil/avatar', [ProfilePageController::class, 'removeAvatar'])->name('profile.avatar.destroy');
    Route::get('/profil/avatar', [ProfilePageController::class, 'avatarFile'])->name('profile.avatar');

    Route::get('/pengaturan', [SettingsPageController::class, 'index'])->name('settings.index');
    Route::put('/pengaturan/notifikasi', [SettingsPageController::class, 'updateNotifications'])->name('settings.notifications');
    Route::put('/pengaturan/tampilan', [SettingsPageController::class, 'updateAppearance'])->name('settings.appearance');
    Route::delete('/pengaturan/sesi', [SettingsPageController::class, 'logoutOtherDevices'])->name('settings.sessions.destroy');

    Route::get('/stok', [StockPageController::class, 'index'])->name('stock.index');
    Route::get('/stok/obat/{drug}', [StockPageController::class, 'showDrug'])->name('stock.drug');
    Route::get('/stok/{stock_lot}', [StockPageController::class, 'show'])->name('stock.show');

    Route::get('/obat', [MasterDataPageController::class, 'drugs'])->name('master.drugs');
    Route::get('/obat/export', [DrugExportController::class, 'export'])->name('master.drugs.export');
    Route::get('/obat/template', [DrugExportController::class, 'template'])->name('master.drugs.template');
    Route::get('/supplier', [MasterDataPageController::class, 'suppliers'])->name('master.suppliers');
    Route::get('/supplier/export', [SupplierExportController::class, 'export'])->name('master.suppliers.export');
    Route::get('/supplier/template', [SupplierExportController::class, 'template'])->name('master.suppliers.template');
    Route::get('/sumber-dana', [MasterDataPageController::class, 'fundSources'])->name('master.fund-sources');
    Route::get('/fasilitas', [MasterDataPageController::class, 'facilities'])->name('master.facilities');

    Route::get('/purchase-order', [PurchaseOrderPageController::class, 'index'])->name('procurement.purchase-orders.index');
    Route::get('/purchase-order/buat', [PurchaseOrderPageController::class, 'create'])->name('procurement.purchase-orders.create');
    Route::get('/purchase-order/{purchase_order}', [PurchaseOrderPageController::class, 'show'])->name('procurement.purchase-orders.show');
    Route::get('/purchase-order/{purchase_order}/ubah', [PurchaseOrderPageController::class, 'edit'])->name('procurement.purchase-orders.edit');

    Route::get('/penerimaan', [ReceiptPageController::class, 'index'])->name('procurement.receipts.index');
    Route::get('/penerimaan/buat', [ReceiptPageController::class, 'create'])->name('procurement.receipts.create');
    Route::get('/penerimaan/{receipt}', [ReceiptPageController::class, 'show'])->name('procurement.receipts.show');

    Route::get('/permintaan', [StockRequestPageController::class, 'index'])->name('distribution.requests.index');
    Route::get('/permintaan/buat', [StockRequestPageController::class, 'create'])->name('distribution.requests.create');
    Route::get('/permintaan/{stock_request}', [StockRequestPageController::class, 'show'])->name('distribution.requests.show');
    Route::get('/permintaan/{stock_request}/ubah', [StockRequestPageController::class, 'edit'])->name('distribution.requests.edit');

    Route::get('/distribusi', [DistributionPageController::class, 'index'])->name('distribution.sbbk.index');
    Route::get('/distribusi/buat', [DistributionPageController::class, 'create'])->name('distribution.sbbk.create');
    Route::get('/distribusi/in-transit', [DistributionPageController::class, 'inTransit'])->name('distribution.sbbk.in-transit');
    Route::get('/distribusi/{distribution}', [DistributionPageController::class, 'show'])->name('distribution.sbbk.show');

    Route::get('/bast', [BastPageController::class, 'index'])->name('distribution.bast.index');
    Route::get('/bast/buat', [BastPageController::class, 'create'])->name('distribution.bast.create');
    Route::get('/bast/{bast}', [BastPageController::class, 'show'])->name('distribution.bast.show');

    Route::get('/pemakaian', [UsagePageController::class, 'index'])->name('inventory.usages.index');
    Route::get('/pemakaian/buat', [UsagePageController::class, 'create'])->name('inventory.usages.create');
    Route::get('/pemakaian/{usage}', [UsagePageController::class, 'show'])->name('inventory.usages.show');

    Route::get('/opname', [StockOpnamePageController::class, 'index'])->name('inventory.opnames.index');
    Route::get('/opname/buat', [StockOpnamePageController::class, 'create'])->name('inventory.opnames.create');
    Route::get('/opname/{stock_opname}', [StockOpnamePageController::class, 'show'])->name('inventory.opnames.show');
    Route::get('/opname/{stock_opname}/ubah', [StockOpnamePageController::class, 'edit'])->name('inventory.opnames.edit');

    Route::get('/lplpo', [LplpoPageController::class, 'index'])->name('planning.lplpo.index');
    Route::get('/lplpo/buat', [LplpoPageController::class, 'create'])->name('planning.lplpo.create');
    Route::get('/lplpo/{lplpo_report}', [LplpoPageController::class, 'show'])->name('planning.lplpo.show');

    Route::get('/rko', [RkoPageController::class, 'index'])->name('planning.rko.index');
    Route::get('/rko/buat', [RkoPageController::class, 'create'])->name('planning.rko.create');
    Route::get('/rko/{rko}', [RkoPageController::class, 'show'])->name('planning.rko.show');

    Route::get('/prediksi', [ForecastPageController::class, 'index'])->name('planning.forecast.index');
    Route::get('/prediksi/buat', [ForecastPageController::class, 'create'])->name('planning.forecast.create');
    Route::get('/prediksi/{forecast_model}', [ForecastPageController::class, 'show'])->name('planning.forecast.show');

    Route::get('/pengguna', [UserPageController::class, 'index'])->name('administration.users.index');
    Route::get('/peran', [RolePageController::class, 'index'])->name('administration.roles.index');
    Route::get('/audit', [AuditPageController::class, 'index'])->name('administration.audit.index');
    Route::get('/audit/{audit_log}', [AuditPageController::class, 'show'])->name('administration.audit.show');

    Route::get('/purchase-order/{purchase_order}/pdf', [DocumentExportController::class, 'purchaseOrderPdf'])->name('documents.po.pdf');
    Route::get('/purchase-order/{purchase_order}/xlsx', [DocumentExportController::class, 'purchaseOrderXlsx'])->name('documents.po.xlsx');
    Route::get('/distribusi/{distribution}/pdf', [DocumentExportController::class, 'distributionPdf'])->name('documents.sbbk.pdf');
    Route::get('/distribusi/{distribution}/xlsx', [DocumentExportController::class, 'distributionXlsx'])->name('documents.sbbk.xlsx');
    Route::get('/bast/{bast}/pdf', [DocumentExportController::class, 'bastPdf'])->name('documents.bast.pdf');
    Route::get('/bast/{bast}/xlsx', [DocumentExportController::class, 'bastXlsx'])->name('documents.bast.xlsx');
    Route::get('/lplpo/{lplpo_report}/pdf', [DocumentExportController::class, 'lplpoPdf'])->name('documents.lplpo.pdf');
    Route::get('/lplpo/{lplpo_report}/xlsx', [DocumentExportController::class, 'lplpoXlsx'])->name('documents.lplpo.xlsx');
    Route::get('/rko/{rko}/pdf', [DocumentExportController::class, 'rkoPdf'])->name('documents.rko.pdf');
    Route::get('/rko/{rko}/xlsx', [DocumentExportController::class, 'rkoXlsx'])->name('documents.rko.xlsx');
    Route::get('/opname/{stock_opname}/pdf', [DocumentExportController::class, 'opnamePdf'])->name('documents.opname.pdf');
    Route::get('/opname/{stock_opname}/xlsx', [DocumentExportController::class, 'opnameXlsx'])->name('documents.opname.xlsx');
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
