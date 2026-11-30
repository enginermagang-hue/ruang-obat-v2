@props([
    'title' => 'Item',
    'description' => null,
    'addLabel' => 'Tambah item',
    'columns' => [],
    'initial' => [],
    'errorPrefix' => 'items',
    'minRows' => 1,
    'totalLabel' => 'Total',
])

@php
    $config = [
        'columns' => $columns,
        'initial' => $initial,
        'errorPrefix' => $errorPrefix,
        'minRows' => (int) $minRows,
    ];

    $inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25';
    $labelClass = 'mb-1.5 block text-sm font-medium text-slate-700';
@endphp

<div
    {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white shadow-sm']) }}
    x-data="lineItems(@js($config))"
>
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">{{ $title }}</h2>
            @if ($description)
                <p class="mt-0.5 text-xs text-slate-500">{{ $description }}</p>
            @endif
        </div>
        <x-button type="button" size="sm" variant="secondary" x-on:click="addRow()">
            <x-slot:icon><x-icon name="plus" class="size-3.5" /></x-slot:icon>
            {{ $addLabel }}
        </x-button>
    </div>

    <div class="space-y-3 p-5">
        <template x-for="(row, index) in rows" :key="row.__key">
            <div class="relative rounded-lg border border-slate-200 bg-slate-50/50 p-3">
                <button
                    type="button"
                    x-show="rows.length > minRows"
                    x-on:click="removeRow(index)"
                    class="absolute right-2 top-2 inline-flex size-7 items-center justify-center rounded-md text-slate-400 transition hover:bg-red-50 hover:text-red-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                    aria-label="Hapus baris"
                >
                    <x-icon name="close" class="size-4" />
                </button>

                <div class="grid grid-cols-2 gap-3 pr-8 lg:grid-cols-12">
                    <template x-for="column in columns" :key="column.key">
                        <div :class="column.col ?? 'lg:col-span-3'">
                            <label class="{{ $labelClass }}" x-text="column.label"></label>

                            <template x-if="column.type === 'select' || column.type === 'async-select'">
                                <select
                                    x-model="row[column.key]"
                                    x-on:change="onChange(column, row)"
                                    :class="hasError(column, index) ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25' : ''"
                                    class="{{ $inputClass }}"
                                >
                                    <option value="" x-text="column.placeholder ?? 'Pilih…'"></option>
                                    <template x-for="option in optionsFor(column, row)" :key="option.value">
                                        <option :value="option.value" x-text="option.label"></option>
                                    </template>
                                </select>
                            </template>

                            <template x-if="column.type === 'number'">
                                <input
                                    type="number"
                                    :min="column.min ?? null"
                                    :max="column.max ?? null"
                                    :step="column.step ?? 1"
                                    x-model.number="row[column.key]"
                                    x-on:input="changed()"
                                    :class="hasError(column, index) ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25' : ''"
                                    class="{{ $inputClass }}"
                                >
                            </template>

                            <template x-if="column.type === 'text'">
                                <input
                                    type="text"
                                    x-model="row[column.key]"
                                    x-on:input="changed()"
                                    :class="hasError(column, index) ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25' : ''"
                                    class="{{ $inputClass }}"
                                >
                            </template>

                            <template x-if="column.type === 'date'">
                                <input
                                    type="date"
                                    x-model="row[column.key]"
                                    x-on:input="changed()"
                                    :class="hasError(column, index) ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25' : ''"
                                    class="{{ $inputClass }}"
                                >
                            </template>

                            <template x-if="column.type === 'computed'">
                                <p
                                    class="flex h-[42px] items-center text-sm font-semibold text-slate-900"
                                    :class="column.align === 'right' ? 'justify-end' : ''"
                                    x-text="display(column, row)"
                                ></p>
                            </template>

                            <p
                                x-show="hasError(column, index)"
                                x-text="errorFor(column, index)"
                                class="mt-1 text-xs text-red-600"
                            ></p>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>

    <div class="flex items-center justify-end gap-3 border-t border-slate-200 px-5 py-3">
        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $totalLabel }}</span>
        <span class="text-lg font-semibold tracking-tight text-slate-900" x-text="formatMoney(total)"></span>
    </div>
</div>
