<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\StockLedger;
use App\Models\StockLot;
use App\Support\FacilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Saldo stok per lot (batch) — baca saja.
 *
 * Daftar selalu melewati isolasi fasilitas; default hanya lot bersaldo.
 * Filter `ed` memakai bucket bulanan sesuai aturan ED `YYYY-MM`.
 */
class StockLotController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', StockLot::class);

        $today = now()->startOfDay();

        $query = FacilityQuery::apply(
            StockLot::query()->with(['drug', 'facility', 'fundSource']),
            $request->user(),
        );

        if ($request->query('has_stock', '1') !== '0') {
            $query->where('qty_on_hand_base', '>', 0);
        }

        $query
            ->when($request->filled('facility_id'), fn ($q) => $q->where('facility_id', $request->integer('facility_id')))
            ->when($request->filled('drug_id'), fn ($q) => $q->where('drug_id', $request->integer('drug_id')))
            ->when($request->filled('fund_source_id'), fn ($q) => $q->where('fund_source_id', $request->integer('fund_source_id')))
            ->when($request->filled('state'), fn ($q) => $q->where('state', $request->string('state')))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $q->where(function ($inner) use ($term): void {
                    $inner->where('batch_no', 'like', $term)
                        ->orWhereHas('drug', function ($drug) use ($term): void {
                            $drug->where('generic_name', 'like', $term)
                                ->orWhere('brand_name', 'like', $term)
                                ->orWhere('kfa_poak_code', 'like', $term);
                        });
                });
            })
            ->when($request->filled('ed'), function ($q) use ($request, $today): void {
                $bucket = $request->string('ed')->toString();

                match ($bucket) {
                    'expired' => $q->where('expired_date', '<', $today),
                    'near6' => $q->whereBetween('expired_date', [$today, now()->addMonthsNoOverflow(6)->endOfDay()]),
                    'near12' => $q->whereBetween('expired_date', [$today, now()->addMonthsNoOverflow(12)->endOfDay()]),
                    'ok' => $q->where('expired_date', '>', now()->addMonthsNoOverflow(12)->endOfDay()),
                    default => $q,
                };
            });

        $this->applySort($query, $request, ['id', 'batch_no', 'expired_date', 'qty_on_hand_base', 'last_movement_at'], 'expired_date');

        $paginator = $query
            ->paginate($this->perPage($request))
            ->through(fn (StockLot $lot): array => $this->serialize($lot));

        return $this->paginated($paginator);
    }

    public function show(StockLot $stock_lot): JsonResponse
    {
        $this->authorize('view', $stock_lot);

        $stock_lot->load([
            'drug',
            'facility',
            'fundSource',
            'ledgerEntries' => fn ($query) => $query
                ->with('creator:id,name')
                ->orderByDesc('created_at')
                ->limit(50),
        ]);

        return $this->ok([
            'lot' => $this->serialize($stock_lot),
            'ledger' => $stock_lot->ledgerEntries
                ->map(fn (StockLedger $entry): array => [
                    'id' => (int) $entry->getKey(),
                    'doc_type' => $entry->doc_type,
                    'doc_number' => $entry->doc_number,
                    'qty_in_base' => (float) $entry->qty_in_base,
                    'qty_out_base' => (float) $entry->qty_out_base,
                    'balance_after_base' => (float) $entry->balance_after_base,
                    'reason' => $entry->reason,
                    'created_at' => Carbon::parse($entry->created_at)->toIso8601String(),
                    'created_by' => $entry->creator?->name,
                ])
                ->values()
                ->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(StockLot $lot): array
    {
        $qty = (float) $lot->qty_on_hand_base;
        $unitCost = $lot->unit_cost === null ? null : (float) $lot->unit_cost;

        return [
            'id' => (int) $lot->getKey(),
            'batch_no' => $lot->batch_no,
            'expired_date' => Carbon::parse($lot->expired_date)->toDateString(),
            'state' => $lot->state,
            'qty_on_hand_base' => $qty,
            'fund_source_id' => (int) $lot->fund_source_id,
            'unit_cost' => $unitCost,
            'stock_value' => $unitCost === null ? null : round($qty * $unitCost, 2),
            'last_movement_at' => $lot->last_movement_at === null
                ? null
                : Carbon::parse($lot->last_movement_at)->toIso8601String(),
            'facility' => $lot->facility === null ? null : [
                'id' => (int) $lot->facility->getKey(),
                'code' => $lot->facility->code,
                'name' => $lot->facility->name,
            ],
            'drug' => $lot->drug === null ? null : [
                'id' => (int) $lot->drug->getKey(),
                'generic_name' => $lot->drug->generic_name,
                'brand_name' => $lot->drug->brand_name,
                'strength' => $lot->drug->strength,
                'dosage_form' => $lot->drug->dosage_form,
                'ucum_unit' => $lot->drug->ucum_unit,
                'kfa_poak_code' => $lot->drug->kfa_poak_code,
                'min_stock_base' => (float) $lot->drug->min_stock_base,
            ],
            'fund_source' => $lot->fundSource === null ? null : [
                'id' => (int) $lot->fundSource->getKey(),
                'code' => $lot->fundSource->code,
                'name' => $lot->fundSource->name,
            ],
        ];
    }
}
