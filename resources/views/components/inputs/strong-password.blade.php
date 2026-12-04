@props([
    'name',
    'label' => null,
    'minLength' => 8,
    'checks' => ['min-length', 'lowercase', 'uppercase', 'numbers', 'special-characters'],
    'showHints' => true,
    'showToggle' => true,
    'error' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'size' => 'md',
    'id' => null,
    'wrapperClass' => '',
])

@php
    $inputId = $id ?? 'strong-password-'.Str::random(8);
    $hintsId = $inputId.'-hints';
    $fieldError = $error ?? ($errors->has($name) ? $errors->first($name) : null);
    $describedBy = $fieldError ? $inputId.'-error' : ($hint ? $inputId.'-hint' : '');
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $inputSizeClasses = match ($size) {
        'sm' => 'h-8 pl-3 pr-10 text-xs',
        'lg' => 'h-12 pl-4 pr-12 text-base',
        default => 'h-10 pl-3 pr-12 text-sm',
    };
    $toggleWidth = $size === 'sm' ? 'w-8' : 'w-10';
    $toggleInset = $size === 'sm' ? 'inset-y-0.5' : 'inset-y-1';

    $allChecks = ['min-length', 'lowercase', 'uppercase', 'numbers', 'special-characters'];
    $activeChecks = array_values(array_intersect($allChecks, (array) $checks));
    $excludedChecks = array_values(array_diff($allChecks, $activeChecks));

    $ruleLabels = [
        'min-length' => __('components.input.password_min_length', ['count' => $minLength]),
        'lowercase' => __('components.input.password_lowercase'),
        'uppercase' => __('components.input.password_uppercase'),
        'numbers' => __('components.input.password_numbers'),
        'special-characters' => __('components.input.password_special'),
    ];

    $config = json_encode(array_filter([
        'target' => '#'.$inputId,
        'hints' => $showHints ? '#'.$hintsId : null,
        'minLength' => (int) $minLength,
        'checksExclude' => $excludedChecks,
        'stripClasses' => 'hs-strong-password:opacity-100 hs-strong-password-accepted:bg-emerald-500 h-1.5 flex-auto rounded-full bg-slate-200 opacity-60 mx-0.5',
    ], static fn ($value): bool => $value !== null), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

    $stateClasses = $fieldError
        ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25'
        : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-600/25';
@endphp

<div class="{{ $wrapperClass }}">
    @if ($label)
        <label for="{{ $inputId }}" class="mb-1.5 block text-sm font-medium text-slate-700">
            {{ $label }}
            @if ($required) <span class="text-red-500" aria-hidden="true">*</span> @endif
        </label>
    @endif

    <div class="relative">
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="password"
            autocomplete="new-password"
            @if ($required) required @endif
            @if ($disabled) disabled @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($fieldError) aria-invalid="true" @endif
            class="block w-full rounded-lg border bg-white {{ $inputSizeClasses }} text-slate-900 shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500 {{ $stateClasses }}"
        >

        @if ($showToggle)
            <button
                type="button"
                data-hs-toggle-password='{"target": "#{{ $inputId }}"}'
                class="absolute {{ $toggleInset }} right-1 flex {{ $toggleWidth }} items-center justify-center rounded-md text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 hs-active:text-emerald-700 motion-safe:duration-150"
                aria-label="{{ __('components.input.show_password') }}"
            >
                <svg class="size-5 hs-active:hidden" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                    <circle cx="12" cy="12" r="2.75" stroke="currentColor" stroke-width="1.7"/>
                </svg>
                <svg class="hidden size-5 hs-active:block" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M3 3l18 18M10.6 6.1A9.6 9.6 0 0 1 12 6c6 0 9.5 6 9.5 6a17 17 0 0 1-2.9 3.5M6.4 7.9A17.4 17.4 0 0 0 2.5 12S6 18 12 18a9.7 9.7 0 0 0 3.2-.55" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                </svg>
            </button>
        @endif
    </div>

    <div
        data-hs-strong-password='{{ $config }}'
        class="mt-2 flex -mx-0.5"
        aria-hidden="true"
    ></div>

    @if ($showHints)
        <div id="{{ $hintsId }}" class="mt-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3">
            <p class="text-xs text-slate-500">
                {{ __('components.input.password_strength') }}
                <span
                    data-hs-strong-password-hints-weakness-text='@json(__('components.input.password_weakness'))'
                    class="font-semibold text-slate-700"
                ></span>
            </p>

            <ul class="mt-2 grid gap-1 text-xs text-slate-500 sm:grid-cols-2">
                @foreach ($activeChecks as $check)
                    <li data-hs-strong-password-hints-rule-text="{{ $check }}" class="hs-strong-password-active:text-emerald-700 flex items-center gap-1.5">
                        <span class="hidden text-emerald-600" data-check>
                            <x-icon name="check-circle" class="size-3.5" />
                        </span>
                        <span class="text-slate-300" data-uncheck>
                            <x-icon name="close" class="size-3.5" />
                        </span>
                        {{ $ruleLabels[$check] ?? $check }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($fieldError)
        <p id="{{ $inputId }}-error" class="mt-1.5 text-sm text-red-600">{{ $fieldError }}</p>
    @elseif ($hint)
        <p id="{{ $inputId }}-hint" class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
    @endif
</div>
