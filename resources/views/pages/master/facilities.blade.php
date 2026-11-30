@extends('layouts.app')

@section('title', 'Fasilitas — Ruang Obat')

@section('content')
    @php
        $actions = $canManage
            ? [['action' => 'edit', 'label' => 'Ubah', 'variant' => 'primary']]
            : [];

        $columns = [
            ['key' => 'code', 'label' => 'Kode', 'format' => 'mono', 'sortable' => true],
            ['key' => 'name', 'label' => 'Nama fasilitas', 'sortable' => true],
            ['key' => 'type', 'label' => 'Tipe', 'format' => 'enum', 'enum' => 'facility_type'],
            ['key' => 'parent.name', 'label' => 'Induk', 'hideOnMobile' => true],
            ['key' => 'is_blud', 'label' => 'BLUD', 'format' => 'boolean', 'align' => 'center', 'hideOnMobile' => true],
            ['key' => 'is_active', 'label' => 'Status', 'format' => 'boolean', 'align' => 'center'],
        ];

        if ($actions !== []) {
            $columns[] = ['key' => 'actions', 'label' => 'Aksi', 'format' => 'actions', 'align' => 'right', 'actions' => $actions];
        }

        $filters = [
            [
                'key' => 'type',
                'label' => 'Tipe',
                'options' => array_merge(
                    [['value' => '', 'label' => 'Semua tipe']],
                    collect(__('enums.facility_type'))
                        ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                        ->values()
                        ->all(),
                ),
            ],
            [
                'key' => 'is_active',
                'label' => 'Status',
                'options' => [
                    ['value' => '', 'label' => 'Semua status'],
                    ['value' => '1', 'label' => 'Aktif'],
                    ['value' => '0', 'label' => 'Nonaktif'],
                ],
            ],
        ];

        $typeOptions = __('enums.facility_type');
        $parentOptions = $parents->mapWithKeys(fn ($parent): array => [$parent->id => $parent->code.' — '.$parent->name])->all();
    @endphp

    <div
        class="space-y-6"
        @if ($canManage)
            x-on:table-action.window="if ($event.detail.action === 'edit') window.Alpine.$data(document.getElementById('facility-form-root')).openFor($event.detail.row)"
        @endif
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Master data</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Fasilitas</h1>
                <p class="mt-1 text-sm text-slate-500">Hierarki Dinas Kesehatan → RS/Puskesmas → Puskesmas Pembantu.</p>
            </div>

            @if ($canManage)
                <x-form-async
                    id="facility-form"
                    title="Tambah fasilitas"
                    endpoint="/api/v1/facilities"
                    endpoint-template="/api/v1/facilities/:id"
                    max-width="max-w-xl"
                    success-message="Data fasilitas berhasil disimpan."
                >
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-inputs.text name="code" label="Kode" placeholder="PKM-03" required />
                        <x-inputs.text name="name" label="Nama" placeholder="Puskesmas Contoh" required />
                        <x-inputs.select name="type" label="Tipe" :options="$typeOptions" :search="false" required />
                        <x-inputs.select name="parent_id" label="Fasilitas induk" :options="$parentOptions" :search="true" />
                        <x-inputs.text name="emonev_account" label="Akun e-Monev" placeholder="1.01.02.01" />
                        <x-inputs.text name="phone" label="Telepon" placeholder="021-0000000" />
                        <div class="sm:col-span-2">
                            <x-inputs.text name="address" label="Alamat" placeholder="Jl. Contoh No. 1" />
                        </div>
                        <x-inputs.switch name="is_blud" label="BLUD" />
                        <x-inputs.switch name="is_active" label="Aktif" :checked="true" />
                    </div>
                </x-form-async>
            @endif
        </div>

        <x-data-table
            title="Daftar fasilitas"
            description="Klik Ubah untuk menyunting data fasilitas."
            endpoint="/api/v1/facilities"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="Cari kode atau nama fasilitas…"
            empty-title="Belum ada fasilitas"
        />
    </div>
@endsection
