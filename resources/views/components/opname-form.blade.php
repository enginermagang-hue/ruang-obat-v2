@props([
    'lines' => [],
    'facility' => null,
    'facilityId' => null,
    'period' => null,
    'status' => null,
    'action' => null,
    'method' => 'post',
    'redirect' => null,
    'readonly' => false,
    'reasonRequired' => true,
    'withPhoto' => false,
    'submitLabel' => __('components.opname.submit'),
    'unit' => null,
])

@php
    $normalizedLines = collect($lines)->values()->map(function (array $line, int $index): array {
        $system = (float) ($line['system_qty_base'] ?? $line['system'] ?? 0);

        return [
            'id' => $line['id'] ?? $line['stock_lot_id'] ?? $index,
            'drug' => $line['drug'] ?? $line['drug_name'] ?? __('components.opname.item_fallback', ['number' => $index + 1]),
            'batch_no' => $line['batch_no'] ?? '—',
            'expired_date' => $line['expired_date'] ?? null,
            'system' => $system,
            'physical' => (float) ($line['physical_qty_base'] ?? $line['physical'] ?? $system),
            'reason' => $line['reason'] ?? '',
            'unit' => $line['unit'] ?? null,
        ];
    })->all();

    $config = [
        'lines' => $normalizedLines,
        'action' => $action,
        'method' => $method,
        'redirect' => $redirect,
        'readonly' => (bool) $readonly,
        'reasonRequired' => (bool) $reasonRequired,
    ];

    $periodLabel = $period;
    if ($period !== null) {
        try {
            $periodLabel = $period instanceof \DateTimeInterface
                ? \Carbon\CarbonImmutable::instance($period)->translatedFormat('F Y')
                : \Carbon\CarbonImmutable::parse((string) $period)->translatedFormat('F Y');
        } catch (\Throwable) {
            $periodLabel = (string) $period;
        }
    }
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white shadow-sm']) }} x-data="opnameForm({{ Js::from($config) }})">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 p-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('components.opname.eyebrow') }}</p>
            <h3 class="mt-1 text-base font-semibold text-slate-900">{{ $facility ?? __('components.opname.title_fallback') }}</h3>
            <p class="mt-0.5 text-xs text-slate-500">
                {{ __('components.opname.period', ['period' => $periodLabel ?? '—']) }}
                @if ($unit !== null) · {{ __('components.opname.unit', ['unit' => $unit]) }} @endif
                · {{ __('components.opname.rows', ['count' => count($normalizedLines)]) }}
            </p>
        </div>

        @if ($status !== null)
            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600 ring-1 ring-inset ring-slate-500/15">
                {{ enum_label('opname_status', $status) }}
            </span>
        @endif
    </div>

    <div class="border-b border-slate-100 bg-slate-50/60 px-5 py-2.5 text-[11px] text-slate-500">
        <span class="font-medium text-slate-600">{{ __('components.opname.flow_label') }}</span>
        {{ __('components.opname.flow_before') }} <span class="font-medium">pending</span> {{ __('components.opname.flow_after') }}
        <span class="font-mono">OPNAME_ADJ</span>.
    </div>

    <form x-ref="form" x-on:submit.prevent="submit" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($facilityId !== null)
            <input type="hidden" name="facility_id" value="{{ $facilityId }}">
        @endif
        @if ($period !== null)
            <input type="hidden" name="period" value="{{ $period instanceof \DateTimeInterface ? $period->format('Y-m-d') : $period }}">
        @endif
        @if (! in_array(strtolower((string) $method), ['post', 'get'], true))
            @method($method)
        @endif

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50/80">
                    <tr class="text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        <th scope="col" class="px-4 py-3">{{ __('components.opname.columns.drug_batch') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('components.opname.columns.system') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('components.opname.columns.physical') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('components.opname.columns.difference') }}</th>
                        <th scope="col" class="min-w-52 px-4 py-3">{{ __('components.opname.columns.reason') }} {{ $reasonRequired ? __('components.opname.columns.reason_required') : '' }}</th>
                        @if ($withPhoto)
                            <th scope="col" class="px-4 py-3">{{ __('components.opname.columns.photo') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($normalizedLines as $index => $line)
                        <tr class="align-top hover:bg-slate-50/60">
                            <td class="px-4 py-3">
                                <input type="hidden" name="lines[{{ $index }}][stock_lot_id]" value="{{ $line['id'] }}">
                                <span class="block font-medium text-slate-800">{{ $line['drug'] }}</span>
                                <span class="mt-0.5 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                    <span class="font-mono">{{ $line['batch_no'] }}</span>
                                    <x-badge-ed :ed-date="$line['expired_date']" />
                                    @if ($line['unit'] !== null) <span>{{ $line['unit'] }}</span> @endif
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ format_qty($line['system']) }}</td>
                            <td class="px-4 py-3 text-right">
                                <input
                                    type="number"
                                    name="lines[{{ $index }}][physical_qty_base]"
                                    x-model.number="lines[{{ $index }}].physical"
                                    min="0"
                                    step="any"
                                    @disabled($readonly)
                                    class="block w-28 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-right text-sm tabular-nums text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25 disabled:bg-slate-50 disabled:text-slate-500"
                                >
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span
                                    class="inline-flex min-w-16 justify-end rounded-md px-1.5 py-0.5 text-sm font-semibold tabular-nums"
                                    x-bind:class="diff(lines[{{ $index }}]) === 0 ? 'bg-slate-100 text-slate-500' : (diff(lines[{{ $index }}]) > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700')"
                                    x-text="fmtDiff(diff(lines[{{ $index }}]))"
                                ></span>
                            </td>
                            <td class="px-4 py-3">
                                <input
                                    type="text"
                                    name="lines[{{ $index }}][reason]"
                                    x-model="lines[{{ $index }}].reason"
                                    @disabled($readonly)
                                    @if ($reasonRequired) required @endif
                                    placeholder="{{ __('components.opname.reason_placeholder') }}"
                                    class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25 disabled:bg-slate-50 disabled:text-slate-500"
                                >
                            </td>
                            @if ($withPhoto)
                                <td class="px-4 py-3">
                                    <input
                                        type="file"
                                        name="lines[{{ $index }}][photo]"
                                        accept="image/*"
                                        @disabled($readonly)
                                        class="block w-36 cursor-pointer rounded-lg border border-slate-300 bg-white text-xs text-slate-500 file:mr-2 file:border-0 file:bg-slate-100 file:px-2 file:py-1.5 file:text-[11px] file:font-medium file:text-slate-700 hover:file:bg-slate-200 disabled:opacity-60"
                                    >
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid gap-3 border-t border-slate-200 bg-slate-50/60 p-4 sm:grid-cols-3">
            <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">{{ __('components.opname.summary.surplus') }}</p>
                <p class="mt-0.5 text-sm font-semibold tabular-nums text-emerald-700"><span x-text="surplusCount"></span> {{ __('components.opname.summary.rows') }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">{{ __('components.opname.summary.shortage') }}</p>
                <p class="mt-0.5 text-sm font-semibold tabular-nums text-red-600"><span x-text="shortageCount"></span> {{ __('components.opname.summary.rows') }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">{{ __('components.opname.summary.net') }}</p>
                <p class="mt-0.5 text-sm font-semibold tabular-nums" x-bind:class="netDiff === 0 ? 'text-slate-700' : (netDiff > 0 ? 'text-emerald-700' : 'text-red-600')" x-text="fmtDiff(netDiff)"></p>
            </div>
        </div>

        <div x-show="message" x-cloak class="mx-4 mt-3 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
            <span x-text="message"></span>
        </div>

        @if (! $readonly)
            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 px-4 py-3">
                @if (! $slot->isEmpty())
                    {{ $slot }}
                @endif
                <button
                    type="submit"
                    x-bind:disabled="loading || ! canSubmit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 motion-safe:duration-150"
                >
                    <svg x-show="loading" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.25" stroke-width="2.5"/>
                        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                    </svg>
                    <span x-text="loading ? {{ Js::from(__('components.opname.sending')) }} : {{ Js::from($submitLabel) }}"></span>
                </button>
            </div>
        @endif
    </form>
</div>
