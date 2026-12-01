<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\StockLedger;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

it('rejects application-level updates and deletes on the stock ledger', function () {
    $ledger = StockLedger::query()->create([
        'facility_id' => (int) Facility::query()->where('code', 'PUSTU-01')->value('id'),
        'stock_lot_id' => null,
        'drug_id' => (int) Drug::query()->firstOrFail()->id,
        'batch_no' => 'LEDGER-IMMUTABLE',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => (int) FundSource::query()->where('code', 'DAK')->value('id'),
        'doc_type' => 'RECEIPT',
        'doc_id' => 1,
        'doc_number' => 'DOC-IMMUTABLE',
        'qty_in_base' => 10,
        'qty_out_base' => 0,
        'balance_after_base' => 10,
        'created_by' => (int) User::query()->value('id'),
        'created_at' => now(),
    ]);

    expect(fn () => $ledger->forceFill(['qty_in_base' => 99])->save())
        ->toThrow(RuntimeException::class);

    expect(fn () => $ledger->delete())
        ->toThrow(RuntimeException::class);

    expect((float) StockLedger::query()->findOrFail($ledger->id)->qty_in_base)->toBe(10.0);
});
