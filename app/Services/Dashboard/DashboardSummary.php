<?php

namespace App\Services\Dashboard;

use App\Enums\FacilityScope;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Destruction;
use App\Models\DrugReturn;
use App\Models\ForecastModel;
use App\Models\LplpoReport;
use App\Models\PurchaseOrder;
use App\Models\Receipt;
use App\Models\Rko;
use App\Models\StockInTransit;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\StockOpname;
use App\Models\StockRequest;
use App\Models\Usage;
use App\Models\User;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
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
        $approvals = $this->approvals();
        $transit = $this->transit();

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
            'approvals' => $approvals,
            'transit' => $transit,
            'alerts' => $this->alerts($stock, $approvals, $transit),
            'usage_trend' => $this->usageTrend(),
            'recent_activity' => $this->recentActivity(),
            'operational' => $this->operationalHealth(),
            'charts' => [
                'expiry' => $stock !== null,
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
            now()->format('Y-m'),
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

        $bucketDefinitions = [
            'expired' => ['query' => fn () => clone $expired, 'ed' => 'expired'],
            'lt6' => ['query' => fn () => clone $nearEd, 'ed' => 'near6'],
            'm6_12' => [
                'query' => fn () => $lots()
                    ->where('expired_date', '>', $inSixMonths)
                    ->where('expired_date', '<=', $inTwelveMonths)
                    ->where('qty_on_hand_base', '>', 0)
                    ->whereNotIn('state', ['DESTROYED', 'RETURNED']),
                'ed' => 'near12',
            ],
            'gt12' => [
                'query' => fn () => $lots()
                    ->where('expired_date', '>', $inTwelveMonths)
                    ->where('qty_on_hand_base', '>', 0)
                    ->whereNotIn('state', ['DESTROYED', 'RETURNED']),
                'ed' => 'ok',
            ],
        ];

        $expiryBuckets = array_map(
            fn (string $key, array $definition): array => [
                'key' => $key,
                'count' => $definition['query']()->count(),
                'qty' => (float) $definition['query']()
                    ->selectRaw('COALESCE(SUM(qty_on_hand_base), 0) as aggregate')
                    ->value('aggregate'),
                'url' => route('stock.index', ['ed' => $definition['ed']]),
            ],
            array_keys($bucketDefinitions),
            array_values($bucketDefinitions),
        );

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
            'near_ed_critical' => $lots()
                ->whereBetween('expired_date', [$today, now()->addDays(60)->endOfDay()])
                ->where('qty_on_hand_base', '>', 0)
                ->whereNotIn('state', ['DESTROYED', 'RETURNED'])
                ->count(),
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
                    ->select('stock_lots.facility_id', 'stock_lots.drug_id')
                    ->join('facility_drug_settings', function ($join): void {
                        $join->on('facility_drug_settings.facility_id', '=', 'stock_lots.facility_id')
                            ->on('facility_drug_settings.drug_id', '=', 'stock_lots.drug_id');
                    })
                    ->whereIn('stock_lots.facility_id', $facilityIds)
                    ->where('facility_drug_settings.is_active', true)
                    ->where('facility_drug_settings.min_stock_base', '>', 0)
                    ->groupBy('stock_lots.facility_id', 'stock_lots.drug_id', 'facility_drug_settings.min_stock_base')
                    ->havingRaw('SUM(stock_lots.qty_on_hand_base) < facility_drug_settings.min_stock_base'),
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

    /**
     * Panel peringatan gabungan: hanya item dengan hitungan > 0 yang dikirim.
     *
     * @param  array<string, mixed>|null  $stock
     * @param  array<int, array<string, mixed>>  $approvals
     * @param  array<string, int>|null  $transit
     * @return array<int, array<string, mixed>>
     */
    private function alerts(?array $stock, array $approvals, ?array $transit): array
    {
        $items = [];

        if ($stock !== null) {
            if ($stock['near_ed_critical'] > 0) {
                $items[] = ['key' => 'near_ed_critical', 'level' => 'danger', 'count' => (int) $stock['near_ed_critical'], 'url' => route('stock.index')];
            }

            if ($stock['expired'] > 0) {
                $items[] = ['key' => 'expired', 'level' => 'danger', 'count' => (int) $stock['expired'], 'url' => route('stock.index')];
            }

            if ($stock['below_minimum'] > 0) {
                $items[] = ['key' => 'below_minimum', 'level' => 'warning', 'count' => (int) $stock['below_minimum'], 'url' => route('stock.index')];
            }

            if ($stock['quarantine_lots'] > 0) {
                $items[] = ['key' => 'quarantine_lots', 'level' => 'info', 'count' => (int) $stock['quarantine_lots'], 'url' => route('stock.index')];
            }
        }

        if ($transit !== null && $transit['overdue'] > 0) {
            $items[] = ['key' => 'transit_overdue', 'level' => 'warning', 'count' => (int) $transit['overdue'], 'url' => route('stock.index')];
        }

        $pending = array_sum(array_map(fn (array $item): int => (int) $item['count'], $approvals));

        if ($pending > 0) {
            $items[] = ['key' => 'approvals_pending', 'level' => 'info', 'count' => $pending, 'url' => null];
        }

        return $items;
    }

    /**
     * Tren mutasi (masuk/keluar) dan pemakaian 6 bulan terakhir.
     *
     * Agregasi bulanan dihitung di PHP (bukan `strftime`/`DATE_FORMAT`) agar
     * portabel di SQLite maupun MySQL. Ledger hanya dibaca (append-only).
     *
     * @return array<string, mixed>|null
     */
    private function usageTrend(): ?array
    {
        if (! $this->user->can('stock.read')) {
            return null;
        }

        $months = collect(range(5, 0))
            ->map(fn (int $offset): Carbon => now()->startOfMonth()->subMonthsNoOverflow($offset));

        $buckets = $months->mapWithKeys(fn (Carbon $month): array => [
            $month->format('Y-m') => ['incoming' => 0.0, 'outgoing' => 0.0, 'usage' => 0.0],
        ])->all();

        $since = now()->startOfMonth()->subMonthsNoOverflow(5);

        $ledger = FacilityQuery::apply(
            StockLedger::query()
                ->where('created_at', '>=', $since)
                ->select(['created_at', 'qty_in_base', 'qty_out_base']),
            $this->user,
        );

        foreach ($ledger->get() as $row) {
            $key = Carbon::parse($row->created_at)->format('Y-m');

            if (! isset($buckets[$key])) {
                continue;
            }

            $buckets[$key]['incoming'] += (float) $row->qty_in_base;
            $buckets[$key]['outgoing'] += (float) $row->qty_out_base;
        }

        $usages = FacilityQuery::apply(
            Usage::query()
                ->whereNull('voided_at')
                ->whereIn('activity_type', ['prescription', 'procedure', 'outreach'])
                ->where('used_at', '>=', $since->toDateString())
                ->select(['used_at', 'qty_base']),
            $this->user,
        );

        foreach ($usages->get() as $row) {
            $key = Carbon::parse($row->used_at)->format('Y-m');

            if (! isset($buckets[$key])) {
                continue;
            }

            $buckets[$key]['usage'] += (float) $row->qty_base;
        }

        return [
            'months' => array_keys($buckets),
            'labels' => $months->map(fn (Carbon $month): string => $month->translatedFormat('M'))->all(),
            'incoming' => array_map(fn (array $row): float => round($row['incoming'], 4), array_values($buckets)),
            'outgoing' => array_map(fn (array $row): float => round($row['outgoing'], 4), array_values($buckets)),
            'usage' => array_map(fn (array $row): float => round($row['usage'], 4), array_values($buckets)),
            'has_movement' => collect($buckets)->contains(fn (array $row): bool => $row['incoming'] > 0 || $row['outgoing'] > 0 || $row['usage'] > 0),
        ];
    }

    /**
     * Aktivitas terbaru dari audit trail (8 baris).
     *
     * @return array<int, array<string, mixed>>
     */
    private function recentActivity(): array
    {
        if (! $this->user->can('audit_trail.read')) {
            return [];
        }

        $query = AuditLog::query()->with(['user:id,name']);

        FacilityQuery::apply($query, $this->user, 'facility_id');

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(fn (AuditLog $log): array => [
                'id' => (int) $log->getKey(),
                'event_group' => $log->event_group,
                'event' => $log->event,
                'group_label' => enum_label('audit_event_group', $log->event_group),
                'doc_ref' => $log->doc_ref,
                'actor_name' => $log->user?->name,
                'created_at' => Carbon::parse($log->created_at)->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    /**
     * Kesehatan operasional tahun berjalan (varians opname, fill-rate LPLPO, MAPE).
     *
     * Setiap kunci `null` bila pengguna tidak punya izin modulnya.
     *
     * @return array<string, mixed>
     */
    private function operationalHealth(): array
    {
        return [
            'opname_variance' => $this->opnameVariance(),
            'lplpo_fill_rate' => $this->lplpoFillRate(),
            'forecast_accuracy' => $this->forecastAccuracy(),
        ];
    }

    /**
     * @return array<string, float>|null
     */
    private function opnameVariance(): ?array
    {
        if (! $this->user->can('opname.read')) {
            return null;
        }

        $since = now()->startOfYear();

        $query = DB::table('stock_opname_lines')
            ->join('stock_opnames', 'stock_opnames.id', '=', 'stock_opname_lines.opname_id')
            ->where('stock_opnames.status', 'approved')
            ->where('stock_opnames.approved_at', '>=', $since)
            ->selectRaw('COALESCE(SUM(stock_opname_lines.diff_base), 0) as net')
            ->selectRaw('COALESCE(SUM(ABS(stock_opname_lines.diff_base)), 0) as absolute');

        $this->scopeRaw($query, 'stock_opnames.facility_id');

        $row = $query->first();

        return [
            'net' => (float) ($row->net ?? 0),
            'absolute' => (float) ($row->absolute ?? 0),
        ];
    }

    /**
     * @return array<string, float|null>|null
     */
    private function lplpoFillRate(): ?array
    {
        if (! $this->user->can('lplpo.read')) {
            return null;
        }

        $since = now()->startOfYear();

        $query = DB::table('lplpo_lines')
            ->join('lplpo_reports', 'lplpo_reports.id', '=', 'lplpo_lines.lplpo_report_id')
            ->where('lplpo_reports.status', 'approved')
            ->where('lplpo_reports.created_at', '>=', $since)
            ->selectRaw('COALESCE(SUM(lplpo_lines.requested_base), 0) as requested')
            ->selectRaw('COALESCE(SUM(lplpo_lines.granted_base), 0) as granted');

        $this->scopeRaw($query, 'lplpo_reports.facility_id');

        $row = $query->first();
        $requested = (float) ($row->requested ?? 0);
        $granted = (float) ($row->granted ?? 0);

        return [
            'requested' => $requested,
            'granted' => $granted,
            'rate' => $requested > 0 ? round(min(1, $granted / $requested), 4) : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function forecastAccuracy(): ?array
    {
        if (! $this->user->can('forecast.read')) {
            return null;
        }

        $query = ForecastModel::query()->where('status', 'ready');

        FacilityQuery::apply($query, $this->user);

        $row = $query->selectRaw('COUNT(*) as models, AVG(mape) as mape')->first();

        return [
            'models' => (int) ($row->models ?? 0),
            'mape' => $row->mape === null ? null : round((float) $row->mape, 2),
        ];
    }

    /**
     * Isolasi fasilitas untuk query builder mentah (DB::table) yang tidak
     * memakai model Eloquent, sehingga tidak dapat memakai `FacilityQuery`.
     */
    private function scopeRaw(QueryBuilder $query, string $column): void
    {
        $access = new FacilityAccess($this->user);

        if ($access->scope() === FacilityScope::ALL) {
            return;
        }

        $facilityIds = $access->visibleFacilityIds();

        if ($facilityIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn($column, $facilityIds);
    }
}
