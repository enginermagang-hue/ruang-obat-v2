<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Ruang Obat'))</title>

        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full bg-slate-50 font-sans text-slate-900 antialiased" x-data="appShell" data-menu-layout="{{ auth()->user()?->preference('menu_layout', 'sidebar') ?? 'sidebar' }}">
        @php
            $user = auth()->user();
            $appearance = $user?->resolvedPreferences() ?? \App\Models\User::defaultPreferences();
            $contentWidth = $appearance['content_width'] ?? 'maxwidth';
            $menuLayout = $appearance['menu_layout'] ?? 'sidebar';
            $facility = $user?->facility;
            $roleNames = $user?->getRoleNames() ?? collect();
            $initials = collect(preg_split('/\s+/', trim((string) ($user?->name ?? ''))) ?: [])
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');

            $groups = [
                [
                    'label' => __('nav.groups.dashboard'),
                    'icon' => 'home',
                    'items' => [
                        ['label' => __('nav.items.dashboard'), 'icon' => 'home', 'route' => 'dashboard', 'roles' => null],
                    ],
                ],
                [
                    'label' => __('nav.groups.master'),
                    'icon' => 'cube',
                    'items' => [
                        ['label' => __('nav.items.suppliers'), 'icon' => 'building', 'route' => 'master.suppliers', 'roles' => ['admin_dinas', 'petugas_gudang']],
                        ['label' => __('nav.items.drugs'), 'icon' => 'beaker', 'route' => 'master.drugs', 'roles' => null],
                        ['label' => __('nav.items.facilities'), 'icon' => 'building', 'route' => 'master.facilities', 'roles' => ['admin_dinas']],
                        ['label' => __('nav.items.fund_sources'), 'icon' => 'wallet', 'route' => 'master.fund-sources', 'roles' => ['admin_dinas', 'kepala_gudang']],
                    ],
                ],
                [
                    'label' => __('nav.groups.operations'),
                    'icon' => 'archive',
                    'items' => [
                        ['label' => __('nav.items.stock'), 'icon' => 'archive', 'route' => 'stock.index', 'roles' => null],
                        ['label' => __('nav.items.usage'), 'icon' => 'pill', 'route' => 'inventory.usages.index', 'roles' => ['admin_dinas', 'kepala_gudang', 'petugas_gudang', 'apoteker_pj', 'operator_pkm', 'operator_pustu']],
                        ['label' => __('nav.items.opname'), 'icon' => 'clipboard', 'route' => 'inventory.opnames.index', 'roles' => ['admin_dinas', 'kepala_gudang', 'petugas_gudang', 'apoteker_pj', 'operator_pkm', 'operator_pustu']],
                    ],
                ],
                [
                    'label' => __('nav.groups.procurement'),
                    'icon' => 'cart',
                    'items' => [
                        ['label' => __('nav.items.purchase_orders'), 'icon' => 'cart', 'route' => 'procurement.purchase-orders.index', 'roles' => ['admin_dinas', 'kepala_gudang', 'pembuat_po', 'penyetuju_po']],
                        ['label' => __('nav.items.receipts'), 'icon' => 'inbox', 'route' => 'procurement.receipts.index', 'roles' => ['admin_dinas', 'kepala_gudang', 'petugas_gudang', 'apoteker_pj']],
                    ],
                ],
                [
                    'label' => __('nav.groups.distribution'),
                    'icon' => 'truck',
                    'items' => [
                        ['label' => __('nav.items.requests'), 'icon' => 'document', 'route' => 'distribution.requests.index', 'roles' => ['admin_dinas', 'kepala_gudang', 'petugas_gudang', 'apoteker_pj', 'operator_pkm', 'operator_pustu']],
                        ['label' => __('nav.items.sbbk'), 'icon' => 'truck', 'route' => 'distribution.sbbk.index', 'roles' => ['admin_dinas', 'kepala_gudang', 'apoteker_pj']],
                        ['label' => __('nav.items.bast'), 'icon' => 'clipboard', 'route' => 'distribution.bast.index', 'roles' => ['admin_dinas', 'kepala_gudang', 'apoteker_pj', 'operator_pustu']],
                        ['label' => __('nav.items.in_transit'), 'icon' => 'clock', 'route' => 'distribution.sbbk.in-transit', 'roles' => ['admin_dinas', 'kepala_gudang', 'apoteker_pj']],
                    ],
                ],
                [
                    'label' => __('nav.groups.planning'),
                    'icon' => 'chart',
                    'items' => [
                        ['label' => __('nav.items.lplpo'), 'icon' => 'chart', 'route' => 'planning.lplpo.index', 'roles' => ['admin_dinas', 'kepala_gudang', 'apoteker_pj', 'operator_pkm', 'operator_pustu']],
                        ['label' => __('nav.items.rko'), 'icon' => 'chart', 'route' => 'planning.rko.index', 'roles' => ['admin_dinas', 'kepala_gudang', 'apoteker_pj', 'operator_pkm']],
                        ['label' => __('nav.items.forecast'), 'icon' => 'beaker', 'route' => 'planning.forecast.index', 'roles' => ['admin_dinas', 'kepala_gudang', 'apoteker_pj', 'operator_pkm', 'operator_pustu']],
                    ],
                ],
                [
                    'label' => __('nav.groups.administration'),
                    'icon' => 'shield',
                    'items' => [
                        ['label' => __('nav.items.users'), 'icon' => 'users', 'route' => 'administration.users.index', 'roles' => ['admin_dinas']],
                        ['label' => __('nav.items.roles'), 'icon' => 'shield', 'route' => 'administration.roles.index', 'roles' => ['admin_dinas']],
                        ['label' => __('nav.items.audit'), 'icon' => 'shield', 'route' => 'administration.audit.index', 'roles' => ['admin_dinas', 'kepala_gudang']],
                    ],
                ],
                [
                    'label' => __('nav.groups.settings'),
                    'icon' => 'cog',
                    'items' => [
                        ['label' => __('nav.items.settings'), 'icon' => 'cog', 'route' => 'settings.index', 'roles' => null],
                    ],
                ],
            ];

            $groups = collect($groups)
                ->map(function (array $group) use ($user): array {
                    $group['items'] = collect($group['items'])
                        ->filter(fn (array $item): bool => $item['roles'] === null || ($user !== null && $user->hasAnyRole($item['roles'])))
                        ->map(fn (array $item): array => $item + ['active' => $item['route'] !== null && (
                            request()->routeIs($item['route'])
                            || request()->routeIs(preg_replace('/\.index$/', '.*', $item['route']))
                        )])
                        ->values()
                        ->all();

                    return $group;
                })
                ->filter(fn (array $group): bool => $group['items'] !== [])
                ->values()
                ->all();

            $bellConfig = [
                'listUrl' => '/api/v1/notifications',
                'unreadUrl' => '/api/v1/notifications/unread-count',
                'userId' => $user?->getKey(),
                'broadcasting' => config('broadcasting.default') !== 'null' && config('broadcasting.default') !== 'log',
                'reverb' => [
                    'key' => config('reverb.apps.apps.0.key'),
                    'host' => config('reverb.apps.apps.0.options.host'),
                    'port' => config('reverb.apps.apps.0.options.port', 8080),
                    'scheme' => config('reverb.apps.apps.0.options.scheme', 'http'),
                ],
            ];
        @endphp

        <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6">
                <button
                    type="button"
                    class="inline-flex size-10 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 xl:hidden"
                    data-hs-overlay="#app-drawer"
                    aria-label="{{ __('nav.menu_open') }}"
                    aria-haspopup="dialog"
                    aria-expanded="false"
                    aria-controls="app-drawer"
                >
                    <x-icon name="menu" class="size-5" />
                </button>

                <a href="{{ route('dashboard') }}" class="flex shrink-0 items-center gap-2.5">
                    <span class="flex size-9 items-center justify-center rounded-xl bg-emerald-700 text-white">
                        <x-icon name="pill" class="size-5" />
                    </span>
                    <span class="hidden text-base font-semibold tracking-tight sm:block">Ruang Obat</span>
                </a>

                <button
                    type="button"
                    x-on:click="openSearch()"
                    class="ml-1 flex h-10 min-w-0 flex-1 items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3 text-left text-sm text-slate-400 transition hover:border-slate-300 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 sm:max-w-md md:ml-4 motion-safe:duration-150"
                    aria-label="{{ __('nav.search.open') }}"
                >
                    <x-icon name="search" class="size-4 shrink-0" />
                    <span class="truncate">{{ __('nav.search.placeholder_short') }}</span>
                    <kbd class="ml-auto hidden rounded border border-slate-200 bg-white px-1.5 py-0.5 font-sans text-[10px] font-medium text-slate-400 sm:block">Ctrl K</kbd>
                </button>

                <div class="ml-auto flex items-center gap-1.5">
                    <div class="hs-dropdown relative inline-flex" x-data="notificationBell(@js($bellConfig))">
                        <button
                            id="notification-menu"
                            type="button"
                            class="hs-dropdown-toggle relative inline-flex size-10 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                            aria-expanded="false"
                            aria-label="{{ __('nav.notifications.label') }}"
                            aria-haspopup="menu"
                        >
                            <x-icon name="bell" class="size-5" />
                            <span
                                x-show="unread > 0"
                                x-cloak
                                x-text="unread > 9 ? '9+' : unread"
                                class="absolute -right-0.5 -top-0.5 flex min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-semibold leading-4 text-white ring-2 ring-white"
                                aria-hidden="true"
                            ></span>
                        </button>

                        <div class="hs-dropdown-menu hs-dropdown-open:opacity-100 z-50 hidden w-80 rounded-xl border border-slate-200 bg-white p-2 opacity-0 shadow-lg transition-[opacity,margin] duration motion-safe:duration-150" role="menu" aria-labelledby="notification-menu">
                            <div class="flex items-center justify-between px-2 py-1.5">
                                <p class="text-sm font-semibold text-slate-800">{{ __('nav.notifications.label') }}</p>
                                <template x-if="unread > 0">
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700" x-text="unreadLabel()"></span>
                                </template>
                            </div>

                            <div class="max-h-80 overflow-y-auto">
                                <template x-for="item in items" :key="item.id">
                                    <button
                                        type="button"
                                        x-on:click="open(item)"
                                        class="flex w-full items-start gap-2 rounded-lg px-2 py-2 text-left transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                                        role="menuitem"
                                    >
                                        <span
                                            class="mt-1.5 size-2 shrink-0 rounded-full"
                                            :class="!item.read ? 'bg-emerald-500' : 'bg-slate-300'"
                                            aria-hidden="true"
                                        ></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-medium text-slate-800" x-text="item.title"></span>
                                            <span class="mt-0.5 block text-xs text-slate-500" x-text="item.body"></span>
                                        </span>
                                    </button>
                                </template>

                                <template x-if="items.length === 0">
                                    <div class="mt-1 rounded-lg border border-dashed border-slate-200 px-3 py-6 text-center">
                                        <x-icon name="bell" class="mx-auto size-6 text-slate-300" />
                                        <p class="mt-2 text-xs text-slate-500">{{ __('nav.notifications.empty') }}</p>
                                        <p class="text-[11px] text-slate-400">{{ __('nav.notifications.hint') }}</p>
                                    </div>
                                </template>
                            </div>

                            <div class="mt-1 flex items-center justify-between border-t border-slate-100 px-2 pt-2">
                                <a href="{{ route('notifications.index') }}" class="text-xs font-medium text-emerald-700 hover:text-emerald-800" role="menuitem">
                                    {{ __('js.notifications.view_all') }}
                                </a>
                                <button
                                    type="button"
                                    x-show="unread > 0"
                                    x-cloak
                                    x-on:click="markAllRead()"
                                    class="text-xs font-medium text-slate-500 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                                >
                                    {{ __('js.notifications.mark_all_read') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="hs-dropdown relative inline-flex">
                        <button
                            id="user-menu"
                            type="button"
                            class="hs-dropdown-toggle inline-flex items-center gap-2 rounded-lg p-1 pr-2 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                            aria-expanded="false"
                            aria-haspopup="menu"
                        >
                            <span class="flex size-9 items-center justify-center overflow-hidden rounded-full bg-emerald-700 text-xs font-semibold text-white">
                                @if ($user?->avatar_path)
                                    <img src="{{ route('profile.avatar') }}" alt="{{ $user?->name }}" class="size-full object-cover">
                                @else
                                    {{ $initials !== '' ? $initials : 'RO' }}
                                @endif
                            </span>
                            <span class="hidden text-left sm:block">
                                <span class="block max-w-40 truncate text-sm font-medium leading-tight text-slate-800">{{ $user?->name }}</span>
                                <span class="block max-w-40 truncate text-[11px] text-slate-500">{{ $roleNames->join(', ') }}</span>
                            </span>
                            <x-icon name="chevron-down" class="hidden size-4 text-slate-400 sm:block" />
                        </button>

                        <div class="hs-dropdown-menu hs-dropdown-open:opacity-100 z-50 hidden w-64 rounded-xl border border-slate-200 bg-white p-2 opacity-0 shadow-lg transition-[opacity,margin] duration motion-safe:duration-150" role="menu" aria-labelledby="user-menu">
                            <div class="border-b border-slate-100 px-3 py-2">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $user?->name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $user?->email }}</p>
                                <p class="mt-1 truncate text-[11px] text-slate-400">{{ $facility?->name ?? __('nav.no_facility') }}</p>
                            </div>
                            <div class="py-1">
                                <a
                                    href="{{ route('profile.edit') }}"
                                    class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 {{ request()->routeIs('profile.*') ? 'bg-emerald-50 font-medium text-emerald-800' : 'text-slate-700 hover:bg-slate-100' }}"
                                    role="menuitem"
                                >
                                    <x-icon name="user" class="size-4" /> {{ __('nav.profile') }}
                                </a>
                                <a
                                    href="{{ route('settings.index') }}"
                                    class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 {{ request()->routeIs('settings.*') ? 'bg-emerald-50 font-medium text-emerald-800' : 'text-slate-700 hover:bg-slate-100' }}"
                                    role="menuitem"
                                >
                                    <x-icon name="cog" class="size-4" /> {{ __('nav.settings') }}
                                </a>
                            </div>
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 pt-1">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium text-red-600 transition hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                                    <x-icon name="logout" class="size-4" />
                                    {{ __('nav.logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        @if ($menuLayout === 'topbar')
            {{-- Menu horizontal di bawah header --}}
            <x-app-nav-topbar :groups="$groups" />
        @endif

        @if ($menuLayout === 'sidebar')
            <aside id="app-sidebar" class="fixed bottom-0 left-0 top-16 z-30 hidden w-72 border-r border-slate-200 bg-white xl:flex xl:flex-col">
                <x-app-nav :groups="$groups" />

            <div class="border-t border-slate-200 px-4 py-3">
                <p class="truncate text-xs font-medium text-slate-600">{{ $facility?->name ?? __('nav.facility_missing') }}</p>
                <p class="mt-0.5 text-[11px] text-slate-400">{{ $facility?->code ?? '—' }} · {{ $roleNames->join(', ') ?: __('nav.no_role') }}</p>
            </div>
            </aside>
        @endif

        {{-- Drawer navigasi untuk layar < 1280px --}}
        <div
            id="app-drawer"
            class="hs-overlay hidden fixed inset-y-0 left-0 z-[80] w-80 max-w-[85vw] overflow-y-auto bg-white shadow-2xl"
            role="dialog"
            tabindex="-1"
            aria-labelledby="app-drawer-label"
        >
            <div class="flex h-16 items-center justify-between border-b border-slate-200 px-4">
                <div class="flex items-center gap-2.5">
                    <span class="flex size-9 items-center justify-center rounded-xl bg-emerald-700 text-white">
                        <x-icon name="pill" class="size-5" />
                    </span>
                    <div>
                        <p id="app-drawer-label" class="text-sm font-semibold text-slate-900">Ruang Obat</p>
                        <p class="text-[11px] text-slate-500">{{ $facility?->name ?? __('nav.drawer_label') }}</p>
                    </div>
                </div>
                <button type="button" class="inline-flex size-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100" data-hs-overlay="#app-drawer" aria-label="{{ __('nav.menu_close') }}">
                    <x-icon name="close" class="size-5" />
                </button>
            </div>

            <x-app-nav :groups="$groups" />

            <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-200 p-3">
                @csrf
                <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-red-600 transition hover:bg-red-50">
                    <x-icon name="logout" class="size-4" /> {{ __('nav.logout') }}
                </button>
            </form>
        </div>

        <main class="px-4 py-6 sm:px-6 lg:px-8 {{ $menuLayout === 'sidebar' ? 'xl:ml-72' : '' }}" data-content-width="{{ $contentWidth }}">
            <div class="mx-auto w-full {{ $contentWidth === 'fullwidth' ? 'max-w-[1600px]' : 'max-w-7xl' }}">
                @yield('content')
            </div>
        </main>

        {{-- Command palette --}}
        <div id="global-search" class="hs-overlay hidden fixed inset-0 z-[90] overflow-y-auto" role="dialog" tabindex="-1" aria-labelledby="global-search-label">
            <div class="hs-overlay-open:opacity-100 hs-overlay-open:duration-200 flex min-h-full items-start justify-center p-4 opacity-0 transition-all sm:p-10">
                <div class="pointer-events-auto w-full max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <h2 id="global-search-label" class="sr-only">{{ __('nav.search.label') }}</h2>
                    <form class="flex items-center gap-3 border-b border-slate-200 px-4 py-3" x-on:submit.prevent="openActive">
                        <x-icon name="search" class="size-5 shrink-0 text-slate-400" />
                        <input
                            x-ref="searchInput"
                            x-model="search.query"
                            x-on:input="onSearchInput()"
                            x-on:keydown="onSearchKeydown($event)"
                            type="search"
                            placeholder="{{ __('nav.search.placeholder') }}"
                            class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0"
                            aria-label="{{ __('nav.search.keyword') }}"
                            role="combobox"
                            aria-expanded="true"
                            aria-controls="global-search-results"
                            :aria-activedescendant="search.activeIndex >= 0 ? 'global-search-item-' + search.activeIndex : null"
                            autocomplete="off"
                        >
                        <button type="button" class="rounded-md border border-slate-200 px-1.5 py-0.5 text-[10px] font-medium text-slate-400 hover:bg-slate-50" data-hs-overlay="#global-search" aria-label="{{ __('nav.search.close') }}">Esc</button>
                    </form>

                    <div id="global-search-results" class="max-h-[60vh] overflow-y-auto px-4 py-5" role="listbox" aria-label="{{ __('nav.search.results') }}">
                        {{-- Hasil pencarian lintas modul --}}
                        <template x-if="search.loading">
                            <p class="flex items-center gap-2 text-sm text-slate-500" role="status">
                                <x-icon name="search" class="size-4 animate-pulse text-slate-400" />
                                <span x-text="loadingLabel()"></span>
                            </p>
                        </template>

                        <template x-if="search.error">
                            <div class="rounded-lg bg-red-50 px-3 py-3 text-center">
                                <p class="text-xs text-red-600" x-text="errorLabel()"></p>
                                <button type="button" x-on:click="retrySearch()" class="mt-2 text-xs font-medium text-red-700 underline focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500" x-text="retryLabel()"></button>
                            </div>
                        </template>

                        <template x-if="!search.loading && !search.error && search.searched && search.groups.length === 0">
                            <p class="py-6 text-center text-sm text-slate-500" x-text="emptyLabel()"></p>
                        </template>

                        <template x-for="(group, groupIndex) in search.groups" :key="group.type">
                            <div class="mb-3 last:mb-0">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400" x-text="groupLabel(group.type)"></p>
                                <div class="mt-1 space-y-0.5">
                                    <template x-for="(item, itemIndex) in group.items" :key="group.type + '-' + item.id">
                                        <a
                                            :href="item.url ?? '#'"
                                            :id="'global-search-item-' + itemIndex(groupIndex, itemIndex)"
                                            :data-search-index="itemIndex(groupIndex, itemIndex)"
                                            role="option"
                                            :aria-selected="search.activeIndex === itemIndex(groupIndex, itemIndex)"
                                            :class="search.activeIndex === itemIndex(groupIndex, itemIndex) ? 'bg-emerald-50 text-emerald-900' : 'text-slate-700 hover:bg-slate-50'"
                                            class="flex items-center gap-3 rounded-lg px-2 py-2 text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                                        >
                                            <x-icon name="search" class="size-4 shrink-0 text-slate-400" />
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate font-medium" x-text="item.label"></span>
                                                <span x-show="item.subtitle" x-cloak class="block truncate text-xs text-slate-500" x-text="item.subtitle"></span>
                                            </span>
                                        </a>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- Pintasan saat query kosong --}}
                        <template x-if="!search.loading && !search.error && !search.searched">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('nav.search.shortcuts') }}</p>
                                <div class="mt-2 space-y-1">
                                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-lg px-2 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                        <x-icon name="home" class="size-4 text-slate-400" /> {{ __('nav.items.dashboard') }}
                                    </a>
                                    <a href="{{ route('stock.index') }}" class="flex items-center gap-3 rounded-lg px-2 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                        <x-icon name="archive" class="size-4 text-slate-400" /> {{ __('nav.items.stock') }}
                                    </a>
                                    <a href="{{ route('master.drugs') }}" class="flex items-center gap-3 rounded-lg px-2 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                        <x-icon name="beaker" class="size-4 text-slate-400" /> {{ __('nav.items.drugs') }}
                                    </a>
                                    @if (auth()->user()?->can('purchase_order.read'))
                                        <a href="{{ route('procurement.purchase-orders.index') }}" class="flex items-center gap-3 rounded-lg px-2 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                            <x-icon name="cart" class="size-4 text-slate-400" /> {{ __('nav.items.purchase_orders') }}
                                        </a>
                                    @endif
                                    @if (auth()->user()?->can('receipt.read'))
                                        <a href="{{ route('procurement.receipts.index') }}" class="flex items-center gap-3 rounded-lg px-2 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                            <x-icon name="inbox" class="size-4 text-slate-400" /> {{ __('nav.items.receipts') }}
                                        </a>
                                    @endif
                                </div>
                                <p class="mt-4 rounded-lg bg-slate-50 px-3 py-3 text-xs text-slate-500">{{ __('nav.search.hint') }}</p>
                                <p class="mt-2 px-1 text-[11px] text-slate-400">{{ __('nav.search.navigate_hint') }}</p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <script type="application/json" id="enum-labels">@json(__('enums'))</script>
        <script type="application/json" id="js-labels">@json(['js' => __('js')])</script>

        {{-- Dialog konfirmasi reusable (dipakai data-table dan aksi destruktif lain). --}}
        <x-confirm-dialog />

        {{-- Toast host global (dipicu event `toast` dari form-async / halaman). --}}
        <div
            x-data="toastHost"
            x-on:toast.window="push($event.detail)"
            class="pointer-events-none fixed inset-x-4 top-4 z-[100] flex flex-col items-center gap-2 sm:left-auto sm:right-6 sm:w-96 sm:items-stretch"
            aria-live="polite"
            aria-atomic="true"
        >
            <template x-for="toast in items" :key="toast.id">
                <div
                    x-transition.opacity.duration.200ms
                    role="status"
                    :class="['pointer-events-auto flex items-start gap-3 rounded-xl border p-3.5 text-sm shadow-lg', tone(toast.type)]"
                >
                    <span class="mt-1.5 size-2 shrink-0 rounded-full" :class="dot(toast.type)" aria-hidden="true"></span>
                    <p class="min-w-0 flex-1" x-text="toast.message"></p>
                    <button
                        type="button"
                        x-on:click="remove(toast.id)"
                        class="-m-1 rounded-md p-1 opacity-70 transition hover:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-current"
                        aria-label="{{ __('nav.notifications.close') }}"
                    >
                        <x-icon name="close" class="size-4" />
                    </button>
                </div>
            </template>
        </div>

        @stack('scripts')
    </body>
</html>
