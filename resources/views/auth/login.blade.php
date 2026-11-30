@extends('layouts.guest')

@section('title', 'Masuk — Ruang Obat')

@section('content')
    <div class="grid min-h-screen lg:grid-cols-[1.05fr_minmax(0,1fr)]" x-data="loginForm">
        {{-- Panel merek (desktop) --}}
        <aside class="relative hidden overflow-hidden bg-emerald-900 lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16">
            <div class="pointer-events-none absolute inset-0 opacity-60" style="background-image: radial-gradient(circle at 1px 1px, rgb(255 255 255 / 0.14) 1px, transparent 0); background-size: 26px 26px;"></div>
            <div class="pointer-events-none absolute -right-24 -top-24 size-80 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-16 size-96 rounded-full bg-teal-300/10 blur-3xl"></div>

            <div class="relative flex items-center gap-3">
                <span class="flex size-11 items-center justify-center rounded-2xl bg-white/10 text-white ring-1 ring-inset ring-white/20">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M8.2 15.8a4 4 0 0 1 0-5.66l1.94-1.94a4 4 0 0 1 5.66 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        <path d="M15.8 8.2a4 4 0 0 1 0 5.66l-1.94 1.94a4 4 0 0 1-5.66 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                </span>
                <div>
                    <p class="text-lg font-semibold tracking-tight text-white">Ruang Obat</p>
                    <p class="text-xs text-emerald-200/80">Logistik &amp; stok obat berjenjang</p>
                </div>
            </div>

            <div class="relative max-w-lg">
                <h2 class="text-3xl font-semibold leading-tight tracking-tight text-white xl:text-4xl">
                    Logistik obat tertib, dari gudang hingga Pustu.
                </h2>
                <p class="mt-4 text-sm leading-relaxed text-emerald-100/85">
                    Satu alur kerja untuk pengadaan, penerimaan, distribusi, pemakaian,
                    LPLPO, dan perencanaan kebutuhan obat di seluruh fasilitas kesehatan.
                </p>

                <ul class="mt-8 space-y-3 text-sm text-emerald-50/90">
                    @foreach ([
                        'Ledger stok append-only dan pemotongan FEFO ber-lock.',
                        'Pemisahan tugas pembuat dan penyetuju dokumen.',
                        'Perencanaan kebutuhan berbasis ANN 12 bulan pemakaian.',
                    ] as $feature)
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-400/20 text-emerald-200">
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="m5 12.5 4.2 4.2L19 7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <span>{{ $feature }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="relative text-xs text-emerald-200/70">
                <p>Dinas Kesehatan &middot; IFK &middot; IFRS &middot; Puskesmas &middot; Pustu</p>
                <p class="mt-1">Sistem internal — akses terbatas untuk pengguna terdaftar.</p>
            </div>
        </aside>

        {{-- Formulir --}}
        <main class="flex min-h-screen flex-col justify-center px-5 py-10 sm:px-10 lg:px-14 xl:px-20">
            <div class="mx-auto w-full max-w-md">
                <div class="mb-10 flex items-center gap-3 lg:hidden">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-emerald-700 text-white">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M8.2 15.8a4 4 0 0 1 0-5.66l1.94-1.94a4 4 0 0 1 5.66 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            <path d="M15.8 8.2a4 4 0 0 1 0 5.66l-1.94 1.94a4 4 0 0 1-5.66 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <div>
                        <p class="text-base font-semibold tracking-tight">Ruang Obat</p>
                        <p class="text-xs text-slate-500">Logistik &amp; stok obat berjenjang</p>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5 sm:p-8">
                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-emerald-700 ring-1 ring-inset ring-emerald-600/15">
                        Portal internal
                    </span>

                    <h1 class="mt-4 text-2xl font-semibold tracking-tight text-slate-900">Masuk ke akun Anda</h1>
                    <p class="mt-1.5 text-sm leading-relaxed text-slate-500">
                        Gunakan email dan kata sandi yang diberikan Admin Dinas.
                    </p>

                    <div
                        x-show="message"
                        x-cloak
                        x-transition.opacity.duration.200ms
                        class="mt-5 flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-3.5 text-sm text-red-700"
                        role="alert"
                        aria-live="polite"
                    >
                        <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M12 7.5v5.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            <circle cx="12" cy="16.5" r="1" fill="currentColor"/>
                        </svg>
                        <span x-text="message"></span>
                    </div>

                    <form class="mt-6 space-y-5" method="POST" action="{{ route('login') }}" x-on:submit.prevent="submit" novalidate>
                        @csrf
                        <div>
                            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-slate-400">
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <rect x="3.5" y="5.5" width="17" height="13" rx="2.5" stroke="currentColor" stroke-width="1.7"/>
                                        <path d="m4.5 7.5 7.5 5.5 7.5-5.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <input
                                    x-ref="email"
                                    id="email"
                                    name="email"
                                    type="email"
                                    inputmode="email"
                                    autocomplete="username"
                                    autofocus
                                    x-model="form.email"
                                    x-bind:aria-invalid="errors.email ? 'true' : 'false'"
                                    aria-describedby="email-error"
                                    placeholder="nama@instansi.go.id"
                                    class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-11 pr-3 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25"
                                    x-bind:class="errors.email ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25' : ''"
                                >
                            </div>
                            <p id="email-error" x-show="errors.email" x-cloak x-text="errors.email?.[0]" class="mt-1.5 text-sm text-red-600"></p>
                        </div>

                        <div>
                            <label for="login-password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata sandi</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-slate-400">
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <rect x="4.5" y="10" width="15" height="9.5" rx="2.5" stroke="currentColor" stroke-width="1.7"/>
                                        <path d="M8 10V7.5a4 4 0 0 1 8 0V10" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                                        <circle cx="12" cy="14.75" r="1.25" fill="currentColor"/>
                                    </svg>
                                </span>
                                <input
                                    x-ref="password"
                                    id="login-password"
                                    name="password"
                                    type="password"
                                    autocomplete="current-password"
                                    x-model="form.password"
                                    x-bind:aria-invalid="errors.password ? 'true' : 'false'"
                                    aria-describedby="password-error"
                                    placeholder="••••••••"
                                    class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-11 pr-12 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25"
                                    x-bind:class="errors.password ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25' : ''"
                                >
                                <button
                                    type="button"
                                    data-hs-toggle-password='{"target": "#login-password"}'
                                    class="absolute inset-y-1 right-1 flex w-10 items-center justify-center rounded-md text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 hs-active:text-emerald-700 motion-safe:duration-150"
                                    aria-label="Tampilkan atau sembunyikan kata sandi"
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
                            </div>
                            <p id="password-error" x-show="errors.password" x-cloak x-text="errors.password?.[0]" class="mt-1.5 text-sm text-red-600"></p>
                        </div>

                        <div class="flex items-center justify-between gap-4">
                            <label class="inline-flex items-center gap-2.5 text-sm text-slate-600">
                                <input
                                    type="checkbox"
                                    x-model="form.remember"
                                    class="size-4 rounded border-slate-300 text-emerald-600 shadow-sm focus:border-emerald-600 focus:ring-emerald-600/30"
                                >
                                <span>Ingat saya</span>
                            </label>
                            <span class="text-right text-xs leading-snug text-slate-400">Lupa kata sandi?<br class="sm:hidden"> Hubungi Admin Dinas.</span>
                        </div>

                        <button
                            type="submit"
                            x-bind:disabled="loading || countdown > 0"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-emerald-700/60 motion-safe:duration-150"
                        >
                            <svg x-show="loading" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.25" stroke-width="2.5"/>
                                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                            </svg>
                            <span x-show="!loading && countdown === 0">Masuk</span>
                            <span x-show="loading" x-cloak>Memeriksa…</span>
                            <span x-show="!loading && countdown > 0" x-cloak>Tunggu <span x-text="countdown"></span> detik</span>
                        </button>
                    </form>

                    <div class="relative my-6">
                        <div class="absolute inset-0 flex items-center" aria-hidden="true">
                            <div class="w-full border-t border-slate-200"></div>
                        </div>
                        <div class="relative flex justify-center">
                            <span class="bg-white px-3 text-[11px] font-medium uppercase tracking-wider text-slate-400">atau</span>
                        </div>
                    </div>

                    <button
                        type="button"
                        disabled
                        title="Masuk dengan Google akan tersedia pada tahap berikutnya."
                        class="inline-flex w-full cursor-not-allowed items-center gap-3 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-400 shadow-sm"
                    >
                        <svg class="size-5" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5a5.6 5.6 0 0 1-2.4 3.6v3h3.9c2.3-2.1 3.5-5.2 3.5-8.8Z"/>
                            <path fill="#34A853" d="M12 24c3.2 0 6-1.1 7.9-2.9l-3.9-3c-1.1.7-2.4 1.2-4 1.2-3.1 0-5.8-2.1-6.7-5H1.3v3.1A12 12 0 0 0 12 24Z"/>
                            <path fill="#FBBC05" d="M5.3 14.3a7.2 7.2 0 0 1 0-4.6V6.6H1.3a12 12 0 0 0 0 10.8l4-3.1Z"/>
                            <path fill="#EA4335" d="M12 4.8c1.8 0 3.3.6 4.6 1.8l3.4-3.4A12 12 0 0 0 1.3 6.6l4 3.1c.9-2.9 3.6-4.9 6.7-4.9Z"/>
                        </svg>
                        <span>Masuk dengan Google</span>
                        <span class="ml-auto rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500">Segera</span>
                    </button>
                </div>

                <p class="mt-6 text-center text-xs text-slate-400">
                    &copy; {{ date('Y') }} Dinas Kesehatan. Sistem internal — akses terbatas.
                </p>
            </div>
        </main>
    </div>
@endsection
