@props([
    'qty' => 0,
    'minimum' => 0,
    'lastUsedAt' => null,
    'unit' => null,
    'label' => null,
])

@php
    $quantity = (float) $qty;
    $min = (float) $minimum;

    $lastUsed = null;
    if ($lastUsedAt !== null) {
        try {
            $lastUsed = $lastUsedAt instanceof \DateTimeInterface
                ? \Carbon\CarbonImmutable::instance($lastUsedAt)
                : \Carbon\CarbonImmutable::parse((string) $lastUsedAt);
        } catch (\Throwable) {
            $lastUsed = null;
        }
    }

    $isDead = $quantity > 0 && $lastUsed !== null && $lastUsed->lt(\Carbon\CarbonImmutable::now()->subDays(180));

    if ($quantity <= 0) {
        $tone = 'red';
        $status = __('components.badge_stock.empty');
    } elseif ($isDead) {
        $tone = 'slate';
        $status = __('components.badge_stock.dead');
    } elseif ($min > 0 && $quantity < $min) {
        $tone = 'amber';
        $status = __('components.badge_stock.low');
    } elseif ($min > 0 && $quantity > $min * 3) {
        $tone = 'sky';
        $status = __('components.badge_stock.overstock');
    } else {
        $tone = 'emerald';
        $status = __('components.badge_stock.safe');
    }

    $tones = [
        'red' => 'bg-red-50 text-red-700 ring-red-600/15',
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-600/15',
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-600/15',
        'slate' => 'bg-slate-100 text-slate-600 ring-slate-500/15',
    ];

    $dots = [
        'red' => 'bg-red-500',
        'amber' => 'bg-amber-500',
        'emerald' => 'bg-emerald-500',
        'sky' => 'bg-sky-500',
        'slate' => 'bg-slate-400',
    ];

    $qtyLabel = format_qty($quantity).($unit ? ' '.$unit : '');
    $display = $label ?? $status;
@endphp

<span
    title="{{ __('components.badge_stock.title', ['qty' => $qtyLabel]) }}{{ $min > 0 ? ' · '.__('components.badge_stock.minimum', ['qty' => format_qty($min).($unit ? ' '.$unit : '')]) : '' }}"
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset '.$tones[$tone]]) }}
>
    <span class="size-1.5 rounded-full {{ $dots[$tone] }}" aria-hidden="true"></span>
    {{ $display }}
    @if ($label !== null)
        <span class="font-normal opacity-80">{{ $qtyLabel }}</span>
    @endif
</span>
