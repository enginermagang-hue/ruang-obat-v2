<?php

namespace Database\Seeders;

use App\Models\Destruction;
use App\Models\DestructionItem;
use App\Models\Distribution;
use App\Models\DistributionItem;
use App\Models\Drug;
use App\Models\DrugReturn;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\PurchaseOrder;
use App\Models\QuarantineLot;
use App\Models\Receipt;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\StockRequest;
use App\Models\StockRequestItem;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Distribution\BastReceiver;
use App\Services\Distribution\DistributionIssuer;
use App\Services\Inventory\OpnameService;
use App\Services\Inventory\ReceiptPoster;
use App\Services\Inventory\UsageRecorder;
use App\Services\Planning\LplpoGenerator;
use App\Services\Planning\RkoGenerator;
use App\Services\Procurement\PurchaseOrderService;
use App\Support\DocumentNumberGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Eksekutor data demo hasil generator Node (`docs/fake-data/transactions.json`).
 *
 * Prinsip:
 * - Hanya untuk local/testing (diblok di produksi).
 * - Mutasi transaksi lewat service domain (PO, penerimaan, distribusi, BAST,
 *   pemakaian, opname, LPLPO, RKO) agar transaksi, row lock, ledger append-only,
 *   dan aturan bisnis tetap berlaku. Karantina/retur/pemusnahan mengikuti logika
 *   controller di dalam satu transaksi karena belum ada service khusus.
 * - Saldo awal (`opening_lot`) adalah satu-satunya penulisan lot manual, untuk
 *   menyediakan lot kedaluwarsa/near-ED yang tidak mungkin dibuat lewat penerimaan.
 * - Wajib dijalankan di database bersih: `php artisan migrate:fresh --seed`
 *   lalu `php artisan db:seed --class=FakeDemoSeeder`.
 */
class FakeDemoSeeder extends Seeder
{
    private const JSON_PATH = 'docs/fake-data/transactions.json';

    private PurchaseOrderService $purchaseOrders;

    private ReceiptPoster $receiptPoster;

    private DistributionIssuer $distributionIssuer;

    private BastReceiver $bastReceiver;

    private UsageRecorder $usageRecorder;

    private OpnameService $opnames;

    private LplpoGenerator $lplpo;

    private RkoGenerator $rko;

    /** @var array<string, Facility> */
    private array $facilities = [];

    /** @var array<string, Drug> */
    private array $drugs = [];

    /** @var array<string, FundSource> */
    private array $funds = [];

    /** @var array<string, Supplier> */
    private array $suppliers = [];

    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, PurchaseOrder> */
    private array $poByKey = [];

    /** @var array<string, StockRequest> */
    private array $requestByKey = [];

    /** @var array<string, Distribution> */
    private array $distributionByKey = [];

