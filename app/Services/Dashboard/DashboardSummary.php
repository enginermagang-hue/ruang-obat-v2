<?php

namespace App\Services\Dashboard;

use App\Models\Budget;
use App\Models\Destruction;
use App\Models\DrugReturn;
use App\Models\LplpoReport;
use App\Models\PurchaseOrder;
use App\Models\Receipt;
use App\Models\Rko;
use App\Models\StockInTransit;
use App\Models\StockLot;
use App\Models\StockOpname;
use App\Models\StockRequest;
use App\Models\User;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan dashboard yang sadar peran & fasilitas.
 *
 * Setiap bagian hanya dihitung bila pengguna punya izin modulnya, dan semua
 * query stok/dokumen tetap melewati isolasi fasilitas. Hasil di-cache singkat
 * (5 menit) dengan kunci fasilitas + peran + izin agar Pustu tetap ringan.
 */
final class DashboardSummary
{
    private const CACHE_MINUTES = 5;

    public function __construct(private readonly User $user) {}

    /**
     * @return array<string, mixed>
     */
    public function build(): array
    {
        return Cache::remember(
            $this->cacheKey(),
            now()->addMinutes(self::CACHE_MINUTES),
            fn (): array => $this->payload(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $facility = $this->user->facility;
        $stock = $this->stock();

        return [
            'generated_at' => now()->toIso8601String(),
            'facility' => $facility === null ? null : [
                'id' => (int) $facility->getKey(),
                'code' => $facility->code,
                'name' => $facility->name,
                'type' => $facility->type,
                'type_label' => enum_label('facility_type', $facility->type),
                'children_count' => $facility->children()->count(),
            ],
            'stock' => $stock,
            'budgets' => $this->budgets(),
            'approvals' => $this->approvals(),
            'transit' => $this->transit(),
            'charts' => [
                'expiry' => $stock !== null && $facility !== null && $facility->type !== 'PUSTU',
            ],
        ];
    }

    private function cacheKey(): string
    {
        $roles = $this->user->getRoleNames()->sort()->values()->implode(',');
        $permissions = $this->user->getAllPermissions()->pluck('name')->sort()->values()->implode(',');

        return 'dashboard:summary:'.sha1(implode('|', [
            (string) ($this->user->facility_id ?? 'none'),
            $roles,
            $permissions,
            (string) now()->year,
        ]));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function stock(): ?array
    {
        if (! $this->user->can('stock.read')) {
            return null;
        }

        $today = now()->startOfDay();
        $inSixMonths = now()->addMonthsNoOverflow(6)->endOfDay();
        $inTwelveMonths = now()->addMonthsNoOverflow(12)->endOfDay();

        $lots = fn (): Builder => FacilityQuery::apply(StockLot::query(), $this->user);

        $expired = $lots()
            ->where('expired_date', '<', $today)
            ->where('qty_on_hand_base', '>', 0)
            ->whereNotIn('state', ['DESTROYED', 'RETURNED']);

        $nearEd = $lots()
            ->whereBetween('expired_date', [$today, $inSixMonths])
            ->where('qty_on_hand_base', '>', 0)
            ->whereNotIn('state', ['DESTROYED', 'RETURNED']);

        $expiryBuckets = [
            'expired' => (clone $expired)->count(),
            'lt6' => (clone $nearEd)->count(),
            'm6_12' => $lots()
                ->where('expired_date', '>', $inSixMonths)
                ->where('expired_date', '<=', $inTwelveMonths)
                ->where('qty_on_hand_base', '>', 0)
                ->whereNotIn('state', ['DESTROYED', 'RETURNED'])
                ->count(),
            'gt12' => $lots()
                ->where('expired_date', '>', $inTwelveMonths)
                ->where('qty_on_hand_base', '>', 0)
                ->whereNotIn('state', ['DESTROYED', 'RETURNED'])
                ->count(),
        ];

        $topNearEd = $lots()
            ->with(['drug:id,generic_name,strength,dosage_form,ucum_unit'])
            ->whereBetween('expired_date', [$today, $inTwelveMonths])
            ->where('qty_on_hand_base', '>', 0)
            ->whereNotIn('state', ['DESTROYED', 'RETURNED'])
            ->orderBy('expired_date')
            ->limit(5)
            ->get()
            ->map(function (StockLot $lot) use ($today): array {
                $expired = Carbon::parse($lot->expired_date);

                return [
                    'id' => (int) $lot->getKey(),
                    'drug_name' => $lot->drug?->generic_name,
                    'strength' => $lot->drug?->strength,
                    'unit' => $lot->drug?->ucum_unit,
                    'batch_no' => $lot->batch_no,
                    'expired_date' => $expired->toDateString(),
                    'days_to_expiry' => (int) $today->diffInDays($expired->startOfDay(), false),
                    'qty_on_hand_base' => (float) $lot->qty_on_hand_base,
                ];
            })
            ->all();

        return [
            'total_lots' => $lots()->where('qty_on_hand_base', '>', 0)->count(),
            'total_drugs' => $lots()->where('qty_on_hand_base', '>', 0)->distinct()->count('drug_id'),
            'stock_value' => (float) $lots()
                ->where('qty_on_hand_base', '>', 0)
                ->selectRaw('COALESCE(SUM(qty_on_hand_base * unit_cost), 0) as aggregate')
                ->value('aggregate'),
            'near_ed' => (clone $nearEd)->count(),
            'expired' => (clone $expired)->count(),
            'quarantine_lots' => $lots()
                ->where('state', 'QUARANTINE')
                ->where('qty_on_hand_base', '>', 0)
                ->count(),
            'dead_stock' => $lots()
                ->where('qty_on_hand_base', '>', 0)
                ->whereNotNull('last_movement_at')
                ->where('last_movement_at', '<', now()->subDays(90))
                ->count(),
            'below_minimum' => $this->drugsBelowMinimum(),
            'expiry_buckets' => $expiryBuckets,
            'top_near_ed' => $topNearEd,
        ];
    }

    private function drugsBelowMinimum(): int
    {
        $access = new FacilityAccess($this->user);
        $facilityIds = $access->visibleFacilityIds();

        if ($facilityIds === []) {
            return 0;
        }

        return DB::query()
            ->fromSub(
                DB::table('stock_lots')
                    ->select('stock_lots.drug_id')
                    ->join('drugs', 'drugs.id', '=', 'stock_lots.drug_id')
                    ->whereIn('stock_lots.facility_id', $facilityIds)
                    ->where('drugs.min_stock_base', '>', 0)
                    ->groupBy('stock_lots.drug_id', 'drugs.min_stock_base')
                    ->havingRaw('SUM(stock_lots.qty_on_hand_base) < drugs.min_stock_base'),
                'below_minimum',
            )
            ->count();
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    private function budgets(): ?array
    {
        if (! $this->user->can('budget.read')) {
            return null;
        }

        $query = Budget::query()
            ->with(['fundSource:id,code,name'])
            ->where('year', (int) now()->year);

        FacilityQuery::apply($query, $this->user);

        return $query
            ->orderBy('fund_source_id')
            ->get()
            ->map(fn (Budget $budget): array => [
                'id' => (int) $budget->getKey(),
                'fund_source' => $budget->fundSource?->name,
                'fund_source_code' => $budget->fundSource?->code,
                'year' => (int) $budget->year,
                'pagu' => (float) $budget->pagu,
                'committed' => (float) $budget->committed,
                'actual' => (float) $budget->actual,
                'remaining' => (float) $budget->pagu - (float) $budget->committed,
            ])
            ->all();
    }

    /**
     * Antrean dokumen yang menunggu tindakan pengguna (dinilai dari izin).
     *
     * @return array<int, array<string, mixed>>
     */
    private function approvals(): array
    {
        $definitions = [
            ['key' => 'purchase_order', 'model' => PurchaseOrder::class, 'status' => 'submitted', 'permission' => 'purchase_order.approve'],
            ['key' => 'receipt', 'model' => Receipt::class, 'status' => 'draft', 'permission' => 'receipt.verify'],
            ['key' => 'stock_request', 'model' => StockRequest::class, 'status' => 'submitted', 'permission' => 'stock_request.approve'],
            ['key' => 'opname', 'model' => StockOpname::class, 'status' => 'pending', 'permission' => 'opname.approve'],
            ['key' => 'lplpo', 'model' => LplpoReport::class, 'status' => 'submitted', 'permission' => 'lplpo.approve'],
            ['key' => 'rko', 'model' => Rko::class, 'status' => 'submitted', 'permission' => 'rko.verify'],
            ['key' => 'return', 'model' => DrugReturn::class, 'status' => 'draft', 'permission' => 'return.approve'],
            ['key' => 'destruction', 'model' => Destruction::class, 'status' => 'draft', 'permission' => 'destruction.approve'],
        ];

        $items = [];

        foreach ($definitions as $definition) {
            if (! $this->user->can($definition['permission'])) {
                continue;
            }

            /** @var class-string<Model> $model */
            $model = $definition['model'];
            $query = $model::query()->where('status', $definition['status']);
            FacilityQuery::apply($query, $this->user);

            $count = $query->count();

            if ($count === 0) {
                continue;
            }

            $items[] = [
                'key' => $definition['key'],
                'count' => $count,
            ];
        }

        return $items;
    }

    /**
     * @return array<string, int>|null
     */
    private function transit(): ?array
    {
        if (! $this->user->can('distribution.read')) {
            return null;
        }

        $query = StockInTransit::query()
            ->where('status', 'in_transit')
            ->whereNull('received_at');

        FacilityQuery::apply($query, $this->user, 'to_facility_id');

        return [
            'open' => (clone $query)->count(),
            'overdue' => (clone $query)->where('days_in_transit', '>', 7)->count(),
        ];
    }
}
