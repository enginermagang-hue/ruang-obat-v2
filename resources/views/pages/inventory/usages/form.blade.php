@extends('layouts.app')

@section('title', __('inventory.usages.form.title'))

@section('content')
    @php
        $facilityOptions = $facilities->map(fn ($facility): array => [
            'value' => (int) $facility->getKey(),
            'label' => $facility->code.' — '.$facility->name,
        ])->values()->all();

        $drugOptions = $drugs->map(fn ($drug): array => [
            'value' => (int) $drug->getKey(),
            'label' => collect([$drug->generic_name, $drug->strength, $drug->dosage_form])->filter()->join(' · '),
        ])->values()->all();

        $activities = [
            ['value' => 'prescription', 'label' => enum_label('usage_activity', 'prescription'), 'patient' => true],
            ['value' => 'procedure', 'label' => enum_label('usage_activity', 'procedure'), 'patient' => true],
            ['value' => 'outreach', 'label' => enum_label('usage_activity', 'outreach'), 'patient' => true],
            ['value' => 'damaged', 'label' => enum_label('usage_activity', 'damaged'), 'patient' => false],
            ['value' => 'expired', 'label' => enum_label('usage_activity', 'expired'), 'patient' => false],
            ['value' => 'shrinkage', 'label' => enum_label('usage_activity', 'shrinkage'), 'patient' => false],
        ];

        $itemColumns = [
            ['key' => 'drug_id', 'label' => __('inventory.usages.form.columns.drug'), 'type' => 'select', 'options' => $drugOptions, 'placeholder' => __('inventory.usages.form.drug_placeholder'), 'col' => 'lg:col-span-5'],
            [
                'key' => 'batch_no',
                'label' => __('inventory.usages.form.columns.lot'),
                'type' => 'lot',
                'dependsOn' => 'drug_id',
                'endpoint' => '/api/v1/stock-lots',
                'autoSelect' => true,
                'sync' => ['stock_lot_id' => 'id', 'fund_source_id' => 'fund_source_id', 'expired_date' => 'expired_date'],
                'syncDefaults' => ['stock_lot_id' => '', 'fund_source_id' => '', 'expired_date' => ''],
                'placeholder' => __('inventory.usages.form.lot_placeholder'),
                'col' => 'lg:col-span-4',
            ],
            ['key' => 'qty_base', 'label' => __('inventory.usages.form.columns.qty'), 'type' => 'number', 'min' => 1, 'step' => 1, 'default' => 1, 'col' => 'lg:col-span-3'],
        ];

        $config = [
            'endpoint' => '/api/v1/usages/batch',
            'listUrl' => url('/pemakaian'),
            'today' => $today,
            'activities' => $activities,
            'facilities' => $facilities->map(fn ($facility): array => [
                'id' => (int) $facility->getKey(),
                'label' => $facility->code.' — '.$facility->name,
                'type' => $facility->type,
            ])->values()->all(),
            'facilityId' => $facilities->count() === 1 ? (int) $facilities->first()->getKey() : '',
        ];

        $activitySelectConfig = preline_select_config([
            'placeholder' => __('inventory.usages.form.activity_placeholder'),
            'hasSearch' => false,
        ]);
    @endphp

    <div x-data="usageForm(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('inventory.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('inventory.usages.form.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('inventory.usages.form.description') }}</p>
            </div>
            <x-button size="sm" variant="secondary" :href="route('inventory.usages.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('inventory.usages.form.back') }}
            </x-button>
        </div>

        <form x-on:submit.prevent="submit" class="space-y-6" novalidate>
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('inventory.usages.form.document_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('inventory.usages.form.document_description') }}</p>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <x-inputs.select
                        name="facility_id"
                        label="{{ __('inventory.fields.facility') }}"
                        x-ref="facilitySelect"
                        x-model="facilityId"
                        :options="$facilityOptions"
                        :search="false"
                    />

                    <x-inputs.date
                        name="used_at"
                        label="{{ __('inventory.fields.used_at') }}"
                        x-ref="usedAtInput"
                        x-on:change="usedAt = $event.target.value"
                        x-on:input="usedAt = $event.target.value"
                        :value="$today"
                    />

                    <div>
                        <label for="usage-activity" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('inventory.fields.activity') }}</label>
                        <select
                            id="usage-activity"
                            x-ref="activitySelect"
                            x-on:change="activity = $event.target.value"
                            x-preline:select="{
                                config: {{ Js::from($activitySelectConfig) }},
                                options: activityOptions,
                                value: activity,
                                label: @js(__('inventory.fields.activity'))
                            }"
                            class="hidden"
                        ></select>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5">
                        <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">{{ __('inventory.usages.form.summary_total_qty') }}</p>
                        <p class="mt-0.5 text-lg font-semibold tabular-nums text-slate-900" x-text="totalQty"></p>
                    </div>
                </div>

                <div class="border-t border-slate-100 px-5 py-3">
                    <p class="flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                        <span>{{ __('inventory.usages.form.ifk_note') }} {{ __('inventory.usages.form.immutable_note') }}</span>
                    </p>
                </div>
            </div>

            <x-line-items
                title="{{ __('inventory.usages.form.items_title') }}"
                description="{{ __('inventory.usages.form.items_description') }}"
                add-label="{{ __('inventory.usages.form.items_add') }}"
                :columns="$itemColumns"
                :initial="[]"
                error-prefix="items"
                x-ref="lineItems"
                x-on:line-items-change="onItemsChanged($event)"
            />

            <div x-show="message" x-cloak class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                <span x-text="message"></span>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-button variant="secondary" :href="route('inventory.usages.index')">
                    {{ __('common.actions.cancel') }}
                </x-button>

                <x-button
                    type="submit"
                    loading-bind="loading"
                    loading-text="{{ __('inventory.usages.form.saving') }}"
                    x-bind:disabled="!canSubmit"
                >
                    {{ __('inventory.usages.form.save') }}
                </x-button>
            </div>
        </form>
    </div>
@endsection
