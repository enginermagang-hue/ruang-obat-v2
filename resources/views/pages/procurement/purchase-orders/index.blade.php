@extends('layouts.app')

@section('title', 'Purchase Order — Ruang Obat')

@section('content')
    @php
        $columns = [
            ['key' => 'po_number', 'label' => 'Nomor PO', 'format' => 'mono', 'sortable' => true],
            ['key' => 'created_at', 'label' => 'Tanggal', 'format' => 'date', 'sortable' => true],
            ['key' => 'facility.name', 'label' => 'Fasilitas'],
            ['key' => 'supplier.name', 'label' => 'Supplier'],
            ['key' => 'fund_source.name', 'label' => 'Sumber dana', 'hideOnMobile' => true],
            ['key' => 'total_amount', 'label' => 'Total', 'format' => 'currency', 'align' => 'right', 'sortable' => true],
            ['key' => 'status', 'label' => 'Status', 'format' => 'enum', 'enum' => 'po_status', 'align' => 'center'],
            [
                'key' => 'actions',
                'label' => 'Aksi',
                'format' => 'actions',
                'align' => 'right',
                'actions' => [
                    ['action' => 'detail', 'label' => 'Lihat', 'variant' => 'primary'],
                ],
            ],
        ];

        $filters = [
            [
                'key' => 'status',
                'label' => 'Status',
                'options' => [
                    ['value' => '', 'label' => 'Semua status'],
                    ['value' => 'draft', 'label' => 'Draf'],
                    ['value' => 'submitted', 'label' => 'Diajukan'],
                    ['value' => 'approved', 'label' => 'Disetujui'],
                    ['value' => 'partial', 'label' => 'Diterima Sebagian'],
                    ['value' => 'closed', 'label' => 'Selesai'],
                    ['value' => 'cancelled', 'label' => 'Dibatalkan'],
                ],
            ],
        ];
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="if ($event.detail.action === 'detail') window.location.assign('{{ url('/purchase-order') }}/' + $event.detail.row.id)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Pengadaan</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Purchase Order</h1>
                <p class="mt-1 text-sm text-slate-500">
                    PO disetujui mengunci komitmen pagu; penerimaan dicatat lewat modul terpisah.
                </p>
            </div>

            @if ($canCreate)
                <x-button :href="route('procurement.purchase-orders.create')">
                    <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
                    Buat PO
                </x-button>
            @endif
        </div>

        <x-data-table
            title="Daftar purchase order"
            description="Klik Lihat untuk membuka detail, mengajukan, atau menyetujui PO."
            endpoint="/api/v1/purchase-orders"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="Cari nomor PO atau No. SP…"
            empty-title="Belum ada PO"
            empty-message="PO baru bisa dibuat setelah sumber dana, supplier, dan pagu tersedia."
        />
    </div>
@endsection
