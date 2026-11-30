@extends('layouts.app')

@section('title', 'Obat & KFA — Ruang Obat')

@section('content')
    @php
        $actions = $canManage
            ? [['action' => 'edit', 'label' => 'Ubah', 'variant' => 'primary']]
            : [];

        $columns = [
            ['key' => 'generic_name', 'label' => 'Nama generik', 'sortable' => true],
            ['key' => 'kfa_poak_code', 'label' => 'Kode POAK', 'format' => 'mono', 'hideOnMobile' => true],
            ['key' => 'strength', 'label' => 'Kekuatan', 'hideOnMobile' => true],
            ['key' => 'dosage_form', 'label' => 'Bentuk sediaan'],
            ['key' => 'category', 'label' => 'Kategori', 'hideOnMobile' => true],
            ['key' => 'min_stock_base', 'label' => 'Min. stok', 'format' => 'qty', 'align' => 'right'],
            ['key' => 'is_active', 'label' => 'Status', 'format' => 'boolean', 'align' => 'center'],
        ];

        if ($actions !== []) {
            $columns[] = ['key' => 'actions', 'label' => 'Aksi', 'format' => 'actions', 'align' => 'right', 'actions' => $actions];
        }

        $filters = [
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

        $abcOptions = ['' => '—', 'A' => 'A', 'B' => 'B', 'C' => 'C'];
        $venOptions = ['' => '—', 'V' => 'V (Vital)', 'E' => 'E (Esensial)', 'N' => 'N (Non-esensial)'];
    @endphp

    <div
        class="space-y-6"
        @if ($canManage)
            x-on:table-action.window="if ($event.detail.action === 'edit') window.Alpine.$data(document.getElementById('drug-form-root')).openFor($event.detail.row)"
        @endif
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Master data</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Obat & KFA</h1>
                <p class="mt-1 text-sm text-slate-500">Katalog obat Fornas dengan kode KFA, kelas ABC/VEN, dan stok minimum.</p>
            </div>

            @if ($canManage)
                <x-form-async
                    id="drug-form"
                    title="Tambah obat"
                    description="Kode KFA opsional, masing-masing 8 karakter."
                    endpoint="/api/v1/drugs"
                    endpoint-template="/api/v1/drugs/:id"
                    edit-method="put"
                    max-width="max-w-2xl"
                    success-message="Data obat berhasil disimpan."
                >
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-inputs.text name="generic_name" label="Nama generik" placeholder="Parasetamol" required />
                        </div>
                        <x-inputs.text name="brand_name" label="Nama dagang" placeholder="Sanmol" />
                        <x-inputs.text name="strength" label="Kekuatan" placeholder="500 mg" />
                        <x-inputs.text name="dosage_form" label="Bentuk sediaan" placeholder="TABLET" required />
                        <x-inputs.text name="category" label="Kategori" placeholder="Analgesik" required />
                        <x-inputs.text name="ucum_unit" label="Satuan base" placeholder="TAB" />
                        <x-inputs.number name="min_stock_base" label="Stok minimum (base)" :min="0" :step="0.0001" value="0" />
                        <x-inputs.text name="kfa_poak_code" label="KFA POAK" placeholder="93000001" />
                        <x-inputs.text name="kfa_bza_code" label="KFA BZA" placeholder="91000001" />
                        <x-inputs.text name="kfa_pov_code" label="KFA POV" placeholder="92000001" />
                        <x-inputs.text name="kfa_poa_code" label="KFA POA" placeholder="93000000" />
                        <x-inputs.select name="abc_class" label="Kelas ABC" :options="$abcOptions" :search="false" />
                        <x-inputs.select name="ven_class" label="Kelas VEN" :options="$venOptions" :search="false" />
                        <x-inputs.number name="near_ed_months" label="Ambang near-ED (bulan)" :min="1" :max="24" value="6" />
                        <x-inputs.switch name="is_active" label="Aktif" :checked="true" />
                        <x-inputs.switch name="is_lasa" label="LASA" />
                        <x-inputs.switch name="is_high_alert" label="High alert" />
                        <x-inputs.switch name="is_narcotic" label="Narkotika" />
                        <x-inputs.switch name="is_vaccine" label="Vaksin" />
                    </div>
                </x-form-async>
            @endif
        </div>

        <x-data-table
            title="Katalog obat"
            description="Klik Ubah untuk menyunting data obat."
            endpoint="/api/v1/drugs"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="Cari nama generik, dagang, atau kode KFA…"
            empty-title="Belum ada obat"
            empty-message="Tambahkan obat pertama atau jalankan seeder KFA."
        />
    </div>
@endsection
