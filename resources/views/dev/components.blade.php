@extends('layouts.app')

@section('title', __('dev.title'))

@section('content')
    @php
        $statusOptions = [
            'draft' => enum_label('po_status', 'draft'),
            'submitted' => enum_label('po_status', 'submitted'),
            'approved' => enum_label('po_status', 'approved'),
            'partial' => enum_label('po_status', 'partial'),
            'closed' => enum_label('po_status', 'closed'),
            'cancelled' => enum_label('po_status', 'cancelled'),
        ];

        $facilityOptions = [];
        foreach (range(1, 12) as $index) {
            $facilityOptions['PKM-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT)] = 'Puskesmas '.$index;
        }

        $meta = [
            __('procurement.fields.facility') => 'Dinas Kesehatan Kabupaten Contoh',
            __('procurement.fields.fund_source') => 'DAK Fisik',
            __('procurement.fields.supplier') => 'PT Sehat Sentosa',
            __('procurement.fields.total') => format_rupiah(125000000),
        ];

        $facilityColumns = [
            ['key' => 'code', 'label' => __('common.fields.code'), 'sortable' => true, 'format' => 'mono'],
            ['key' => 'name', 'label' => __('master.facilities.columns.name'), 'sortable' => true],
            ['key' => 'type', 'label' => __('common.fields.type'), 'format' => 'enum', 'enum' => 'facility_type'],
            ['key' => 'is_active', 'label' => __('common.fields.status'), 'format' => 'boolean', 'align' => 'center'],
            ['key' => 'actions', 'label' => __('common.fields.actions'), 'format' => 'actions', 'align' => 'right', 'actions' => [
                ['action' => 'edit', 'icon' => 'pencil', 'label' => __('common.actions.edit'), 'variant' => 'primary'],
                ['action' => 'delete', 'icon' => 'trash', 'label' => __('common.actions.delete'), 'variant' => 'danger'],
                ['action' => 'detail', 'icon' => 'eye', 'label' => __('common.actions.view'), 'variant' => 'secondary'],
            ]],
        ];

        $facilityFilters = [
            ['key' => 'type', 'label' => __('common.fields.type'), 'options' => [
                ['value' => '', 'label' => __('common.filters.all_type')],
                ['value' => 'DINKES', 'label' => enum_label('facility_type', 'DINKES')],
                ['value' => 'RS', 'label' => enum_label('facility_type', 'RS')],
                ['value' => 'PKM', 'label' => enum_label('facility_type', 'PKM')],
                ['value' => 'PUSTU', 'label' => enum_label('facility_type', 'PUSTU')],
            ]],
        ];

        $fundSourceColumns = [
            ['key' => 'code', 'label' => __('common.fields.code'), 'sortable' => true, 'format' => 'mono'],
            ['key' => 'name', 'label' => __('master.fund_sources.columns.fund_source'), 'sortable' => true],
            ['key' => 'owner_type', 'label' => __('master.fund_sources.columns.owner'), 'format' => 'enum', 'enum' => 'fund_source_owner'],
            ['key' => 'tipe_penyaluran', 'label' => __('master.fund_sources.columns.channel'), 'format' => 'enum', 'enum' => 'fund_source_channel'],
            ['key' => 'actions', 'label' => __('common.fields.actions'), 'format' => 'actions', 'align' => 'right', 'actions' => [
                ['action' => 'edit', 'icon' => 'pencil', 'label' => __('common.actions.edit'), 'variant' => 'primary'],
            ]],
        ];

        $stockLots = [
            [
                'id' => 1,
                'batch_no' => 'FAKE-PCM-001',
                'expired_date' => now()->addMonths(2)->toDateString(),
                'qty_on_hand_base' => 2400,
                'fund_source' => 'DAK',
                'unit_cost' => 450,
            ],
            [
                'id' => 2,
                'batch_no' => 'FAKE-PCM-002',
                'expired_date' => now()->addMonths(9)->toDateString(),
                'qty_on_hand_base' => 1800,
                'fund_source' => 'DAK',
                'unit_cost' => 460,
            ],
            [
                'id' => 3,
                'batch_no' => 'FAKE-PCM-003',
                'expired_date' => now()->addMonths(19)->toDateString(),
                'qty_on_hand_base' => 3000,
                'fund_source' => 'APBD_II',
                'unit_cost' => 455,
            ],
        ];

        $lplpoLines = [
            ['drug' => 'Parasetamol 500 Tablet', 'stock_start_base' => 1200, 'received_base' => 2400, 'usage_base' => 1850, 'stock_optimum_base' => 2100, 'note' => 'Pemakaian tertinggi Poli Umum'],
            ['drug' => 'Amoksisilin 500 Tablet', 'stock_start_base' => 860, 'received_base' => 1000, 'usage_base' => 940, 'stock_optimum_base' => 1300],
            ['drug' => 'Amlodipin 5 Tablet', 'stock_start_base' => 1500, 'received_base' => 0, 'usage_base' => 1120, 'stock_optimum_base' => 1400],
        ];

        $lplpoSubUnits = [
            [
                'name' => 'Pustu Sehat I A',
                'lines' => [
                    ['drug' => 'Parasetamol 500 Tablet', 'stock_start_base' => 320, 'received_base' => 500, 'usage_base' => 410, 'stock_optimum_base' => 520],
                    ['drug' => 'Amoksisilin 500 Tablet', 'stock_start_base' => 180, 'received_base' => 250, 'usage_base' => 210, 'stock_optimum_base' => 280],
                ],
            ],
            [
                'name' => 'Pustu Sehat II A',
                'lines' => [
                    ['drug' => 'Parasetamol 500 Tablet', 'stock_start_base' => 200, 'received_base' => 300, 'usage_base' => 260, 'stock_optimum_base' => 320],
                ],
            ],
        ];

        $receiveItems = [
            ['id' => 11, 'drug' => 'Parasetamol 500 Tablet', 'batch_no' => 'FAKE-PCM-001', 'expired_date' => now()->addMonths(2)->toDateString(), 'qty_issued_base' => 1000, 'qty_received_base' => 950, 'unit' => 'tablet'],
            ['id' => 12, 'drug' => 'Amlodipin 5 Tablet', 'batch_no' => 'FAKE-AML-004', 'expired_date' => now()->addMonths(14)->toDateString(), 'qty_issued_base' => 500, 'qty_received_base' => 500, 'unit' => 'tablet'],
        ];

        $receiveDistribution = [
            'id' => 12,
            'number' => 'SBBK-DINKES01-0012/2026',
            'from' => 'Gudang IFK Dinas Kesehatan',
            'to' => 'Puskesmas Sehat I',
            'issued_at' => now()->subDays(2),
            'status' => 'in_transit',
            'fund_source' => 'DAK Fisik',
        ];

        $opnameLines = [
            ['id' => 21, 'drug' => 'Parasetamol 500 Tablet', 'batch_no' => 'FAKE-PCM-001', 'expired_date' => now()->addMonths(2)->toDateString(), 'system_qty_base' => 1200, 'physical_qty_base' => 1180, 'reason' => 'Susut timbang saat penyimpanan', 'unit' => 'tablet'],
            ['id' => 22, 'drug' => 'Amlodipin 5 Tablet', 'batch_no' => 'FAKE-AML-004', 'expired_date' => now()->addMonths(14)->toDateString(), 'system_qty_base' => 500, 'physical_qty_base' => 505, 'reason' => 'Koreksi salah catat penerimaan', 'unit' => 'tablet'],
        ];

        $forecastSeries = [820, 860, 910, 880, 940, 990, 1020, 980, 1040, 1080, 1120, 1090, 1150, 1180, 1210, 1170, 1240, 1280, 1310, 1270, 1340, 1380, 1410, 1360];
        $forecastRuns = [
            ['period_month' => now()->subMonths(2)->startOfMonth()->toDateString(), 'predicted_base' => 1335, 'actual_base' => 1340, 'error_pct' => 0.37, 'run_type' => 'TEST'],
            ['period_month' => now()->subMonth()->startOfMonth()->toDateString(), 'predicted_base' => 1372, 'actual_base' => 1380, 'error_pct' => 0.58, 'run_type' => 'TEST'],
            ['period_month' => now()->startOfMonth()->toDateString(), 'predicted_base' => 1398, 'actual_base' => 1410, 'error_pct' => 0.85, 'run_type' => 'LIVE'],
        ];
        $forecastModel = [
            'drug' => ['name' => 'Parasetamol 500 Tablet'],
            'facility' => ['name' => 'Puskesmas Sehat I'],
            'architecture' => '12-12-1',
            'activation' => 'sigmoid',
            'status' => 'ready',
            'mape' => 5.54,
            'smape' => 6.02,
            'rmse' => 42.18,
            'mse' => 1779.15,
            'model_version' => 3,
            'max_epochs' => 300,
            'trained_at' => now()->subHours(4),
            'dataset' => [
                'window_start' => now()->subMonths(24)->startOfMonth()->toDateString(),
                'window_end' => now()->subMonth()->endOfMonth()->toDateString(),
                'data_hash' => hash('sha256', 'gallery-forecast'),
                'series_json' => $forecastSeries,
            ],
            'prediction' => 1442.5,
            'prediction_period' => now()->addMonth()->startOfMonth()->toDateString(),
        ];

        $forecastShortModel = [
            'drug' => ['name' => 'Amoksisilin 500 Tablet'],
            'facility' => ['name' => 'Puskesmas Sehat II'],
            'architecture' => '12-12-1',
            'status' => 'failed',
            'mape' => null,
            'smape' => null,
            'rmse' => null,
            'mse' => null,
            'model_version' => 1,
            'trained_at' => now()->subDay(),
            'failure_reason' => 'Histori pemakaian hanya 8 bulan (<12 bulan).',
            'dataset' => [
                'window_start' => now()->subMonths(8)->startOfMonth()->toDateString(),
                'window_end' => now()->subMonth()->endOfMonth()->toDateString(),
                'series_json' => [120, 140, 135, 150, 160, 155, 170, 180],
            ],
        ];

        $drugOptions = [
            ['value' => 'parasetamol', 'label' => 'Parasetamol 500 Tablet', 'description' => 'Analgesik · Fornas'],
            ['value' => 'amoksisilin', 'label' => 'Amoksisilin 500 Tablet', 'description' => 'Antibiotik · Fornas'],
            ['value' => 'amlodipin', 'label' => 'Amlodipin 5 Tablet', 'description' => 'Antihipertensi · Fornas'],
            ['value' => 'omeprazol', 'label' => 'Omeprazol 20 Kapsul', 'description' => 'Gastrointestinal · Fornas'],
            ['value' => 'metformin', 'label' => 'Metformin 500 Tablet', 'description' => 'Antidiabetik · Fornas'],
        ];

        $demoDrugOptions = ($demoDrugs ?? collect())->map(fn ($drug): array => [
            'value' => (int) $drug->getKey(),
            'label' => collect([$drug->generic_name, $drug->strength, $drug->dosage_form])->filter()->join(' · '),
        ])->values()->all();

        $statusRadioOptions = [
            ['value' => 'draft', 'label' => enum_label('po_status', 'draft'), 'description' => __('dev.status_draft')],
            ['value' => 'submitted', 'label' => enum_label('po_status', 'submitted'), 'description' => __('dev.status_submitted')],
            ['value' => 'approved', 'label' => enum_label('po_status', 'approved'), 'description' => __('dev.status_approved')],
        ];
    @endphp

    <div class="mx-auto max-w-6xl space-y-10">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('dev.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('dev.heading') }}</h1>
                <p class="mt-1 max-w-2xl text-sm text-slate-500">
                    {{ __('dev.intro_before') }} <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">local</code> dan
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">testing</code>. {{ __('dev.intro_after') }}
                </p>
            </div>
            <x-feedback type="info" message="{{ __('dev.batch_note') }}" class="max-w-sm" />
        </header>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ __('dev.sections.buttons.title') }}</h2>
                <p class="text-sm text-slate-500">{{ __('dev.sections.buttons.description') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-5">
                <x-button>{{ __('common.actions.save') }}</x-button>
                <x-button variant="secondary">{{ __('common.actions.cancel') }}</x-button>
                <x-button variant="ghost">{{ __('dev.buttons.skip') }}</x-button>
                <x-button variant="soft">{{ __('dev.buttons.view_detail') }}</x-button>
                <x-button variant="danger">{{ __('common.actions.delete') }}</x-button>
                <x-button variant="warning">{{ __('dev.buttons.warn') }}</x-button>
                <x-button size="sm">{{ __('dev.buttons.small') }}</x-button>
                <x-button size="lg">{{ __('dev.buttons.large') }}</x-button>
                <x-button size="icon" aria-label="{{ __('common.actions.save') }}">
                    <x-icon name="plus" class="size-4" />
                </x-button>
                <x-button loading loading-text="{{ __('components.form.saving') }}">{{ __('common.actions.save') }}</x-button>
                <x-button disabled>{{ __('common.state.inactive') }}</x-button>
                <x-button variant="secondary">
                    <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
                    {{ __('dev.buttons.add_item') }}
                </x-button>
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ __('dev.sections.inputs.title') }}</h2>
                <p class="text-sm text-slate-500">{{ __('dev.sections.inputs.description') }}</p>
            </div>

            <div class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 sm:grid-cols-2">
                <x-inputs.text name="demo_nama" label="{{ __('dev.inputs.full_name') }}" placeholder="{{ __('dev.inputs.full_name_placeholder') }}" hint="{{ __('dev.inputs.normal_hint') }}" required />

                <x-inputs.email name="demo_email" label="{{ __('auth.login.email') }}" value="petugas@ruang-obat.test" hint="{{ __('dev.inputs.email_hint') }}" />

                <x-inputs.password name="demo_password" label="{{ __('auth.login.password') }}" hint="{{ __('dev.inputs.password_hint') }}" />

                <x-inputs.text name="demo_error" label="{{ __('dev.inputs.with_error') }}" value="{{ __('dev.inputs.invalid_value') }}" :error="__('dev.inputs.already_used')" />

                <x-inputs.select name="demo_status" label="{{ __('dev.inputs.po_status') }}" :options="$statusOptions" selected="submitted" hint="{{ __('dev.inputs.no_search_hint') }}" />

                <x-inputs.select name="demo_facility" label="{{ __('dev.inputs.facility_search') }}" :options="$facilityOptions" placeholder="{{ __('dev.inputs.facility_placeholder') }}" hint="{{ __('dev.inputs.search_hint') }}" />

                <x-inputs.date name="demo_tanggal" label="{{ __('dev.inputs.document_date') }}" :value="now()->toDateString()" hint="{{ __('dev.inputs.date_hint') }}" />

                <x-inputs.date name="demo_tanggal_error" label="{{ __('dev.inputs.date_error') }}" :value="now()->toDateString()" :error="__('dev.inputs.date_error_message')" />

                <x-inputs.textarea name="demo_catatan" label="{{ __('dev.inputs.notes') }}" placeholder="{{ __('dev.inputs.notes_placeholder') }}" hint="{{ __('dev.inputs.notes_hint') }}" wrapper-class="sm:col-span-2" />

                <div class="sm:col-span-2 flex flex-wrap gap-6">
                    <x-inputs.checkbox name="demo_setuju" label="{{ __('dev.inputs.agree') }}" checked />
                    <x-inputs.checkbox name="demo_nonaktif" label="{{ __('dev.inputs.inactive_option') }}" disabled />
                </div>
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ __('dev.sections.advanced_inputs.title') }}</h2>
                <p class="text-sm text-slate-500">{{ __('dev.sections.advanced_inputs.description') }}</p>
            </div>

            <div class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 lg:grid-cols-2">
                <div class="space-y-3 lg:col-span-2">
                    <p class="text-sm font-medium text-slate-700">{{ __('dev.advanced_inputs.control_sizes') }}</p>
                    <div class="flex flex-wrap items-center gap-3">
                        <x-button size="sm" variant="secondary">{{ __('dev.advanced_inputs.size_sm') }}</x-button>
                        <x-button size="md" variant="secondary">{{ __('dev.advanced_inputs.size_md') }}</x-button>
                        <x-button size="lg" variant="secondary">{{ __('dev.advanced_inputs.size_lg') }}</x-button>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <x-inputs.text name="demo_size_sm" :label="__('dev.advanced_inputs.size_sm')" size="sm" />
                        <x-inputs.text name="demo_size_md" :label="__('dev.advanced_inputs.size_md')" size="md" />
                        <x-inputs.text name="demo_size_lg" :label="__('dev.advanced_inputs.size_lg')" size="lg" />
                    </div>
                </div>

                <x-inputs.file
                    label="{{ __('dev.advanced_inputs.default_file') }}"
                    accept=".pdf,.jpg,.png"
                    :max-size-mb="2"
                    hint="{{ __('dev.advanced_inputs.local_preview_hint') }}"
                    wrapper-class="lg:col-span-2"
                />

                <x-inputs.file-picker
                    label="{{ __('dev.advanced_inputs.file_picker') }}"
                    accept=".pdf,.xlsx"
                    :max-size-mb="5"
                    hint="{{ __('dev.advanced_inputs.file_picker_hint') }}"
                />

                <x-inputs.image
                    label="{{ __('dev.advanced_inputs.avatar') }}"
                    hint="{{ __('dev.advanced_inputs.avatar_hint') }}"
                />

                <x-inputs.number
                    name="demo_qty_default"
                    label="{{ __('dev.advanced_inputs.default_controls') }}"
                    variant="default"
                    size="md"
                    :value="1"
                    :min="0"
                    :max="999"
                    :step="1"
                    hint="{{ __('dev.advanced_inputs.default_controls_hint') }}"
                />

                <x-inputs.number
                    name="demo_qty_horizontal"
                    label="{{ __('dev.advanced_inputs.horizontal_buttons') }}"
                    variant="horizontal"
                    size="md"
                    :value="1"
                    :min="0"
                    :max="999"
                    :step="1"
                    hint="{{ __('dev.advanced_inputs.horizontal_hint') }}"
                />

                <x-inputs.number
                    name="demo_qty_compact"
                    label="{{ __('dev.advanced_inputs.compact_size') }}"
                    variant="compact"
                    size="md"
                    :value="1"
                    :min="0"
                    :max="999"
                    :step="1"
                    hint="{{ __('dev.advanced_inputs.compact_hint') }}"
                />

                <x-inputs.rupiah
                    name="demo_amount"
                    label="{{ __('dev.advanced_inputs.rupiah') }}"
                    :value="1250000"
                    hint="{{ __('dev.advanced_inputs.rupiah_hint') }}"
                />

                <x-inputs.combobox
                    name="demo_drug"
                    value-name="demo_drug_id"
                    label="{{ __('dev.advanced_inputs.combobox') }}"
                    :options="$drugOptions"
                    placeholder="{{ __('dev.advanced_inputs.combobox_placeholder') }}"
                    hint="{{ __('dev.advanced_inputs.combobox_hint') }}"
                />

                <x-inputs.pin
                    name="demo_pin"
                    label="{{ __('dev.advanced_inputs.pin') }}"
                    :length="6"
                    size="md"
                    hint="{{ __('dev.advanced_inputs.pin_hint') }}"
                />
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ __('dev.sections.tabs.title') }}</h2>
                <p class="text-sm text-slate-500">{{ __('dev.sections.tabs.description') }}</p>
            </div>

            <div class="grid gap-4 lg:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <x-tabs id="demo-tabs-underline" :tabs="[
                        ['key' => 'account', 'label' => __('dev.tabs.account'), 'icon' => 'user'],
                        ['key' => 'security', 'label' => __('dev.tabs.security'), 'badge' => '2'],
                        ['key' => 'notifications', 'label' => __('dev.tabs.notifications')],
                    ]">
                        <x-tabs.panel tab="account">{{ __('dev.tabs.account_panel') }}</x-tabs.panel>
                        <x-tabs.panel tab="security">{{ __('dev.tabs.security_panel') }}</x-tabs.panel>
                        <x-tabs.panel tab="notifications">{{ __('dev.tabs.notifications_panel') }}</x-tabs.panel>
                    </x-tabs>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <x-tabs id="demo-tabs-underline-bar" variant="underline-bar" align="center" :tabs="[
                        ['key' => 'profile', 'label' => __('dev.tabs.profile')],
                        ['key' => 'preferences', 'label' => __('dev.tabs.preferences')],
                    ]">
                        <x-tabs.panel tab="profile">{{ __('dev.tabs.profile_panel') }}</x-tabs.panel>
                        <x-tabs.panel tab="preferences">{{ __('dev.tabs.preferences_panel') }}</x-tabs.panel>
                    </x-tabs>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <x-tabs id="demo-tabs-segmented" variant="segmented" align="center" :tabs="[
                        ['key' => 'account', 'label' => __('dev.tabs.account')],
                        ['key' => 'security', 'label' => __('dev.tabs.security')],
                        ['key' => 'notifications', 'label' => __('dev.tabs.notifications')],
                    ]">
                        <x-tabs.panel tab="account">{{ __('dev.tabs.account_panel') }}</x-tabs.panel>
                        <x-tabs.panel tab="security">{{ __('dev.tabs.security_panel') }}</x-tabs.panel>
                        <x-tabs.panel tab="notifications">{{ __('dev.tabs.notifications_panel') }}</x-tabs.panel>
                    </x-tabs>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <x-tabs id="demo-tabs-card" variant="card" align="end" :tabs="[
                        ['key' => 'profile', 'label' => __('dev.tabs.profile')],
                        ['key' => 'preferences', 'label' => __('dev.tabs.preferences')],
                    ]">
                        <x-tabs.panel tab="profile">{{ __('dev.tabs.profile_panel') }}</x-tabs.panel>
                        <x-tabs.panel tab="preferences">{{ __('dev.tabs.preferences_panel') }}</x-tabs.panel>
                    </x-tabs>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-2">
                    <x-tabs id="demo-tabs-vertical" variant="card" orientation="vertical" :tabs="[
                        ['key' => 'account', 'label' => __('dev.tabs.account'), 'icon' => 'user'],
                        ['key' => 'security', 'label' => __('dev.tabs.security'), 'badge' => '2'],
                        ['key' => 'notifications', 'label' => __('dev.tabs.notifications'), 'disabled' => true],
                    ]">
                        <x-tabs.panel tab="account">{{ __('dev.tabs.account_panel') }}</x-tabs.panel>
                        <x-tabs.panel tab="security">{{ __('dev.tabs.security_panel') }}</x-tabs.panel>
                        <x-tabs.panel tab="notifications">{{ __('dev.tabs.notifications_panel') }}</x-tabs.panel>
                    </x-tabs>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-2">
                    <p class="mb-3 text-sm font-medium text-slate-700">{{ __('dev.tabs.scrollable') }}</p>
                    <x-tabs id="demo-tabs-scrollable" scrollable equal-width align="center" :tabs="[
                        ['key' => 'account', 'label' => __('dev.tabs.account')],
                        ['key' => 'security', 'label' => __('dev.tabs.security')],
                        ['key' => 'notifications', 'label' => __('dev.tabs.notifications')],
                    ]">
                        <x-tabs.panel tab="account">{{ __('dev.tabs.account_panel') }}</x-tabs.panel>
                        <x-tabs.panel tab="security">{{ __('dev.tabs.security_panel') }}</x-tabs.panel>
                        <x-tabs.panel tab="notifications">{{ __('dev.tabs.notifications_panel') }}</x-tabs.panel>
                    </x-tabs>
                </div>
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ __('dev.sections.choices.title') }}</h2>
                <p class="text-sm text-slate-500">{{ __('dev.sections.choices.description') }}</p>
            </div>

            <div class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 lg:grid-cols-2">
                <x-inputs.radio
                    name="demo_status"
                    label="{{ __('dev.choices.document_status') }}"
                    :options="$statusRadioOptions"
                    selected="submitted"
                    hint="{{ __('dev.choices.document_status_hint') }}"
                />

                <div class="space-y-4">
                    <x-inputs.switch
                        name="demo_notify"
                        label="{{ __('dev.choices.notify') }}"
                        description="{{ __('dev.choices.notify_description') }}"
                        checked
                    />
                    <x-inputs.switch
                        name="demo_inactive"
                        label="{{ __('dev.choices.inactive_switch') }}"
                        description="{{ __('dev.choices.inactive_description') }}"
                        disabled
                    />
                </div>

                <x-inputs.strong-password
                    name="demo_password_strong"
                    label="{{ __('dev.choices.new_password') }}"
                    :min-length="8"
                    hint="{{ __('dev.choices.new_password_hint') }}"
                    wrapper-class="lg:col-span-2"
                />
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ __('dev.sections.badges.title') }}</h2>
                <p class="text-sm text-slate-500">{{ __('dev.sections.badges.description') }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <p class="text-sm font-medium text-slate-700">{{ __('components.badge_ed.expired') }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <x-badge-ed :ed-date="now()->subMonth()->toDateString()" />
                        <x-badge-ed :ed-date="now()->addMonths(3)->toDateString()" />
                        <x-badge-ed :ed-date="now()->addMonths(9)->toDateString()" />
                        <x-badge-ed :ed-date="now()->addMonths(20)->toDateString()" />
                        <x-badge-ed :ed-date="null" />
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <p class="text-sm font-medium text-slate-700">{{ __('dev.badges.stock_caption') }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <x-badge-stock :qty="0" :minimum="10" unit="tablet" />
                        <x-badge-stock :qty="5" :minimum="10" unit="tablet" />
                        <x-badge-stock :qty="20" :minimum="10" unit="tablet" />
                        <x-badge-stock :qty="200" :minimum="10" unit="tablet" />
                        <x-badge-stock :qty="20" :minimum="10" :last-used-at="now()->subDays(220)->toDateString()" unit="tablet" />
                        <x-badge-stock :qty="1200.5" :minimum="100" unit="kapsul" :label="__('dev.badges.stock_label')" />
                    </div>
                </div>
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ __('dev.sections.pagu_docs.title') }}</h2>
                <p class="text-sm text-slate-500">{{ __('dev.sections.pagu_docs.description') }}</p>
            </div>

            <div class="grid gap-4 lg:grid-cols-2">
                <x-pagu-meter
                    fund-source="DAK Fisik 2026"
                    :year="2026"
                    :pagu="1200000000"
                    :committed="314000000"
                    :actual="120000000"
                    :warning="true"
                />

                <x-pagu-meter
                    fund-source="APBD II 2026"
                    :year="2026"
                    :pagu="500000000"
                    :committed="470000000"
                    :actual="430000000"
                />
            </div>

            <x-doc-header
                title="{{ __('procurement.show.doc_title') }}"
                number="PO-DINKES01-0007/2026"
                :date="now()"
                status="submitted"
                status-group="po_status"
                facility="Dinas Kesehatan Kabupaten Contoh"
                :meta="$meta"
            />

            <x-doc-header
                title="{{ __('dev.doc.sbbk') }}"
                number="SBBK-DINKES01-0012/2026"
                :date="now()->subDays(2)"
                status="in_transit"
                status-group="distribution_status"
                facility="Gudang IFK Dinas Kesehatan"
                :qr="false"
            >
                <p class="text-sm text-slate-600">{{ __('dev.doc.destination') }}</p>
            </x-doc-header>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ __('dev.sections.sod.title') }}</h2>
                <p class="text-sm text-slate-500">{{ __('dev.sections.sod.description') }}</p>
            </div>

            <div class="grid gap-4 lg:grid-cols-2">
                <x-confirm-approve
                    maker="Pembuat PO Dinas"
                    checker="Penyetuju PO Dinas"
                    :maker-at="now()->subDay()"
                    :checker-at="now()"
                >
                    <x-button size="sm" variant="secondary">{{ __('dev.buttons.view_history') }}</x-button>
                    <x-button size="sm">{{ __('dev.buttons.approve') }}</x-button>
                </x-confirm-approve>

                <x-confirm-approve
                    maker="Admin Dinas"
                    checker="Admin Dinas"
                    :locked="true"
                />
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ __('dev.sections.feedback.title') }}</h2>
                <p class="text-sm text-slate-500">{{ __('dev.sections.feedback.description') }}</p>
            </div>

            <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-5">
                <x-feedback type="info" title="{{ __('dev.feedback.info_title') }}" message="{{ __('dev.feedback.info_message') }}" />
                <x-feedback type="success" title="{{ __('dev.feedback.success_title') }}" message="{{ __('dev.feedback.success_message') }}" dismissible />
                <x-feedback type="warning" title="{{ __('dev.feedback.warning_title') }}" message="{{ __('dev.feedback.warning_message') }}" />
                <x-feedback type="error" title="{{ __('dev.feedback.error_title') }}" message="{{ __('dev.feedback.error_message') }}" dismissible />
                <x-feedback variant="toast" type="success" message="{{ __('dev.feedback.saved') }}" class="max-w-md" />
            </div>

            <x-feedback variant="empty" title="{{ __('dev.feedback.empty_title') }}" message="{{ __('dev.feedback.empty_message') }}">
                <x-button size="sm" variant="secondary">{{ __('common.table.reload') }}</x-button>
            </x-feedback>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ __('dev.sections.data_table.title') }}</h2>
                <p class="text-sm text-slate-500">
                    {{ __('dev.sections.data_table.description') }}
                </p>
            </div>

            <div
                x-data
                data-action-toast-before="{{ __('dev.tables.action_toast_before') }}"
                data-action-toast-after="{{ __('dev.tables.action_toast_after') }}"
                x-on:table-action.window="$dispatch('toast', { type: 'info', message: $el.dataset.actionToastBefore + ' ' + $event.detail.action + ' ' + $el.dataset.actionToastAfter + ' ' + ($event.detail.row.name || $event.detail.row.code) })"
                class="space-y-4"
            >
                <x-data-table
                    endpoint="/api/v1/facilities"
                    :columns="$facilityColumns"
                    :filters="$facilityFilters"
                    :per-page="5"
                    search-placeholder="{{ __('dev.tables.search') }}"
                />

                <x-data-table
                    endpoint="/api/v1/fund-sources"
                    mode="simple"
                    :columns="$fundSourceColumns"
                    empty-title="{{ __('dev.tables.fund_source_empty') }}"
                    empty-message="{{ __('dev.tables.fund_source_empty_message') }}"
                />

                @foreach ([
                    'modal' => __('dev.tables.filter_mode_modal'),
                    'overlay' => __('dev.tables.filter_mode_overlay'),
                    'above-table-toolbar' => __('dev.tables.filter_mode_above'),
                    'below-table-toolbar' => __('dev.tables.filter_mode_below'),
                ] as $filterMode => $filterModeLabel)
                    <div class="space-y-2">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $filterModeLabel }}</p>

                        <x-data-table
                            :id="'dev-filter-'.$filterMode"
                            endpoint="/api/v1/facilities"
                            :columns="$facilityColumns"
                            :filters="$facilityFilters"
                            :per-page="5"
                            :filter-mode="$filterMode"
                            :searchable="false"
                        />
                    </div>
                @endforeach

                <div class="space-y-2">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('dev.tables.filter_mode_columns') }}</p>

                    <x-data-table
                        id="dev-filter-columns"
                        endpoint="/api/v1/facilities"
                        :columns="$facilityColumns"
                        :filters="$facilityFilters"
                        :per-page="5"
                        filter-mode="below-table-toolbar"
                        :filter-columns="2"
                        :searchable="false"
                    />
                </div>

                <div class="space-y-2">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('dev.tables.filter_mode_groups') }}</p>

                    <x-data-table
                        id="dev-filter-groups"
                        endpoint="/api/v1/facilities"
                        :columns="$facilityColumns"
                        :filters="[
                            ['columns' => 2, 'filters' => array_slice($facilityFilters, 0, 2)],
                            ['columns' => 3, 'filters' => array_slice($facilityFilters, 2)],
                        ]"
                        :per-page="5"
                        filter-mode="below-table-toolbar"
                        :searchable="false"
                    />
                </div>

                <div class="space-y-2">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('dev.tables.filter_mode_panel_width') }}</p>

                    <x-data-table
                        id="dev-filter-panel-width"
                        endpoint="/api/v1/facilities"
                        :columns="$facilityColumns"
                        :filters="[
                            ['columns' => 2, 'filters' => array_slice($facilityFilters, 0, 2)],
                            ['columns' => 2, 'filters' => array_slice($facilityFilters, 2)],
                        ]"
                        :per-page="5"
                        filter-mode="overlay"
                        filter-panel-width="34rem"
                        :searchable="false"
                    />
                </div>
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ __('dev.sections.form_async.title') }}</h2>
                <p class="text-sm text-slate-500">
                    {{ __('dev.sections.form_async.description_before') }} <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">form-success</code>{{ __('dev.sections.form_async.description_after') }}
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <x-form-async
                    id="demo-form-async"
                    title="{{ __('dev.form_async.title') }}"
                    description="{{ __('dev.form_async.description') }}"
                    :endpoint="route('dev.components.demo-form')"
                    trigger="{{ __('dev.form_async.trigger') }}"
                    success-message="{{ __('dev.form_async.success') }}"
                >
                    <x-inputs.text name="name" label="{{ __('dev.form_async.facility_name') }}" placeholder="{{ __('dev.form_async.facility_placeholder') }}" hint="{{ __('dev.form_async.name_hint') }}" required />
                    <x-inputs.email name="email" label="{{ __('auth.login.email') }}" placeholder="admin@contoh.go.id" required />
                    <x-inputs.select
                        name="type"
                        label="{{ __('common.fields.type') }}"
                        :options="['PKM' => enum_label('facility_type', 'PKM'), 'RS' => enum_label('facility_type', 'RS')]"
                        required
                    />
                    <x-inputs.combobox
                        name="demo_drug_modal"
                        label="{{ __('dev.form_async.drug') }}"
                        :options="$drugOptions"
                        placeholder="{{ __('dev.form_async.drug_placeholder') }}"
                    />
                    <x-inputs.checkbox name="agree" label="{{ __('dev.form_async.agree') }}" />
                </x-form-async>
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ __('dev.sections.dynamic_form.title') }}</h2>
                <p class="text-sm text-slate-500">
                    {{ __('dev.sections.dynamic_form.description_before') }} <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">x-for</code>{{ __('dev.sections.dynamic_form.description_after') }}
                </p>
            </div>

            <x-line-items
                title="{{ __('dev.dynamic_form.title') }}"
                description="{{ __('dev.dynamic_form.description') }}"
                add-label="{{ __('dev.dynamic_form.add_row') }}"
                :columns="[
                    ['key' => 'item', 'label' => __('components.line_items.title'), 'type' => 'text', 'col' => 'lg:col-span-5'],
                    ['key' => 'qty', 'label' => __('procurement.form.columns.qty'), 'type' => 'number', 'min' => 1, 'step' => 1, 'default' => 1, 'col' => 'lg:col-span-2'],
                    ['key' => 'harga', 'label' => __('procurement.show.columns.price'), 'type' => 'currency', 'min' => 0, 'col' => 'lg:col-span-3'],
                    ['key' => 'subtotal', 'label' => __('procurement.form.columns.subtotal'), 'type' => 'computed', 'product' => ['qty', 'harga'], 'format' => 'money', 'total' => true, 'align' => 'right', 'col' => 'lg:col-span-2'],
                ]"
            />
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ __('dev.sections.preline_dynamic.title') }}</h2>
                <p class="text-sm text-slate-500">
                    {{ __('dev.sections.preline_dynamic.description_before') }} <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">load</code>{{ __('dev.sections.preline_dynamic.description_after') }}
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">x-preline:select</code> {{ __('dev.sections.preline_dynamic.description_tail') }}
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">x-for</code> {{ __('dev.sections.preline_dynamic.description_tail2') }}
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">destroy()</code> {{ __('dev.sections.preline_dynamic.description_tail3') }}
                </p>
            </div>

            <div
                x-data="{
                    rows: [{ id: 1, drug: '', note: '' }],
                    nextId: 2,
                    add() {
                        this.rows.push({ id: this.nextId++, drug: '', note: '' });
                    },
                    remove(index) {
                        this.rows.splice(index, 1);
                    },
                    reset() {
                        this.rows.forEach((row) => {
                            row.drug = '';
                            row.note = '';
                        });

                        this.$nextTick(() => {
                            this.$root.querySelectorAll('[data-hs-select]').forEach((select) => {
                                window.HSSelect?.getInstance(select, true)?.setValue('');
                            });
                        });
                    },
                }"
                class="rounded-xl border border-slate-200 bg-white p-5"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm text-slate-500">
                        {{ __('dev.dynamic_form.hint_before') }}
                        <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">x-model</code>{{ __('dev.dynamic_form.hint_after') }}
                    </p>

                    <div class="flex items-center gap-2">
                        <x-button type="button" size="sm" variant="secondary" x-on:click="reset()">{{ __('dev.dynamic_form.reset') }}</x-button>
                        <x-button type="button" size="sm" x-on:click="add()">
                            <x-slot:icon><x-icon name="plus" class="size-3.5" /></x-slot:icon>
                            {{ __('dev.dynamic_form.add_row') }}
                        </x-button>
                    </div>
                </div>

                <div class="mt-4 space-y-3">
                    <template x-for="(row, index) in rows" :key="row.id">
                        <div class="grid items-end gap-3 rounded-lg border border-slate-200 bg-slate-50/50 p-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
                            <div>
                                <label
                                    class="mb-1.5 block text-sm font-medium text-slate-700"
                                    x-bind:for="'demo-dynamic-drug-' + row.id"
                                >
                                    {{ __('dev.dynamic_form.drug') }}
                                </label>

                                <x-inputs.select
                                    name="demo_dynamic_drug"
                                    :options="$drugOptions"
                                    x-preline:select
                                    x-bind:id="'demo-dynamic-drug-' + row.id"
                                    x-bind:name="'demo_dynamic_drug_' + row.id"
                                    x-model="row.drug"
                                />
                            </div>

                            <div>
                                <label
                                    class="mb-1.5 block text-sm font-medium text-slate-700"
                                    x-bind:for="'demo-dynamic-note-' + row.id"
                                >
                                    {{ __('dev.dynamic_form.notes') }}
                                </label>

                                <input
                                    type="text"
                                    x-bind:id="'demo-dynamic-note-' + row.id"
                                    x-bind:name="'demo_dynamic_note_' + row.id"
                                    x-model="row.note"
                                    placeholder="{{ __('dev.dynamic_form.optional') }}"
                                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25"
                                >
                            </div>

                            <x-button
                                type="button"
                                size="sm"
                                variant="secondary"
                                x-on:click="remove(index)"
                                x-bind:disabled="rows.length === 1"
                            >
                                <x-slot:icon><x-icon name="close" class="size-3.5" /></x-slot:icon>
                                {{ __('dev.dynamic_form.remove') }}
                            </x-button>
                        </div>
                    </template>
                </div>

                <p class="mt-4 text-xs text-slate-500">
                    {{ __('dev.dynamic_form.rows') }} <span class="font-medium text-slate-700" x-text="rows.length"></span> ·
                    {{ __('dev.dynamic_form.drug_values') }}
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-xs" x-text="JSON.stringify(rows.map((row) => row.drug))"></code>
                </p>
            </div>

            <x-line-items
                :title="__('dev.dynamic_form.select_title')"
                :description="__('dev.dynamic_form.select_description')"
                add-label="{{ __('dev.dynamic_form.add_row') }}"
                :columns="[
                    ['key' => 'drug_id', 'label' => __('dev.dynamic_form.drug'), 'type' => 'select', 'options' => $demoDrugOptions, 'placeholder' => __('procurement.form.drug_placeholder'), 'search' => true, 'col' => 'lg:col-span-6'],
                    ['key' => 'packaging_id', 'label' => __('procurement.form.columns.packaging'), 'type' => 'async-select', 'dependsOn' => 'drug_id', 'endpoint' => '/api/v1/drugs/:value/packagings', 'optionLabel' => 'unit_name', 'optionSuffix' => 'qty_in_base', 'placeholder' => __('procurement.form.packaging_placeholder'), 'col' => 'lg:col-span-4'],
                    ['key' => 'qty_pack', 'label' => __('procurement.form.columns.qty'), 'type' => 'number', 'min' => 1, 'step' => 1, 'default' => 1, 'col' => 'lg:col-span-2'],
                ]"
            />
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ __('dev.sections.domain.title') }}</h2>
                <p class="text-sm text-slate-500">{{ __('dev.sections.domain.description') }}</p>
            </div>

            <x-stock-picker-fefo
                drug-name="Parasetamol 500 Tablet"
                :lots="$stockLots"
                unit="tablet"
                :max-qty="1500"
            />

            <x-lplpo-sheet
                facility="Puskesmas Sehat I"
                :period="now()->subMonth()->startOfMonth()"
                period-type="MONTHLY"
                status="draft"
                :lines="$lplpoLines"
                :sub-units="$lplpoSubUnits"
                unit="tablet"
            />

            <x-receive-check
                :distribution="$receiveDistribution"
                :items="$receiveItems"
                :notes="null"
            />

            <x-opname-form
                facility="Puskesmas Sehat I"
                :facility-id="3"
                :period="now()->subMonth()"
                status="draft"
                :lines="$opnameLines"
                unit="tablet"
            />

            <div class="grid gap-4 xl:grid-cols-2">
                <x-forecast-card :model="$forecastModel" :runs="$forecastRuns" />

                <x-forecast-card :model="$forecastShortModel" />
            </div>
        </section>
    </div>
@endsection
