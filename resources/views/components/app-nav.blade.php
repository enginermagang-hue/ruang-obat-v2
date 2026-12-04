@props(['groups' => []])

<nav class="app-nav-scroll flex-1 space-y-6 overflow-y-auto px-3 py-4" aria-label="{{ __('nav.aria') }}">
    @foreach ($groups as $group)
        @if (($group['items'] ?? []) !== [])
            <div>
                <p class="px-3 text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ $group['label'] }}</p>
                <ul class="mt-1.5 space-y-0.5">
                    @foreach ($group['items'] as $item)
                        @php
                            $isActive = $item['active'] ?? false;
                            $href = $item['route'] !== null && \Illuminate\Support\Facades\Route::has($item['route'])
                                ? route($item['route'])
                                : null;
                        @endphp
                        <li>
                            @if ($href !== null)
                                <a
                                    href="{{ $href }}"
                                    @if ($isActive) aria-current="page" @endif
                                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 motion-safe:duration-150 {{ $isActive ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                                >
                                    <x-icon :name="$item['icon']" class="size-5 shrink-0 {{ $isActive ? 'text-emerald-700' : 'text-slate-400' }}" />
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </a>
                            @else
                                <span
                                    class="flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-400"
                                    title="{{ __('nav.coming_soon_title') }}"
                                >
                                    <x-icon :name="$item['icon']" class="size-5 shrink-0 text-slate-300" />
                                    <span class="truncate">{{ $item['label'] }}</span>
                                    <span class="ml-auto rounded-full bg-slate-100 px-1.5 py-0.5 text-[9px] font-semibold uppercase tracking-wide text-slate-400">{{ __('nav.coming_soon') }}</span>
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endforeach
</nav>
