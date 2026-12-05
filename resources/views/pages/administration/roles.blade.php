@extends('layouts.app')

@section('title', __('administration.roles.title'))

@section('content')
    @php
        $actions = [];

        if ($canUpdate) {
            $actions[] = ['action' => 'edit', 'icon' => 'pencil', 'label' => __('common.actions.edit'), 'variant' => 'primary'];
        }

        if ($canDelete) {
            $actions[] = ['action' => 'delete', 'icon' => 'trash', 'label' => __('common.actions.delete'), 'variant' => 'danger'];
        }

        $columns = [
            ['key' => 'name', 'label' => __('administration.roles.columns.name'), 'sortable' => true],
            ['key' => 'is_system', 'label' => __('administration.roles.columns.system'), 'format' => 'boolean', 'trueLabel' => __('common.state.yes'), 'falseLabel' => __('common.state.no'), 'align' => 'center'],
            ['key' => 'permissions_count', 'label' => __('administration.roles.columns.permissions'), 'format' => 'qty', 'align' => 'center'],
            ['key' => 'users_count', 'label' => __('administration.roles.columns.users'), 'format' => 'qty', 'align' => 'center'],
        ];

        if ($actions !== []) {
            $columns[] = ['key' => 'actions', 'label' => __('common.fields.actions'), 'format' => 'actions', 'align' => 'right', 'actions' => $actions];
        }

        $editorLabels = [
            'title' => __('administration.roles.form.title'),
            'editTitle' => __('administration.roles.form.edit_title'),
            'name' => __('administration.roles.form.name'),
            'save' => __('administration.roles.form.save'),
            'success' => __('administration.roles.form.success'),
            'systemLocked' => __('administration.roles.form.system_locked'),
            'adminLocked' => __('administration.roles.form.admin_locked'),
            'permissionLocked' => __('administration.roles.form.permission_locked'),
            'readOnly' => __('administration.roles.form.read_only'),
            'matrix' => [
                'title' => __('administration.roles.matrix.title'),
                'description' => __('administration.roles.matrix.description'),
                'search' => __('administration.roles.matrix.search'),
                'onlySelected' => __('administration.roles.matrix.only_selected'),
                'selectAll' => __('administration.roles.matrix.select_all'),
                'selectModule' => __('administration.roles.matrix.select_module'),
                'clear' => __('administration.roles.matrix.clear'),
                'selected' => __('administration.roles.matrix.selected'),
                'emptyFiltered' => __('administration.roles.matrix.empty_filtered'),
                'locked' => __('administration.roles.matrix.locked'),
                'loading' => __('administration.roles.matrix.loading'),
            ],
        ];
    @endphp

    <div
        class="space-y-6"
        x-data="roleEditor({ canUpdate: @js($canUpdate), labels: @js($editorLabels) })"
        x-on:table-action.window="if ($event.detail.action === 'edit') openEdit($event.detail.row)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('administration.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('administration.roles.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('administration.roles.description') }}</p>
            </div>

            @if ($canCreate)
                <x-button type="button" x-on:click="openCreate()">
                    <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
                    {{ __('administration.roles.create') }}
                </x-button>
            @endif
        </div>

        <p class="text-xs text-slate-500">{{ __('administration.roles.table.hint') }}</p>

        <x-data-table
            endpoint="/api/v1/roles"
            :columns="$columns"
            :per-page="20"
            search-placeholder="{{ __('administration.roles.table.search') }}"
            empty-title="{{ __('administration.roles.table.empty_title') }}"
            empty-message="{{ __('administration.roles.table.empty_message') }}"
            row-click-action="edit"
        />

        <div
            id="role-modal"
            class="hs-overlay hidden fixed inset-0 z-[95] overflow-y-auto"
            role="dialog"
            tabindex="-1"
            aria-modal="true"
            aria-labelledby="role-modal-title"
        >
            <div class="hs-overlay-open:opacity-100 hs-overlay-open:duration-200 flex min-h-full items-center justify-center p-4 opacity-0 transition-all">
                <div class="pointer-events-auto flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                        <div>
                            <h2 id="role-modal-title" class="text-base font-semibold text-slate-900" x-text="title">{{ __('administration.roles.form.title') }}</h2>
                            <p class="mt-0.5 text-xs text-slate-500">{{ __('administration.roles.form.description') }}</p>
                        </div>
                        <button
                            type="button"
                            x-on:click="close()"
                            class="-m-1 inline-flex size-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="{{ __('components.form.close') }}"
                        >
                            <x-icon name="close" class="size-5" />
                        </button>
                    </div>

                    <form class="flex min-h-0 flex-1 flex-col" x-on:submit.prevent="submit" novalidate>
                        @csrf

                        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5">
                            <x-inputs.text
                                name="name"
                                label="{{ __('administration.roles.form.name') }}"
                                required
                                x-model="name"
                                x-bind:disabled="nameLocked"
                                x-on:input="delete errors.name"
                            />

                            <p x-show="isEditing && isSystem && !isAdmin && !editReadOnly" x-cloak class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                                {{ __('administration.roles.form.system_locked') }}
                            </p>
                            <p x-show="isAdmin && !editReadOnly" x-cloak class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                                {{ __('administration.roles.form.admin_locked') }}
                            </p>
                            <p x-show="editReadOnly" x-cloak class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                                {{ __('administration.roles.form.read_only') }}
                            </p>
                            <p x-show="matrixLocked && !isAdmin && !editReadOnly" x-cloak class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                                {{ __('administration.roles.form.permission_locked') }}
                            </p>

                            <section class="space-y-3" aria-labelledby="role-matrix-title">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <h3 id="role-matrix-title" class="text-sm font-semibold text-slate-900">{{ __('administration.roles.matrix.title') }}</h3>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ __('administration.roles.matrix.description') }}</p>
                                    </div>
                                    <span x-show="catalogLoaded" x-cloak class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                        <span x-text="selectedCount"></span><span class="mx-1">/</span><span x-text="totalCount"></span>
                                    </span>
                                </div>

                                <p x-show="catalogLoading" x-cloak class="py-4 text-sm text-slate-500" role="status">
                                    {{ __('administration.roles.matrix.loading') }}
                                </p>

                                <div x-show="!catalogLoading && !catalogLoaded" x-cloak class="flex flex-col items-start gap-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-6">
                                    <p class="text-sm text-red-600" role="alert" x-text="message"></p>
                                    <x-button type="button" variant="secondary" size="sm" x-on:click="loadCatalog()">
                                        {{ __('js.common.retry') }}
                                    </x-button>
                                </div>

                                <div x-show="catalogLoaded" x-cloak class="space-y-3">
                                    <p x-show="isAdmin && !editReadOnly" x-cloak class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                                        {{ __('administration.roles.matrix.locked') }}
                                    </p>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <div class="relative min-w-0 flex-1 sm:max-w-xs">
                                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                                            <input
                                                type="search"
                                                x-model.debounce.150ms="search"
                                                x-on:keydown.enter.prevent
                                                placeholder="{{ __('administration.roles.matrix.search') }}"
                                                aria-label="{{ __('administration.roles.matrix.search') }}"
                                                class="block h-9 w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25"
                                            >
                                        </div>

                                        <button
                                            type="button"
                                            x-on:click="onlySelected = !onlySelected"
                                            :aria-pressed="onlySelected"
                                            :disabled="matrixLocked"
                                            class="inline-flex h-9 items-center gap-1.5 rounded-lg border px-3 text-xs font-medium shadow-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 disabled:cursor-not-allowed disabled:opacity-50"
                                            :class="onlySelected ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:text-slate-900'"
                                        >
                                            {{ __('administration.roles.matrix.only_selected') }}
                                        </button>

                                        <span class="flex-1"></span>

                                        <x-button
                                            type="button"
                                            variant="secondary"
                                            size="sm"
                                            x-on:click="toggleVisible(true)"
                                            x-bind:disabled="matrixLocked || visibleCount === 0"
                                        >
                                            {{ __('administration.roles.matrix.select_all') }}
                                        </x-button>

                                        <x-button
                                            type="button"
                                            variant="secondary"
                                            size="sm"
                                            x-on:click="toggleVisible(false)"
                                            x-bind:disabled="matrixLocked || visibleCount === 0"
                                        >
                                            {{ __('administration.roles.matrix.clear') }}
                                        </x-button>
                                    </div>

                                    <div class="max-h-[45vh] overflow-auto rounded-xl border border-slate-200">
                                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                                            <thead class="sticky top-0 z-10 bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                                <tr>
                                                    <th scope="col" class="w-12 px-3 py-2.5">
                                                        <input
                                                            type="checkbox"
                                                            :checked="allVisibleSelected"
                                                            :indeterminate="someVisibleSelected"
                                                            :disabled="matrixLocked || visibleCount === 0"
                                                            x-on:change="toggleVisible($event.target.checked)"
                                                            :aria-label="labels.matrix.selectAll"
                                                            class="size-4 rounded border-slate-300 text-emerald-600 shadow-sm focus:border-emerald-600 focus:ring-emerald-600/30 disabled:cursor-not-allowed disabled:opacity-60"
                                                        >
                                                    </th>
                                                    <th scope="col" class="px-3 py-2.5">{{ __('administration.roles.matrix.columns.permission') }}</th>
                                                    <th scope="col" class="px-3 py-2.5">{{ __('administration.roles.matrix.columns.description') }}</th>
                                                </tr>
                                            </thead>

                                            <template x-for="group in filteredGroups" :key="group.module">
                                                <tbody class="divide-y divide-slate-100 border-t border-slate-200 first:border-t-0">
                                                    <tr class="bg-slate-50/80">
                                                        <th scope="rowgroup" colspan="3" class="px-3 py-2 text-left">
                                                            <div class="flex items-center gap-2">
                                                                <input
                                                                    type="checkbox"
                                                                    :checked="moduleState(group) === 'all'"
                                                                    :indeterminate="moduleState(group) === 'some'"
                                                                    :disabled="matrixLocked"
                                                                    x-on:change="toggleModule(group, $event.target.checked)"
                                                                    :aria-label="labels.matrix.selectModule + ' ' + group.label"
                                                                    class="size-4 rounded border-slate-300 text-emerald-600 shadow-sm focus:border-emerald-600 focus:ring-emerald-600/30 disabled:cursor-not-allowed disabled:opacity-60"
                                                                >
                                                                <span class="text-xs font-semibold uppercase tracking-wide text-slate-600" x-text="group.label"></span>
                                                            </div>
                                                        </th>
                                                    </tr>

                                                    <template x-for="permission in group.permissions" :key="permission.name">
                                                        <tr
                                                            class="transition"
                                                            :class="matrixLocked ? '' : 'cursor-pointer hover:bg-slate-50/70'"
                                                            x-on:click="toggle(permission.name, !isChecked(permission.name))"
                                                        >
                                                            <td class="w-12 px-3 py-2 align-top" x-on:click.stop>
                                                                <input
                                                                    type="checkbox"
                                                                    :checked="isChecked(permission.name)"
                                                                    :disabled="matrixLocked"
                                                                    x-on:change="toggle(permission.name, $event.target.checked)"
                                                                    :aria-label="permission.label + ': ' + permission.name"
                                                                    class="size-4 rounded border-slate-300 text-emerald-600 shadow-sm focus:border-emerald-600 focus:ring-emerald-600/30 disabled:cursor-not-allowed disabled:opacity-60"
                                                                >
                                                            </td>
                                                            <td class="px-3 py-2 align-top">
                                                                <p class="font-medium text-slate-800" x-text="permission.label"></p>
                                                                <p class="font-mono text-xs text-slate-500" x-text="permission.name"></p>
                                                            </td>
                                                            <td class="px-3 py-2 align-top text-slate-600" x-text="permission.description || '—'"></td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </template>
                                        </table>

                                        <p x-show="filteredGroups.length === 0" x-cloak class="px-4 py-10 text-center text-sm text-slate-500">
                                            {{ __('administration.roles.matrix.empty_filtered') }}
                                        </p>
                                    </div>
                                </div>
                            </section>
                        </div>

                        <div class="border-t border-slate-200 px-5 py-3">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="text-sm text-slate-500">
                                    <span x-text="selectedCount"></span><span class="mx-1">/</span><span x-text="totalCount"></span>
                                    {{ __('administration.roles.matrix.selected') }}
                                </p>

                                <div class="flex flex-wrap items-center justify-end gap-3">
                                    <p x-show="message && catalogLoaded" x-cloak class="text-sm text-red-600" role="alert" x-text="message"></p>

                                    <x-button type="button" variant="secondary" x-on:click="close()">
                                        {{ __('components.form.cancel') }}
                                    </x-button>

                                    <x-button
                                        type="submit"
                                        variant="primary"
                                        loading-bind="saving"
                                        loading-text="{{ __('components.form.saving') }}"
                                        x-bind:disabled="!canSave"
                                    >
                                        {{ __('administration.roles.form.save') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection