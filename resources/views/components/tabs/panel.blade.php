@props([
    'tab',
])

@aware(['id', 'selected', 'tabs'])

@php
    $tabKey = (string) $tab;
    $panelId = $id.'-panel-'.Str::slug($tabKey);
    $tabId = $id.'-tab-'.Str::slug($tabKey);
    $enabledTabs = collect($tabs ?? [])->reject(fn (array $item): bool => $item['disabled'] ?? false);
    $activeTab = $enabledTabs->firstWhere('key', $selected)['key']
        ?? $enabledTabs->first()['key']
        ?? null;
    $isSelected = (string) ($activeTab ?? '') === $tabKey;
@endphp

<div
    id="{{ $panelId }}"
    @if ($enabledTabs->contains(fn (array $item): bool => (string) $item['key'] === $tabKey)) data-hs-tab-panel @endif
    role="tabpanel"
    aria-labelledby="{{ $tabId }}"
    tabindex="0"
    @class(['hidden' => ! $isSelected])
    {{ $attributes }}
>
    {{ $slot }}
</div>
