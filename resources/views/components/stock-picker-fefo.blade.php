@props([
    'lots' => [],
    'name' => 'stock_lot_id',
    'reasonName' => 'batch_override_reason',
    'selected' => null,
    'drugName' => null,
    'unit' => null,
    'maxQty' => null,
    'disabled' => false,
])

@php
    $sorted = collect($lots)
        ->sortBy(fn (array $lot): string => (string) ($lot['expired_date'] ?? ''))
        ->values()
        ->all();

    $firstId = $sorted[0]['id'] ?? null;
    $totalQty = collect($sorted)->sum(fn (array $lot): float => (float) ($lot['qty_on_hand_base'] ?? $lot['qty'] ?? 0));
    $unitLabel = $unit !== null ? ' '.$unit : '';
    $config = [
        'selected' => $selected ?? $firstId,
        'firstId' => $firstId,
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white shadow-sm']) }} x-data="stockPicker({{ Js::from($config) }})">
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 p-5">
        <div class="flex items-start gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                <x-icon name="pill" class="size-5" />
            </span>
            <div>
                <p class="text-sm font-semibold text-slate-900">{{ $drugName ?? __('components.stock_picker.title') }}</p>
                <p class="text-xs text-slate-500">
                    {{ __('components.stock_picker.available', ['count' => count($sorted), 'qty' => format_qty($totalQty).$unitLabel]) }}
                    @if ($maxQty !== null)
                        {{ __('components.stock_picker.needed', ['qty' => format_qty($maxQty).$unitLabel]) }}
                    @endif
                </p>
            </div>
        </div>
        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/15">
            <x-icon name="clock" class="size-3.5" />
            FEFO
        </span>
    </div>

    @if ($sorted === [])
        <div class="p-5">
            <x-feedback variant="empty" title="{{ __('components.stock_picker.empty_title') }}" message="{{ __('components.stock_picker.empty_message') }}" />
        </div>
    @else
        <fieldset class="p-4 sm:p-5" @disabled($disabled)>
            <legend class="sr-only">{{ __('components.stock_picker.legend') }}</legend>

            <div class="space-y-2">
                @foreach ($sorted as $index => $lot)
                    @php
                        $lotId = $lot['id'] ?? $index;
                        $qty = (float) ($lot['qty_on_hand_base'] ?? $lot['qty'] ?? 0);
                        $batch = $lot['batch_no'] ?? '—';
                        $fundSource = $lot['fund_source'] ?? $lot['fund_source_code'] ?? null;
                        $expired = $lot['expired_date'] ?? null;
                    @endphp

                    <label
                        class="flex cursor-pointer flex-wrap items-center gap-3 rounded-lg border p-3 transition focus-within:ring-2 focus-within:ring-emerald-600/25 motion-safe:duration-150"
                        x-bind:class="String(selected) === String({{ Js::from($lotId) }}) ? 'border-emerald-500 bg-emerald-50/60' : 'border-slate-200 bg-white hover:border-slate-300'"
                    >
                        <input
                            type="radio"
                            name="{{ $name }}"
                            value="{{ $lotId }}"
                            x-model="selected"
                            @disabled($disabled)
                            class="size-4 border-slate-300 text-emerald-600 focus:ring-emerald-600/30"
                        >

                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-slate-800">{{ $batch }}</span>
                                @if ($index === 0)
                                    <span class="rounded-full bg-emerald-100 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-emerald-700">FEFO</span>
                                @endif
                                <x-badge-ed :ed-date="$expired" />
                            </span>
                            <span class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11px] text-slate-500">
                                <span>{{ __('components.stock_picker.stock', ['qty' => format_qty($qty).$unitLabel]) }}</span>
                                @if ($fundSource !== null)
                                    <span>{{ __('components.stock_picker.source', ['name' => $fundSource]) }}</span>
                                @endif
                                @if (($lot['unit_cost'] ?? null) !== null)
                                    <span>{{ __('components.stock_picker.per_unit', ['price' => format_rupiah($lot['unit_cost'])]) }}</span>
                                @endif
                            </span>
                        </span>

                        <span class="text-right">
                            <span class="block text-sm font-semibold text-slate-800">{{ format_qty($qty) }}</span>
                            <span class="block text-[10px] text-slate-400">{{ $unit ?? __('components.stock_picker.base_unit') }}</span>
                        </span>
                    </label>
                @endforeach
            </div>

            <div x-show="isOverride" x-cloak class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3">
                <p class="flex items-start gap-2 text-xs text-amber-800">
                    <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                    <span>
                        {{ __('components.stock_picker.override_note') }}
                    </span>
                </p>

                <x-inputs.textarea
                    name="{{ $reasonName }}"
                    label="{{ __('components.stock_picker.reason_label') }}"
                    placeholder="{{ __('components.stock_picker.reason_placeholder') }}"
                    hint="{{ __('components.stock_picker.reason_hint') }}"
                    rows="2"
                    wrapper-class="mt-3"
                    x-bind:disabled="! isOverride"
                    x-bind:required="isOverride"
                />
            </div>

            <p x-show="! isOverride" class="mt-3 flex items-start gap-2 text-[11px] text-slate-500">
                <x-icon name="info" class="mt-0.5 size-3.5 shrink-0 text-slate-400" />
                {{ __('components.stock_picker.auto_hint') }}
            </p>
        </fieldset>
    @endif
</div>
