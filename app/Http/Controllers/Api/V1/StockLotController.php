<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Drug;
use App\Models\FacilityDrugSetting;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Support\FacilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Saldo stok — baca saja.
 *
 * Tiga sudut pandang:
 * - `index`   : saldo per lot (batch), default hanya lot bersaldo.
 * - `summary` : agregasi saldo per obat (jumlah batch + total stok).
 * - `drug`    : rincian batch penyusun saldo satu obat.
 *
 * Semua query melewati isolasi fasilitas. Filter `ed` memakai bucket bulanan
 * sesuai aturan ED `YYYY-MM`.
 */
class StockLotController extends ApiController
{
    /**
     * Cache pengaturan stok per (fasilitas, obat) selama satu request agar
     * `serialize()` tidak memicu query berulang.
     *
     * @var array<string, float>
     */
    private array $minStockCache = [];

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

    /**
     * Saldo agregat per obat: satu baris per obat dengan jumlah batch dan
     * total kuantitas dari seluruh lot bersaldo yang terlihat pengguna.
     */
    public function summary(Request $request): JsonResponse
    {
        $this->authorize('viewAny', StockLot::class);

        $today = now()->startOfDay();

        $query = FacilityQuery::apply(StockLot::query(), $request->user())
            ->join('drugs', 'drugs.id', '=', 'stock_lots.drug_id')
            ->leftJoin('facility_drug_settings', function ($join): void {
                $join->on('facility_drug_settings.facility_id', '=', 'stock_lots.facility_id')
                    ->on('facility_drug_settings.drug_id', '=', 'stock_lots.drug_id')
                    ->where('facility_drug_settings.is_active', true);
            })
            ->selectRaw('stock_lots.drug_id as drug_id')
            ->selectRaw('COALESCE(SUM(stock_lots.qty_on_hand_base), 0) as total_qty_base')
            ->selectRaw('COALESCE(SUM(stock_lots.qty_on_hand_base * stock_lots.unit_cost), 0) as total_value')
            ->selectRaw('COALESCE(SUM(CASE WHEN stock_lots.qty_on_hand_base > 0 THEN 1 ELSE 0 END), 0) as batch_count')
            ->selectRaw('MAX(facility_drug_settings.min_stock_base) as min_stock_base')
            ->selectRaw('drugs.generic_name as drug_generic_name')
            ->selectRaw('drugs.brand_name as drug_brand_name')
            ->selectRaw('drugs.strength as drug_strength')
            ->selectRaw('drugs.dosage_form as drug_dosage_form')
            ->selectRaw('drugs.ucum_unit as drug_ucum_unit')
            ->selectRaw('drugs.kfa_poak_code as drug_kfa_poak_code')
            ->groupBy([
                'stock_lots.drug_id',
                'drugs.generic_name',
                'drugs.brand_name',
                'drugs.strength',
                'drugs.dosage_form',
                'drugs.ucum_unit',
                'drugs.kfa_poak_code',
            ]);

        if ($request->query('has_stock', '1') !== '0') {
            $query->where('stock_lots.qty_on_hand_base', '>', 0);
        }

        $query
            ->when($request->filled('facility_id'), fn ($q) => $q->where('stock_lots.facility_id', $request->integer('facility_id')))
            ->when($request->filled('drug_id'), fn ($q) => $q->where('stock_lots.drug_id', $request->integer('drug_id')))
            ->when($request->filled('fund_source_id'), fn ($q) => $q->where('stock_lots.fund_source_id', $request->integer('fund_source_id')))
            ->when($request->filled('state'), fn ($q) => $q->where('stock_lots.state', $request->string('state')))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $q->where(function ($inner) use ($term): void {
                    $inner->where('drugs.generic_name', 'like', $term)
                        ->orWhere('drugs.brand_name', 'like', $term)
                        ->orWhere('drugs.kfa_poak_code', 'like', $term);
                });
            })
            ->when($request->filled('ed'), function ($q) use ($request, $today): void {
                $bucket = $request->string('ed')->toString();

                match ($bucket) {
                    'expired' => $q->where('stock_lots.expired_date', '<', $today),
                    'near6' => $q->whereBetween('stock_lots.expired_date', [$today, now()->addMonthsNoOverflow(6)->endOfDay()]),
                    'near12' => $q->whereBetween('stock_lots.expired_date', [$today, now()->addMonthsNoOverflow(12)->endOfDay()]),
                    'ok' => $q->where('stock_lots.expired_date', '>', now()->addMonthsNoOverflow(12)->endOfDay()),
                    default => $q,
                };
            });

        $sort = (string) $request->query('sort', 'drug');
        $direction = strtolower((string) $request->query('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $sortColumn = match ($sort) {
            'batch_count' => 'SUM(CASE WHEN stock_lots.qty_on_hand_base > 0 THEN 1 ELSE 0 END)',
            'total_qty_base' => 'SUM(stock_lots.qty_on_hand_base)',
            'total_value' => 'SUM(stock_lots.qty_on_hand_base * stock_lots.unit_cost)',
            default => 'drugs.generic_name',
        };
        $query->orderByRaw($sortColumn.' '.$direction);

        $paginator = $query
            ->paginate($this->perPage($request))
            ->through(function (StockLot $row): array {
                $drugId = (int) $row->getAttribute('drug_id');
                $minStock = (float) ($row->getAttribute('min_stock_base') ?? 0);
                $totalQty = (float) $row->getAttribute('total_qty_base');

                return [
                    'id' => $drugId,
                    'batch_count' => (int) $row->getAttribute('batch_count'),
                    'total_qty_base' => $totalQty,
                    'total_value' => (float) $row->getAttribute('total_value'),
                    'min_stock_base' => $minStock,
                    'below_minimum' => $minStock > 0 && $totalQty < $minStock,
                    'drug' => [
                        'id' => $drugId,
                        'generic_name' => $row->getAttribute('drug_generic_name'),
                        'brand_name' => $row->getAttribute('drug_brand_name'),
                        'strength' => $row->getAttribute('drug_strength'),
                        'dosage_form' => $row->getAttribute('drug_dosage_form'),
                        'ucum_unit' => $row->getAttribute('drug_ucum_unit'),
                        'kfa_poak_code' => $row->getAttribute('drug_kfa_poak_code'),
                        'min_stock_base' => $minStock,
                    ],
                ];
            });

        return $this->paginated($paginator);
    }

    /**
     * Rincian saldo satu obat: informasi obat, total, dan seluruh batch
     * penyusunnya (urut FEFO).
     */
    public function drug(Request $request, Drug $drug): JsonResponse
    {
        $this->authorize('viewAny', StockLot::class);

        $query = FacilityQuery::apply(
            StockLot::query()->with(['drug', 'facility', 'fundSource']),
            $request->user(),
        )->where('drug_id', $drug->getKey());

        if ($request->query('has_stock', '1') !== '0') {
            $query->where('qty_on_hand_base', '>', 0);
        }

        $lots = $query->orderBy('expired_date')->orderBy('batch_no')->get();

        $totalQty = (float) $lots->sum(fn (StockLot $lot): float => (float) $lot->qty_on_hand_base);
        $totalValue = (float) $lots->sum(
            fn (StockLot $lot): float => $lot->unit_cost === null ? 0.0 : (float) $lot->qty_on_hand_base * (float) $lot->unit_cost,
        );

        $facilityIds = $lots->pluck('facility_id')->unique()->values()->all();
        $minStock = $this->resolveMinStock($drug->getKey(), $facilityIds);

        return $this->ok([
            'drug' => [
                'id' => (int) $drug->getKey(),
                'generic_name' => $drug->generic_name,
                'brand_name' => $drug->brand_name,
                'strength' => $drug->strength,
                'dosage_form' => $drug->dosage_form,
                'ucum_unit' => $drug->ucum_unit,
                'kfa_poak_code' => $drug->kfa_poak_code,
                'min_stock_base' => $minStock,
            ],
            'totals' => [
                'batch_count' => $lots->count(),
                'total_qty_base' => $totalQty,
                'total_value' => round($totalValue, 2),
                'min_stock_base' => $minStock,
                'below_minimum' => $minStock > 0 && $totalQty < $minStock,
            ],
            'lots' => $lots
                ->map(fn (StockLot $lot): array => $this->serialize($lot))
                ->values()
                ->all(),
        ]);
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
                    'balance_after_base' => $entry->balance_after_base === null ? null : (float) $entry->balance_after_base,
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
                'min_stock_base' => $this->resolveMinStock((int) $lot->drug_id, [(int) $lot->facility_id]),
            ],
            'fund_source' => $lot->fundSource === null ? null : [
                'id' => (int) $lot->fundSource->getKey(),
                'code' => $lot->fundSource->code,
                'name' => $lot->fundSource->name,
            ],
        ];
    }

    /**
     * Ambang stok minimum untuk obat di satu/lebih fasilitas. Bila ada beberapa
     * fasilitas, pakai nilai terbesar (representatif untuk penanda "di bawah minimum").
     *
     * @param  array<int, int>  $facilityIds
     */
    private function resolveMinStock(int $drugId, array $facilityIds): float
    {
        $max = 0.0;

        foreach ($facilityIds as $facilityId) {
            $key = $facilityId.'|'.$drugId;

            if (! array_key_exists($key, $this->minStockCache)) {
                $value = FacilityDrugSetting::query()
                    ->where('facility_id', $facilityId)
                    ->where('drug_id', $drugId)
                    ->where('is_active', true)
                    ->value('min_stock_base');

                $this->minStockCache[$key] = $value === null ? 0.0 : (float) $value;
            }

            $max = max($max, $this->minStockCache[$key]);
        }

        return $max;
    }
}
