@props([
    'id' => null,
    'mode' => 'server',
    'endpoint',
    'columns' => [],
    'filters' => [],
    'rowKey' => 'id',
    'rowLabel' => 'name',
    'confirmId' => 'confirm-dialog',
    'perPage' => 20,
    'perPageOptions' => [10, 20, 50, 100],
    'searchable' => true,
    'searchPlaceholder' => __('components.table.search_placeholder'),
    'emptyTitle' => __('components.table.empty_title'),
    'emptyMessage' => null,
    'title' => null,
    'description' => null,
    'defaultDirection' => 'asc',
])

@php
    $tableId = $id ?? 'data-table-'.Str::random(8);
    $filterDefinitions = collect($filters)
        ->map(function (array $filter): array {
            $type = $filter['type'] ?? 'select';
            $options = collect($filter['options'] ?? []);
            $empty = $options->first(fn (array $option): bool => (string) ($option['value'] ?? '') === '');

            $normalizedOptions = $type === 'combobox'
                ? $options
                    ->map(fn (array $option): array => [
                        'value' => (string) ($option['value'] ?? ''),
                        'label' => (string) ($option['label'] ?? ''),
                    ])
                    ->values()
                    ->all()
                : $options
                    ->reject(fn (array $option): bool => (string) ($option['value'] ?? '') === '')
                    ->map(fn (array $option): array => [
                        'value' => (string) ($option['value'] ?? ''),
                        'label' => (string) ($option['label'] ?? ''),
                    ])
                    ->values()
                    ->all();

            return [
                'key' => $filter['key'],
                'type' => $type,
                'label' => $filter['label'],
                'placeholder' => $filter['placeholder'] ?? ($empty['label'] ?? $filter['label']),
                'options' => $normalizedOptions,
                'search' => $filter['search'] ?? null,
                'config' => array_merge(
                    ['optionAllowEmptyOption' => true],
                    is_array($filter['config'] ?? null) ? $filter['config'] : [],
                ),
                'wrapperClass' => $filter['wrapperClass'] ?? 'w-full sm:w-44',
            ];
        })
        ->all();
    $groupedFilters = count($filterDefinitions) >= 3;
    $perPageOptions = collect($perPageOptions)
        ->map(fn ($value): int => (int) $value)
        ->push((int) $perPage)
        ->unique()
        ->sort()
        ->values()
        ->all();
    $defaultSort = collect($columns)->first(fn (array $column): bool => (bool) ($column['sortable'] ?? false));
    $config = [
        'mode' => $mode,
        'endpoint' => $endpoint,
        'columns' => $columns,
        'filters' => collect($filters)
            ->map(fn (array $filter): array => [
                'key' => $filter['key'],
                'default' => $filter['default'] ?? '',
            ])
            ->values()
            ->all(),
        'rowKey' => $rowKey,
        'rowLabel' => $rowLabel,
        'confirmId' => $confirmId,
        'perPage' => (int) $perPage,
        'perPageOptions' => $perPageOptions,
        'searchable' => (bool) $searchable,
        'searchPlaceholder' => $searchPlaceholder,
        'emptyTitle' => $emptyTitle,
        'emptyMessage' => $emptyMessage,
        'sort' => $defaultSort['key'] ?? null,
        'direction' => $defaultDirection === 'desc' ? 'desc' : 'asc',
    ];

    $perPageConfig = json_encode([
        'placeholder' => (string) $perPage,
        'hasSearch' => false,
        'toggleTag' => '<button type="button" aria-label="'.e(__('components.table.rows_per_page')).'" class="flex h-8 w-20 items-center justify-between gap-1 rounded-lg border border-slate-300 bg-white px-2.5 text-left text-xs font-medium text-slate-700 shadow-sm focus:outline-none focus:ring-2 focus:border-emerald-600 focus:ring-emerald-600/25"><span data-title class="truncate"></span><svg class="size-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m19.5 8.25-7.5 7.5-7.5-7.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button>',
        'dropdownScope' => 'window',
        'dropdownAutoPlacement' => true,
        'dropdownClasses' => 'z-[110] w-24 rounded-lg border border-slate-200 bg-white p-1 shadow-lg',
        'optionClasses' => 'flex cursor-pointer items-center rounded-md px-2.5 py-1.5 text-xs text-slate-700 hover:bg-slate-100 hs-selected:bg-emerald-50 hs-selected:text-emerald-800',
    ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
@endphp

<div
    id="{{ $tableId }}"
    x-data="dataTable({{ Js::from($config) }})"
    x-on:form-success.window="onFormSuccess($event.detail)"
    x-on:click.window="closeFiltersOnOutside($event)"
    x-on:keydown.escape.window="closeFilterPanel()"
    {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white shadow-xs']) }}
>
    <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            @if ($title)
                <h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3>
            @endif
            @if ($description)
                <p class="mt-0.5 text-xs text-slate-500">{{ $description }}</p>
            @endif
            <p @class(['text-xs text-slate-500', 'mt-1' => $title || $description])>
                <span x-text="total"></span> {{ __('components.table.entries') }}
                <span x-show="activeFilterCount > 0" x-cloak>· <span x-text="activeFilterCount"></span> {{ __('components.table.filters_active') }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-end gap-2" x-ref="filterControls">
            @if ($searchable)
                <div class="relative w-full sm:w-80 lg:w-96">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-9 items-center justify-center text-slate-400">
                        <x-icon name="search" class="size-4" />
                    </span>
                    <input
                        type="search"
                        x-model.debounce.300ms="q"
                        x-on:input.debounce.300ms="onSearch()"
                        placeholder="{{ $searchPlaceholder }}"
                        aria-label="{{ $searchPlaceholder }}"
                        class="block w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25"
                    >
                </div>
            @endif

            @if ($groupedFilters)
                <div class="hs-dropdown relative inline-flex [--auto-close:false]" x-ref="filterDropdown">
                    <button
                        type="button"
                        class="hs-dropdown-toggle inline-flex items-center gap-1.5 rounded-lg border bg-white px-3 py-2 text-xs font-medium shadow-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                        x-bind:class="activeFilterCount > 0 ? 'border-emerald-300 text-emerald-800' : 'border-slate-200 text-slate-600 hover:border-slate-300 hover:text-slate-900'"
                        aria-expanded="false"
                        aria-haspopup="true"
                    >
                        <x-icon name="filter" class="size-3.5" />
                        {{ __('components.table.filter') }}
                        <span
                            class="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-emerald-600 px-1 text-[10px] font-semibold leading-none text-white"
                            x-show="activeFilterCount > 0"
                            x-cloak
                            x-text="activeFilterCount"
                            aria-hidden="true"
                        ></span>
                        <x-icon name="chevron-down" class="size-3.5 text-slate-400" />
                    </button>

                    <div
                        class="hs-dropdown-menu hs-dropdown-open:opacity-100 z-50 hidden w-[min(20rem,calc(100vw-2rem))] rounded-xl border border-slate-200 bg-white p-3 opacity-0 shadow-lg transition-[opacity,margin] duration motion-safe:duration-150"
                        role="group"
                        aria-label="{{ __('components.table.filter') }}"
                    >
                        <div class="grid grid-cols-1 gap-3">
                            @foreach ($filterDefinitions as $filter)
                                @if ($filter['type'] === 'combobox')
                                    <div class="min-w-0" data-filter-combobox="{{ $filter['key'] }}" x-on:combobox-change="setFilter('{{ $filter['key'] }}', $event.detail.value)">
                                        <x-inputs.combobox
                                            :name="$filter['key']"
                                            :value-name="null"
                                            :id="$tableId.'-filter-'.Str::slug($filter['key'])"
                                            :label="$filter['label']"
                                            :placeholder="$filter['placeholder']"
                                            :options="$filter['options']"
                                            wrapper-class="min-w-0"
                                        />
                                    </div>
                                @else
                                    <x-inputs.select
                                        :name="null"
                                        :id="$tableId.'-filter-'.Str::slug($filter['key'])"
                                        :label="$filter['label']"
                                        :placeholder="$filter['placeholder']"
                                        :options="$filter['options']"
                                        :search="$filter['search']"
                                        :config="$filter['config']"
                                        :selected="$filter['default'] ?? null"
                                        wrapper-class="min-w-0"
                                        data-filter-select="{{ $filter['key'] }}"
                                        x-model="filterValues.{{ $filter['key'] }}"
                                        x-on:change="onFilterChange($event)"
                                    />
                                @endif
                            @endforeach
                        </div>

                        <div class="mt-3 flex items-center justify-between gap-2 border-t border-slate-200 px-1 pt-3">
                            <p class="text-xs text-slate-500">
                                <span x-text="activeFilterCount"></span> {{ __('components.table.filters_active') }}
                            </p>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    x-show="activeFilterCount > 0"
                                    x-cloak
                                    x-on:click="clearFilters()"
                                    class="rounded-md px-2 py-1 text-xs font-medium text-emerald-700 transition hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                                >
                                    {{ __('components.table.reset_filters') }}
                                </button>
                                <button
                                    type="button"
                                    x-on:click="closeFilterPanel()"
                                    class="rounded-md px-2 py-1 text-xs font-medium text-slate-600 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                                >
                                    {{ __('components.table.close_filters') }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                @foreach ($filterDefinitions as $filter)
                    @if ($filter['type'] === 'combobox')
                        <div class="{{ $filter['wrapperClass'] }}" data-filter-combobox="{{ $filter['key'] }}" x-on:combobox-change="setFilter('{{ $filter['key'] }}', $event.detail.value)">
                            <x-inputs.combobox
                                :name="$filter['key']"
                                :value-name="null"
                                :id="$tableId.'-filter-'.Str::slug($filter['key'])"
                                :label="$filter['label']"
                                :placeholder="$filter['placeholder']"
                                :options="$filter['options']"
                                wrapper-class="min-w-0"
                            />
                        </div>
                    @else
                        <x-inputs.select
                            :name="null"
                            :id="$tableId.'-filter-'.Str::slug($filter['key'])"
                            :label="$filter['label']"
                            :placeholder="$filter['placeholder']"
                            :options="$filter['options']"
                            :search="$filter['search']"
                            :config="$filter['config']"
                            :selected="$filter['default'] ?? null"
                            size="sm"
                            :wrapper-class="$filter['wrapperClass']"
                            data-filter-select="{{ $filter['key'] }}"
                            x-model="filterValues.{{ $filter['key'] }}"
                            x-on:change="onFilterChange($event)"
                        />
                    @endif
                @endforeach
            @endif

            @if (isset($toolbar) && ! $toolbar->isEmpty())
                {{ $toolbar }}
            @endif

            <button
                type="button"
                x-on:click="refresh()"
                :disabled="loading"
                class="inline-flex size-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-slate-300 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 disabled:cursor-not-allowed disabled:opacity-50"
                aria-label="{{ __('components.table.reload') }}"
            >
                <x-icon name="refresh" class="size-4" x-bind:class="loading ? 'animate-spin' : ''" />
            </button>
        </div>
    </div>

    <div x-show="loading">
        <x-data-table-skeleton :flat="true" :columns="count($columns)" :rows="$mode === 'server' ? 8 : 3" />
    </div>

    <div x-show="error" x-cloak class="p-4">
        <x-feedback type="error" title="{{ __('components.table.load_failed') }}">
            <span x-text="error"></span>
            <button type="button" x-on:click="refresh()" class="mt-2 inline-flex items-center gap-1.5 rounded-md border border-red-200 bg-white px-2.5 py-1 text-xs font-medium text-red-700 hover:bg-red-50">
                <x-icon name="refresh" class="size-3.5" /> {{ __('components.table.retry') }}
            </button>
        </x-feedback>
    </div>

    <div x-show="!loading && !error" x-cloak class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50/70">
                <tr>
                    @foreach ($columns as $column)
                        <th
                            scope="col"
                            @class([
                                'px-4 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500',
                                'text-right' => ($column['align'] ?? 'left') === 'right',
                                'text-left' => ($column['align'] ?? 'left') !== 'right',
                                'hidden sm:table-cell' => (bool) ($column['hideOnMobile'] ?? false),
                            ])
                        >
                            @if ($column['sortable'] ?? false)
                                <button
                                    type="button"
                                    x-on:click="sortBy({{ Js::from($column) }})"
                                    class="inline-flex items-center gap-1 transition hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                                >
                                    {{ $column['label'] }}
                                    <span class="text-[10px] text-emerald-700" x-show="sort === {{ Js::from($column['key']) }}" x-text="direction === 'asc' ? '▲' : '▼'"></span>
                                </button>
                            @else
                                {{ $column['label'] }}
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                <template x-for="row in visibleRows" :key="row[{{ Js::from($rowKey) }}]">
                    <tr class="transition hover:bg-slate-50/70" x-on:click="handleRowAction($event, row)">
                        <template x-for="column in columns" :key="column.key">
                            <td
                                :class="[
                                    'px-4 py-3 text-sm text-slate-700',
                                    column.align === 'right' ? 'text-right' : 'text-left',
                                    column.hideOnMobile ? 'hidden sm:table-cell' : '',
                                ]"
                            >
                                <span x-html="renderCell(row, column)"></span>
                            </td>
                        </template>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div x-show="!loading && !error && visibleRows.length === 0" x-cloak class="p-4">
        <x-feedback variant="empty" :title="$emptyTitle" :message="$emptyMessage">
            <button type="button" x-on:click="refresh()" class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50">
                <x-icon name="refresh" class="size-3.5" /> {{ __('components.table.reload') }}
            </button>
        </x-feedback>
    </div>

    <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between" x-show="!loading && !error && total > 0" x-cloak>
        <p class="text-xs text-slate-500">
            {{ __('components.table.showing') }} <span class="font-medium text-slate-700" x-text="from"></span>–<span class="font-medium text-slate-700" x-text="to"></span>
            {{ __('components.table.of') }} <span class="font-medium text-slate-700" x-text="total"></span> {{ __('components.table.entries') }}
        </p>

        <div class="flex flex-wrap items-center gap-3" x-show="mode === 'server' && total > 0">
            <div class="flex items-center gap-2">
                <label for="{{ $tableId }}-per-page" class="text-xs text-slate-500">{{ __('components.table.rows_per_page') }}</label>
                <select
                    id="{{ $tableId }}-per-page"
                    data-hs-select='{{ $perPageConfig }}'
                    x-on:change="setPerPage(Number($event.target.value))"
                    class="hidden"
                >
                    @foreach ($perPageOptions as $size)
                        <option value="{{ $size }}" @selected((int) $size === (int) $perPage)>{{ $size }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-1">
                <button
                    type="button"
                    x-on:click="setPage(page - 1)"
                    :disabled="page <= 1 || loading"
                    class="inline-flex size-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                    aria-label="{{ __('components.table.previous_page') }}"
                >
                    <x-icon name="chevron-down" class="size-4 rotate-90" />
                </button>

                <template x-for="pageNumber in pages" :key="pageNumber">
                    <button
                        type="button"
                        x-on:click="setPage(pageNumber)"
                        x-text="pageNumber"
                        :class="pageNumber === page ? 'bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-600/20' : 'text-slate-600 hover:bg-slate-100'"
                        class="inline-flex size-8 items-center justify-center rounded-lg text-xs font-medium transition"
                    ></button>
                </template>

                <button
                    type="button"
                    x-on:click="setPage(page + 1)"
                    :disabled="page >= meta.last_page || loading"
                    class="inline-flex size-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                    aria-label="{{ __('components.table.next_page') }}"
                >
                    <x-icon name="chevron-down" class="size-4 -rotate-90" />
                </button>
            </div>
        </div>
    </div>
</div>
