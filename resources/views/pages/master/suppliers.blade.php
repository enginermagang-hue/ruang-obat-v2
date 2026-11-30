@extends('layouts.app')

@section('title', 'Supplier — Ruang Obat')

@section('content')
    @php
        $actions = $canManage
            ? [['action' => 'edit', 'label' => 'Ubah', 'variant' => 'primary']]
            : [];

        $columns = [
            ['key' => 'name', 'label' => 'Nama PBF', 'sortable' => true],
            ['key' => 'pbf_license_no', 'label' => 'Izin PBF', 'format' => 'mono', 'hideOnMobile' => true],
            ['key' => 'cdob_cert_no', 'label' => 'CDOB', 'format' => 'mono', 'hideOnMobile' => true],
            ['key' => 'phone', 'label' => 'Telepon'],
            ['key' => 'email', 'label' => 'Email', 'hideOnMobile' => true],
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
    @endphp

    <div
        class="space-y-6"
        @if ($canManage)
            x-on:table-action.window="if ($event.detail.action === 'edit') window.Alpine.$data(document.getElementById('supplier-form-root')).openFor($event.detail.row)"
        @endif
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Master data</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Supplier</h1>
                <p class="mt-1 text-sm text-slate-500">Pedagang Besar Farmasi (PBF) beserta izin PBF dan sertifikat CDOB.</p>
            </div>

            @if ($canManage)
                <x-form-async
                    id="supplier-form"
                    title="Tambah supplier"
                    endpoint="/api/v1/suppliers"
                    endpoint-template="/api/v1/suppliers/:id"
                    success-message="Data supplier berhasil disimpan."
                >
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-inputs.text name="name" label="Nama PBF" placeholder="PT Kimia Farma Trading" required />
                        </div>
                        <x-inputs.text name="pbf_license_no" label="Nomor izin PBF" placeholder="PBF/0001/2026" />
                        <x-inputs.text name="cdob_cert_no" label="Sertifikat CDOB" placeholder="CDOB/0001/2026" />
                        <x-inputs.text name="phone" label="Telepon" placeholder="021-0000000" />
                        <x-inputs.email name="email" label="Email" placeholder="sales@pbf.co.id" />
                        <div class="sm:col-span-2">
                            <x-inputs.text name="address" label="Alamat" placeholder="Jl. Contoh No. 1, Jakarta" />
                        </div>
                        <x-inputs.switch name="is_active" label="Aktif" :checked="true" />
                    </div>
                </x-form-async>
            @endif
        </div>

        <x-data-table
            title="Daftar supplier"
            description="Klik Ubah untuk menyunting data supplier."
            endpoint="/api/v1/suppliers"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="Cari nama PBF…"
            empty-title="Belum ada supplier"
            empty-message="Tambahkan PBF rekanan terlebih dahulu."
        />
    </div>
@endsection
