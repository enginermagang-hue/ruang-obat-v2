@extends('layouts.app')

@section('title', __('administration.users.title'))

@section('content')
    @php
        $actions = [];

        if ($canManage) {
            $actions[] = ['action' => 'edit', 'label' => __('common.actions.edit'), 'variant' => 'primary'];
        }

        if ($canDelete) {
            $actions[] = ['action' => 'delete', 'label' => __('common.actions.delete'), 'variant' => 'danger'];
        }

        $columns = [
            ['key' => 'name', 'label' => __('administration.users.columns.name'), 'sortable' => true],
            ['key' => 'email', 'label' => __('administration.users.columns.email'), 'format' => 'mono'],
            ['key' => 'facility.name', 'label' => __('administration.users.columns.facility'), 'hideOnMobile' => true],
            ['key' => 'roles_label', 'label' => __('administration.users.columns.roles'), 'hideOnMobile' => true],
            ['key' => 'status', 'label' => __('administration.users.columns.status'), 'format' => 'enum', 'enum' => 'user_status', 'align' => 'center'],
            ['key' => 'risk_role', 'label' => __('administration.users.columns.risk'), 'format' => 'enum', 'enum' => 'risk_role', 'align' => 'center', 'hideOnMobile' => true],
            ['key' => 'last_login_at', 'label' => __('administration.users.columns.last_login'), 'format' => 'datetime', 'sortable' => true, 'hideOnMobile' => true],
        ];

        if ($actions !== []) {
            $columns[] = ['key' => 'actions', 'label' => __('common.fields.actions'), 'format' => 'actions', 'align' => 'right', 'actions' => $actions];
        }

        $filters = [
            [
                'key' => 'status',
                'label' => __('common.fields.status'),
                'options' => [
                    ['value' => '', 'label' => __('common.filters.all_status')],
                    ['value' => 'pending', 'label' => enum_label('user_status', 'pending')],
                    ['value' => 'active', 'label' => enum_label('user_status', 'active')],
                    ['value' => 'suspended', 'label' => enum_label('user_status', 'suspended')],
                    ['value' => 'inactive', 'label' => enum_label('user_status', 'inactive')],
                ],
            ],
        ];

        $facilityOptions = $facilities->map(fn ($facility): array => [
            'value' => (int) $facility->getKey(),
            'label' => $facility->code.' — '.$facility->name,
        ])->values()->all();

        $statusOptions = collect(['pending', 'active', 'suspended', 'inactive'])
            ->map(fn (string $status): array => ['value' => $status, 'label' => enum_label('user_status', $status)])
            ->values()
            ->all();

        $riskOptions = collect(['OPERATOR', 'SENSITIVE'])
            ->map(fn (string $risk): array => ['value' => $risk, 'label' => enum_label('risk_role', $risk)])
            ->values()
            ->all();
    @endphp

    <div
        class="space-y-6"
        @if ($canManage)
            x-on:table-action.window="if ($event.detail.action === 'edit') window.Alpine.$data(document.getElementById('user-form-root')).openFor($event.detail.row)"
        @endif
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('administration.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('administration.users.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('administration.users.description') }}</p>
            </div>

            @if ($canManage)
                <x-form-async
                    id="user-form"
                    title="{{ __('administration.users.form.title') }}"
                    edit-title="{{ __('administration.users.form.edit_title') }}"
                    description="{{ __('administration.users.form.description') }}"
                    endpoint="/api/v1/users"
                    endpoint-template="/api/v1/users/:id"
                    edit-method="put"
                    max-width="max-w-2xl"
                    success-message="{{ __('administration.users.form.success') }}"
                >
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-inputs.text name="name" label="{{ __('administration.users.form.name') }}" required />
                        </div>

                        <x-inputs.email name="email" label="{{ __('administration.users.form.email') }}" required />

                        <x-inputs.password
                            name="password"
                            label="{{ __('administration.users.form.password') }}"
                            hint="{{ __('administration.users.form.password_hint') }}"
                        />

                        <x-inputs.select
                            name="facility_id"
                            label="{{ __('administration.users.form.facility') }}"
                            :options="$facilityOptions"
                            placeholder="{{ __('components.input.select_placeholder') }}"
                            :search="true"
                        />

                        <x-inputs.select
                            name="status"
                            label="{{ __('administration.users.form.status') }}"
                            :options="$statusOptions"
                            selected="active"
                            :search="false"
                        />

                        <x-inputs.select
                            name="risk_role"
                            label="{{ __('administration.users.form.risk') }}"
                            :options="$riskOptions"
                            selected="OPERATOR"
                            :search="false"
                        />

                        <div class="sm:col-span-2">
                            <x-inputs.checkbox
                                name="is_whitelisted"
                                value="1"
                                label="{{ __('administration.users.form.whitelist') }}"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <p class="mb-2 text-sm font-medium text-slate-700">{{ __('administration.users.form.roles') }}</p>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ($roles as $role)
                                    <x-inputs.checkbox
                                        :id="'role-'.$role->name"
                                        name="roles[]"
                                        :value="$role->name"
                                        :label="$role->name"
                                    />
                                @endforeach
                            </div>
                            <p class="mt-1.5 text-xs text-slate-500">{{ __('administration.users.form.roles_hint') }}</p>
                        </div>
                    </div>
                </x-form-async>
            @endif
        </div>

        <x-data-table
            title="{{ __('administration.users.table.title') }}"
            description="{{ __('administration.users.table.description') }}"
            endpoint="/api/v1/users"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="{{ __('administration.users.table.search') }}"
            empty-title="{{ __('administration.users.table.empty_title') }}"
            empty-message="{{ __('administration.users.table.empty_message') }}"
        />
    </div>
@endsection
