@extends('layouts.app')

@section('title', __('distribution.sbbk.form.title'))

@section('content')
    @php
        $fromFacilityOptions = $fromFacilities->map(fn ($facility): array => [
            'value' => (int) $facility->getKey(),
            'label' => $facility->code.' — '.$facility->name,
        ])->values()->all();

        $fundSourceOptions = $fundSources->map(fn ($source): array => [
            'value' => (int) $source->getKey(),
            'label' => $source->code.' — '.$source->name,
        ])->values()->all();

        $requestOptions = collect($requests)->map(fn (array $request): array => [
            'value' => $request['id'],
            'label' => $request['label'],
        ])->values()->all();

        $drugOptions = $drugs->map(fn ($drug): array => [
            'value' => (int) $drug->getKey(),
            'label' => collect([$drug->generic_name, $drug->strength, $drug->dosage_form])->filter()->join(' · '),
        ])->values()->all();

        $itemColumns = [
            ['key' => 'drug_id', 'label' => __('distribution.sbbk.form.columns.drug'), 'type' => 'select', 'options' => $drugOptions, 'placeholder' => __('distribution.sbbk.form.drug_placeholder'), 'col' => 'lg:col-span-5'],
            [
                'key' => 'batch_no',
                'label' => __('distribution.sbbk.form.columns.lot'),
                'type' => 'lot',
                'dependsOn' => 'drug_id',
                'endpoint' => '/api/v1/stock-lots',
                'sync' => ['expired_date' => 'expired_date'],
                'syncDefaults' => ['expired_date' => '', 'unit_cost' => 0],
                'placeholder' => __('distribution.sbbk.form.lot_placeholder'),
                'col' => 'lg:col-span-4',
            ],
            ['key' => 'qty_issued_base', 'label' => __('distribution.sbbk.form.columns.qty'), 'type' => 'number', 'min' => 1, 'step' => 1, 'default' => 1, 'col' => 'lg:col-span-1'],
            ['key' => 'reason', 'label' => __('distribution.sbbk.form.columns.reason'), 'type' => 'text', 'showWhen' => ['notEmpty' => 'batch_no'], 'placeholder' => __('distribution.sbbk.form.reason_placeholder'), 'col' => 'lg:col-span-2'],
        ];

        $config = [
            'endpoint' => '/api/v1/distributions',
            'baseUrl' => url('/distribusi'),
            'fromFacilities' => $fromFacilities->map(fn ($facility): array => [
                'id' => (int) $facility->getKey(),
                'label' => $facility->code.' — '.$facility->name,
            ])->values()->all(),
            'destinations' => $destinations,
            'fundSources' => $fundSources->map(fn ($source): array => [
                'id' => (int) $source->getKey(),
                'label' => $source->code.' — '.$source->name,
            ])->values()->all(),
            'requests' => $requests,
            'fromFacilityId' => $fromFacilities->count() === 1 ? (int) $fromFacilities->first()->getKey() : '',
        ];

        $destinationSelectConfig = preline_select_config([
            'placeholder' => __('components.input.select_placeholder'),
            'hasSearch' => false,
        ]);
    @endphp

    <div x-data="distributionForm(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('distribution.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('distribution.sbbk.form.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('distribution.sbbk.form.description') }}</p>
            </div>
            <x-button size="sm" variant="secondary" :href="route('distribution.sbbk.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('distribution.sbbk.form.back') }}
            </x-button>
        </div>

        <form x-on:submit.prevent="submit" class="space-y-6" novalidate>
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('distribution.sbbk.form.document_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('distribution.sbbk.form.document_description') }}</p>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-inputs.select
                            name="request_id"
                            label="{{ __('distribution.sbbk.form.request') }}"
                            x-ref="requestSelect"
                            x-model="requestId"
                            x-on:change="applyRequest()"
                            :options="$requestOptions"
                            :search="count($requestOptions) >= 10"
                            placeholder="{{ __('distribution.sbbk.form.request_placeholder') }}"
                        />
                    </div>

                    <x-inputs.select
                        name="from_facility_id"
                        label="{{ __('distribution.fields.from_facility') }}"
                        x-ref="fromFacilitySelect"
                        x-model="fromFacilityId"
                        :options="$fromFacilityOptions"
                        :search="false"
                    />

                    <div>
                        <label for="to-facility" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('distribution.fields.to_facility') }}</label>
                        <select
                            id="to-facility"
                            x-ref="toFacilitySelect"
                            x-model="toFacilityId"
                            x-on:change="toFacilityId = $event.target.value"
                            x-preline:select="{
                                config: {{ Js::from($destinationSelectConfig) }},
                                options: destinationOptions,
                                value: toFacilityId,
                                label: @js(__('distribution.fields.to_facility'))
                            }"
                            class="hidden"
                        ></select>
                        <p
                            x-show="typeof errors !== 'undefined' && errors['to_facility_id']"
                            x-cloak
                            x-text="typeof errors !== 'undefined' ? errors['to_facility_id']?.[0] : ''"
                            class="mt-1.5 text-sm text-red-600"
                        ></p>
                    </div>

                    <x-inputs.select
                        name="fund_source_id"
                        label="{{ __('distribution.fields.fund_source') }}"
                        x-ref="fundSourceSelect"
                        x-model="fundSourceId"
                        :options="$fundSourceOptions"
                        :search="false"
                    />

                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5">
                        <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">{{ __('distribution.sbbk.form.summary_total_qty') }}</p>
                        <p class="mt-0.5 text-lg font-semibold tabular-nums text-slate-900" x-text="totalQty"></p>
                    </div>
                </div>

                <div class="border-t border-slate-100 px-5 py-3">
                    <p class="flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                        {{ __('distribution.sbbk.form.fefo_note') }}
                    </p>
                </div>
            </div>

            <x-line-items
                title="{{ __('distribution.sbbk.form.items_title') }}"
                description="{{ __('distribution.sbbk.form.items_description') }}"
                add-label="{{ __('distribution.sbbk.form.items_add') }}"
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
                <x-button variant="secondary" :href="route('distribution.sbbk.index')">
                    {{ __('common.actions.cancel') }}
                </x-button>

                <x-button
                    type="submit"
                    loading-bind="loading"
                    loading-text="{{ __('distribution.sbbk.form.saving') }}"
                    x-bind:disabled="!canSubmit"
                >
                    {{ __('distribution.sbbk.form.save') }}
                </x-button>
            </div>
        </form>
    </div>
@endsection
