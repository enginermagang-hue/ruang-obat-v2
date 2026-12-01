@props([
    'variant' => 'alert',
    'type' => 'info',
    'title' => null,
    'message' => null,
    'dismissible' => false,
])

@php
    $types = [
        'info' => [
            'icon' => 'info',
            'wrapper' => 'border-sky-200 bg-sky-50 text-sky-800',
            'iconClass' => 'text-sky-500',
            'titleClass' => 'text-sky-900',
        ],
        'success' => [
            'icon' => 'check-circle',
            'wrapper' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            'iconClass' => 'text-emerald-500',
            'titleClass' => 'text-emerald-900',
        ],
        'warning' => [
            'icon' => 'alert',
            'wrapper' => 'border-amber-200 bg-amber-50 text-amber-800',
            'iconClass' => 'text-amber-500',
            'titleClass' => 'text-amber-900',
        ],
        'error' => [
            'icon' => 'alert',
            'wrapper' => 'border-red-200 bg-red-50 text-red-800',
            'iconClass' => 'text-red-500',
            'titleClass' => 'text-red-900',
        ],
    ];

    $theme = $types[$type] ?? $types['info'];
    $isToast = $variant === 'toast';
    $isEmpty = $variant === 'empty';
@endphp

@if ($isEmpty)
    <div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center']) }}>
        <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
            <x-icon name="inbox" class="size-6" />
        </span>
        <p class="mt-4 text-sm font-semibold text-slate-800">{{ $title ?? __('components.feedback.empty_title') }}</p>
        @if ($message)
            <p class="mt-1 max-w-sm text-sm text-slate-500">{{ $message }}</p>
        @endif
        @if (! $slot->isEmpty())
            <div class="mt-5">{{ $slot }}</div>
        @endif
    </div>
@else
    <div
        @if ($dismissible) x-data="{ visible: true }" x-show="visible" @endif
        role="{{ $isToast ? 'status' : 'alert' }}"
        @if ($isToast) aria-live="polite" @endif
        {{ $attributes->merge(['class' => trim(($isToast ? 'pointer-events-auto ' : '').'flex items-start gap-3 rounded-lg border p-3.5 text-sm shadow-sm '.$theme['wrapper'])]) }}
    >
        <x-icon :name="$theme['icon']" class="mt-0.5 size-5 shrink-0 {{ $theme['iconClass'] }}" />

        <div class="min-w-0 flex-1">
            @if ($title)
                <p class="font-semibold {{ $theme['titleClass'] }}">{{ $title }}</p>
            @endif
            @if ($message)
                <p class="{{ $title ? 'mt-0.5' : '' }}">{{ $message }}</p>
            @endif
            @if (! $slot->isEmpty())
                <div class="{{ $title || $message ? 'mt-1' : '' }}">{{ $slot }}</div>
            @endif
        </div>

        @if ($dismissible)
            <button type="button" x-on:click="visible = false" class="-m-1 rounded-md p-1 opacity-70 transition hover:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-current" aria-label="{{ __('components.feedback.dismiss') }}">
                <x-icon name="close" class="size-4" />
            </button>
        @endif
    </div>
@endif
