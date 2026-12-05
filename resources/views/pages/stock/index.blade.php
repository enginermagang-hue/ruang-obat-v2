@extends('layouts.app')

@section('title', __('stock.index.title'))

@section('content')
    @php
        $stock = $summary['stock'];
        $facility = $summary['facility'];

        $columns = [
            [
                'key' => 'drug.brand_name',
                'label' => __('stock.index.columns.drug'),
                'format' => 'stacked',
                'fallbackKey' => 'drug.generic_name',
                'secondaryKey' => 'drug.generic_name',
                'sortable' => true,
            ],
            ['key' => 'drug.kfa_poak_code', 'label' => __('stock.index.columns.kfa'), 'format' => 'mono', 'hideOnMobile' => true],
            ['key' => 'batch_count', 'label' => __('stock.index.columns.batch_count'), 'format' => 'qty', 'align' => 'right', 'sortable' => true],
            ['key' => 'total_qty_base', 'label' => __('stock.index.columns.total_qty'), 'format' => 'qty_unit', 'unitKey' => 'drug.ucum_unit', 'align' => 'right', 'sortable' => true],
            ['key' => 'total_value', 'label' => __('stock.index.columns.value'), 'format' => 'currency', 'align' => 'right', 'hideOnMobile' => true, 'sortable' => true],
            [
                'key' => 'actions',
                'label' => __('common.fields.actions'),
                'format' => 'actions',
                'align' => 'right',
                'actions' => [
                    ['action' => 'detail', 'icon' => 'eye', 'label' => __('stock.index.columns.detail'), 'variant' => 'primary'],
                ],
            ],
        ];

        $filters = [
            [
                'key' => 'state',
                'label' => __('common.fields.status'),
                'options' => [
                    ['value' => '', 'label' => __('common.filters.all_status')],
                    ['value' => 'AVAILABLE', 'label' => enum_label('lot_state', 'AVAILABLE')],
                    ['value' => 'QUARANTINE', 'label' => enum_label('lot_state', 'QUARANTINE')],
                    ['value' => 'IN_TRANSIT', 'label' => enum_label('lot_state', 'IN_TRANSIT')],
                ],
            ],
            [
                'key' => 'ed',
                'label' => __('stock.index.columns.ed'),
                'default' => $defaultEd,
                'options' => [
                    ['value' => '', 'label' => __('stock.index.filters.ed_all')],
                    ['value' => 'expired', 'label' => __('stock.index.filters.expired')],
                    ['value' => 'near6', 'label' => __('stock.index.filters.near6')],
                    ['value' => 'near12', 'label' => __('stock.index.filters.near12')],
                    ['value' => 'ok', 'label' => __('stock.index.filters.ok')],
                ],
            ],
        ];

        $filters[] = [
            'key' => 'fund_source_id',
            'label' => __('stock.index.columns.fund_source'),
            'placeholder' => __('stock.index.filters.all_fund_sources'),
            'search' => true,
            'wrapperClass' => 'w-full sm:w-60',
            'config' => [
                'apiUrl' => '/api/v1/fund-sources',
                'apiQuery' => 'sort=name&direction=asc',
                'apiSearchQueryKey' => 'q',
                'searchPlaceholder' => __('stock.index.filters.search_fund_sources'),
                'apiDataPart' => 'data',
                'apiTotalPath' => 'meta.total',
                'apiFieldsMap' => [
                    'id' => 'id',
                    'val' => 'id',
                    'title' => 'name',
                    'page' => 'page',
                    'limit' => 'per_page',
                ],
                'apiLoadMore' => [
                    'perPage' => 20,
                    'scrollThreshold' => 80,
                ],
                'dropdownClasses' => 'z-[110] max-h-72 w-80 overflow-auto rounded-lg border border-slate-200 bg-white p-1 shadow-lg',
            ],
        ];

        if ($canFilterFacility) {
            array_unshift($filters, [
                'key' => 'facility_id',
                'label' => __('common.fields.facility'),
                'placeholder' => __('stock.index.filters.all_facility'),
                'search' => true,
                'wrapperClass' => 'w-full sm:w-60',
                'config' => [
                    'apiUrl' => '/api/v1/facilities',
                    'apiQuery' => 'is_active=1&sort=name&direction=asc',
                    'apiSearchQueryKey' => 'q',
                    'searchPlaceholder' => __('stock.index.filters.search_facility'),
                    'apiDataPart' => 'data',
                    'apiTotalPath' => 'meta.total',
                    'apiFieldsMap' => [
                        'id' => 'id',
                        'val' => 'id',
                        'title' => 'name',
                        'page' => 'page',
                        'limit' => 'per_page',
                    ],
                    'apiLoadMore' => [
                        'perPage' => 20,
                        'scrollThreshold' => 80,
                    ],
                    'dropdownClasses' => 'z-[110] max-h-72 w-80 overflow-auto rounded-lg border border-slate-200 bg-white p-1 shadow-lg',
                ],
            ]);
        }

        $highlight = $stock === null ? [] : [
            ['label' => __('dashboard.stats.stock_drugs'), 'value' => number_format($stock['total_drugs'], 0, ',', '.'), 'hint' => __('stock.index.highlight.lot_count', ['count' => number_format($stock['total_lots'], 0, ',', '.')]), 'accent' => 'border-l-emerald-500'],
            ['label' => __('dashboard.stats.near_ed'), 'value' => number_format($stock['near_ed'], 0, ',', '.'), 'hint' => __('stock.index.highlight.prioritize_fefo'), 'tone' => $stock['near_ed'] > 0 ? 'text-amber-700' : null, 'accent' => 'border-l-amber-500'],
            ['label' => __('dashboard.stats.expired'), 'value' => number_format($stock['expired'], 0, ',', '.'), 'hint' => __('stock.index.highlight.past_ed'), 'tone' => $stock['expired'] > 0 ? 'text-red-700' : null, 'accent' => 'border-l-red-500'],
            ['label' => __('dashboard.stats.below_minimum'), 'value' => number_format($stock['below_minimum'], 0, ',', '.'), 'hint' => __('stock.index.highlight.below_minimum'), 'tone' => $stock['below_minimum'] > 0 ? 'text-amber-700' : null, 'accent' => 'border-l-sky-500'],
        ];
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="if ($event.detail.action === 'detail') window.location.assign('{{ url('/stok/obat') }}/' + $event.detail.row.id)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('stock.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('stock.index.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('stock.index.description_prefix') }}
                    <span class="font-medium text-slate-700">{{ $facility['name'] ?? __('stock.index.facility_fallback') }}</span>.
                    {{ __('stock.index.description_suffix') }}
                </p>
            </div>
            <a
                href="{{ route('dashboard') }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-3 text-sm font-medium text-slate-600 shadow-xs transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
            >
                <x-icon name="chart" class="size-4" />
                {{ __('stock.index.dashboard_link') }}
            </a>
        </div>

        @if ($highlight !== [])
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($highlight as $card)
                    <div class="rounded-xl border border-slate-200 border-l-4 {{ $card['accent'] }} bg-white p-4 shadow-xs">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ $card['label'] }}</p>
                        <p class="mt-2 text-2xl font-semibold tracking-tight {{ $card['tone'] ?? 'text-slate-900' }}">{{ $card['value'] }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $card['hint'] }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        <x-data-table
            endpoint="/api/v1/stock-summary"
            :columns="$columns"
            :filters="$filters"
            :mobile-card="[
                'titleKey' => 'drug.brand_name',
                'fallbackKey' => 'drug.generic_name',
                'secondaryKey' => 'drug.generic_name',
                'subtitleKeys' => ['drug.generic_name', 'drug.strength', 'drug.dosage_form'],
                'quantityKey' => 'total_qty_base',
                'unitKey' => 'drug.ucum_unit',
                'batchCountKey' => 'batch_count',
                'valueKey' => 'total_value',
                'belowMinimumKey' => 'below_minimum',
                'actionLabel' => __('stock.index.columns.detail'),
                'quantityLabel' => __('stock.index.columns.total_qty'),
                'batchCountLabel' => __('stock.index.columns.batch_count'),
                'valueLabel' => __('stock.index.columns.value'),
                'belowMinimumLabel' => __('stock.index.highlight.below_minimum'),
            ]"
            :per-page="20"
            search-placeholder="{{ __('stock.index.table.search') }}"
            empty-title="{{ __('stock.index.table.empty_title') }}"
            empty-message="{{ __('stock.index.table.empty_message') }}"
        />
    </div>
@endsection
