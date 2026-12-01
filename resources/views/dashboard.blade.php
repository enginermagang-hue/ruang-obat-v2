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
        $chartBuckets = ($summary['charts']['expiry'] ?? false) && $stock !== null ? $stock['expiry_buckets'] : null;

        $statCards = $stock === null ? [] : [
            [
                'label' => __('dashboard.stats.stock_drugs'),
                'value' => number_format($stock['total_drugs'], 0, ',', '.'),
                'hint' => __('dashboard.hints.active_lots', ['count' => number_format($stock['total_lots'], 0, ',', '.')]),
                'tone' => 'text-slate-900',
            ],
            [
                'label' => __('dashboard.stats.stock_value'),
                'value' => format_rupiah($stock['stock_value']),
                'hint' => __('dashboard.hints.acquisition_cost'),
                'tone' => 'text-slate-900',
            ],
            [
                'label' => __('dashboard.stats.near_ed'),
                'value' => number_format($stock['near_ed'], 0, ',', '.'),
                'hint' => __('dashboard.hints.fefo_soon'),
                'tone' => $stock['near_ed'] > 0 ? 'text-amber-700' : 'text-slate-900',
            ],
            [
                'label' => __('dashboard.stats.expired'),
                'value' => number_format($stock['expired'], 0, ',', '.'),
                'hint' => __('dashboard.hints.quarantine_lots', ['count' => number_format($stock['quarantine_lots'], 0, ',', '.')]),
                'tone' => $stock['expired'] > 0 ? 'text-red-700' : 'text-slate-900',
            ],
            [
                'label' => __('dashboard.stats.below_minimum'),
                'value' => number_format($stock['below_minimum'], 0, ',', '.'),
                'hint' => __('dashboard.hints.below_minimum_total'),
                'tone' => $stock['below_minimum'] > 0 ? 'text-amber-700' : 'text-slate-900',
            ],
            [
                'label' => __('dashboard.stats.dead_stock'),
                'value' => number_format($stock['dead_stock'], 0, ',', '.'),
                'hint' => __('dashboard.hints.dead_stock'),
                'tone' => 'text-slate-900',
            ],
        ];
    @endphp

    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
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

        @if ($stock === null)
            <x-feedback type="info" title="{{ __('dashboard.no_stock_title') }}">
                {{ __('dashboard.no_stock_message') }}
            </x-feedback>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($statCards as $card)
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">{{ $card['label'] }}</p>
                        <p class="mt-2 text-2xl font-semibold tracking-tight {{ $card['tone'] }}">{{ $card['value'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $card['hint'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="grid gap-4 xl:grid-cols-3">
                <div class="space-y-4 xl:col-span-2">
                    @if ($chartBuckets !== null)
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <h2 class="text-sm font-semibold text-slate-900">{{ __('dashboard.expiry_chart.title') }}</h2>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ __('dashboard.expiry_chart.description') }}</p>
                                </div>
                                <a href="{{ route('stock.index') }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                    {{ __('dashboard.expiry_chart.view_stock') }}
                                    <x-icon name="chevron-down" class="size-3.5 -rotate-90" />
                                </a>
                            </div>
                            <div x-data="expiryChart(@js($chartBuckets))" class="mt-4 h-56">
                                <canvas x-ref="canvas" aria-label="{{ __('dashboard.expiry_chart.aria') }}" role="img"></canvas>
                            </div>
                        </div>
                    @endif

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
                </div>
            </div>

            @if ($budgets !== [])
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
