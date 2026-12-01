@props([
    'edDate' => null,
    'label' => null,
])

@php
    $date = null;

    try {
        if ($edDate instanceof \DateTimeInterface) {
            $date = \Carbon\CarbonImmutable::instance($edDate)->endOfDay();
        } elseif (is_string($edDate) && trim($edDate) !== '') {
            $value = trim($edDate);
            $date = preg_match('/^\d{4}-\d{2}$/', $value) === 1
                ? \Carbon\CarbonImmutable::createFromFormat('!Y-m', $value)->endOfMonth()->endOfDay()
                : \Carbon\CarbonImmutable::parse($value)->endOfDay();
        }
    } catch (\Throwable) {
        $date = null;
    }

    if ($date === null) {
        $tone = 'slate';
        $months = null;
        $display = __('components.badge_ed.unknown');
        $title = __('components.badge_ed.unknown_title');
    } else {
        $today = \Carbon\CarbonImmutable::now()->startOfDay();
        $days = (int) $today->diffInDays($date->startOfDay(), false);
        $months = (int) $today->diffInMonths($date->startOfDay(), false);

        if ($days < 0) {
            $tone = 'red';
            $display = __('components.badge_ed.expired');
        } elseif ($months < 6) {
            $tone = 'red';
            $display = $months < 1 ? __('components.badge_ed.less_than_month') : __('components.badge_ed.months', ['count' => $months]);
        } elseif ($months <= 12) {
            $tone = 'amber';
            $display = __('components.badge_ed.months', ['count' => $months]);
        } else {
            $tone = 'emerald';
            $display = __('components.badge_ed.months', ['count' => $months]);
        }

        $title = __('components.badge_ed.valid_until', ['date' => $date->translatedFormat('j F Y')]);
    }

    $tones = [
        'red' => 'bg-red-50 text-red-700 ring-red-600/15',
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-600/15',
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'slate' => 'bg-slate-100 text-slate-600 ring-slate-500/15',
    ];

    $dots = [
        'red' => 'bg-red-500',
        'amber' => 'bg-amber-500',
        'emerald' => 'bg-emerald-500',
        'slate' => 'bg-slate-400',
    ];
@endphp

<span
    title="{{ $title }}"
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset '.$tones[$tone]]) }}
>
    <span class="size-1.5 rounded-full {{ $dots[$tone] }}" aria-hidden="true"></span>
    {{ $label ?? $display }}
</span>
