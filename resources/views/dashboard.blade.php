@extends('layouts.app')

@section('title', __('dashboard.title'))

@section('content')
    @php
        $user = auth()->user();
        $facility = $summary['facility'];
        $stock = $summary['stock'];
        $budgets = $summary['budgets'] ?? [];
        $approvals = $summary['approvals'] ?? [];
        $transit = $summary['transit'] ?? null;
        $alerts = $summary['alerts'] ?? [];
        $trend = $summary['usage_trend'] ?? null;
        $activity = $summary['recent_activity'] ?? [];
        $operational = $summary['operational'] ?? [];

        $statCards = $stock === null ? [] : [
            [
                'label' => __('dashboard.stats.stock_drugs'),
                'value' => number_format($stock['total_drugs'], 0, ',', '.'),
                'hint' => __('dashboard.hints.active_lots', ['count' => number_format($stock['total_lots'], 0, ',', '.')]),
                'tone' => 'text-slate-900',
                'icon' => 'pill',
                'url' => route('stock.index'),
            ],
            [
                'label' => __('dashboard.stats.stock_value'),
                'value' => format_rupiah($stock['stock_value']),
                'hint' => __('dashboard.hints.acquisition_cost'),
                'tone' => 'text-slate-900',
                'icon' => 'wallet',
                'url' => route('stock.index'),
            ],
            [
                'label' => __('dashboard.stats.near_ed'),
                'value' => number_format($stock['near_ed'], 0, ',', '.'),
                'hint' => __('dashboard.hints.fefo_soon'),
                'tone' => $stock['near_ed'] > 0 ? 'text-amber-700' : 'text-slate-900',
                'icon' => 'clock',
                'url' => route('stock.index'),
            ],
            [
                'label' => __('dashboard.stats.expired'),
                'value' => number_format($stock['expired'], 0, ',', '.'),
                'hint' => __('dashboard.hints.quarantine_lots', ['count' => number_format($stock['quarantine_lots'], 0, ',', '.')]),
                'tone' => $stock['expired'] > 0 ? 'text-red-700' : 'text-slate-900',
                'icon' => 'alert',
                'url' => route('stock.index'),
            ],
            [
                'label' => __('dashboard.stats.below_minimum'),
                'value' => number_format($stock['below_minimum'], 0, ',', '.'),
                'hint' => __('dashboard.hints.below_minimum_total'),
                'tone' => $stock['below_minimum'] > 0 ? 'text-amber-700' : 'text-slate-900',
                'icon' => 'archive',
                'url' => route('stock.index'),
            ],
            [
                'label' => __('dashboard.stats.dead_stock'),
                'value' => number_format($stock['dead_stock'], 0, ',', '.'),
                'hint' => __('dashboard.hints.dead_stock'),
                'tone' => 'text-slate-900',
                'icon' => 'cube',
                'url' => route('stock.index'),
            ],
        ];

        $alertTones = [
            'danger' => 'border-red-200 bg-red-50 text-red-800',
            'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
            'info' => 'border-sky-200 bg-sky-50 text-sky-800',
        ];
        $alertIcons = ['danger' => 'alert', 'warning' => 'alert', 'info' => 'info'];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('dashboard.welcome') }}</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ $user->name }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('dashboard.logged_in_as') }}
                    <span class="font-medium text-slate-700">{{ $user->getRoleNames()->join(', ') ?: __('dashboard.no_role') }}</span>
                    @if ($facility !== null)
                        {{ __('dashboard.at_facility') }} <span class="font-medium text-slate-700">{{ $facility['name'] }}</span>
                        <span class="text-slate-400">({{ $facility['type_label'] }})</span>
                    @endif
                    .
                </p>
            </div>
            @if ($summary['generated_at'] ?? null)
                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-[11px] font-medium text-slate-500">
                    <x-icon name="clock" class="size-3.5" />
                    {{ \Illuminate\Support\Carbon::parse($summary['generated_at'])->translatedFormat('d M Y · H:i') }}
                </span>
            @endif
        </div>

        @if ($stock === null)
            <x-feedback type="info" title="{{ __('dashboard.no_stock_title') }}">
                {{ __('dashboard.no_stock_message') }}
            </x-feedback>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6">
                @foreach ($statCards as $card)
                    <a href="{{ $card['url'] }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-300 hover:shadow">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium uppercase tracking-wider text-slate-400">{{ $card['label'] }}</p>
                            <x-icon :name="$card['icon']" class="size-4 text-slate-300 transition group-hover:text-emerald-500" />
                        </div>
                        <p class="mt-2 text-2xl font-semibold tracking-tight {{ $card['tone'] }}">{{ $card['value'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $card['hint'] }}</p>
                    </a>
                @endforeach
            </div>

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('dashboard.alerts.title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('dashboard.alerts.description') }}</p>
                    </div>
                </div>
                @if ($alerts === [])
                    <div class="mt-4">
                        <x-feedback variant="empty" title="{{ __('dashboard.alerts.all_clear_title') }}" message="{{ __('dashboard.alerts.all_clear_message') }}" />
                    </div>
                @else
                    <div class="mt-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($alerts as $alert)
                            @php
                                $tone = $alertTones[$alert['level']] ?? $alertTones['info'];
                            @endphp
                            @if ($alert['url'] !== null)
                                <a href="{{ $alert['url'] }}" class="flex items-center justify-between gap-3 rounded-lg border px-3 py-2.5 transition hover:brightness-95 {{ $tone }}">
                                    <span class="inline-flex items-center gap-2 text-xs font-medium">
                                        <x-icon :name="$alertIcons[$alert['level']] ?? 'info'" class="size-4 shrink-0" />
                                        {{ __('dashboard.alerts.'.$alert['key']) }}
                                    </span>
                                    <span class="inline-flex min-w-7 justify-center rounded-full bg-white/70 px-2 py-0.5 text-xs font-semibold">{{ $alert['count'] }}</span>
                                </a>
                            @else
                                <div class="flex items-center justify-between gap-3 rounded-lg border px-3 py-2.5 {{ $tone }}">
                                    <span class="inline-flex items-center gap-2 text-xs font-medium">
                                        <x-icon :name="$alertIcons[$alert['level']] ?? 'info'" class="size-4 shrink-0" />
                                        {{ __('dashboard.alerts.'.$alert['key']) }}
                                    </span>
                                    <span class="inline-flex min-w-7 justify-center rounded-full bg-white/70 px-2 py-0.5 text-xs font-semibold">{{ $alert['count'] }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </section>

            <div class="grid gap-4 xl:grid-cols-3">
                <div class="space-y-4 xl:col-span-2">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-semibold text-slate-900">{{ __('dashboard.trend.title') }}</h2>
                                <p class="mt-0.5 text-xs text-slate-500">{{ __('dashboard.trend.description') }}</p>
                            </div>
                            <a href="{{ route('stock.index') }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                {{ __('dashboard.trend.view_stock') }}
                                <x-icon name="chevron-down" class="size-3.5 -rotate-90" />
                            </a>
                        </div>
                        @if ($trend === null || ! ($trend['has_movement'] ?? false))
                            <div class="mt-4">
                                <x-feedback variant="empty" title="{{ __('dashboard.trend.empty_title') }}" message="{{ __('dashboard.trend.empty_message') }}" />
                            </div>
                        @else
                            <div x-data="usageTrendChart(@js($trend))" class="mt-4 h-64">
                                <canvas x-ref="canvas" aria-label="{{ __('dashboard.trend.aria') }}" role="img"></canvas>
                            </div>
                        @endif
                    </div>

                    @php
                        $expiryBuckets = $stock['expiry_buckets'];
                        $expiryMax = max(1, max(array_column($expiryBuckets, 'count')));
                        $expiryTones = [
                            'expired' => 'bg-red-500',
                            'lt6' => 'bg-amber-500',
                            'm6_12' => 'bg-amber-300',
                            'gt12' => 'bg-emerald-600',
                        ];
                    @endphp
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-semibold text-slate-900">{{ __('dashboard.expiry_widget.title') }}</h2>
                                <p class="mt-0.5 text-xs text-slate-500">{{ __('dashboard.expiry_widget.description') }}</p>
                            </div>
                            <a href="{{ route('stock.index') }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                {{ __('dashboard.expiry_widget.view_stock') }}
                                <x-icon name="chevron-down" class="size-3.5 -rotate-90" />
                            </a>
                        </div>
                        @if ($stock['total_lots'] === 0)
                            <div class="mt-4">
                                <x-feedback variant="empty" title="{{ __('dashboard.expiry_widget.empty_title') }}" message="{{ __('dashboard.expiry_widget.empty_message') }}" />
                            </div>
                        @else
                            <ul class="mt-4 space-y-1.5">
                                @foreach ($expiryBuckets as $bucket)
                                    <li>
                                        <a
                                            href="{{ $bucket['url'] }}"
                                            class="grid grid-cols-[6.5rem_1fr_auto] items-center gap-3 rounded-lg px-1.5 py-1.5 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                                        >
                                            <span class="text-xs text-slate-600">{{ __('dashboard.expiry_widget.labels.'.$bucket['key']) }}</span>
                                            <span class="h-2 w-full overflow-hidden rounded-full bg-slate-100" role="presentation">
                                                <span class="block h-full rounded-full {{ $expiryTones[$bucket['key']] }}" style="width: {{ $bucket['count'] / $expiryMax * 100 }}%"></span>
                                            </span>
                                            <span class="text-right text-xs tabular-nums">
                                                <span class="font-semibold text-slate-900">{{ number_format($bucket['count'], 0, ',', '.') }}</span>
                                                <span class="text-slate-400">{{ __('dashboard.expiry_widget.lots') }}</span>
                                                <span class="block text-[11px] text-slate-400">{{ __('dashboard.expiry_widget.qty', ['qty' => format_qty($bucket['qty'])]) }}</span>
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            <p class="mt-3 text-[11px] text-slate-400">{{ __('dashboard.expiry_widget.total', ['count' => number_format($stock['total_lots'], 0, ',', '.')]) }}</p>
                        @endif
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
                            <div>
                                <h2 class="text-sm font-semibold text-slate-900">{{ __('dashboard.near_ed.title') }}</h2>
                                <p class="mt-0.5 text-xs text-slate-500">{{ __('dashboard.near_ed.description') }}</p>
                            </div>
                            <a href="{{ route('stock.index') }}" class="text-xs font-medium text-emerald-700 hover:text-emerald-800">{{ __('dashboard.near_ed.all_batches') }}</a>
                        </div>

                        @if ($stock['top_near_ed'] === [])
                            <div class="p-5">
                                <x-feedback variant="empty" title="{{ __('dashboard.near_ed.empty_title') }}" message="{{ __('dashboard.near_ed.empty_message') }}" />
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-slate-100">
                                    <thead class="bg-slate-50/70">
                                        <tr>
                                            <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('dashboard.columns.drug') }}</th>
                                            <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('dashboard.columns.batch') }}</th>
                                            <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('dashboard.columns.ed') }}</th>
                                            <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('dashboard.columns.remaining') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($stock['top_near_ed'] as $lot)
                                            <tr class="transition hover:bg-slate-50/70">
                                                <td class="px-5 py-3 text-sm text-slate-700">
                                                    <a href="{{ route('stock.show', $lot['id']) }}" class="font-medium text-slate-900 hover:text-emerald-700">
                                                        {{ $lot['drug_name'] }}
                                                    </a>
                                                    <span class="block text-xs text-slate-500">{{ collect([$lot['strength'], $lot['unit']])->filter()->join(' · ') }}</span>
                                                </td>
                                                <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $lot['batch_no'] }}</td>
                                                <td class="px-5 py-3">
                                                    <x-badge-ed :ed-date="$lot['expired_date']" />
                                                </td>
                                                <td class="px-5 py-3 text-right text-sm text-slate-700">
                                                    {{ format_qty($lot['qty_on_hand_base']) }}
                                                    <span class="text-xs text-slate-500">{{ $lot['unit'] }}</span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('dashboard.actions.title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('dashboard.actions.description') }}</p>

                        @if ($approvals === [])
                            <p class="mt-4 rounded-lg border border-dashed border-slate-200 px-3 py-4 text-xs text-slate-500">
                                {{ __('dashboard.empty_approvals') }}
                            </p>
                        @else
                            <ul class="mt-4 space-y-2">
                                @foreach ($approvals as $approval)
                                    <li class="flex items-center justify-between gap-3 rounded-lg border border-slate-100 bg-slate-50/60 px-3 py-2">
                                        <span class="text-xs font-medium text-slate-700">{{ __('dashboard.approvals.'.$approval['key']) }}</span>
                                        <span class="inline-flex min-w-7 justify-center rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">
                                            {{ $approval['count'] }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    @if ($transit !== null)
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            <h2 class="text-sm font-semibold text-slate-900">{{ __('dashboard.transit_title') }}</h2>
                            <dl class="mt-4 grid grid-cols-2 gap-3">
                                <div>
                                    <dt class="text-xs text-slate-500">{{ __('dashboard.stats.transit_open') }}</dt>
                                    <dd class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($transit['open'], 0, ',', '.') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">{{ __('dashboard.stats.transit_overdue') }}</dt>
                                    <dd class="mt-1 text-xl font-semibold {{ $transit['overdue'] > 0 ? 'text-amber-700' : 'text-slate-900' }}">{{ number_format($transit['overdue'], 0, ',', '.') }}</dd>
                                </div>
                            </dl>
                        </div>
                    @endif

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-semibold text-slate-900">{{ __('dashboard.activity.title') }}</h2>
                                <p class="mt-0.5 text-xs text-slate-500">{{ __('dashboard.activity.description') }}</p>
                            </div>
                        </div>
                        @if ($activity === [])
                            <div class="mt-4">
                                <x-feedback variant="empty" title="{{ __('dashboard.activity.empty_title') }}" message="{{ __('dashboard.activity.empty_message') }}" />
                            </div>
                        @else
                            <ul class="mt-4 space-y-3">
                                @foreach ($activity as $item)
                                    <li class="flex items-start gap-3">
                                        <span class="mt-1 size-1.5 shrink-0 rounded-full bg-emerald-500"></span>
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-medium text-slate-800">{{ $item['group_label'] }}</p>
                                            <p class="truncate text-[11px] text-slate-500">
                                                @if ($item['doc_ref'])
                                                    <span class="font-mono">{{ $item['doc_ref'] }}</span>
                                                    ·
                                                @endif
                                                {{ __('dashboard.activity.by', ['name' => $item['actor_name'] ?? __('dashboard.activity.system')]) }}
                                            </p>
                                            @if ($item['created_at'])
                                                <p class="text-[11px] text-slate-400">{{ \Illuminate\Support\Carbon::parse($item['created_at'])->translatedFormat('d M · H:i') }}</p>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    @php
                        $opVariance = $operational['opname_variance'] ?? null;
                        $opFill = $operational['lplpo_fill_rate'] ?? null;
                        $opForecast = $operational['forecast_accuracy'] ?? null;
                        $hasOperational = $opVariance !== null || $opFill !== null || $opForecast !== null;
                    @endphp
                    @if ($hasOperational)
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            <h2 class="text-sm font-semibold text-slate-900">{{ __('dashboard.operational.title') }}</h2>
                            <p class="mt-0.5 text-xs text-slate-500">{{ __('dashboard.operational.description') }}</p>
                            <dl class="mt-4 space-y-3">
                                @if ($opVariance !== null)
                                    <div>
                                        <dt class="text-xs text-slate-500">{{ __('dashboard.operational.opname_variance') }}</dt>
                                        <dd class="mt-0.5 text-sm font-semibold text-slate-900">
                                            {{ format_qty($opVariance['net']) }}
                                        </dd>
                                        <p class="text-[11px] text-slate-500">{{ __('dashboard.operational.opname_variance_hint', ['net' => format_qty($opVariance['net']), 'absolute' => format_qty($opVariance['absolute'])]) }}</p>
                                    </div>
                                @endif
                                @if ($opFill !== null)
                                    <div>
                                        <dt class="text-xs text-slate-500">{{ __('dashboard.operational.fill_rate') }}</dt>
                                        <dd class="mt-0.5 text-sm font-semibold {{ $opFill['rate'] === null ? 'text-slate-500' : 'text-slate-900' }}">
                                            {{ $opFill['rate'] === null ? __('dashboard.operational.empty') : number_format($opFill['rate'] * 100, 0, ',', '.').'%' }}
                                        </dd>
                                        @if ($opFill['rate'] !== null)
                                            <p class="text-[11px] text-slate-500">{{ __('dashboard.operational.fill_rate_hint', ['granted' => format_qty($opFill['granted']), 'requested' => format_qty($opFill['requested'])]) }}</p>
                                        @endif
                                    </div>
                                @endif
                                @if ($opForecast !== null)
                                    <div>
                                        <dt class="text-xs text-slate-500">{{ __('dashboard.operational.forecast_mape') }}</dt>
                                        <dd class="mt-0.5 text-sm font-semibold {{ $opForecast['mape'] === null ? 'text-slate-500' : 'text-slate-900' }}">
                                            {{ $opForecast['mape'] === null ? __('dashboard.operational.empty') : number_format($opForecast['mape'], 1, ',', '.').'%' }}
                                        </dd>
                                        <p class="text-[11px] text-slate-500">{{ __('dashboard.operational.forecast_hint', ['count' => $opForecast['models']]) }}</p>
                                    </div>
                                @endif
                            </dl>
                        </div>
                    @endif
                </div>
            </div>

            @if (! empty($budgets))
                <section class="space-y-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('dashboard.budget.title', ['year' => now()->year]) }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('dashboard.budget.description') }}</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($budgets as $budget)
                            <x-pagu-meter
                                :fund-source="$budget['fund_source']"
                                :year="$budget['year']"
                                :pagu="$budget['pagu']"
                                :committed="$budget['committed']"
                                :actual="$budget['actual']"
                            />
                        @endforeach
                    </div>
                </section>
            @endif
        @endif
    </div>
@endsection