    /** @var array<string, int> */
    private array $counters = [];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('FakeDemoSeeder diblokir di produksi.');
        }

        $path = base_path(self::JSON_PATH);

        if (! is_file($path)) {
            throw new RuntimeException('JSON demo belum ada. Jalankan `npm run seed:fake:generate` lebih dulu.');
        }

        /** @var array{events?: array<int, array<string, mixed>>} $payload */
        $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $events = $payload['events'] ?? [];

        if ($events === []) {
            throw new RuntimeException('JSON demo kosong atau tidak valid.');
        }

        $this->guardAgainstExistingTransactions();
        $this->loadReferences();
        $this->bindServices();

        $total = count($events);

        // Satu transaksi luar: SQLite/MySQL jauh lebih cepat (satu fsync) dan
        // seluruh demo rollback total bila ada satu dokumen yang gagal.
        DB::transaction(function () use ($events, $total): void {
            foreach ($events as $index => $event) {
                $this->handle($event);

                if ($this->command !== null && (($index + 1) % 75 === 0 || $index + 1 === $total)) {
                    $this->command->info(sprintf('  %d/%d event diproses', $index + 1, $total));
                }
            }
        });

        $this->command?->info('Data demo selesai. Lanjutkan dengan: php artisan forecast:train --all --sync --epochs=300');
    }

    private function guardAgainstExistingTransactions(): void
    {
        $hasTransactions = PurchaseOrder::query()->exists()
            || Receipt::query()->exists()
            || StockLot::query()->exists()
            || StockLedger::query()->exists();

        if ($hasTransactions) {
            throw new RuntimeException(
                'Database sudah berisi transaksi. Jalankan `php artisan migrate:fresh --seed` lalu `php artisan db:seed --class=FakeDemoSeeder`.'
            );
        }
    }

    private function bindServices(): void
    {
        $this->purchaseOrders = app(PurchaseOrderService::class);
        $this->receiptPoster = app(ReceiptPoster::class);
        $this->distributionIssuer = app(DistributionIssuer::class);
        $this->bastReceiver = app(BastReceiver::class);
        $this->usageRecorder = app(UsageRecorder::class);
        $this->opnames = app(OpnameService::class);
        $this->lplpo = app(LplpoGenerator::class);
        $this->rko = app(RkoGenerator::class);
    }

    private function loadReferences(): void
    {
        $this->facilities = Facility::query()->get()->keyBy('code')->all();

        $this->drugs = Drug::query()->get()
            ->keyBy(fn (Drug $drug): string => $drug->generic_name.'|'.(string) $drug->strength.'|'.(string) $drug->dosage_form)
            ->all();

        $this->funds = FundSource::query()->get()->keyBy('code')->all();
        $this->suppliers = Supplier::query()->get()->keyBy('name')->all();
        $this->users = User::query()->get()->keyBy('email')->all();

        $this->requireUser('admin@ruang-obat.test');
        $this->requireUser('kepala.gudang@ruang-obat.test');
        $this->requireUser('petugas.gudang@ruang-obat.test');
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handle(array $event): void
    {
        match ($event['type'] ?? null) {
            'po' => $this->handlePurchaseOrder($event),
            'receipt' => $this->handleReceipt($event),
            'stock_request' => $this->handleStockRequest($event),
            'distribution' => $this->handleDistribution($event),
            'bast' => $this->handleBast($event),
            'usage' => $this->handleUsage($event),
            'opening_lot' => $this->handleOpeningLot($event),
            'quarantine' => $this->handleQuarantine($event),
            'destruction' => $this->handleDestruction($event),
            'return' => $this->handleReturn($event),
            'draft_receipt' => $this->handleDraftReceipt($event),
            'opname' => $this->handleOpname($event),
            'lplpo' => $this->handleLplpo($event),
            'rko' => $this->handleRko($event),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handlePurchaseOrder(array $event): void
    {
        $facility = $this->facility((string) $event['facility']);
        $creator = $facility->type === 'DINKES'
            ? $this->user('pembuat.po@ruang-obat.test')
            : $this->user('petugas.penerimaan.rs@ruang-obat.test');
        $approver = $facility->type === 'DINKES'
            ? $this->user('penyetuju.po@ruang-obat.test')
            : $this->user('kepala.rs@ruang-obat.test');
        $at = $this->date((string) $event['date']);

        $items = array_map(fn (array $item): array => [
            'drug_id' => $this->drug((string) $item['drug'])->getKey(),
            'qty_pack' => (float) $item['qty'],
            'unit_price' => (float) $item['unit_price'],
        ], (array) $event['items']);

        $order = $this->purchaseOrders->create($creator, [
            'facility_id' => $facility->getKey(),
            'fund_source_id' => $this->fund((string) $event['fund'])->getKey(),
            'supplier_id' => $this->supplier((string) $event['supplier'])->getKey(),
            'items' => $items,
            'notes' => 'Data demo '.$event['key'],
        ]);

        $this->purchaseOrders->submit($order);
        $order = $this->purchaseOrders->approve($order, $approver, $at);

        $this->poByKey[(string) $event['key']] = $order;

        $this->audit('MASTER', 'purchase_order.approved', $order, $approver, $at, $order->po_number, [
            'status' => $order->status,
            'total_amount' => $order->total_amount,
        ]);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleReceipt(array $event): void
    {
        $order = null;

        if (! empty($event['po_key'])) {
            $order = $this->poByKey[(string) $event['po_key']] ?? null;

            if ($order === null) {
                throw new RuntimeException('PO referensi penerimaan tidak ditemukan: '.$event['po_key']);
            }
        }

        $facility = $this->facility((string) $event['facility']);
        $creator = $facility->type === 'DINKES'
            ? $this->user('petugas.gudang@ruang-obat.test')
            : $this->user('petugas.penerimaan.rs@ruang-obat.test');
        $verifier = $facility->type === 'DINKES'
            ? $this->user('kepala.gudang@ruang-obat.test')
            : $this->user('kepala.rs@ruang-obat.test');
        $at = $this->date((string) $event['date']);

        $poItems = $order === null ? collect() : $order->items()->get()->keyBy('drug_id');
        $fundSourceId = $order === null
            ? $this->fund((string) ($event['fund'] ?? 'DAK'))->getKey()
            : $order->fund_source_id;
        $supplierId = $order === null
            ? $this->supplier((string) $event['supplier'])?->getKey()
            : $order->supplier_id;
        $rows = [];
        $total = 0.0;

        foreach ((array) $event['items'] as $item) {
            $drugId = $this->drug((string) $item['drug'])->getKey();
            $qty = (float) $item['qty'];
            $price = (float) $item['unit_price'];
            $subtotal = $qty * $price;
            $total += $subtotal;

            $rows[] = [
                'po_item_id' => $poItems->get($drugId)?->getKey(),
                'drug_id' => $drugId,
                'batch_no' => (string) $item['batch_no'],
                'expired_date' => (string) $item['expired_date'],
                'qty_pack' => $qty,
                'qty_base' => $qty,
                'fund_source_id' => $fundSourceId,
                'unit_price' => $price,
                'subtotal' => $subtotal,
                'condition' => (string) ($item['condition'] ?? 'good'),
            ];
        }

        $receipt = DB::transaction(function () use ($event, $facility, $order, $creator, $at, $rows, $total, $supplierId): Receipt {
            $receipt = Receipt::query()->create([
                'facility_id' => $facility->getKey(),
                'purchase_order_id' => $order?->getKey(),
                'receipt_number' => DocumentNumberGenerator::next((int) $facility->getKey(), 'RECEIPT'),
                'supplier_id' => $supplierId,
                'invoice_no' => $event['invoice_no'] ?? null,
                'received_at' => $at->toDateString(),
                'status' => 'draft',
                'total_amount' => $total,
                'created_by' => $creator->getKey(),
            ]);

            $receipt->items()->createMany($rows);

            return $receipt->refresh();
        });

        if (($event['post'] ?? true) !== false) {
            $receipt = $this->receiptPoster->post($receipt, $verifier, $at);
        }

        $this->audit('RECEIPT', 'receipt.posted', $receipt, $verifier, $at, $receipt->receipt_number, [
            'status' => $receipt->status,
        ]);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleStockRequest(array $event): void
    {
        $facility = $this->facility((string) $event['facility']);
        $parent = $this->facility((string) $event['parent']);
        $creator = $this->operatorFor($facility);
        $approver = $this->supervisorFor($parent);
        $at = $this->date((string) $event['date']);

        $request = DB::transaction(function () use ($event, $facility, $parent, $creator): StockRequest {
            $request = StockRequest::query()->create([
                'facility_id' => $facility->getKey(),
                'parent_facility_id' => $parent->getKey(),
                'request_type' => (string) $event['request_type'],
                'fund_source_id' => $this->fund((string) $event['fund'])->getKey(),
                'request_number' => DocumentNumberGenerator::next((int) $facility->getKey(), 'REQ'),
                'period' => (string) $event['period'],
                'status' => 'draft',
                'created_by' => $creator->getKey(),
            ]);

            foreach ((array) $event['items'] as $item) {
                StockRequestItem::query()->create([
                    'request_id' => $request->getKey(),
                    'drug_id' => $this->drug((string) $item['drug'])->getKey(),
                    'qty_requested_base' => (float) $item['qty'],
                ]);
            }

            return $request->refresh();
        });

        $request->forceFill(['status' => 'submitted'])->save();
        $request->forceFill(['status' => 'approved', 'approved_by' => $approver->getKey()])->save();

        $this->requestByKey[(string) $event['key']] = $request->refresh();

        $this->audit('DISTRIBUTION', 'stock_request.approved', $request, $approver, $at, $request->request_number, [
            'status' => $request->status,
        ]);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleDistribution(array $event): void
    {
        $from = $this->facility((string) $event['from']);
        $to = $this->facility((string) $event['to']);
        $fundId = $this->fund((string) $event['fund'])->getKey();
        $request = $this->requestByKey[(string) ($event['request_key'] ?? '')] ?? null;
        $at = $this->date((string) $event['date']);

        $items = array_map(fn (array $item): array => [
            'drug_id' => $this->drug((string) $item['drug'])->getKey(),
            'fund_source_id' => $fundId,
            'qty_issued_base' => (float) $item['qty'],
        ], (array) $event['items']);

        $distribution = $this->distributionIssuer->issue($this->issuerFor($from), [
            'from_facility_id' => $from->getKey(),
            'to_facility_id' => $to->getKey(),
            'request_id' => $request?->getKey(),
            'fund_source_id' => $fundId,
            'items' => $items,
        ], $at);

        $this->distributionByKey[(string) $event['key']] = $distribution;

        $this->audit('DISTRIBUTION', 'distribution.issued', $distribution, $this->issuerFor($from), $at, $distribution->sbbk_number, [
            'status' => $distribution->status,
        ]);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleBast(array $event): void
    {
        $distribution = $this->distributionByKey[(string) $event['distribution_key']] ?? null;

        if ($distribution === null) {
            throw new RuntimeException('Distribusi referensi BAST tidak ditemukan: '.$event['distribution_key']);
        }

        $to = $this->facilityByCodeOrId((int) $distribution->to_facility_id);
        $actor = $this->operatorFor($to);
        $at = $this->date((string) $event['date']);

        $distributionItems = DistributionItem::query()
            ->where('distribution_id', $distribution->getKey())
            ->get()
            ->keyBy('drug_id');

        $lines = [];

        foreach ((array) $event['items'] as $item) {
            $distributionItem = $distributionItems->get($this->drug((string) $item['drug'])->getKey());

            if ($distributionItem === null) {
                throw new RuntimeException('Item SBBK tidak memuat obat: '.$item['drug']);
            }

            $lines[] = [
                'distribution_item_id' => $distributionItem->getKey(),
                'qty_received_base' => (float) $item['qty_received'],
                'discrepancy_reason' => $item['discrepancy_reason'] ?? null,
                'discrepancy_notes' => $item['discrepancy_notes'] ?? null,
            ];
        }

        $bast = $this->bastReceiver->receive($actor, [
            'distribution_id' => $distribution->getKey(),
            'received_at' => $at->toDateTimeString(),
            'notes' => 'Data demo',
            'items' => $lines,
        ], $at);

        $this->audit('BAST', 'bast.received', $bast, $actor, $at, $bast->bast_number);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleUsage(array $event): void
    {
        $facility = $this->facility((string) $event['facility']);
        $drug = $this->drug((string) $event['drug']);
        $fundId = $this->fund((string) $event['fund'])->getKey();
        $qty = (float) $event['qty'];
        $at = $this->date((string) $event['date']);

        $lot = StockLot::query()
            ->where('facility_id', $facility->getKey())
            ->where('drug_id', $drug->getKey())
            ->where('fund_source_id', $fundId)
            ->where('state', 'AVAILABLE')
            ->where('qty_on_hand_base', '>=', $qty)
            ->orderBy('expired_date')
            ->orderBy('id')
            ->first();

        if ($lot === null) {
            throw new RuntimeException(sprintf(
                'Stok tidak cukup untuk pemakaian %s di %s pada %s (butuh %s).',
                $drug->generic_name,
                $facility->code,
                $event['date'],
                $qty
            ));
        }

        $usage = $this->usageRecorder->record($this->operatorFor($facility), [
            'facility_id' => $facility->getKey(),
            'stock_lot_id' => $lot->getKey(),
            'drug_id' => $drug->getKey(),
            'qty_base' => $qty,
            'unit_label' => $event['unit_label'] ?? null,
            'activity_type' => (string) $event['activity_type'],
            'fund_source_id' => $fundId,
            'used_at' => (string) $event['date'],
        ], $at);

        $this->audit('USAGE', 'usage.recorded', $usage, $this->operatorFor($facility), $at);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleOpeningLot(array $event): void
    {
        $facility = $this->facility((string) $event['facility']);
        $drug = $this->drug((string) $event['drug']);
        $at = $this->date((string) $event['date']);
        $qty = (float) $event['qty'];

        DB::transaction(function () use ($event, $facility, $drug, $at, $qty): void {
            $lot = StockLot::query()->firstOrCreate(
                [
                    'facility_id' => $facility->getKey(),
                    'drug_id' => $drug->getKey(),
                    'batch_no' => (string) $event['batch_no'],
                    'expired_date' => (string) $event['expired_date'],
                    'fund_source_id' => $this->fund('DAK')->getKey(),
                    'state' => 'AVAILABLE',
                ],
                [
                    'qty_on_hand_base' => 0,
                    'unit_cost' => (float) ($event['unit_cost'] ?? 0),
                    'last_movement_at' => $at,
                    'created_at' => $at,
                    'updated_at' => $at,
                ]
            );

            if ((float) $lot->qty_on_hand_base > 0) {
                return;
            }

            $lot->forceFill([
                'qty_on_hand_base' => $qty,
                'last_movement_at' => $at,
                'updated_at' => $at,
            ])->save();

            $docNumber = 'DEMO-OPENING-'.str_pad((string) (($this->counters['opening'] = ($this->counters['opening'] ?? 0) + 1)), 3, '0', STR_PAD_LEFT);

            StockLedger::query()->create([
                'facility_id' => $facility->getKey(),
                'stock_lot_id' => $lot->getKey(),
                'drug_id' => $drug->getKey(),
                'batch_no' => $lot->batch_no,
                'expired_date' => $lot->expired_date,
                'fund_source_id' => $lot->fund_source_id,
                'doc_type' => 'OPENING',
                'doc_id' => 0,
                'doc_number' => $docNumber,
                'qty_in_base' => $qty,
                'qty_out_base' => 0,
                'balance_after_base' => $qty,
                'reason' => (string) ($event['reason'] ?? 'Saldo awal demo'),
                'created_by' => $this->user('admin@ruang-obat.test')->getKey(),
                'created_at' => $at,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleQuarantine(array $event): void
    {
        $facility = $this->facility((string) $event['facility']);
        $at = $this->date((string) $event['date']);

        $lot = StockLot::query()
            ->where('facility_id', $facility->getKey())
            ->where('batch_no', (string) $event['batch_no'])
            ->where('state', 'AVAILABLE')
            ->first();

        if ($lot === null) {
            return;
        }

        DB::transaction(function () use ($event, $facility, $lot, $at): void {
            $lot->forceFill(['state' => 'QUARANTINE'])->save();

            $quarantine = QuarantineLot::query()->create([
                'stock_lot_id' => $lot->getKey(),
                'facility_id' => $facility->getKey(),
                'reason' => (string) $event['reason'],
                'quarantined_at' => $at,
                'label_code' => DocumentNumberGenerator::next((int) $facility->getKey(), 'QRN'),
            ]);

            $this->audit('DESTRUCTION', 'quarantine.created', $quarantine, $this->user('admin@ruang-obat.test'), $at, $quarantine->label_code);
        });
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleDestruction(array $event): void
    {
        $facility = $this->facility((string) $event['facility']);
        $at = $this->date((string) $event['date']);
        $actor = $this->user('admin@ruang-obat.test');

        $lot = StockLot::query()
            ->where('facility_id', $facility->getKey())
            ->where('batch_no', (string) $event['batch_no'])
            ->where('state', 'QUARANTINE')
            ->first();

        if ($lot === null) {
            return;
        }

        $qty = (float) $event['qty'];

        DB::transaction(function () use ($event, $facility, $lot, $qty, $actor, $at): void {
            $destruction = Destruction::query()->create([
                'facility_id' => $facility->getKey(),
                'ba_number' => DocumentNumberGenerator::next((int) $facility->getKey(), 'MUSNAH'),
                'method' => (string) $event['method'],
                'scheduled_at' => $at,
                'witness_1' => (string) $event['witness_1'],
                'witness_2' => (string) $event['witness_2'],
                'witness_role' => (string) $event['witness_role'],
                'status' => 'approved',
                'approved_by' => $actor->getKey(),
            ]);

            DestructionItem::query()->create([
                'destruction_id' => $destruction->getKey(),
                'stock_lot_id' => $lot->getKey(),
                'qty_base' => $qty,
            ]);

            $newBalance = (float) $lot->qty_on_hand_base - $qty;

            $lot->forceFill([
                'qty_on_hand_base' => $newBalance,
                'state' => $newBalance <= 0 ? 'DESTROYED' : $lot->state,
                'last_movement_at' => $at,
                'updated_at' => $at,
            ])->save();

            StockLedger::query()->create([
                'facility_id' => $facility->getKey(),
                'stock_lot_id' => $lot->getKey(),
                'drug_id' => $lot->drug_id,
                'batch_no' => $lot->batch_no,
                'expired_date' => $lot->expired_date,
                'fund_source_id' => $lot->fund_source_id,
                'doc_type' => 'DESTRUCTION',
                'doc_id' => $destruction->getKey(),
                'doc_number' => $destruction->ba_number,
                'qty_in_base' => 0,
                'qty_out_base' => $qty,
                'balance_after_base' => $newBalance,
                'reason' => (string) $event['method'],
                'created_by' => $actor->getKey(),
                'created_at' => $at,
            ]);

            $destruction->forceFill([
                'status' => 'completed',
                'executed_at' => $at,
            ])->save();

            $this->audit('DESTRUCTION', 'destruction.executed', $destruction, $actor, $at, $destruction->ba_number);
        });
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleReturn(array $event): void
    {
        $facility = $this->facility((string) $event['facility']);
        $drug = $this->drug((string) $event['drug']);
        $supplier = $this->supplier((string) ($event['supplier'] ?? '')) ?? null;
        $qty = (float) $event['qty'];
        $at = $this->date((string) $event['date']);
        $actor = $this->operatorFor($facility);
        $approver = $this->supervisorFor($facility);

        $lot = StockLot::query()
            ->where('facility_id', $facility->getKey())
            ->where('drug_id', $drug->getKey())
            ->where('state', 'AVAILABLE')
            ->where('qty_on_hand_base', '>=', $qty)
            ->orderBy('expired_date')
            ->orderBy('id')
            ->first();

        if ($lot === null) {
            return;
        }

        DB::transaction(function () use ($event, $facility, $lot, $supplier, $qty, $actor, $approver, $at): void {
            $return = DrugReturn::query()->create([
                'facility_id' => $facility->getKey(),
                'stock_lot_id' => $lot->getKey(),
                'supplier_id' => $supplier?->getKey(),
                'ttrb_no' => 'DEMO-TTRB-0001',
                'rma_no' => 'RMA-DEMO-0001',
                'qty_base' => $qty,
                'status' => 'approved',
                'approved_by' => $approver->getKey(),
            ]);

            $newBalance = (float) $lot->qty_on_hand_base - $qty;

            $lot->forceFill([
                'qty_on_hand_base' => $newBalance,
                'last_movement_at' => $at,
                'updated_at' => $at,
            ])->save();

            StockLedger::query()->create([
                'facility_id' => $facility->getKey(),
                'stock_lot_id' => $lot->getKey(),
                'drug_id' => $lot->drug_id,
                'batch_no' => $lot->batch_no,
                'expired_date' => $lot->expired_date,
                'fund_source_id' => $lot->fund_source_id,
                'doc_type' => 'RETURN_OUT',
                'doc_id' => $return->getKey(),
                'doc_number' => $return->ttrb_no,
                'qty_in_base' => 0,
                'qty_out_base' => $qty,
                'balance_after_base' => $newBalance,
                'reason' => $return->rma_no,
                'created_by' => $actor->getKey(),
                'created_at' => $at,
            ]);

            $return->forceFill(['status' => 'completed'])->save();

            $this->audit('RETURN', 'return.completed', $return, $approver, $at, $return->ttrb_no, [
                'notes' => $event['notes'] ?? null,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleDraftReceipt(array $event): void
    {
        $facility = $this->facility((string) $event['facility']);
        $creator = $this->user('petugas.gudang@ruang-obat.test');
        $at = $this->date((string) $event['date']);

        DB::transaction(function () use ($event, $facility, $creator, $at): void {
            $rows = [];
            $total = 0.0;

            foreach ((array) $event['items'] as $item) {
                $qty = (float) $item['qty'];
                $price = (float) $item['unit_price'];
                $subtotal = $qty * $price;
                $total += $subtotal;

                $rows[] = [
                    'po_item_id' => null,
                    'drug_id' => $this->drug((string) $item['drug'])->getKey(),
                    'batch_no' => (string) $item['batch_no'],
                    'expired_date' => (string) $item['expired_date'],
                    'qty_pack' => $qty,
                    'qty_base' => $qty,
                    'fund_source_id' => $this->fund('DAK')->getKey(),
                    'unit_price' => $price,
                    'subtotal' => $subtotal,
                    'condition' => 'good',
                ];
            }

            $receipt = Receipt::query()->create([
                'facility_id' => $facility->getKey(),
                'purchase_order_id' => null,
                'receipt_number' => DocumentNumberGenerator::next((int) $facility->getKey(), 'RECEIPT'),
                'supplier_id' => $this->supplier((string) $event['supplier'])->getKey(),
                'invoice_no' => $event['invoice_no'] ?? null,
                'received_at' => $at->toDateString(),
                'status' => 'draft',
                'total_amount' => $total,
                'created_by' => $creator->getKey(),
            ]);

            $receipt->items()->createMany($rows);

            $this->audit('RECEIPT', 'receipt.created', $receipt, $creator, $at, $receipt->receipt_number, [
                'status' => 'draft',
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleOpname(array $event): void
    {
        $facility = $this->facility((string) $event['facility']);
        $at = $this->date((string) $event['date']);
        $creator = $this->operatorFor($facility);
        $approver = $this->supervisorFor($facility);

        $lines = [];

        foreach ((array) $event['lines'] as $line) {
            $drug = $this->drug((string) $line['drug']);

            $lot = StockLot::query()
                ->where('facility_id', $facility->getKey())
                ->where('drug_id', $drug->getKey())
                ->where('state', 'AVAILABLE')
                ->where('qty_on_hand_base', '>', 0)
                ->orderByDesc('qty_on_hand_base')
                ->first();

            if ($lot === null) {
                continue;
            }

            $system = (float) $lot->qty_on_hand_base;
            $physical = max(0.0, $system + (float) $line['delta']);

            if ($physical === $system) {
                continue;
            }

            $lines[] = [
                'stock_lot_id' => $lot->getKey(),
                'physical_qty_base' => $physical,
                'reason' => (string) $line['reason'],
            ];
        }

        if ($lines === []) {
            return;
        }

        $opname = $this->opnames->create($creator, [
            'facility_id' => $facility->getKey(),
            'period' => (string) $event['period'],
            'lines' => $lines,
        ]);

        $this->opnames->submit($opname);
        $opname = $this->opnames->approve($opname->refresh(), $approver, $at);

        $this->audit('OPNAME', 'opname.approved', $opname, $approver, $at);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleLplpo(array $event): void
    {
        $facility = $this->facility((string) $event['facility']);
        $at = $this->date((string) $event['date']);
        $creator = $this->supervisorFor($facility);

        $report = $this->lplpo->generate($creator, [
            'facility_id' => $facility->getKey(),
            'period_month' => (string) $event['period'],
        ]);

        if (($event['status'] ?? 'draft') === 'approved') {
            $report->forceFill(['status' => 'submitted', 'submitted_at' => $at])->save();
            $report->forceFill([
                'status' => 'approved',
                'approved_by' => $this->user('admin@ruang-obat.test')->getKey(),
            ])->save();
        }

        $this->audit('LPLPO', 'lplpo.generated', $report, $creator, $at, null, [
            'status' => $report->status,
        ]);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleRko(array $event): void
    {
        $facility = $this->facility((string) $event['facility']);
        $at = $this->date((string) $event['date']);
        $creator = $this->supervisorFor($facility);
        $admin = $this->user('admin@ruang-obat.test');

        $rko = $this->rko->generate($creator, [
            'facility_id' => $facility->getKey(),
            'year' => (int) $event['year'],
        ]);

        if (($event['status'] ?? 'draft') === 'sent') {
            $rko->forceFill(['status' => 'submitted', 'submitted_at' => $at])->save();
            $rko->forceFill([
                'status' => 'verified',
                'verified_by' => $admin->getKey(),
                'verified_at' => $at,
            ])->save();
            $rko->forceFill(['status' => 'sent'])->save();
        }

        $this->audit('MASTER', 'rko.created', $rko, $creator, $at, null, [
            'status' => $rko->status,
        ]);
    }

    private function facility(string $code): Facility
    {
        return $this->facilities[$code] ?? throw new RuntimeException('Fasilitas tidak ditemukan: '.$code);
    }

    private function facilityByCodeOrId(int $id): Facility
    {
        /** @var Facility $facility */
        $facility = Facility::query()->findOrFail($id);

        return $facility;
    }

    private function drug(string $key): Drug
    {
        return $this->drugs[$key] ?? throw new RuntimeException('Obat tidak ditemukan (kunci: '.$key.'). Periksa DrugSeeder/generator.');
    }

    private function fund(string $code): FundSource
    {
        return $this->funds[$code] ?? throw new RuntimeException('Sumber dana tidak ditemukan: '.$code);
    }

    private function supplier(string $name): ?Supplier
    {
        return $this->suppliers[$name] ?? null;
    }

    private function user(string $email): User
    {
        return $this->requireUser($email);
    }

    private function requireUser(string $email): User
    {
        $user = $this->users[$email] ?? null;

        if ($user === null) {
            throw new RuntimeException('User tidak ditemukan: '.$email.'. Jalankan UserSeeder lebih dulu.');
        }

        return $user;
    }

    private function operatorFor(Facility $facility): User
    {
        if ($facility->code === 'PKM-01') {
            return $this->user('operator.pkm@ruang-obat.test');
        }

        if (str_starts_with((string) $facility->code, 'PUSTU')) {
            return $this->user('operator.pustu@ruang-obat.test');
        }

        if ($facility->type === 'RS') {
            return $this->user('petugas.penerimaan.rs@ruang-obat.test');
        }

        return $this->user('admin@ruang-obat.test');
    }

    private function supervisorFor(Facility $facility): User
    {
        return match (true) {
            $facility->type === 'DINKES' => $this->user('kepala.gudang@ruang-obat.test'),
            $facility->type === 'RS' => $this->user('kepala.rs@ruang-obat.test'),
            default => $this->user('apoteker.pkm@ruang-obat.test'),
        };
    }

    private function issuerFor(Facility $facility): User
    {
        return $facility->type === 'DINKES'
            ? $this->user('petugas.gudang@ruang-obat.test')
            : $this->operatorFor($facility);
    }

    private function date(string $date): Carbon
    {
        return Carbon::parse($date)->startOfDay();
    }

    /**
     * @param  array<string, mixed>|null  $after
     */
    private function audit(
        string $group,
        string $event,
        Model $subject,
        User $actor,
        Carbon $at,
        ?string $docRef = null,
        ?array $after = null,
    ): void {
        DB::table('audit_logs')->insert([
            'user_id' => $actor->getKey(),
            'facility_id' => $subject->getAttribute('facility_id'),
            'event_group' => $group,
            'event' => $event,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'doc_ref' => $docRef,
            'before_json' => null,
            'after_json' => $after === null ? null : json_encode($after, JSON_THROW_ON_ERROR),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'FakeDemoSeeder',
            'created_at' => $at,
        ]);
    }
}
