@extends('layouts.app')

@section('title', 'Stok & Batch — Ruang Obat')

@section('content')
    @php
        $stock = $summary['stock'];
        $facility = $summary['facility'];

        $columns = [
            ['key' => 'drug.generic_name', 'label' => 'Obat', 'sortable' => false],
            ['key' => 'drug.kfa_poak_code', 'label' => 'Kode KFA', 'format' => 'mono', 'hideOnMobile' => true],
            ['key' => 'batch_no', 'label' => 'Batch', 'format' => 'mono', 'sortable' => true],
            ['key' => 'expired_date', 'label' => 'ED', 'format' => 'badge_ed', 'sortable' => true],
            ['key' => 'fund_source.name', 'label' => 'Sumber dana', 'hideOnMobile' => true],
            ['key' => 'state', 'label' => 'Status', 'format' => 'enum', 'enum' => 'lot_state', 'align' => 'center'],
            ['key' => 'qty_on_hand_base', 'label' => 'Saldo', 'format' => 'qty', 'align' => 'right', 'sortable' => true],
            ['key' => 'stock_value', 'label' => 'Nilai', 'format' => 'currency', 'align' => 'right', 'hideOnMobile' => true],
            [
                'key' => 'actions',
                'label' => 'Aksi',
                'format' => 'actions',
                'align' => 'right',
                'actions' => [
                    ['action' => 'detail', 'label' => 'Riwayat', 'variant' => 'primary'],
                ],
            ],
        ];

        $filters = [
            [
                'key' => 'state',
                'label' => 'Status',
                'options' => [
                    ['value' => '', 'label' => 'Semua status'],
                    ['value' => 'AVAILABLE', 'label' => 'Tersedia'],
                    ['value' => 'QUARANTINE', 'label' => 'Karantina'],
                    ['value' => 'IN_TRANSIT', 'label' => 'Dalam perjalanan'],
                ],
            ],
            [
                'key' => 'ed',
                'label' => 'ED',
                'options' => [
                    ['value' => '', 'label' => 'Semua ED'],
                    ['value' => 'expired', 'label' => 'Kedaluwarsa'],
                    ['value' => 'near6', 'label' => '< 6 bulan'],
                    ['value' => 'near12', 'label' => '6–12 bulan'],
                    ['value' => 'ok', 'label' => '> 12 bulan'],
                ],
            ],
        ];

        $highlight = $stock === null ? [] : [
            ['label' => __('dashboard.stats.stock_drugs'), 'value' => number_format($stock['total_drugs'], 0, ',', '.'), 'hint' => $stock['total_lots'].' lot bersaldo'],
            ['label' => __('dashboard.stats.near_ed'), 'value' => number_format($stock['near_ed'], 0, ',', '.'), 'hint' => 'Prioritaskan FEFO', 'tone' => $stock['near_ed'] > 0 ? 'text-amber-700' : null],
            ['label' => __('dashboard.stats.expired'), 'value' => number_format($stock['expired'], 0, ',', '.'), 'hint' => 'Sudah melewati ED', 'tone' => $stock['expired'] > 0 ? 'text-red-700' : null],
            ['label' => __('dashboard.stats.below_minimum'), 'value' => number_format($stock['below_minimum'], 0, ',', '.'), 'hint' => 'Obat di bawah minimum', 'tone' => $stock['below_minimum'] > 0 ? 'text-amber-700' : null],
        ];
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="if ($event.detail.action === 'detail') window.location.assign('{{ url('/stok') }}/' + $event.detail.row.id)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Operasional</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Stok & Batch</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Saldo per lot (batch) untuk
                    <span class="font-medium text-slate-700">{{ $facility['name'] ?? 'fasilitas Anda' }}</span>.
                    FEFO default: batch dengan ED terdekat dipakai lebih dulu.
                </p>
            </div>
            <a
                href="{{ route('dashboard') }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 shadow-sm transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
            >
                <x-icon name="chart" class="size-4" />
                Dashboard
            </a>
        </div>

        @if ($highlight !== [])
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($highlight as $card)
                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">{{ $card['label'] }}</p>
                        <p class="mt-1.5 text-xl font-semibold tracking-tight {{ $card['tone'] ?? 'text-slate-900' }}">{{ $card['value'] }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $card['hint'] }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        <x-data-table
            title="Saldo per lot"
            description="Klik Riwayat untuk melihat mutasi ledger lot tersebut."
            endpoint="/api/v1/stock-lots"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="Cari obat, kode KFA, atau batch…"
            empty-title="Belum ada lot bersaldo"
            empty-message="Lot akan muncul setelah penerimaan diverifikasi atau distribusi diterima."
        />
    </div>
@endsection
