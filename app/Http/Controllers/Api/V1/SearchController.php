<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FacilityScope;
use App\Models\AuditLog;
use App\Models\Bast;
use App\Models\Distribution;
use App\Models\Drug;
use App\Models\DrugReturn;
use App\Models\Facility;
use App\Models\ForecastModel;
use App\Models\FundSource;
use App\Models\LplpoReport;
use App\Models\PurchaseOrder;
use App\Models\QuarantineLot;
use App\Models\Receipt;
use App\Models\Rko;
use App\Models\StockLot;
use App\Models\StockOpname;
use App\Models\StockRequest;
use App\Models\Supplier;
use App\Models\Usage;
use App\Models\User;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Global search lintas modul untuk palette Ctrl/Cmd+K.
 *
 * Satu endpoint agregat: tiap grup hanya dimasukkan bila pengguna boleh
 * `viewAny` model tersebut, dan query atas baris ber-`facility_id` selalu
 * melewati isolasi fasilitas (pengecualian: distribusi/BAST/permintaan
 * mengikuti aturan pengirim–penerima seperti controller masing-masing).
 * Hasil per grup dibatasi 5 baris; tiap item hanya membawa label,
 * subtitle, dan URL halaman tujuan (navigasi saja, tanpa aksi).
 */
class SearchController extends ApiController
{
    private const int GROUP_LIMIT = 5;

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'type' => ['sometimes', 'nullable', 'string', 'max:32'],
        ]);

        $term = trim((string) $validated['q']);
        $onlyType = $validated['type'] ?? null;
        $user = $request->user();

        $groups = [];

        foreach ($this->definitions() as $definition) {
            if ($onlyType !== null && $definition['type'] !== $onlyType) {
                continue;
            }

            if (! Gate::allows('viewAny', $definition['model'])) {
                continue;
            }

            $items = $this->runGroup($definition, $user, $term);

            if ($items !== []) {
                $groups[] = ['type' => $definition['type'], 'items' => $items];
            }
        }

        return $this->ok(['groups' => $groups]);
    }

    /**
     * @param  array{type: string, model: class-string<Model>, with: array<int, string>, query: Closure(Builder<Model>, string, User): Builder<Model>, label: Closure(Model): string, subtitle: Closure(Model): ?string, url: Closure(Model): ?string}  $definition
     * @return array<int, array{id: int, label: string, subtitle: ?string, url: ?string}>
     */
    private function runGroup(array $definition, User $user, string $term): array
    {
        $modelClass = $definition['model'];

        /** @var Builder<Model> $query */
        $query = $modelClass::query()->with($definition['with']);
        $query = ($definition['query'])($query, $term, $user);

        return $query->orderByDesc('id')
            ->limit(self::GROUP_LIMIT)
            ->get()
            ->map(fn (Model $row): array => [
                'id' => (int) $row->getKey(),
                'label' => ($definition['label'])($row),
                'subtitle' => ($definition['subtitle'])($row),
                'url' => ($definition['url'])($row),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{type: string, model: class-string<Model>, with: array<int, string>, query: Closure(Builder<Model>, string, User): Builder<Model>, label: Closure(Model): string, subtitle: Closure(Model): ?string, url: Closure(Model): ?string}>
     */
    private function definitions(): array
    {
        return [
            [
                'type' => 'drugs',
                'model' => Drug::class,
                'with' => [],
                'query' => fn (Builder $q, string $term, User $u): Builder => $q->where(fn (Builder $inner) => $inner
                    ->where('generic_name', 'like', $this->like($term))
                    ->orWhere('brand_name', 'like', $this->like($term))
                    ->orWhere('kfa_poak_code', 'like', $this->like($term))),
                'label' => fn (Model $m): string => trim(((string) $this->attr($m, 'generic_name')).' '.((string) $this->attr($m, 'brand_name'))),
                'subtitle' => fn (Model $m): ?string => $this->join(['strength' => $this->attr($m, 'strength'), 'dosage_form' => $this->attr($m, 'dosage_form'), 'ucum_unit' => $this->attr($m, 'ucum_unit')]),
                'url' => fn (Model $m) => route('stock.drug', $m),
            ],
            [
                'type' => 'facilities',
                'model' => Facility::class,
                'with' => [],
                'query' => fn (Builder $q, string $term, User $u): Builder => $q->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $this->like($term))
                    ->orWhere('code', 'like', $this->like($term))),
                'label' => fn (Model $m): string => (string) $this->attr($m, 'name'),
                'subtitle' => fn (Model $m): ?string => $this->join(['code' => $this->attr($m, 'code'), 'type' => $this->attr($m, 'type')]),
                'url' => fn (Model $m) => route('master.facilities'),
            ],
            [
                'type' => 'suppliers',
                'model' => Supplier::class,
                'with' => [],
                'query' => fn (Builder $q, string $term, User $u): Builder => $q->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $this->like($term))
                    ->orWhere('pbf_license_no', 'like', $this->like($term))),
                'label' => fn (Model $m): string => (string) $this->attr($m, 'name'),
                'subtitle' => fn (Model $m): ?string => $this->join(['pbf_license_no' => $this->attr($m, 'pbf_license_no')]),
                'url' => fn (Model $m) => route('master.suppliers'),
            ],
            [
                'type' => 'fund_sources',
                'model' => FundSource::class,
                'with' => [],
                'query' => fn (Builder $q, string $term, User $u): Builder => $q->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $this->like($term))
                    ->orWhere('code', 'like', $this->like($term))),
                'label' => fn (Model $m): string => (string) $this->attr($m, 'name'),
                'subtitle' => fn (Model $m): ?string => $this->join(['code' => $this->attr($m, 'code')]),
                'url' => fn (Model $m) => route('master.fund-sources'),
            ],
            [
                'type' => 'stock_lots',
                'model' => StockLot::class,
                'with' => ['drug:id,generic_name,brand_name', 'facility:id,code,name'],
                'query' => function (Builder $q, string $term, User $u): Builder {
                    $q = FacilityQuery::apply($q, $u);

                    return $q->where(function (Builder $inner) use ($term): void {
                        $inner->where('batch_no', 'like', $this->like($term))
                            ->orWhereHas('drug', fn (Builder $drug) => $drug
                                ->where('generic_name', 'like', $this->like($term))
                                ->orWhere('brand_name', 'like', $this->like($term)));
                    });
                },
                'label' => fn (Model $m): string => 'Batch '.((string) $this->attr($m, 'batch_no')),
                'subtitle' => fn (Model $m): ?string => $this->join([
                    'drug' => $this->relAttr($m, 'drug', 'generic_name'),
                    'facility' => $this->relAttr($m, 'facility', 'name'),
                    'expired_date' => $this->attr($m, 'expired_date') !== null ? Carbon::parse($this->attr($m, 'expired_date'))->toDateString() : null,
                ]),
                'url' => fn (Model $m) => route('stock.show', $m),
            ],
            [
                'type' => 'purchase_orders',
                'model' => PurchaseOrder::class,
                'with' => ['facility:id,code,name'],
                'query' => function (Builder $q, string $term, User $u): Builder {
                    return FacilityQuery::apply($q, $u)->where(fn (Builder $inner) => $inner
                        ->where('po_number', 'like', $this->like($term))
                        ->orWhere('external_sp_no', 'like', $this->like($term)));
                },
                'label' => fn (Model $m): string => (string) $this->attr($m, 'po_number'),
                'subtitle' => fn (Model $m): ?string => $this->join(['status' => $this->attr($m, 'status'), 'facility' => $this->relAttr($m, 'facility', 'name')]),
                'url' => fn (Model $m) => route('procurement.purchase-orders.show', $m),
            ],
            [
                'type' => 'receipts',
                'model' => Receipt::class,
                'with' => ['facility:id,code,name'],
                'query' => function (Builder $q, string $term, User $u): Builder {
                    return FacilityQuery::apply($q, $u)->where(fn (Builder $inner) => $inner
                        ->where('receipt_number', 'like', $this->like($term))
                        ->orWhere('invoice_no', 'like', $this->like($term)));
                },
                'label' => fn (Model $m): string => (string) $this->attr($m, 'receipt_number'),
                'subtitle' => fn (Model $m): ?string => $this->join(['status' => $this->attr($m, 'status'), 'facility' => $this->relAttr($m, 'facility', 'name')]),
                'url' => fn (Model $m) => route('procurement.receipts.show', $m),
            ],
            [
                'type' => 'stock_requests',
                'model' => StockRequest::class,
                'with' => ['facility:id,code,name'],
                'query' => function (Builder $q, string $term, User $u): Builder {
                    $q->where('request_number', 'like', $this->like($term));
                    $this->applyVisibleScope($q, $u, ['facility_id', 'parent_facility_id']);

                    return $q;
                },
                'label' => fn (Model $m): string => (string) $this->attr($m, 'request_number'),
                'subtitle' => fn (Model $m): ?string => $this->join(['status' => $this->attr($m, 'status'), 'facility' => $this->relAttr($m, 'facility', 'name')]),
                'url' => fn (Model $m) => route('distribution.requests.show', $m),
            ],
            [
                'type' => 'distributions',
                'model' => Distribution::class,
                'with' => ['fromFacility:id,code,name', 'toFacility:id,code,name'],
                'query' => function (Builder $q, string $term, User $u): Builder {
                    $q->where('sbbk_number', 'like', $this->like($term));
                    $this->applyVisibleScope($q, $u, ['from_facility_id', 'to_facility_id']);

                    return $q;
                },
                'label' => fn (Model $m): string => (string) $this->attr($m, 'sbbk_number'),
                'subtitle' => fn (Model $m): ?string => $this->join([
                    'status' => $this->attr($m, 'status'),
                    'to' => $this->relAttr($m, 'toFacility', 'name'),
                ]),
                'url' => fn (Model $m) => route('distribution.sbbk.show', $m),
            ],
            [
                'type' => 'bast',
                'model' => Bast::class,
                'with' => ['distribution:id,from_facility_id,to_facility_id', 'distribution.toFacility:id,code,name'],
                'query' => function (Builder $q, string $term, User $u): Builder {
                    $q->where('bast_number', 'like', $this->like($term));

                    $access = new FacilityAccess($u);

                    if ($access->scope() !== FacilityScope::ALL) {
                        $visible = $access->visibleFacilityIds();
                        $q->whereHas('distribution', fn (Builder $inner) => $inner
                            ->whereIn('to_facility_id', $visible)
                            ->orWhereIn('from_facility_id', $visible));
                    }

                    return $q;
                },
                'label' => fn (Model $m): string => (string) $this->attr($m, 'bast_number'),
                'subtitle' => fn (Model $m): ?string => $this->join([
                    'facility' => $this->relAttr($this->rel($m, 'distribution'), 'toFacility', 'name'),
                    'received_at' => $this->attr($m, 'received_at') !== null ? Carbon::parse($this->attr($m, 'received_at'))->toDateString() : null,
                ]),
                'url' => fn (Model $m) => route('distribution.bast.show', $m),
            ],
            [
                'type' => 'usages',
                'model' => Usage::class,
                'with' => ['drug:id,generic_name,brand_name', 'facility:id,code,name'],
                'query' => function (Builder $q, string $term, User $u): Builder {
                    return FacilityQuery::apply($q, $u)->where(function (Builder $inner) use ($term): void {
                        $inner->where('activity_type', 'like', $this->like($term))
                            ->orWhereHas('drug', fn (Builder $drug) => $drug
                                ->where('generic_name', 'like', $this->like($term))
                                ->orWhere('brand_name', 'like', $this->like($term)));
                    });
                },
                'label' => fn (Model $m): string => ($this->relAttr($m, 'drug', 'generic_name') ?? 'Pemakaian').' #'.((string) $m->getKey()),
                'subtitle' => fn (Model $m): ?string => $this->join([
                    'facility' => $this->relAttr($m, 'facility', 'name'),
                    'used_at' => $this->attr($m, 'used_at') !== null ? Carbon::parse($this->attr($m, 'used_at'))->toDateString() : null,
                ]),
                'url' => fn (Model $m) => route('inventory.usages.show', $m),
            ],
            [
                'type' => 'stock_opnames',
                'model' => StockOpname::class,
                'with' => ['facility:id,code,name'],
                'query' => function (Builder $q, string $term, User $u): Builder {
                    return FacilityQuery::apply($q, $u)->whereHas('facility', fn (Builder $facility) => $facility
                        ->where('name', 'like', $this->like($term))
                        ->orWhere('code', 'like', $this->like($term)));
                },
                'label' => fn (Model $m): string => 'Opname '.($this->attr($m, 'period') !== null ? Carbon::parse($this->attr($m, 'period'))->format('Y-m') : '#'.((string) $m->getKey())),
                'subtitle' => fn (Model $m): ?string => $this->join(['status' => $this->attr($m, 'status'), 'facility' => $this->relAttr($m, 'facility', 'name')]),
                'url' => fn (Model $m) => route('inventory.opnames.show', $m),
            ],
            [
                'type' => 'lplpo_reports',
                'model' => LplpoReport::class,
                'with' => ['facility:id,code,name'],
                'query' => function (Builder $q, string $term, User $u): Builder {
                    return FacilityQuery::apply($q, $u)->whereHas('facility', fn (Builder $facility) => $facility
                        ->where('name', 'like', $this->like($term))
                        ->orWhere('code', 'like', $this->like($term)));
                },
                'label' => fn (Model $m): string => 'LPLPO '.($this->attr($m, 'period_month') !== null ? Carbon::parse($this->attr($m, 'period_month'))->format('Y-m') : '#'.((string) $m->getKey())),
                'subtitle' => fn (Model $m): ?string => $this->join(['status' => $this->attr($m, 'status'), 'facility' => $this->relAttr($m, 'facility', 'name')]),
                'url' => fn (Model $m) => route('planning.lplpo.show', $m),
            ],
            [
                'type' => 'rkos',
                'model' => Rko::class,
                'with' => ['facility:id,code,name'],
                'query' => function (Builder $q, string $term, User $u): Builder {
                    return FacilityQuery::apply($q, $u)->whereHas('facility', fn (Builder $facility) => $facility
                        ->where('name', 'like', $this->like($term))
                        ->orWhere('code', 'like', $this->like($term)));
                },
                'label' => fn (Model $m): string => 'RKO #'.((string) $m->getKey()),
                'subtitle' => fn (Model $m): ?string => $this->join(['status' => $this->attr($m, 'status'), 'facility' => $this->relAttr($m, 'facility', 'name')]),
                'url' => fn (Model $m) => route('planning.rko.show', $m),
            ],
            [
                'type' => 'forecast_models',
                'model' => ForecastModel::class,
                'with' => ['drug:id,generic_name,brand_name', 'facility:id,code,name'],
                'query' => function (Builder $q, string $term, User $u): Builder {
                    return FacilityQuery::apply($q, $u)->whereHas('drug', fn (Builder $drug) => $drug
                        ->where('generic_name', 'like', $this->like($term))
                        ->orWhere('brand_name', 'like', $this->like($term)));
                },
                'label' => fn (Model $m): string => (string) ($this->relAttr($m, 'drug', 'generic_name') ?? 'Model ANN'),
                'subtitle' => fn (Model $m): ?string => $this->join([
                    'version' => 'v'.((string) $this->attr($m, 'model_version')),
                    'status' => $this->attr($m, 'status'),
                    'facility' => $this->relAttr($m, 'facility', 'name'),
                ]),
                'url' => fn (Model $m) => route('planning.forecast.show', $m),
            ],
            [
                'type' => 'quarantine_lots',
                'model' => QuarantineLot::class,
                'with' => ['facility:id,code,name'],
                'query' => function (Builder $q, string $term, User $u): Builder {
                    return FacilityQuery::apply($q, $u)->where(fn (Builder $inner) => $inner
                        ->where('label_code', 'like', $this->like($term))
                        ->orWhere('reason', 'like', $this->like($term)));
                },
                'label' => fn (Model $m): string => (string) $this->attr($m, 'label_code'),
                'subtitle' => fn (Model $m): ?string => $this->join(['reason' => $this->attr($m, 'reason'), 'facility' => $this->relAttr($m, 'facility', 'name')]),
                'url' => fn (Model $m) => $this->attr($m, 'stock_lot_id') !== null ? route('stock.show', (int) $this->attr($m, 'stock_lot_id')) : null,
            ],
            [
                'type' => 'returns',
                'model' => DrugReturn::class,
                'with' => ['facility:id,code,name'],
                'query' => function (Builder $q, string $term, User $u): Builder {
                    return FacilityQuery::apply($q, $u)->where(fn (Builder $inner) => $inner
                        ->where('ttrb_no', 'like', $this->like($term))
                        ->orWhere('rma_no', 'like', $this->like($term)));
                },
                'label' => fn (Model $m): string => (string) $this->attr($m, 'ttrb_no'),
                'subtitle' => fn (Model $m): ?string => $this->join(['status' => $this->attr($m, 'status'), 'facility' => $this->relAttr($m, 'facility', 'name')]),
                'url' => fn (Model $m) => $this->attr($m, 'stock_lot_id') !== null ? route('stock.show', (int) $this->attr($m, 'stock_lot_id')) : null,
            ],
            [
                'type' => 'users',
                'model' => User::class,
                'with' => ['facility:id,code,name'],
                'query' => fn (Builder $q, string $term, User $u): Builder => $q->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $this->like($term))
                    ->orWhere('email', 'like', $this->like($term))),
                'label' => fn (Model $m): string => (string) $this->attr($m, 'name'),
                'subtitle' => fn (Model $m): ?string => $this->join(['email' => $this->attr($m, 'email'), 'facility' => $this->relAttr($m, 'facility', 'name')]),
                'url' => fn (Model $m) => route('administration.users.index'),
            ],
            [
                'type' => 'audit_logs',
                'model' => AuditLog::class,
                'with' => ['facility:id,code,name'],
                'query' => function (Builder $q, string $term, User $u): Builder {
                    return FacilityQuery::apply($q, $u)->where(fn (Builder $inner) => $inner
                        ->where('event', 'like', $this->like($term))
                        ->orWhere('doc_ref', 'like', $this->like($term)));
                },
                'label' => fn (Model $m): string => (string) $this->attr($m, 'event'),
                'subtitle' => fn (Model $m): ?string => $this->join([
                    'doc_ref' => $this->attr($m, 'doc_ref'),
                    'facility' => $this->relAttr($m, 'facility', 'name'),
                    'created_at' => $this->attr($m, 'created_at') !== null ? Carbon::parse($this->attr($m, 'created_at'))->toDateString() : null,
                ]),
                'url' => fn (Model $m) => route('administration.audit.show', $m),
            ],
        ];
    }

    /**
     * Scope multi-kolom untuk dokumen pengirim–penerima (SBBK, permintaan):
     * terlihat bila salah satu kolom fasilitasnya ada pada fasilitas yang
     * boleh dilihat pengguna.
     *
     * @param  Builder<Model>  $query
     * @param  array<int, string>  $columns
     */
    private function applyVisibleScope(Builder $query, User $user, array $columns): void
    {
        $access = new FacilityAccess($user);

        if ($access->scope() === FacilityScope::ALL) {
            return;
        }

        $visible = $access->visibleFacilityIds();

        $query->where(function (Builder $inner) use ($columns, $visible): void {
            foreach ($columns as $index => $column) {
                $condition = $index === 0 ? 'whereIn' : 'orWhereIn';
                $inner->{$condition}($column, $visible);
            }
        });
    }

    private function attr(Model $model, string $key): mixed
    {
        return $model->getAttribute($key);
    }

    private function rel(Model $model, string $name): ?Model
    {
        $value = $model->getRelationValue($name);

        return $value instanceof Model ? $value : null;
    }

    private function relAttr(?Model $model, string $relation, string $key): ?string
    {
        if ($model === null) {
            return null;
        }

        $related = $this->rel($model, $relation);

        if ($related === null) {
            return null;
        }

        $value = $related->getAttribute($key);

        return $value === null ? null : (string) $value;
    }

    private function like(string $term): string
    {
        return '%'.$term.'%';
    }

    /**
     * @param  array<string, mixed>  $parts
     */
    private function join(array $parts): ?string
    {
        $values = array_values(array_filter(
            array_map(fn (mixed $value): ?string => $value === null || trim((string) $value) === '' ? null : trim((string) $value), $parts),
        ));

        return $values === [] ? null : implode(' · ', $values);
    }
}
