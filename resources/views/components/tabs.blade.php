@props([
    'id' => null,
    'tabs' => [],
    'variant' => 'underline',
    'orientation' => 'horizontal',
    'align' => 'start',
    'scrollable' => false,
    'equalWidth' => false,
    'selected' => null,
    'label' => __('components.tabs.label'),
])

@php
    $id ??= 'tabs-'.Str::random(8);
    $validVariants = ['underline', 'underline-bar', 'segmented', 'card'];
    $validAlignments = ['start', 'center', 'end'];
    $variant = in_array($variant, $validVariants, true) ? $variant : 'underline';
    $orientation = $orientation === 'vertical' ? 'vertical' : 'horizontal';
    $align = in_array($align, $validAlignments, true) ? $align : 'start';
    $normalizedTabs = collect($tabs)
        ->filter(fn (array $tab): bool => filled($tab['key'] ?? null) && filled($tab['label'] ?? null))
        ->values();
    $tabKeys = $normalizedTabs->pluck('key');
    $duplicateTabKeys = $tabKeys->duplicates()->isNotEmpty();
    $tabSlugs = $normalizedTabs->map(fn (array $tab): string => Str::slug((string) $tab['key']));
    $duplicateTabIds = $tabSlugs->duplicates()->isNotEmpty();
    $emptyTabIds = $tabSlugs->contains('');
    if ($duplicateTabKeys || $duplicateTabIds || $emptyTabIds) {
        throw new InvalidArgumentException('Tab keys must be unique and produce distinct IDs.');
    }

    $enabledTabs = $normalizedTabs->reject(fn (array $tab): bool => $tab['disabled'] ?? false);
    if ($enabledTabs->isEmpty()) {
        throw new InvalidArgumentException('At least one tab must be enabled.');
    }

    $selectedTab = (string) ($enabledTabs->firstWhere('key', $selected)['key']
        ?? $enabledTabs->first()['key']);

    $tabListClasses = implode(' ', [
        'flex',
        $orientation === 'vertical' ? 'flex-col' : 'gap-x-1',
        $scrollable && $orientation === 'horizontal' ? 'overflow-x-auto whitespace-nowrap [&>[role=tab]]:shrink-0' : '',
        $equalWidth && $orientation === 'horizontal' ? '[&>[role=tab]]:flex-1' : '',
        $align === 'center' && $orientation === 'horizontal' ? 'justify-center' : '',
        $align === 'end' && $orientation === 'horizontal' ? 'justify-end' : '',
        $align === 'center' && $orientation === 'vertical' ? 'items-center' : '',
        $align === 'end' && $orientation === 'vertical' ? 'items-end' : '',
        $variant === 'underline' && $orientation === 'horizontal' ? 'border-b border-slate-200' : '',
        $variant === 'underline' && $orientation === 'vertical' ? 'border-e border-slate-200' : '',
        $variant === 'underline-bar' && $orientation === 'horizontal' ? 'border-b-2 border-slate-200' : '',
        $variant === 'underline-bar' && $orientation === 'vertical' ? 'border-e-2 border-slate-200' : '',
        $variant === 'segmented' ? 'w-fit rounded-lg bg-slate-100 p-1' : '',
        $variant === 'card' ? 'gap-x-1 rounded-xl border border-slate-200 bg-slate-50 p-1' : '',
        $orientation === 'vertical' ? 'w-fit' : '',
    ]);

    $tabClasses = match ($variant) {
        'underline' => 'relative -mb-px inline-flex items-center justify-center gap-2 border-b-2 border-transparent px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 disabled:pointer-events-none disabled:opacity-50 hs-tab-active:border-emerald-600 hs-tab-active:text-emerald-800',
        'underline-bar' => 'relative -mb-0.5 inline-flex items-center justify-center gap-2 border-b-4 border-transparent px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 disabled:pointer-events-none disabled:opacity-50 hs-tab-active:border-emerald-600 hs-tab-active:text-emerald-800',
        'segmented' => 'inline-flex items-center justify-center gap-2 rounded-md px-3 py-2 text-sm font-medium text-slate-600 transition hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 disabled:pointer-events-none disabled:opacity-50 hs-tab-active:bg-white hs-tab-active:text-slate-900 hs-tab-active:shadow-sm',
        'card' => 'inline-flex items-center justify-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-white/70 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 disabled:pointer-events-none disabled:opacity-50 hs-tab-active:bg-white hs-tab-active:text-emerald-800 hs-tab-active:shadow-sm',
    };

    if ($orientation === 'vertical') {
        $tabClasses .= ' w-full justify-start';
        if ($variant === 'underline') {
            $tabClasses .= ' -ms-px border-b-0 border-s-2';
        } elseif ($variant === 'underline-bar') {
            $tabClasses .= ' -ms-0.5 border-b-0 border-s-4';
        }
    }
@endphp

<div {{ $attributes->merge(['class' => $orientation === 'vertical' ? 'grid gap-4 sm:grid-cols-[12rem_minmax(0,1fr)]' : '']) }}>
    <nav
        id="{{ $id }}"
        class="{{ $tabListClasses }}"
        aria-label="{{ $label }}"
        aria-orientation="{{ $orientation }}"
        role="tablist"
    >
        @foreach ($normalizedTabs as $tab)
            @php
                $key = (string) $tab['key'];
                $tabDomId = $id.'-tab-'.Str::slug($key);
                $panelDomId = $id.'-panel-'.Str::slug($key);
                $isSelected = $key === (string) $selectedTab;
            @endphp

            <button
                type="button"
                id="{{ $tabDomId }}"
                @class([$tabClasses, 'active' => $isSelected])
                aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                aria-controls="{{ $panelDomId }}"
                @if (! ($tab['disabled'] ?? false)) data-hs-tab="#{{ $panelDomId }}" @endif
                aria-disabled="{{ ($tab['disabled'] ?? false) ? 'true' : 'false' }}"
                role="tab"
                @if ($tab['disabled'] ?? false)
                    tabindex="-1"
                @elseif ($isSelected)
                    tabindex="0"
                @else
                    tabindex="-1"
                @endif
            >
                @if (filled($tab['icon'] ?? null))
                    <x-icon :name="$tab['icon']" class="size-4 shrink-0" />
                @endif
                <span>{{ $tab['label'] }}</span>
                @if (filled($tab['badge'] ?? null))
                    <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-600">{{ $tab['badge'] }}</span>
                @endif
            </button>
        @endforeach
    </nav>

    <div class="min-w-0 {{ $orientation === 'vertical' ? '' : 'mt-3' }}">
        {{ $slot }}
    </div>
</div>
