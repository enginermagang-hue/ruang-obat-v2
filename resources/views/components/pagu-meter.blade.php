@props([
    'pagu' => 0,
    'committed' => 0,
    'actual' => 0,
    'fundSource' => null,
    'year' => null,
    'warning' => null,
])

@php
    $paguValue = max(0, (float) $pagu);
    $committedValue = min($paguValue, max(0, (float) $committed));
    $actualValue = min($committedValue, max(0, (float) $actual));
    $remaining = max(0, $paguValue - $committedValue);

    $committedPct = $paguValue > 0 ? min(100, $committedValue / $paguValue * 100) : 0;
    $actualPct = $paguValue > 0 ? min($committedPct, $actualValue / $paguValue * 100) : 0;
    $remainingPct = max(0, 100 - $committedPct);

    $isLow = $paguValue > 0 && $remaining / $paguValue < 0.1;
    $warningMessage = is_string($warning) ? $warning : ($warning ? __('components.pagu.warning_low') : null);
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white p-5 shadow-sm']) }}>
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <p class="text-sm font-semibold text-slate-900">{{ $fundSource ?? __('components.pagu.title') }}</p>
            @if ($year !== null)
                <p class="text-xs text-slate-500">{{ __('components.pagu.year', ['year' => $year]) }}</p>
            @endif
        </div>
        <p class="text-sm font-semibold text-slate-900">{{ format_rupiah($remaining) }}</p>
    </div>

    <div
        class="mt-4 flex h-2.5 w-full overflow-hidden rounded-full bg-slate-100"
        role="progressbar"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-valuenow="{{ (int) round($committedPct) }}"
        aria-label="{{ __('components.pagu.usage_aria', ['name' => $fundSource ?? __('components.pagu.fallback_name')]) }}"
    >
        <span class="h-full bg-emerald-600" style="width: {{ $actualPct }}%"></span>
        <span class="h-full bg-amber-300" style="width: {{ max(0, $committedPct - $actualPct) }}%"></span>
        <span class="h-full bg-transparent" style="width: {{ $remainingPct }}%"></span>
    </div>

    <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 text-xs sm:grid-cols-4">
        <div>
            <dt class="text-slate-500">{{ __('components.pagu.budget') }}</dt>
            <dd class="mt-0.5 font-medium text-slate-800">{{ format_rupiah($paguValue) }}</dd>
        </div>
        <div>
            <dt class="text-slate-500">{{ __('components.pagu.committed') }}</dt>
            <dd class="mt-0.5 font-medium text-slate-800">{{ format_rupiah($committedValue) }}</dd>
        </div>
        <div>
            <dt class="text-slate-500">{{ __('components.pagu.actual') }}</dt>
            <dd class="mt-0.5 font-medium text-slate-800">{{ format_rupiah($actualValue) }}</dd>
        </div>
        <div>
            <dt class="text-slate-500">{{ __('components.pagu.remaining') }}</dt>
            <dd class="mt-0.5 font-medium {{ $isLow ? 'text-red-600' : 'text-emerald-700' }}">{{ format_rupiah($remaining) }}</dd>
        </div>
    </dl>

    <div class="mt-3 flex flex-wrap items-center gap-4 text-[11px] text-slate-500">
        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-emerald-600"></span>{{ __('components.pagu.actual') }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-amber-300"></span>{{ __('components.pagu.committed') }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-slate-200"></span>{{ __('components.pagu.remaining') }}</span>
    </div>

    @if ($warningMessage !== null)
        <p class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
            <span>{{ $warningMessage }}</span>
        </p>
    @endif
</div>
