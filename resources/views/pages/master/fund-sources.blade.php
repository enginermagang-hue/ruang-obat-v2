@extends('layouts.app')

@section('title', 'Sumber Dana & Pagu — Ruang Obat')

@section('content')
    @php
        $fundSourceActions = $canManage
            ? [['action' => 'edit-fund-source', 'label' => 'Ubah', 'variant' => 'primary']]
            : [];

        $fundSourceColumns = [
            ['key' => 'code', 'label' => 'Kode', 'format' => 'mono', 'sortable' => true],
            ['key' => 'name', 'label' => 'Sumber dana', 'sortable' => true],
            ['key' => 'owner_type', 'label' => 'Pemilik', 'format' => 'enum', 'enum' => 'fund_source_owner'],
            ['key' => 'tipe_penyaluran', 'label' => 'Penyaluran', 'format' => 'enum', 'enum' => 'fund_source_channel'],
            ['key' => 'is_active', 'label' => 'Status', 'format' => 'boolean', 'align' => 'center'],
        ];

        if ($fundSourceActions !== []) {
            $fundSourceColumns[] = ['key' => 'actions', 'label' => 'Aksi', 'format' => 'actions', 'align' => 'right', 'actions' => $fundSourceActions];
        }

        $budgetActions = $canManageBudget
            ? [['action' => 'edit-budget', 'label' => 'Ubah', 'variant' => 'primary']]
            : [];

        $budgetColumns = [
            ['key' => 'year', 'label' => 'Tahun', 'sortable' => true],
            ['key' => 'facility.name', 'label' => 'Fasilitas'],
            ['key' => 'fund_source.name', 'label' => 'Sumber dana'],
            ['key' => 'pagu', 'label' => 'Pagu', 'format' => 'currency', 'align' => 'right', 'sortable' => true],
            ['key' => 'committed', 'label' => 'Komitmen', 'format' => 'currency', 'align' => 'right', 'hideOnMobile' => true],
            ['key' => 'actual', 'label' => 'Realisasi', 'format' => 'currency', 'align' => 'right', 'hideOnMobile' => true],
        ];

        if ($budgetActions !== []) {
            $budgetColumns[] = ['key' => 'actions', 'label' => 'Aksi', 'format' => 'actions', 'align' => 'right', 'actions' => $budgetActions];
        }

        $ownerOptions = ['' => 'Pilih pemilik'] + __('enums.fund_source_owner');
        $channelOptions = __('enums.fund_source_channel');
        $facilityOptions = $facilities->mapWithKeys(fn ($facility): array => [$facility->id => $facility->code.' — '.$facility->name])->all();
        $fundSourceOptions = $fundSources->mapWithKeys(fn ($fundSource): array => [$fundSource->id => $fundSource->code.' — '.$fundSource->name])->all();
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="
            const detail = $event.detail;
            if (detail.action === 'edit-fund-source') window.Alpine.$data(document.getElementById('fund-source-form-root')).openFor(detail.row);
            if (detail.action === 'edit-budget') window.Alpine.$data(document.getElementById('budget-form-root')).openFor(detail.row);
        "
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Master data</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Sumber Dana & Pagu</h1>
                <p class="mt-1 text-sm text-slate-500">Pagu tahun berjalan per fasilitas dan sumber dana; komitmen terbentuk saat PO disetujui.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($canManage)
                    <x-form-async
                        id="fund-source-form"
                        title="Tambah sumber dana"
                        endpoint="/api/v1/fund-sources"
                        endpoint-template="/api/v1/fund-sources/:id"
                        trigger="Tambah sumber dana"
                        success-message="Sumber dana berhasil disimpan."
                    >
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-inputs.text name="code" label="Kode" placeholder="DAK" required />
                            <x-inputs.text name="name" label="Nama" placeholder="DAK Fisik" required />
                            <x-inputs.select name="owner_type" label="Pemilik" :options="$ownerOptions" :search="false" required />
                            <x-inputs.select name="tipe_penyaluran" label="Penyaluran" :options="$channelOptions" :search="false" required />
                            <x-inputs.switch name="is_active" label="Aktif" :checked="true" />
                        </div>
                    </x-form-async>
                @endif

                @if ($canManageBudget)
                    <x-form-async
                        id="budget-form"
                        title="Tambah pagu"
                        description="Satu kombinasi tahun + sumber dana + fasilitas harus unik."
                        endpoint="/api/v1/budgets"
                        endpoint-template="/api/v1/budgets/:id"
                        trigger="Tambah pagu"
                        trigger-variant="secondary"
                        success-message="Pagu berhasil disimpan."
                    >
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-inputs.number name="year" label="Tahun anggaran" :min="2000" :max="2100" :value="now()->year" required />
                            <x-inputs.number name="pagu" label="Pagu (Rp)" :min="0" :step="1" required />
                            <div class="sm:col-span-2">
                                <x-inputs.select name="fund_source_id" label="Sumber dana" :options="$fundSourceOptions" required />
                            </div>
                            <div class="sm:col-span-2">
                                <x-inputs.select name="facility_id" label="Fasilitas" :options="$facilityOptions" required />
                            </div>
                        </div>
                    </x-form-async>
                @endif
            </div>
        </div>

        @if ($pagus !== [])
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($pagus as $budget)
                    <x-pagu-meter
                        :fund-source="$budget['fund_source']"
                        :year="$budget['year']"
                        :pagu="$budget['pagu']"
                        :committed="$budget['committed']"
                        :actual="$budget['actual']"
                    />
                @endforeach
            </div>
        @endif

        <x-data-table
            title="Sumber dana"
            description="Sumber dana menentukan jalur pengadaan: via IFK atau mandiri."
            endpoint="/api/v1/fund-sources"
            :columns="$fundSourceColumns"
            :per-page="20"
            search-placeholder="Cari kode atau nama sumber dana…"
            empty-title="Belum ada sumber dana"
        />

        <x-data-table
            title="Pagu anggaran"
            description="Hanya pagu pada fasilitas yang dapat Anda akses."
            endpoint="/api/v1/budgets"
            :columns="$budgetColumns"
            :per-page="20"
            search-placeholder="Cari nama sumber dana…"
            empty-title="Belum ada pagu"
            empty-message="Tambahkan pagu tahun berjalan untuk fasilitas Anda."
        />
    </div>
@endsection
