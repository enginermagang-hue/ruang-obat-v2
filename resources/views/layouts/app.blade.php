<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Ruang Obat'))</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full bg-slate-50 font-sans text-slate-900 antialiased" x-data="appShell">
        @php
            $user = auth()->user();
            $facility = $user?->facility;
            $roleNames = $user?->getRoleNames() ?? collect();
            $initials = collect(preg_split('/\s+/', trim((string) ($user?->name ?? ''))) ?: [])
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');

            $groups = [
                [
                    'label' => 'Operasional',
                    'items' => [
                        ['label' => 'Dashboard', 'icon' => 'home', 'route' => 'dashboard', 'roles' => null],
                        ['label' => 'Stok & Batch', 'icon' => 'archive', 'route' => 'stock.index', 'roles' => null],
                        ['label' => 'Pemakaian', 'icon' => 'pill', 'route' => null, 'roles' => ['operator_pustu', 'operator_pkm', 'apoteker_pj']],
                        ['label' => 'Stock Opname', 'icon' => 'clipboard', 'route' => null, 'roles' => ['operator_pustu', 'operator_pkm', 'apoteker_pj']],
                    ],
                ],
                [
                    'label' => 'Master Data',
                    'items' => [
                        ['label' => 'Supplier', 'icon' => 'building', 'route' => 'master.suppliers', 'roles' => ['admin_dinas', 'petugas_gudang']],
                        ['label' => 'Obat & KFA', 'icon' => 'beaker', 'route' => 'master.drugs', 'roles' => null],
                        ['label' => 'Fasilitas', 'icon' => 'building', 'route' => 'master.facilities', 'roles' => ['admin_dinas']],
                        ['label' => 'Sumber Dana & Pagu', 'icon' => 'wallet', 'route' => 'master.fund-sources', 'roles' => ['admin_dinas', 'kepala_gudang']],
                    ],
                ],
                [
                    'label' => 'Distribusi',
                    'items' => [
                        ['label' => 'Permintaan', 'icon' => 'document', 'route' => null, 'roles' => null],
                        ['label' => 'SBBK', 'icon' => 'truck', 'route' => null, 'roles' => null],
                        ['label' => 'BAST', 'icon' => 'clipboard', 'route' => null, 'roles' => null],
                        ['label' => 'In-Transit', 'icon' => 'clock', 'route' => null, 'roles' => null],
                    ],
                ],
                [
                    'label' => 'Perencanaan',
                    'items' => [
                        ['label' => 'LPLPO', 'icon' => 'chart', 'route' => null, 'roles' => null],
                        ['label' => 'RKO', 'icon' => 'chart', 'route' => null, 'roles' => null],
                        ['label' => 'Prediksi ANN', 'icon' => 'beaker', 'route' => null, 'roles' => ['admin_dinas', 'apoteker_pj']],
                    ],
                ],
                [
                    'label' => 'Pengadaan',
                    'items' => [
                        ['label' => 'Purchase Order', 'icon' => 'cart', 'route' => 'procurement.purchase-orders.index', 'roles' => ['admin_dinas', 'kepala_gudang', 'pembuat_po', 'penyetuju_po']],
                        ['label' => 'Penerimaan', 'icon' => 'inbox', 'route' => null, 'roles' => ['admin_dinas', 'kepala_gudang', 'petugas_gudang']],
                    ],
                ],
                [
                    'label' => 'Administrasi',
                    'items' => [
                        ['label' => 'Pengguna', 'icon' => 'users', 'route' => null, 'roles' => ['admin_dinas']],
                        ['label' => 'Audit Trail', 'icon' => 'shield', 'route' => null, 'roles' => ['admin_dinas', 'kepala_gudang']],
                    ],
                ],
            ];

            $groups = collect($groups)
                ->map(function (array $group) use ($user): array {
                    $group['items'] = collect($group['items'])
                        ->filter(fn (array $item): bool => $item['roles'] === null || ($user !== null && $user->hasAnyRole($item['roles'])))
                        ->map(fn (array $item): array => $item + ['active' => $item['route'] !== null && request()->routeIs($item['route'])])
                        ->values()
                        ->all();

                    return $group;
                })
                ->filter(fn (array $group): bool => $group['items'] !== [])
                ->values()
                ->all();
        @endphp

        <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6">
                <button
                    type="button"
                    class="inline-flex size-10 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 min-[1600px]:hidden"
                    data-hs-overlay="#app-drawer"
                    aria-label="Buka menu navigasi"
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
                    aria-label="Buka pencarian global"
                >
                    <x-icon name="search" class="size-4 shrink-0" />
                    <span class="truncate">Cari obat, dokumen, fasilitas…</span>
                    <kbd class="ml-auto hidden rounded border border-slate-200 bg-white px-1.5 py-0.5 font-sans text-[10px] font-medium text-slate-400 sm:block">Ctrl K</kbd>
                </button>

                <div class="ml-auto flex items-center gap-1.5">
                    <div class="hs-dropdown relative inline-flex">
                        <button
                            id="notification-menu"
                            type="button"
                            class="hs-dropdown-toggle relative inline-flex size-10 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                            aria-expanded="false"
                            aria-label="Notifikasi"
                            aria-haspopup="menu"
                        >
                            <x-icon name="bell" class="size-5" />
                            <span class="absolute right-2 top-2 size-2 rounded-full bg-red-500 ring-2 ring-white" aria-hidden="true"></span>
                        </button>

                        <div class="hs-dropdown-menu hs-dropdown-open:opacity-100 z-50 hidden w-80 rounded-xl border border-slate-200 bg-white p-2 opacity-0 shadow-lg transition-[opacity,margin] duration motion-safe:duration-150" role="menu" aria-labelledby="notification-menu">
                            <div class="flex items-center justify-between px-2 py-1.5">
                                <p class="text-sm font-semibold text-slate-800">Notifikasi</p>
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">1 baru</span>
                            </div>
                            <div class="mt-1 rounded-lg border border-dashed border-slate-200 px-3 py-6 text-center">
                                <x-icon name="bell" class="mx-auto size-6 text-slate-300" />
                                <p class="mt-2 text-xs text-slate-500">Belum ada notifikasi operasional.</p>
                                <p class="text-[11px] text-slate-400">Peringatan near-ED dan In-Transit akan tampil di sini.</p>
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
                            <span class="flex size-9 items-center justify-center rounded-full bg-emerald-700 text-xs font-semibold text-white">
                                {{ $initials !== '' ? $initials : 'RO' }}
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
                                <p class="mt-1 truncate text-[11px] text-slate-400">{{ $facility?->name ?? 'Tanpa fasilitas' }}</p>
                            </div>
                            <div class="py-1">
                                <span class="flex cursor-not-allowed items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-400">
                                    <x-icon name="user" class="size-4" /> Profil <span class="ml-auto text-[10px]">Segera</span>
                                </span>
                                <span class="flex cursor-not-allowed items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-400">
                                    <x-icon name="cog" class="size-4" /> Pengaturan <span class="ml-auto text-[10px]">Segera</span>
                                </span>
                            </div>
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 pt-1">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium text-red-600 transition hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                                    <x-icon name="logout" class="size-4" />
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <aside class="fixed bottom-0 left-0 top-16 z-30 hidden w-72 border-r border-slate-200 bg-white min-[1600px]:flex min-[1600px]:flex-col">
            <x-app-nav :groups="$groups" />

            <div class="border-t border-slate-200 px-4 py-3">
                <p class="truncate text-xs font-medium text-slate-600">{{ $facility?->name ?? 'Fasilitas belum terhubung' }}</p>
                <p class="mt-0.5 text-[11px] text-slate-400">{{ $facility?->code ?? '—' }} · {{ $roleNames->join(', ') ?: 'Tanpa peran' }}</p>
            </div>
        </aside>

        {{-- Drawer navigasi untuk layar < 1600px --}}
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
                        <p class="text-[11px] text-slate-500">{{ $facility?->name ?? 'Menu navigasi' }}</p>
                    </div>
                </div>
                <button type="button" class="inline-flex size-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100" data-hs-overlay="#app-drawer" aria-label="Tutup menu">
                    <x-icon name="close" class="size-5" />
                </button>
            </div>

            <x-app-nav :groups="$groups" />

            <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-200 p-3">
                @csrf
                <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-red-600 transition hover:bg-red-50">
                    <x-icon name="logout" class="size-4" /> Keluar
                </button>
            </form>
        </div>

        <main class="px-4 py-6 sm:px-6 lg:px-8 min-[1600px]:ml-72">
            @yield('content')
        </main>

        {{-- Command palette --}}
        <div id="global-search" class="hs-overlay hidden fixed inset-0 z-[90] overflow-y-auto" role="dialog" tabindex="-1" aria-labelledby="global-search-label">
            <div class="hs-overlay-open:opacity-100 hs-overlay-open:duration-200 flex min-h-full items-start justify-center p-4 opacity-0 transition-all sm:p-10">
                <div class="pointer-events-auto w-full max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <h2 id="global-search-label" class="sr-only">Pencarian global</h2>
                    <form class="flex items-center gap-3 border-b border-slate-200 px-4 py-3" x-on:submit.prevent="submitSearch">
                        <x-icon name="search" class="size-5 shrink-0 text-slate-400" />
                        <input
                            x-ref="searchInput"
                            x-model="search.query"
                            type="search"
                            placeholder="Cari obat, dokumen, atau fasilitas…"
                            class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0"
                            aria-label="Kata kunci pencarian"
                        >
                        <button type="button" class="rounded-md border border-slate-200 px-1.5 py-0.5 text-[10px] font-medium text-slate-400 hover:bg-slate-50" data-hs-overlay="#global-search" aria-label="Tutup pencarian">Esc</button>
                    </form>

                    <div class="px-4 py-5">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Pintasan</p>
                        <div class="mt-2 space-y-1">
                            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-lg px-2 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <x-icon name="home" class="size-4 text-slate-400" /> Dashboard
                            </a>
                            <a href="{{ route('stock.index') }}" class="flex items-center gap-3 rounded-lg px-2 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <x-icon name="archive" class="size-4 text-slate-400" /> Stok & Batch
                            </a>
                            <a href="{{ route('master.drugs') }}" class="flex items-center gap-3 rounded-lg px-2 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <x-icon name="beaker" class="size-4 text-slate-400" /> Obat & KFA
                            </a>
                            @if (auth()->user()?->can('purchase_order.read'))
                                <a href="{{ route('procurement.purchase-orders.index') }}" class="flex items-center gap-3 rounded-lg px-2 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                    <x-icon name="cart" class="size-4 text-slate-400" /> Purchase Order
                                </a>
                            @endif
                        </div>

                        <div x-show="search.submitted" x-cloak class="mt-4 rounded-lg bg-slate-50 px-3 py-3 text-xs text-slate-500">
                            Pencarian lintas modul akan aktif setelah modul stok dan dokumen dibangun.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script type="application/json" id="enum-labels">@json(__('enums'))</script>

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
                        aria-label="Tutup notifikasi"
                    >
                        <x-icon name="close" class="size-4" />
                    </button>
                </div>
            </template>
        </div>

        @stack('scripts')
    </body>
</html>
