@extends('layouts.app')

@section('title', __('profile.title'))

@section('content')
    @php
        $initials = collect(preg_split('/\s+/', trim((string) $user->name)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        $config = [
            'updateUrl' => route('profile.update'),
            'avatarUrl' => route('profile.avatar.upload'),
            'removeAvatarUrl' => route('profile.avatar.destroy'),
            'currentAvatar' => $avatarUrl,
        ];
    @endphp

    <div x-data="profilePage(@js($config))" class="mx-auto max-w-3xl space-y-6">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('profile.eyebrow') }}</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('profile.heading') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('profile.description') }}</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">{{ __('profile.photo.title') }}</h2>
                <p class="mt-0.5 text-xs text-slate-500">{{ __('profile.photo.description') }}</p>
            </div>

            <div class="p-5">
                <div class="flex flex-wrap items-center gap-5">
                    <template x-if="hasAvatar">
                        <img :src="currentAvatar" alt="{{ __('profile.photo.label') }}" class="size-20 rounded-full object-cover ring-2 ring-white shadow-sm">
                    </template>
                    <span x-show="!hasAvatar" class="flex size-20 shrink-0 items-center justify-center rounded-full bg-emerald-700 text-xl font-semibold text-white">
                        {{ $initials !== '' ? $initials : 'RO' }}
                    </span>

                    <div class="flex flex-wrap items-center gap-2">
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus-within:ring-2 focus-within:ring-emerald-600 focus-within:ring-offset-2 motion-safe:duration-150">
                            <x-icon name="inbox" class="size-4" />
                            {{ __('profile.photo.label') }}
                            <input
                                type="file"
                                accept="image/jpeg,image/png"
                                class="sr-only"
                                x-on:change="uploadAvatar($event)"
                                x-bind:disabled="uploading"
                            >
                        </label>

                        <button
                            type="button"
                            x-show="hasAvatar"
                            x-on:click="removeAvatar()"
                            x-bind:disabled="uploading"
                            class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-red-600 shadow-sm transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-60 motion-safe:duration-150"
                        >
                            {{ __('profile.photo.remove') }}
                        </button>
                    </div>
                </div>

                <p class="mt-3 text-xs text-slate-500">{{ __('profile.photo.hint') }}</p>
            </div>
        </div>

        <form x-on:submit.prevent="save($event.target)" class="rounded-xl border border-slate-200 bg-white shadow-sm" novalidate>
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">{{ __('profile.info.title') }}</h2>
                <p class="mt-0.5 text-xs text-slate-500">{{ __('profile.info.description') }}</p>
            </div>

            <div class="grid gap-4 p-5 sm:grid-cols-2">
                <x-inputs.text
                    name="name"
                    label="{{ __('profile.fields.name') }}"
                    placeholder="{{ __('profile.placeholders.name') }}"
                    :value="$user->name"
                    required
                    x-on:input="clearError('name')"
                />

                <x-inputs.email
                    name="email"
                    label="{{ __('profile.fields.email') }}"
                    placeholder="{{ __('profile.placeholders.email') }}"
                    :value="$user->email"
                    required
                    x-on:input="clearError('email')"
                />

                <x-inputs.text
                    name="phone"
                    label="{{ __('profile.fields.phone') }}"
                    placeholder="{{ __('profile.placeholders.phone') }}"
                    :value="$user->phone"
                    x-on:input="clearError('phone')"
                />

                <x-inputs.text
                    name="job_title"
                    label="{{ __('profile.fields.job_title') }}"
                    placeholder="{{ __('profile.placeholders.job_title') }}"
                    :value="$user->job_title"
                    x-on:input="clearError('job_title')"
                />
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 px-5 py-3">
                <x-button type="submit" loading-bind="saving" loading-text="{{ __('profile.info.saving') }}">
                    {{ __('profile.info.save') }}
                </x-button>
            </div>
        </form>

        <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">{{ __('profile.account.title') }}</h2>
                <p class="mt-0.5 text-xs text-slate-500">{{ __('profile.account.description') }}</p>
            </div>

            <dl class="divide-y divide-slate-100">
                <div class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                    <dt class="text-slate-500">{{ __('profile.account.facility') }}</dt>
                    <dd class="text-right font-medium text-slate-900">{{ $facility?->name ?? __('nav.no_facility') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                    <dt class="text-slate-500">{{ __('profile.account.roles') }}</dt>
                    <dd class="text-right font-medium text-slate-900">{{ $roleNames->join(', ') ?: __('nav.no_role') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                    <dt class="text-slate-500">{{ __('profile.account.status') }}</dt>
                    <dd class="text-right font-medium text-slate-900">{{ enum_label('user_status', $user->status) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                    <dt class="text-slate-500">{{ __('profile.account.last_login') }}</dt>
                    <dd class="text-right font-medium text-slate-900">
                        {{ $user->last_login_at?->translatedFormat('d M Y H:i') ?? __('profile.account.never') }}
                    </dd>
                </div>
                @if ($user->last_login_ip)
                    <div class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                        <dt class="text-slate-500">{{ __('profile.account.last_login_ip') }}</dt>
                        <dd class="text-right font-mono text-xs font-medium text-slate-700">{{ $user->last_login_ip }}</dd>
                    </div>
                @endif
            </dl>

            <div class="border-t border-slate-200 px-5 py-3">
                <a href="{{ route('settings.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700 hover:text-emerald-800">
                    {{ __('profile.account.security_link') }}
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>
        </div>
    </div>
@endsection
