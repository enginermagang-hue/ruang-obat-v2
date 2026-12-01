@php
    $isCompact = (bool) ($compact ?? false);
    $showFund = (bool) ($showFund ?? false);
    $showGranted = (bool) ($showGranted ?? false);
    $grantedEditable = (bool) ($grantedEditable ?? false);
@endphp

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-100 text-sm {{ $isCompact ? 'text-xs' : '' }}">
        <thead class="{{ $isCompact ? 'bg-slate-50/60' : 'bg-slate-50/80' }}">
            <tr class="text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                <th scope="col" class="sticky left-0 z-10 min-w-56 bg-slate-50 px-3 py-2.5">{{ __('components.lplpo_table.columns.drug') }}</th>
                <th scope="col" class="px-3 py-2.5 text-right">{{ __('components.lplpo_table.columns.start') }}</th>
                <th scope="col" class="px-3 py-2.5 text-right">{{ __('components.lplpo_table.columns.received') }}</th>
                <th scope="col" class="px-3 py-2.5 text-right">{{ __('components.lplpo_table.columns.provision') }}</th>
                <th scope="col" class="px-3 py-2.5 text-right">{{ __('components.lplpo_table.columns.usage') }}</th>
                <th scope="col" class="px-3 py-2.5 text-right">{{ __('components.lplpo_table.columns.remaining') }}</th>
                <th scope="col" class="px-3 py-2.5 text-right">{{ __('components.lplpo_table.columns.so') }}</th>
                <th scope="col" class="px-3 py-2.5 text-right">{{ __('components.lplpo_table.columns.request') }}</th>
                @if ($showGranted)
                    <th scope="col" class="px-3 py-2.5 text-right">{{ __('components.lplpo_table.columns.granted') }}</th>
                @endif
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($lines as $line)
                <tr class="hover:bg-slate-50/60">
                    <td class="sticky left-0 z-10 bg-white px-3 py-2.5">
                        <span class="block font-medium text-slate-800">{{ $line['drug'] }}</span>
                        @if (($line['note'] ?? null) !== null)
                            <span class="mt-0.5 block text-[10px] font-normal text-slate-400">{{ $line['note'] }}</span>
                        @endif
                        @if ($showFund && ($line['per_fund'] ?? []) !== [])
                            <span class="mt-0.5 block text-[10px] font-normal text-slate-400">
                                @foreach ($line['per_fund'] as $source => $fund)
                                    {{ $source }}: {{ format_qty($fund['start'] ?? 0) }}/{{ format_qty($fund['received'] ?? 0) }}/{{ format_qty($fund['out'] ?? 0) }}@if (! $loop->last) · @endif
                                @endforeach
                            </span>
                        @endif
                    </td>
                    <td class="px-3 py-2.5 text-right tabular-nums text-slate-600">{{ format_qty($line['stock_start_base']) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums text-slate-600">{{ format_qty($line['received_base']) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums font-medium text-slate-800">{{ format_qty($line['provision_base']) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums text-slate-600">{{ format_qty($line['usage_base']) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums {{ $line['stock_end_base'] <= 0 ? 'text-red-600' : 'text-slate-700' }}">{{ format_qty($line['stock_end_base']) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums text-slate-600">{{ format_qty($line['stock_optimum_base']) }}</td>
                    <td class="px-3 py-2.5 text-right">
                        <span class="inline-flex min-w-12 justify-end rounded-md px-1.5 py-0.5 tabular-nums {{ $line['requested_base'] > 0 ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-400' }}">
                            {{ format_qty($line['requested_base']) }}
                        </span>
                    </td>
                    @if ($showGranted)
                        <td class="px-3 py-2.5 text-right tabular-nums text-slate-700">
                            @if ($grantedEditable && ($line['id'] ?? null) !== null)
                                <input
                                    type="number"
                                    min="0"
                                    step="any"
                                    data-granted
                                    data-line-id="{{ $line['id'] }}"
                                    value="{{ (float) ($line['granted_base'] ?? $line['requested_base']) }}"
                                    aria-label="{{ __('components.lplpo_table.columns.granted') }} {{ $line['drug'] }}"
                                    class="block w-24 rounded-lg border border-slate-300 bg-white px-2 py-1 text-right text-sm tabular-nums text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25"
                                >
                            @else
                                {{ ($line['granted_base'] ?? null) === null ? '—' : format_qty($line['granted_base']) }}
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 8 + ($showGranted ? 1 : 0) }}" class="px-3 py-10 text-center text-sm text-slate-400">{{ __('components.lplpo_table.empty') }}</td>
                </tr>
            @endforelse
        </tbody>
        @if (($totals ?? null) !== null && $lines !== [])
            <tfoot class="border-t-2 border-slate-200 bg-slate-50/80 font-semibold text-slate-800">
                <tr>
                    <td class="sticky left-0 z-10 bg-slate-50 px-3 py-2.5 text-xs uppercase tracking-wider text-slate-500">{{ __('components.lplpo_table.total') }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums">{{ format_qty($totals['stock_start_base']) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums">{{ format_qty($totals['received_base']) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums">{{ format_qty($totals['provision_base']) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums">{{ format_qty($totals['usage_base']) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums">{{ format_qty($totals['stock_end_base']) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums">{{ format_qty($totals['stock_optimum_base']) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums text-emerald-800">{{ format_qty($totals['requested_base']) }}</td>
                    @if ($showGranted)
                        <td class="px-3 py-2.5 text-right tabular-nums text-emerald-800">{{ format_qty($totals['granted_base'] ?? 0) }}</td>
                    @endif
                </tr>
            </tfoot>
        @endif
    </table>
</div>
