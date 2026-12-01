@props([
    'distribution' => [],
    'items' => [],
    'action' => null,
    'method' => 'post',
    'redirect' => null,
    'readonly' => false,
    'submitLabel' => __('components.receive_check.submit'),
    'withSignedFile' => true,
    'notes' => null,
])

@php
    $normalizedItems = collect($items)->values()->map(function (array $item, int $index): array {
        $issued = (float) ($item['qty_issued_base'] ?? $item['issued'] ?? 0);

        return [
            'id' => $item['id'] ?? $item['distribution_item_id'] ?? $index,
            'drug' => $item['drug'] ?? $item['drug_name'] ?? __('components.opname.item_fallback', ['number' => $index + 1]),
            'batch_no' => $item['batch_no'] ?? '—',
            'expired_date' => $item['expired_date'] ?? null,
            'issued' => $issued,
            'received' => (float) ($item['qty_received_base'] ?? $item['received'] ?? $issued),
            'reason' => $item['discrepancy_reason'] ?? $item['reason'] ?? 'short_shipped',
            'unit' => $item['unit'] ?? null,
        ];
    })->all();

    $config = [
        'items' => $normalizedItems,
        'action' => $action,
        'method' => $method,
        'redirect' => $redirect,
        'readonly' => (bool) $readonly,
    ];

    $fileInputId = 'receive-signed-file-'.Str::random(6);

    $reasonOptions = __('components.receive_check.reasons');

    $issuedAt = $distribution['issued_at'] ?? null;
    if ($issuedAt !== null) {
        try {
            $issuedAt = $issuedAt instanceof \DateTimeInterface
                ? \Carbon\CarbonImmutable::instance($issuedAt)->translatedFormat('j F Y')
                : \Carbon\CarbonImmutable::parse((string) $issuedAt)->translatedFormat('j F Y');
        } catch (\Throwable) {
            $issuedAt = (string) $issuedAt;
        }
    }
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white shadow-sm']) }} x-data="receiveCheck({{ Js::from($config) }})">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 p-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('components.receive_check.eyebrow') }}</p>
            <h3 class="mt-1 text-base font-semibold text-slate-900">{{ $distribution['number'] ?? $distribution['sbbk_number'] ?? __('components.receive_check.doc_fallback') }}</h3>
            <p class="mt-0.5 text-xs text-slate-500">
                {{ $distribution['from'] ?? $distribution['from_facility'] ?? __('components.receive_check.from_fallback') }}
                <span class="mx-1 text-slate-300">→</span>
                {{ $distribution['to'] ?? $distribution['to_facility'] ?? __('components.receive_check.to_fallback') }}
                @if ($issuedAt !== null) · {{ $issuedAt }} @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if (($distribution['status'] ?? null) !== null)
                <span class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-medium text-sky-700 ring-1 ring-inset ring-sky-600/15">
                    {{ enum_label('distribution_status', $distribution['status']) }}
                </span>
            @endif
            @if (($distribution['fund_source'] ?? null) !== null)
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600">{{ $distribution['fund_source'] }}</span>
            @endif
        </div>
    </div>

    <form x-ref="form" x-on:submit.prevent="submit" enctype="multipart/form-data" novalidate>
        @csrf
        @if (($distribution['id'] ?? null) !== null)
            <input type="hidden" name="distribution_id" value="{{ $distribution['id'] }}">
        @endif
        @if (($distribution['received_at'] ?? null) !== null)
            <input type="hidden" name="received_at" value="{{ $distribution['received_at'] }}">
        @endif
        @if (! in_array(strtolower((string) $method), ['post', 'get'], true))
            @method($method)
        @endif

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50/80">
                    <tr class="text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        <th scope="col" class="px-4 py-3">{{ __('components.receive_check.columns.drug_batch') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('components.receive_check.columns.issued') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('components.receive_check.columns.received') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('components.receive_check.columns.difference') }}</th>
                        <th scope="col" class="min-w-44 px-4 py-3">{{ __('components.receive_check.columns.reason') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($normalizedItems as $index => $item)
                        <tr class="align-top hover:bg-slate-50/60">
                            <td class="px-4 py-3">
                                <input type="hidden" name="items[{{ $index }}][distribution_item_id]" value="{{ $item['id'] }}">
                                <span class="block font-medium text-slate-800">{{ $item['drug'] }}</span>
                                <span class="mt-0.5 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                    <span class="font-mono">{{ $item['batch_no'] }}</span>
                                    <x-badge-ed :ed-date="$item['expired_date']" />
                                    @if ($item['unit'] !== null) <span>{{ $item['unit'] }}</span> @endif
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ format_qty($item['issued']) }}</td>
                            <td class="px-4 py-3 text-right">
                                <input
                                    type="number"
                                    name="items[{{ $index }}][qty_received_base]"
                                    x-model.number="items[{{ $index }}].received"
                                    min="0"
                                    max="{{ $item['issued'] }}"
                                    step="any"
                                    @disabled($readonly)
                                    class="block w-28 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-right text-sm tabular-nums text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25 disabled:bg-slate-50 disabled:text-slate-500"
                                >
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span
                                    class="inline-flex min-w-14 justify-end rounded-md px-1.5 py-0.5 text-sm font-semibold tabular-nums"
                                    x-bind:class="shortage(items[{{ $index }}]) > 0 ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700'"
                                    x-text="fmt(shortage(items[{{ $index }}]))"
                                ></span>
                            </td>
                            <td class="px-4 py-3">
                                <div x-show="shortage(items[{{ $index }}]) > 0" x-cloak>
                                    <x-inputs.select
                                        :id="'receive-'.$index.'-reason'"
                                        name="items[{{ $index }}][discrepancy_reason]"
                                        :options="$reasonOptions"
                                        :selected="$item['reason']"
                                        x-model="items[{{ $index }}].reason"
                                        :disabled="$readonly"
                                    />
                                </div>
                                <span x-show="shortage(items[{{ $index }}]) <= 0" class="text-[11px] text-slate-400">{{ __('components.receive_check.no_difference') }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid gap-3 border-t border-slate-200 bg-slate-50/60 p-4 sm:grid-cols-3">
            <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">{{ __('components.receive_check.totals.issued') }}</p>
                <p class="mt-0.5 text-sm font-semibold tabular-nums text-slate-800" x-text="fmt(totalIssued)"></p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">{{ __('components.receive_check.totals.received') }}</p>
                <p class="mt-0.5 text-sm font-semibold tabular-nums text-emerald-700" x-text="fmt(totalReceived)"></p>
            </div>
            <div class="rounded-lg border px-3 py-2" x-bind:class="hasShortage ? 'border-red-200 bg-red-50' : 'border-slate-200 bg-white'">
                <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">{{ __('components.receive_check.totals.difference') }}</p>
                <p class="mt-0.5 text-sm font-semibold tabular-nums" x-bind:class="hasShortage ? 'text-red-700' : 'text-slate-800'" x-text="fmt(totalShortage)"></p>
            </div>
        </div>

        <div class="space-y-3 border-t border-slate-200 p-4">
            <p class="flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-[11px] text-amber-800">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                <span>{{ __('components.receive_check.shortage_note_before') }} <strong>SHORTAGE</strong> {{ __('components.receive_check.shortage_note_after') }}</span>
            </p>

            <x-inputs.textarea
                name="notes"
                label="{{ __('components.receive_check.notes') }}"
                :value="$notes"
                placeholder="{{ __('components.receive_check.notes_placeholder') }}"
                rows="2"
            />

            @if ($withSignedFile)
                <div>
                    <label for="{{ $fileInputId }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('components.receive_check.signed_file') }}</label>
                    <input
                        id="{{ $fileInputId }}"
                        type="file"
                        name="signed_file"
                        accept="application/pdf,image/*"
                        @disabled($readonly)
                        class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white text-sm text-slate-600 file:mr-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-200 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                    <p class="mt-1 text-[11px] text-slate-400">{{ __('components.receive_check.signed_hint') }}</p>
                </div>
            @endif

            <div x-show="message" x-cloak class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                <span x-text="message"></span>
            </div>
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
                    <span x-text="loading ? {{ Js::from(__('components.receive_check.saving')) }} : {{ Js::from($submitLabel) }}"></span>
                </button>
            </div>
        @endif
    </form>
</div>
