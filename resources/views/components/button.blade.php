@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'loading' => false,
    'loadingBind' => null,
    'disabled' => false,
    'loadingText' => __('components.button.loading'),
    'icon' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-lg font-semibold shadow-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 motion-safe:duration-150';

    $variants = [
        'primary' => 'bg-emerald-700 text-white hover:bg-emerald-800 focus-visible:ring-emerald-600',
        'secondary' => 'border border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50 focus-visible:ring-emerald-600',
        'ghost' => 'text-slate-600 shadow-none hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-emerald-600',
        'danger' => 'bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-500',
        'warning' => 'bg-amber-500 text-white hover:bg-amber-600 focus-visible:ring-amber-400',
        'soft' => 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100 focus-visible:ring-emerald-600',
    ];

    $sizes = [
        'sm' => 'h-8 px-3 text-xs',
        'md' => 'h-10 px-4 text-sm',
        'lg' => 'h-12 px-5 text-base',
        'icon' => 'size-10 p-2.5 text-sm',
    ];

    $classes = implode(' ', [
        $base,
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
    ]);

    $isDisabled = $disabled || $loading;
    $dynamicLoading = is_string($loadingBind) && trim($loadingBind) !== '';
@endphp

@if ($href !== null && ! $isDisabled)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if (isset($icon))
            {{ $icon }}
        @endif
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        @disabled($isDisabled)
        @if ($loading) aria-busy="true" @endif
        @if ($dynamicLoading) x-bind:aria-busy="{{ $loadingBind }} ? 'true' : null" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if ($dynamicLoading)
            <svg x-show="{{ $loadingBind }}" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.25" stroke-width="2.5"/>
                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
            <span x-show="{{ $loadingBind }}" x-cloak>{{ $loadingText }}</span>
            <span x-show="!{{ $loadingBind }}" class="inline-flex items-center gap-2">
                @if (isset($icon))
                    {{ $icon }}
                @endif
                {{ $slot }}
            </span>
        @elseif ($loading)
            <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.25" stroke-width="2.5"/>
                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
            <span>{{ $loadingText }}</span>
        @else
            @if (isset($icon))
                {{ $icon }}
            @endif
            {{ $slot }}
        @endif
    </button>
@endif
