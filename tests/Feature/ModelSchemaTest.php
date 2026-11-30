<?php

use App\Models\Bast;
use App\Models\Drug;
use App\Models\DrugReturn;
use App\Models\PurchaseOrder;
use App\Models\StockInTransit;
use App\Models\StockLedger;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('maps every model to an existing table', function () {
    $classes = collect(glob(app_path('Models/*.php')))
        ->map(fn (string $path): string => 'App\\Models\\'.basename($path, '.php'))
        ->values();

    expect($classes)->not->toBeEmpty();

    foreach ($classes as $class) {
        $model = new $class;

        expect(Schema::hasTable($model->getTable()))
            ->toBeTrue("Tabel [{$model->getTable()}] untuk model [{$class}] tidak ada.");
    }
});

it('uses the documented table names for irregular plurals', function () {
    expect((new Bast)->getTable())->toBe('bast')
        ->and((new StockInTransit)->getTable())->toBe('stock_in_transit')
        ->and((new StockLedger)->getTable())->toBe('stock_ledger')
        ->and((new DrugReturn)->getTable())->toBe('returns');
});

it('resolves core relations', function () {
    $this->seed();

    $pustu = User::query()->where('email', 'operator.pustu@ruang-obat.test')->firstOrFail();
    $admin = User::query()->where('email', 'admin@ruang-obat.test')->firstOrFail();
    $drug = Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->firstOrFail();

    expect($pustu->facility->code)->toBe('PUSTU-01')
        ->and($pustu->facility->parent->code)->toBe('PKM-01')
        ->and($admin->hasRole('admin_dinas'))->toBeTrue()
        ->and($admin->requiresTwoFactor())->toBeTrue()
        ->and($pustu->requiresTwoFactor())->toBeFalse()
        ->and($drug->packagings)->toHaveCount(2)
        ->and($drug->packagings->firstWhere('unit_name', 'Box')->qty_in_base)->toBe('100.0000');
});

it('exposes purchase order relationships', function () {
    $order = new PurchaseOrder(['po_number' => 'PO-TEST-001', 'status' => 'draft']);

    expect($order->items())->toBeInstanceOf(HasMany::class)
        ->and($order->creator()->getRelated())->toBeInstanceOf(User::class);
});
