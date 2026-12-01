@props([
    'title' => __('components.line_items.title'),
    'description' => null,
    'addLabel' => __('components.line_items.add'),
    'columns' => [],
    'initial' => [],
    'errorPrefix' => 'items',
    'minRows' => 1,
    'totalLabel' => __('components.line_items.total'),
])

@php
    $config = [
        'columns' => $columns,
        'initial' => $initial,
        'errorPrefix' => $errorPrefix,
        'minRows' => (int) $minRows,
        'prelineSelect' => preline_select_config(),
    ];

    $inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25';
    $currencyClass = 'block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-11 pr-3 text-sm text-slate-900 shadow-sm tabular-nums focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25';
    $labelClass = 'mb-1.5 block text-sm font-medium text-slate-700';
@endphp

<div
    {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white shadow-sm']) }}
    x-data="lineItems(@js($config))"
    x-effect="syncErrors(typeof errors !== 'undefined' ? errors : {})"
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
                    aria-label="{{ __('components.line_items.remove') }}"
                >
                    <x-icon name="close" class="size-4" />
                </button>

                <div class="grid grid-cols-2 gap-3 pr-8 lg:grid-cols-12">
                    <template x-for="column in columns" :key="column.key">
                        <div :class="column.col ?? 'lg:col-span-3'" x-show="isVisible(column, row)">
                            <label class="{{ $labelClass }}" x-bind:for="fieldId(column, row)" x-text="column.label"></label>

                            <template x-if="column.type === 'select' || column.type === 'async-select' || column.type === 'lot'">
                                <select
                                    x-bind:id="fieldId(column, row)"
                                    x-model="row[column.key]"
                                    x-on:change="onChange(column, row)"
                                    x-preline:select="{
                                        config: selectConfig(column),
                                        options: optionsFor(column, row),
                                        value: row[column.key],
                                        label: column.label,
                                        error: hasError(column, index),
                                        errorId: errorId(column, row)
                                    }"
                                    class="hidden"
                                ></select>
                            </template>

                            <template x-if="column.type === 'number'">
                                <x-inputs.number
                                    :name="null"
                                    :label="null"
                                    size="md"
                                    full-width
                                    :preline="'{ config: numberConfig(column), value: row[column.key], set: (value) => setNumber(row, column, value) }'"
                                    :id-expression="'fieldId(column, row)'"
                                    :invalid="'hasError(column, index)'"
                                    :described-by="'hasError(column, index) ? errorId(column, row) : null'"
                                    x-bind:class="{
                                        'border-red-400 focus-within:border-red-500 focus-within:ring-red-500/25': hasError(column, index),
                                        'border-slate-300 focus-within:border-emerald-600 focus-within:ring-emerald-600/25': ! hasError(column, index)
                                    }"
                                />
                            </template>

                            <template x-if="column.type === 'currency'">
                                <div
                                    class="relative"
                                    x-data="rupiahInput({
                                        value: 0,
                                        min: Number(column.min ?? 0),
                                        max: column.max === null || column.max === undefined ? null : Number(column.max),
                                        onChange: () => changed()
                                    })"
                                >
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-sm font-medium text-slate-500">Rp</span>

                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        aria-roledescription="Rupiah field"
                                        x-ref="display"
                                        x-bind:value="displayValue"
                                        x-on:input="onInput($event)"
                                        x-on:blur="onBlur()"
                                        x-bind:id="fieldId(column, row)"
                                        x-bind:class="{
                                            'border-red-400 focus:border-red-500 focus:ring-red-500/25': hasError(column, index),
                                            'border-slate-300 focus:border-emerald-600 focus:ring-emerald-600/25': ! hasError(column, index)
                                        }"
                                        :aria-invalid="hasError(column, index) ? 'true' : null"
                                        :aria-describedby="hasError(column, index) ? errorId(column, row) : null"
                                        class="{{ $currencyClass }}"
                                    >

                                    <input
                                        type="hidden"
                                        x-modelable="value"
                                        x-model="row[column.key]"
                                        x-bind:value="value"
                                    >
                                </div>
                            </template>

                            <template x-if="column.type === 'text'">
                                <input
                                    type="text"
                                    x-bind:id="fieldId(column, row)"
                                    x-model="row[column.key]"
                                    x-on:input="changed()"
                                    :class="hasError(column, index) ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25' : ''"
                                    class="{{ $inputClass }}"
                                >
                            </template>

                            <template x-if="column.type === 'date'">
                                <input
                                    type="date"
                                    x-bind:id="fieldId(column, row)"
                                    x-model="row[column.key]"
                                    x-on:input="changed()"
                                    :class="hasError(column, index) ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25' : ''"
                                    class="{{ $inputClass }}"
                                >
                            </template>

                            <template x-if="column.type === 'month'">
                                <input
                                    type="month"
                                    x-bind:id="fieldId(column, row)"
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

                            <template x-if="column.type === 'photo'">
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png"
                                    x-bind:id="fieldId(column, row)"
                                    x-on:change="setFile(row, column, $event)"
                                    :class="hasError(column, index) ? 'border-red-400' : 'border-slate-300'"
                                    class="block w-full cursor-pointer rounded-lg border bg-white text-xs text-slate-500 file:mr-2 file:border-0 file:bg-slate-100 file:px-2 file:py-1.5 file:text-[11px] file:font-medium file:text-slate-700 hover:file:bg-slate-200"
                                >
                            </template>

                            <p
                                x-bind:id="errorId(column, row)"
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
