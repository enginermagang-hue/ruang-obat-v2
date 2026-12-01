@props([
    'rows' => 8,
    'columns' => 4,
    'flat' => false,
])

@php
    $columnCount = is_array($columns) ? count($columns) : (int) $columns;
    $columnCount = max(1, $columnCount);
    $rowCount = max(1, (int) $rows);
    $widths = ['w-24', 'w-40', 'w-28', 'w-16', 'w-36', 'w-20'];
    $wrapperClasses = $flat
        ? 'bg-white'
        : 'overflow-hidden rounded-xl border border-slate-200 bg-white';
@endphp

<div
    {{ $attributes->merge(['class' => $wrapperClasses]) }}
    aria-busy="true"
    aria-live="polite"
    aria-label="{{ __('components.table.loading') }}"
>
    <div class="pointer-events-none min-w-full overflow-x-auto">
        <table class="min-w-full">
            <thead class="border-b border-slate-200 bg-slate-50/70">
                <tr>
                    @for ($column = 0; $column < $columnCount; $column++)
                        <th scope="col" class="px-4 py-3">
                            <span class="block h-3 {{ $widths[$column % count($widths)] }} rounded bg-slate-200 motion-safe:animate-pulse motion-reduce:animate-none"></span>
                        </th>
                    @endfor
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @for ($row = 0; $row < $rowCount; $row++)
                    <tr @class(['hidden sm:table-row' => $row >= 5 && $rowCount > 5])>
                        @for ($column = 0; $column < $columnCount; $column++)
                            <td class="px-4 py-3.5">
                                <span class="block h-3 {{ $widths[($row + $column) % count($widths)] }} rounded bg-slate-200 motion-safe:animate-pulse motion-reduce:animate-none"></span>
                            </td>
                        @endfor
                    </tr>
                @endfor
            </tbody>
        </table>
    </div>
</div>
