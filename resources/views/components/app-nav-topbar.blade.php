@props(['groups' => []])

<nav
    id="app-topbar-nav"
    class="hidden border-b border-slate-200 bg-white xl:block"
    aria-label="{{ __('nav.aria') }}"
>
    <div class="mx-auto flex max-w-[1600px] items-center gap-1 overflow-x-auto px-4 py-1.5 sm:px-6">
        @foreach ($groups as $group)
            @if (($group['items'] ?? []) !== [])
                @php
                    $items = $group['items'];
                    $isActive = collect($items)->contains(fn (array $item): bool => $item['active'] ?? false);
                    $menuId = 'app-topbar-menu-'.$loop->index;
                    $toggleId = 'app-topbar-toggle-'.$loop->index;
                @endphp

                <div class="hs-dropdown relative inline-flex">
                    <button
                        id="{{ $toggleId }}"
                        type="button"
                        class="hs-dropdown-toggle inline-flex h-9 items-center gap-1.5 rounded-lg px-3 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 motion-safe:duration-150 {{ $isActive ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        aria-expanded="false"
                        aria-haspopup="menu"
                        aria-controls="{{ $menuId }}"
                    >
                        <x-icon :name="$group['icon'] ?? 'info'" class="size-4 shrink-0 {{ $isActive ? 'text-emerald-700' : 'text-slate-400' }}" />
                        <span class="whitespace-nowrap">{{ $group['label'] }}</span>
                        <x-icon name="chevron-down" class="size-3.5 shrink-0 {{ $isActive ? 'text-emerald-700' : 'text-slate-400' }}" />
                    </button>

                    <div
                        id="{{ $menuId }}"
                        class="hs-dropdown-menu hs-dropdown-open:opacity-100 z-50 hidden w-64 rounded-xl border border-slate-200 bg-white p-2 opacity-0 shadow-lg transition-[opacity,margin] duration motion-safe:duration-150"
                        role="menu"
                        aria-labelledby="{{ $toggleId }}"
                    >
                        <ul class="space-y-0.5">
                            @foreach ($items as $item)
                                @php
                                    $itemActive = $item['active'] ?? false;
                                    $href = $item['route'] !== null && \Illuminate\Support\Facades\Route::has($item['route'])
                                        ? route($item['route'])
                                        : null;
                                @endphp

                                <li role="none">
                                    @if ($href !== null)
                                        <a
                                            href="{{ $href }}"
                                            role="menuitem"
                                            @if ($itemActive) aria-current="page" @endif
                                            class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 motion-safe:duration-150 {{ $itemActive ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                                        >
                                            <x-icon :name="$item['icon']" class="size-4 shrink-0 {{ $itemActive ? 'text-emerald-700' : 'text-slate-400' }}" />
                                            <span class="truncate">{{ $item['label'] }}</span>
                                        </a>
                                    @else
                                        <span
                                            role="menuitem"
                                            aria-disabled="true"
                                            class="flex cursor-not-allowed items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-400"
                                            title="{{ __('nav.coming_soon_title') }}"
                                        >
                                            <x-icon :name="$item['icon']" class="size-4 shrink-0 text-slate-300" />
                                            <span class="truncate">{{ $item['label'] }}</span>
                                            <span class="ml-auto rounded-full bg-slate-100 px-1.5 py-0.5 text-[9px] font-semibold uppercase tracking-wide text-slate-400">{{ __('nav.coming_soon') }}</span>
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</nav>
