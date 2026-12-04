@extends('layouts.app')

@section('title', __('settings.title'))

@section('content')
    @php
        $config = [
            'notificationsUrl' => route('settings.notifications'),
            'appearanceUrl' => route('settings.appearance'),
            'sessionsUrl' => route('settings.sessions.destroy'),
            'twoFactorEnabled' => $twoFactorEnabled,
            'twoFactorRequired' => $twoFactorRequired,
            'preferences' => $preferences,
        ];

        $rowsOptions = [
            ['value' => '20', 'label' => '20'],
            ['value' => '50', 'label' => '50'],
            ['value' => '100', 'label' => '100'],
        ];

        $densityOptions = [
            ['value' => 'comfortable', 'label' => __('settings.appearance.density_comfortable')],
            ['value' => 'compact', 'label' => __('settings.appearance.density_compact')],
        ];

        $contentWidthOptions = [
            ['value' => 'maxwidth', 'label' => __('settings.appearance.content_width_maxwidth')],
            ['value' => 'fullwidth', 'label' => __('settings.appearance.content_width_fullwidth')],
        ];

        $menuLayoutOptions = [
            ['value' => 'sidebar', 'label' => __('settings.appearance.menu_layout_sidebar')],
            ['value' => 'topbar', 'label' => __('settings.appearance.menu_layout_topbar')],
        ];
    @endphp

    <div x-data="settingsPage(@js($config))" class="space-y-6">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('settings.eyebrow') }}</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('settings.heading') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('settings.description') }}</p>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="space-y-6 xl:col-span-2">
                {{-- Kata sandi --}}
                <form x-on:submit.prevent="changePassword($event.target)" class="rounded-xl border border-slate-200 bg-white shadow-sm" novalidate>
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('settings.password.title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('settings.password.description') }}</p>
                    </div>

                    <div class="grid gap-4 p-5">
                        <x-inputs.password
                            name="current_password"
                            label="{{ __('settings.password.current') }}"
                            autocomplete="current-password"
                            required
                        />

                        <x-inputs.strong-password
                            name="password"
                            label="{{ __('settings.password.new') }}"
                            required
                        />

                        <x-inputs.password
                            name="password_confirmation"
                            label="{{ __('settings.password.confirm') }}"
                            autocomplete="new-password"
                            required
                        />

                        <div x-show="passwordErrors.current_password" x-cloak class="text-sm text-red-600" x-text="passwordErrors.current_password?.[0]"></div>
                        <div x-show="passwordErrors.password" x-cloak class="text-sm text-red-600" x-text="passwordErrors.password?.[0]"></div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 px-5 py-3">
                        <x-button type="submit" loading-bind="passwordLoading" loading-text="{{ __('settings.password.saving') }}">
                            {{ __('settings.password.save') }}
                        </x-button>
                    </div>
                </form>

                {{-- 2FA --}}
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-5 py-4">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">{{ __('settings.two_factor.title') }}</h2>
                            <p class="mt-0.5 text-xs text-slate-500">{{ __('settings.two_factor.description') }}</p>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                            :class="twoFactorEnabled ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                            x-text="twoFactorEnabled ? @js(__('settings.two_factor.enabled')) : @js(__('settings.two_factor.disabled'))"
                        ></span>
                    </div>

                    <div class="p-5">
                        <p class="mb-3 text-xs font-medium" :class="twoFactorRequired ? 'text-amber-700' : 'text-slate-500'">
                            <span x-text="twoFactorRequired ? @js(__('settings.two_factor.required')) : @js(__('settings.two_factor.optional'))"></span>
                        </p>

                        <template x-if="twoFactorStep === 'idle' && !twoFactorEnabled">
                            <x-button type="button" x-on:click="enableTwoFactor()" loading-bind="twoFactorLoading">
                                {{ __('settings.two_factor.enable') }}
                            </x-button>
                        </template>

                        <template x-if="twoFactorStep === 'confirm'">
                            <div class="max-w-sm space-y-3">
                                <x-inputs.password
                                    name="confirm_password"
                                    label="{{ __('settings.password.current') }}"
                                    x-model="confirmPassword"
                                    x-on:keydown.enter.prevent="confirmPasswordAndEnable()"
                                />
                                <x-button type="button" x-on:click="confirmPasswordAndEnable()" loading-bind="twoFactorLoading">
                                    {{ __('settings.two_factor.confirm') }}
                                </x-button>
                            </div>
                        </template>

                        <template x-if="twoFactorStep === 'qr'">
                            <div class="space-y-3">
                                <p class="text-sm text-slate-600">{{ __('settings.two_factor.scan') }}</p>
                                <div class="inline-flex rounded-lg border border-slate-200 bg-white p-3" x-html="qrCode"></div>
                                <div class="flex flex-wrap items-end gap-3">
                                    <div class="w-40">
                                        <x-inputs.text
                                            name="two_factor_code"
                                            label="{{ __('settings.two_factor.code') }}"
                                            x-model="confirmationCode"
                                            inputmode="numeric"
                                            maxlength="6"
                                        />
                                    </div>
                                    <x-button type="button" x-on:click="confirmTwoFactor()" loading-bind="twoFactorLoading">
                                        {{ __('settings.two_factor.confirm') }}
                                    </x-button>
                                </div>
                            </div>
                        </template>

                        <template x-if="twoFactorStep === 'done' && recoveryCodes.length">
                            <div class="space-y-3">
                                <div>
                                    <p class="text-sm font-medium text-slate-800">{{ __('settings.two_factor.recovery') }}</p>
                                    <p class="text-xs text-slate-500">{{ __('settings.two_factor.recovery_hint') }}</p>
                                </div>
                                <div class="grid grid-cols-2 gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 font-mono text-sm text-slate-700 sm:grid-cols-4">
                                    <template x-for="code in recoveryCodes" :key="code">
                                        <span x-text="code"></span>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="twoFactorEnabled">
                            <x-button type="button" variant="danger" x-on:click="disableTwoFactor()" loading-bind="twoFactorLoading">
                                {{ __('settings.two_factor.disable') }}
                            </x-button>
                        </template>
                    </div>
                </div>

                {{-- Sesi --}}
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('settings.sessions.title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('settings.sessions.description') }}</p>
                    </div>

                    <div class="p-5">
                        @if ($sessions === [])
                            <p class="text-sm text-slate-500">{{ __('settings.sessions.empty') }}</p>
                        @else
                            <ul class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                                @foreach ($sessions as $session)
                                    <li class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                                        <span class="font-medium text-slate-800">{{ $session['name'] }}</span>
                                        <span class="text-xs text-slate-400">
                                            {{ $session['last_used_at'] ? \Illuminate\Support\Carbon::parse($session['last_used_at'])->translatedFormat('d M Y H:i') : __('settings.sessions.never') }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <div class="mt-4">
                            <x-button type="button" variant="danger" x-on:click="revokeSessions()">
                                {{ __('settings.sessions.revoke_all') }}
                            </x-button>
                        </div>
                    </div>
                </div>

                {{-- Notifikasi --}}
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('settings.notifications.title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('settings.notifications.description') }}</p>
                    </div>

                    <div class="space-y-4 p-5">
                        <x-inputs.switch name="notify_near_ed" label="{{ __('settings.notifications.near_ed') }}" description="{{ __('settings.notifications.near_ed_desc') }}" x-model="notifications.notify_near_ed" :hidden-value="null" />
                        <x-inputs.switch name="notify_in_transit" label="{{ __('settings.notifications.in_transit') }}" description="{{ __('settings.notifications.in_transit_desc') }}" x-model="notifications.notify_in_transit" :hidden-value="null" />
                        <x-inputs.switch name="notify_approval" label="{{ __('settings.notifications.approval') }}" description="{{ __('settings.notifications.approval_desc') }}" x-model="notifications.notify_approval" :hidden-value="null" />
                        <x-inputs.switch
                            name="notify_email"
                            label="{{ __('settings.notifications.email') }}"
                            description="{{ $mailConfigured ? __('settings.notifications.email_desc') : __('settings.notifications.email_unavailable') }}"
                            x-model="notifications.notify_email"
                            :hidden-value="null"
                            :disabled="! $mailConfigured"
                        />
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 px-5 py-3">
                        <x-button type="button" x-on:click="saveNotifications()" loading-bind="notificationsLoading">
                            {{ __('settings.notifications.save') }}
                        </x-button>
                    </div>
                </div>

                {{-- Tampilan --}}
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('settings.appearance.title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('settings.appearance.description') }}</p>
                    </div>

                    <div class="grid gap-4 p-5 sm:grid-cols-2">
                        <x-inputs.select
                            name="rows_per_page"
                            label="{{ __('settings.appearance.rows_per_page') }}"
                            :options="$rowsOptions"
                            :selected="(string) $preferences['rows_per_page']"
                            :search="false"
                            x-model.number="appearance.rows_per_page"
                        />

                        <x-inputs.select
                            name="table_density"
                            label="{{ __('settings.appearance.density') }}"
                            :options="$densityOptions"
                            :selected="$preferences['table_density']"
                            :search="false"
                            x-model="appearance.table_density"
                        />

                        <x-inputs.select
                            name="content_width"
                            label="{{ __('settings.appearance.content_width') }}"
                            hint="{{ __('settings.appearance.content_width_desc') }}"
                            :options="$contentWidthOptions"
                            :selected="$preferences['content_width']"
                            :search="false"
                            x-model="appearance.content_width"
                        />

                        <x-inputs.select
                            name="menu_layout"
                            label="{{ __('settings.appearance.menu_layout') }}"
                            hint="{{ __('settings.appearance.menu_layout_desc') }}"
                            :options="$menuLayoutOptions"
                            :selected="$preferences['menu_layout']"
                            :search="false"
                            x-model="appearance.menu_layout"
                        />

                        <div class="sm:col-span-2">
                            <x-inputs.switch
                                name="reduce_motion"
                                label="{{ __('settings.appearance.reduce_motion') }}"
                                description="{{ __('settings.appearance.reduce_motion_desc') }}"
                                x-model="appearance.reduce_motion"
                                :hidden-value="null"
                            />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 px-5 py-3">
                        <x-button type="button" x-on:click="saveAppearance()" loading-bind="appearanceLoading">
                            {{ __('settings.appearance.save') }}
                        </x-button>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('settings.aside.profile_title') }}</h2>
                    <p class="mt-1 text-xs text-slate-500">{{ __('settings.aside.profile_desc') }}</p>
                    <x-button size="sm" variant="secondary" :href="route('profile.edit')" class="mt-3">
                        {{ __('settings.aside.profile_link') }}
                    </x-button>
                </div>
            </div>
        </div>
    </div>
@endsection
