@props([
    'tableId',
    'filterDefinitions' => [],
    'context' => 'toolbar',
    'calendarZIndex' => 'z-[60]',
    'idSuffix' => '',
])

{{--
    Render daftar field filter untuk data-table.

    `context` menentukan pembungkus tiap field:
    - `toolbar`: item inline yang bisa dipindah ke panel overflow oleh data-table.js
    - `panel`: field penuh (modal/overlay/strip) dengan label terlihat

    `idSuffix` dipakai saat strip filter dirender dua kali (desktop di dalam tabel,
    mobile di atas kartu) agar id input tidak duplikat.

    Komponen ini dipakai di dalam root `x-data="dataTable(...)"`, jadi binding
    Alpine (`x-model`, `x-on:*`) tetap berjalan.
--}}

@foreach ($filterDefinitions as $filter)
    <div
        @if ($context === 'toolbar')
            class="shrink-0 {{ $filter['wrapperClass'] }}"
            data-toolbar-item="{{ $filter['key'] }}"
        @else
            class="w-full {{ $filter['colSpanClass'] ?? '' }}"
            data-filter-field="{{ $filter['key'] }}"
        @endif
    >
        @if ($filter['type'] === 'combobox')
            <div class="w-full min-w-0" data-filter-combobox="{{ $filter['key'] }}" x-on:combobox-change="setFilter('{{ $filter['key'] }}', $event.detail.value)">
                <x-inputs.combobox
                    :name="$filter['key']"
                    :value-name="null"
                    :id="$tableId.'-filter-'.Str::slug($filter['key']).$idSuffix"
                    :label="$context === 'toolbar' ? null : $filter['label']"
                    :placeholder="$filter['placeholder']"
                    :options="$filter['options']"
                    :wrapper-class="$context === 'toolbar' ? 'min-w-0' : 'w-full'"
                />
            </div>
        @elseif ($filter['type'] === 'date')
            <x-inputs.date
                :name="$filter['key']"
                :id="$tableId.'-filter-'.Str::slug($filter['key']).$idSuffix"
                :label="$context === 'toolbar' ? null : $filter['label']"
                :placeholder="$filter['placeholder']"
                data-filter-date="{{ $filter['key'] }}"
                :aria-label="$filter['label']"
                :wrapper-class="$context === 'toolbar' ? 'w-full min-w-0' : 'w-full'"
                :calendar-class="$calendarZIndex"
            />
        @else
            <x-inputs.select
                :name="null"
                :id="$tableId.'-filter-'.Str::slug($filter['key']).$idSuffix"
                :label="$context === 'toolbar' ? null : $filter['label']"
                :placeholder="$filter['placeholder']"
                :options="$filter['options']"
                :search="$filter['search']"
                :config="$filter['config']"
                :selected="$filter['default'] ?? null"
                size="md"
                :wrapper-class="$context === 'toolbar' ? 'w-full min-w-0' : 'w-full'"
                data-filter-select="{{ $filter['key'] }}"
                x-model="filterValues.{{ $filter['key'] }}"
                x-on:change="onFilterChange($event)"
            />
        @endif
    </div>
@endforeach
