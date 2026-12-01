@props([
    'title' => __('components.doc.title'),
    'number' => null,
    'date' => null,
    'status' => null,
    'statusGroup' => 'po_status',
    'facility' => null,
    'qr' => true,
    'meta' => [],
])

@php
    $statusTones = [
        'draft' => 'bg-slate-100 text-slate-600 ring-slate-500/15',
        'submitted' => 'bg-amber-50 text-amber-800 ring-amber-600/15',
        'pending' => 'bg-amber-50 text-amber-800 ring-amber-600/15',
        'in_transit' => 'bg-sky-50 text-sky-700 ring-sky-600/15',
        'issued' => 'bg-sky-50 text-sky-700 ring-sky-600/15',
        'partial' => 'bg-amber-50 text-amber-800 ring-amber-600/15',
        'partially_received' => 'bg-amber-50 text-amber-800 ring-amber-600/15',
        'approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'verified' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'received' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'sent' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'closed' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'posted' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'rejected' => 'bg-red-50 text-red-700 ring-red-600/15',
        'cancelled' => 'bg-red-50 text-red-700 ring-red-600/15',
        'failed' => 'bg-red-50 text-red-700 ring-red-600/15',
    ];

    $tone = $statusTones[$status] ?? 'bg-slate-100 text-slate-600 ring-slate-500/15';

    $formattedDate = null;
    if ($date !== null) {
        try {
            $formattedDate = $date instanceof \DateTimeInterface
                ? \Carbon\CarbonImmutable::instance($date)->translatedFormat('j F Y')
                : \Carbon\CarbonImmutable::parse((string) $date)->translatedFormat('j F Y');
        } catch (\Throwable) {
            $formattedDate = (string) $date;
        }
    }

    $qrImage = is_string($qr) && $qr !== '' ? $qr : null;
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white shadow-sm']) }}>
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 p-5 sm:p-6">
        <div class="flex items-start gap-3">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-700 text-white">
                <x-icon name="pill" class="size-6" />
            </span>
            <div>
                <p class="text-sm font-semibold tracking-tight text-slate-900">{{ config('app.name', 'Ruang Obat') }}</p>
                <p class="text-xs text-slate-500">{{ $facility ?? __('components.doc.tagline') }}</p>
            </div>
        </div>

        <div class="text-right">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $title }}</p>
            <p class="mt-1 text-base font-semibold text-slate-900">{{ $number ?? '—' }}</p>
            @if ($formattedDate !== null)
                <p class="mt-0.5 text-xs text-slate-500">{{ $formattedDate }}</p>
            @endif
        </div>
    </div>

    <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
        <div class="min-w-0 flex-1">
            @if ($status !== null)
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $tone }}">
                    {{ enum_label($statusGroup, $status) }}
                </span>
            @endif

            @if ($meta !== [])
                <dl class="mt-4 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                    @foreach ($meta as $label => $value)
                        <div class="flex items-baseline justify-between gap-3 border-b border-dashed border-slate-100 pb-1.5">
                            <dt class="text-slate-500">{{ $label }}</dt>
                            <dd class="text-right font-medium text-slate-800">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif

            @if (! $slot->isEmpty())
                <div class="mt-4">{{ $slot }}</div>
            @endif
        </div>

        @if ($qr !== false)
            <div class="flex flex-col items-center gap-1.5 text-[10px] text-slate-400">
                @if ($qrImage !== null)
                    <img src="{{ $qrImage }}" alt="{{ __('components.doc.qr_alt') }}" class="size-24 rounded-lg border border-slate-200 bg-white p-1">
                @else
                    <span class="flex size-24 items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50 text-slate-400">
                        <x-icon name="qr" class="size-8" />
                    </span>
                @endif
                <span>{{ __('components.doc.verify') }}</span>
            </div>
        @endif
    </div>
</div>
