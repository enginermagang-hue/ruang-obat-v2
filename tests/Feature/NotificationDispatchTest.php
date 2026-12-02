<?php

use App\Models\Drug;
use App\Models\DrugPackaging;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\StockLot;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Notifications\NotificationDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function dispatchUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

/**
 * @return array<string, mixed>
 */
function dispatchPoPayload(): array
{
    $drug = Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->firstOrFail();
    $packaging = DrugPackaging::query()->where('drug_id', $drug->id)->where('unit_name', 'Box')->firstOrFail();

    return [
        'facility_id' => (int) Facility::query()->where('code', 'DINKES-01')->value('id'),
        'fund_source_id' => FundSource::query()->where('code', 'APBD_I')->value('id'),
        'supplier_id' => Supplier::query()->value('id'),
        'notes' => 'PO uji notifikasi',
        'items' => [[
            'drug_id' => $drug->id,
            'packaging_id' => $packaging->id,
            'qty_pack' => 2,
            'unit_price' => 120000,
        ]],
    ];
}

it('notifies approvers (not the maker) when a PO is submitted', function () {
    $pembuat = dispatchUser('pembuat.po@ruang-obat.test');
    $penyetuju = dispatchUser('penyetuju.po@ruang-obat.test');

    Sanctum::actingAs($pembuat);
    $orderId = $this->postJson('/api/v1/purchase-orders', dispatchPoPayload())->json('data.id');

    $this->postJson("/api/v1/purchase-orders/{$orderId}/submit")->assertOk();

    expect($penyetuju->notifications()->count())->toBe(1)
        ->and($pembuat->notifications()->count())->toBe(0);
});

it('does not send real-time broadcast when the preference is disabled, but keeps the database row', function () {
    $penyetuju = dispatchUser('penyetuju.po@ruang-obat.test');
    $penyetuju->setPreferences(['notify_approval' => false]);

    $notification = new AppNotification(
        'approval',
        'notifications.approval.po_submitted',
        'notifications.approval.po_submitted_body',
        ['ref' => 'PO-1'],
    );

    expect($notification->via($penyetuju))->toBe(['database']);
});

it('adds the broadcast channel when the preference is enabled and a driver is active', function () {
    config(['broadcasting.default' => 'reverb']);

    $penyetuju = dispatchUser('penyetuju.po@ruang-obat.test');

    $notification = new AppNotification(
        'approval',
        'notifications.approval.po_submitted',
        'notifications.approval.po_submitted_body',
        ['ref' => 'PO-1'],
    );

    expect($notification->via($penyetuju))->toBe(['database', 'broadcast']);
});

it('dispatches near-expiry alerts to the facility stock audience once per day', function () {
    $lot = StockLot::query()->first();

    if ($lot === null) {
        $lot = StockLot::query()->create([
            'facility_id' => (int) Facility::query()->where('code', 'DINKES-01')->value('id'),
            'drug_id' => Drug::query()->value('id'),
            'batch_no' => 'NEAR-ED-1',
            'expired_date' => now()->addMonth()->toDateString(),
            'fund_source_id' => FundSource::query()->value('id'),
            'state' => 'AVAILABLE',
            'qty_on_hand_base' => 10,
            'unit_cost' => 1000,
        ]);
    }

    $dispatcher = new NotificationDispatcher;

    $first = $dispatcher->notifyFacilityAudience(
        [(int) $lot->facility_id],
        'stock.read',
        'near_ed',
        'notifications.near_ed.near_title',
        'notifications.near_ed.near_body',
        ['batch' => 'B1', 'drug' => 'Parasetamol', 'date' => '2026-12-31'],
        null,
        'warning',
        $lot,
    );

    expect($first)->toBeGreaterThan(0);
    expect($dispatcher->alreadyNotifiedToday($lot, 'near_ed'))->toBeTrue();
});
