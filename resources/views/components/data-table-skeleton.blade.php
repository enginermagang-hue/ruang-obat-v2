@props([
    'rows' => 8,
    'columns' => 4,
    'flat' => false,
    'mobileCard' => false,
])

@php
    $columnDefinitions = is_array($columns)
        ? array_values($columns)
        : array_fill(0, max(1, (int) $columns), []);
    $columnCount = max(1, count($columnDefinitions));
    $rowCount = max(1, (int) $rows);
    $widths = ['w-1/2', 'w-3/4', 'w-2/3', 'w-1/3', 'w-4/5', 'w-2/5'];
    $wrapperClasses = $flat
        ? 'bg-white'
        : 'overflow-hidden rounded-xl border border-slate-200 bg-white';
    $cardCount = min($rowCount, 3);
@endphp

<div
    {{ $attributes->merge(['class' => $wrapperClasses]) }}
    aria-busy="true"
    aria-live="polite"
    aria-label="{{ __('components.table.loading') }}"
>
    <div @class(['pointer-events-none overflow-hidden', 'hidden sm:block' => $mobileCard])>
        <table class="w-full">
            <thead class="border-b border-slate-200 bg-slate-50/70">
                <tr>
                    @foreach ($columnDefinitions as $column)
                        <th
                            scope="col"
                            @class([
                                'px-4 py-3',
                                'hidden sm:table-cell' => (bool) ($column['hideOnMobile'] ?? false),
                            ])
                        >
                            <span class="block h-3 {{ $widths[$loop->index % count($widths)] }} rounded bg-slate-200 motion-safe:animate-pulse motion-reduce:animate-none"></span>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @for ($row = 0; $row < $rowCount; $row++)
                    <tr @class(['hidden sm:table-row' => $row >= 5 && $rowCount > 5])>
                        @foreach ($columnDefinitions as $column)
                            <td
                                @class([
                                    'px-4 py-3',
                                    'hidden sm:table-cell' => (bool) ($column['hideOnMobile'] ?? false),
                                ])
                            >
                                <span class="block h-3 {{ $widths[($row + $loop->index) % count($widths)] }} rounded bg-slate-200 motion-safe:animate-pulse motion-reduce:animate-none"></span>
                            </td>
                        @endforeach
                    </tr>
                @endfor
            </tbody>
        </table>
    </div>

    @if ($mobileCard)
        <div class="grid gap-3 p-3 sm:hidden">
            @for ($card = 0; $card < $cardCount; $card++)
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <span class="block h-3 w-2/3 rounded bg-slate-200 motion-safe:animate-pulse motion-reduce:animate-none"></span>
                    <span class="mt-2 block h-2.5 w-1/2 rounded bg-slate-100 motion-safe:animate-pulse motion-reduce:animate-none"></span>
                    <div class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-3">
                        <span class="block h-3 w-3/4 rounded bg-slate-200 motion-safe:animate-pulse motion-reduce:animate-none"></span>
                        <span class="block h-3 w-3/4 rounded bg-slate-200 motion-safe:animate-pulse motion-reduce:animate-none"></span>
                    </div>
                </div>
            @endfor
        </div>
    @endif
</div>
