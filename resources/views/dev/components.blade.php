@extends('layouts.app')

@section('title', 'Galeri Komponen — Ruang Obat')

@section('content')
    @php
        $statusOptions = [
            'draft' => 'Draf',
            'submitted' => 'Diajukan',
            'approved' => 'Disetujui',
            'partial' => 'Diterima Sebagian',
            'closed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];

        $facilityOptions = [];
        foreach (range(1, 12) as $index) {
            $facilityOptions['PKM-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT)] = 'Puskesmas '.$index;
        }

        $meta = [
            'Fasilitas' => 'Dinas Kesehatan Kabupaten Contoh',
            'Sumber dana' => 'DAK Fisik',
            'Supplier' => 'PT Sehat Sentosa',
            'Total' => format_rupiah(125000000),
        ];

        $facilityColumns = [
            ['key' => 'code', 'label' => 'Kode', 'sortable' => true, 'format' => 'mono'],
            ['key' => 'name', 'label' => 'Nama fasilitas', 'sortable' => true],
            ['key' => 'type', 'label' => 'Tipe', 'format' => 'enum', 'enum' => 'facility_type'],
            ['key' => 'is_active', 'label' => 'Status', 'format' => 'boolean', 'align' => 'center'],
            ['key' => 'actions', 'label' => 'Aksi', 'format' => 'actions', 'align' => 'right', 'actions' => [
                ['action' => 'edit', 'label' => 'Ubah', 'variant' => 'primary'],
                ['action' => 'delete', 'label' => 'Hapus', 'variant' => 'danger'],
            ]],
        ];

        $facilityFilters = [
            ['key' => 'type', 'label' => 'Tipe', 'options' => [
                ['value' => '', 'label' => 'Semua tipe'],
                ['value' => 'DINKES', 'label' => 'Dinas Kesehatan'],
                ['value' => 'RS', 'label' => 'Rumah Sakit'],
                ['value' => 'PKM', 'label' => 'Puskesmas'],
                ['value' => 'PUSTU', 'label' => 'Puskesmas Pembantu'],
            ]],
        ];

        $fundSourceColumns = [
            ['key' => 'code', 'label' => 'Kode', 'sortable' => true, 'format' => 'mono'],
            ['key' => 'name', 'label' => 'Sumber dana', 'sortable' => true],
            ['key' => 'owner_type', 'label' => 'Pemilik', 'format' => 'enum', 'enum' => 'fund_source_owner'],
            ['key' => 'tipe_penyaluran', 'label' => 'Penyaluran', 'format' => 'enum', 'enum' => 'fund_source_channel'],
            ['key' => 'actions', 'label' => 'Aksi', 'format' => 'actions', 'align' => 'right', 'actions' => [
                ['action' => 'edit', 'label' => 'Ubah', 'variant' => 'primary'],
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

        $statusRadioOptions = [
            ['value' => 'draft', 'label' => 'Draf', 'description' => 'Masih dapat diubah'],
            ['value' => 'submitted', 'label' => 'Diajukan', 'description' => 'Menunggu persetujuan'],
            ['value' => 'approved', 'label' => 'Disetujui', 'description' => 'Siap diteruskan'],
        ];
    @endphp

    <div class="mx-auto max-w-6xl space-y-10">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Development</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Galeri komponen</h1>
                <p class="mt-1 max-w-2xl text-sm text-slate-500">
                    Halaman ini hanya tersedia di environment <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">local</code> dan
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">testing</code>. Ubah lebar jendela: sidebar muncul pada
                    viewport ≥ <strong>1600px</strong>.
                </p>
            </div>
            <x-feedback type="info" message="Batch 1 — fondasi, input, badge, pagu, dokumen, dan SoD." class="max-w-sm" />
        </header>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Tombol</h2>
                <p class="text-sm text-slate-500">Varian, ukuran, ikon, dan state loading/disabled.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-5">
                <x-button>Simpan</x-button>
                <x-button variant="secondary">Batal</x-button>
                <x-button variant="ghost">Lewati</x-button>
                <x-button variant="soft">Lihat detail</x-button>
                <x-button variant="danger">Hapus</x-button>
                <x-button variant="warning">Peringatkan</x-button>
                <x-button size="sm">Kecil</x-button>
                <x-button size="lg">Besar</x-button>
                <x-button loading loading-text="Menyimpan…">Simpan</x-button>
                <x-button disabled>Nonaktif</x-button>
                <x-button variant="secondary">
                    <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
                    Tambah item
                </x-button>
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Input</h2>
                <p class="text-sm text-slate-500">Text, email, password, select Preline, datepicker, textarea, dan checkbox.</p>
            </div>

            <div class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 sm:grid-cols-2">
                <x-inputs.text name="demo_nama" label="Nama lengkap" placeholder="Nama sesuai KTP" hint="Contoh state normal dengan hint." required />

                <x-inputs.email name="demo_email" label="Email" value="petugas@ruang-obat.test" hint="Email dinas aktif." />

                <x-inputs.password name="demo_password" label="Kata sandi" hint="Minimal 8 karakter." />

                <x-inputs.text name="demo_error" label="Dengan error" value="Nilai tidak valid" :error="'Nilai ini sudah dipakai.'" />

                <x-inputs.select name="demo_status" label="Status PO" :options="$statusOptions" selected="submitted" hint="Pilihan < 10 tanpa pencarian." />

                <x-inputs.select name="demo_facility" label="Fasilitas (dengan pencarian)" :options="$facilityOptions" placeholder="Pilih fasilitas…" hint="Pilihan ≥ 10 memakai pencarian." />

                <x-inputs.date name="demo_tanggal" label="Tanggal dokumen" :value="now()->toDateString()" hint="Format YYYY-MM-DD." />

                <x-inputs.date name="demo_tanggal_error" label="Tanggal (error)" :value="now()->toDateString()" :error="'Tanggal tidak boleh melebihi hari ini.'" />

                <x-inputs.textarea name="demo_catatan" label="Catatan" placeholder="Catatan tambahan…" hint="Maksimal 500 karakter." wrapper-class="sm:col-span-2" />

                <div class="sm:col-span-2 flex flex-wrap gap-6">
                    <x-inputs.checkbox name="demo_setuju" label="Saya menyetujui dokumen ini" checked />
                    <x-inputs.checkbox name="demo_nonaktif" label="Opsi nonaktif" disabled />
                </div>
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Advanced inputs</h2>
                <p class="text-sm text-slate-500">File upload, avatar, input number, combo box, dan PIN input.</p>
            </div>

            <div class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 lg:grid-cols-2">
                <x-inputs.file
                    label="Default file upload"
                    accept=".pdf,.jpg,.png"
                    :max-size-mb="2"
                    hint="Mode preview lokal — tidak mengunggah ke server."
                    wrapper-class="lg:col-span-2"
                />

                <x-inputs.file-picker
                    label="Input-style file picker"
                    accept=".pdf,.xlsx"
                    :max-size-mb="5"
                    hint="Satu file, nama file tampil di dalam input."
                />

                <x-inputs.image
                    label="Single-image upload (avatar)"
                    hint="Preview bulat, unggah/hapus satu foto."
                />

                <x-inputs.number
                    name="demo_qty"
                    label="Compact input number"
                    :value="1"
                    :min="0"
                    :max="999"
                    :step="1"
                    hint="Tombol −/+ menghormati min, max, dan step."
                />

                <x-inputs.combobox
                    name="demo_drug"
                    value-name="demo_drug_id"
                    label="Combo box pencarian obat"
                    :options="$drugOptions"
                    placeholder="Ketik nama obat…"
                    hint="Label masuk ke input teks, ID masuk ke hidden input."
                />

                <x-inputs.pin
                    name="demo_pin"
                    label="PIN input (6 digit)"
                    :length="6"
                    hint="Fokus pindah otomatis; nilai gabungan dikirim lewat hidden input."
                />
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Pilihan &amp; keamanan</h2>
                <p class="text-sm text-slate-500">Radio group, switch, dan indikator kekuatan kata sandi.</p>
            </div>

            <div class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 lg:grid-cols-2">
                <x-inputs.radio
                    name="demo_status"
                    label="Status dokumen"
                    :options="$statusRadioOptions"
                    selected="submitted"
                    hint="Pilih satu status."
                />

                <div class="space-y-4">
                    <x-inputs.switch
                        name="demo_notify"
                        label="Notifikasi near-ED"
                        description="Kirim peringatan saat batch mendekati kedaluwarsa."
                        checked
                    />
                    <x-inputs.switch
                        name="demo_inactive"
                        label="Switch nonaktif"
                        description="Contoh state disabled."
                        disabled
                    />
                </div>

                <x-inputs.strong-password
                    name="demo_password_strong"
                    label="Kata sandi baru"
                    :min-length="8"
                    hint="Minimal 8 karakter dengan huruf besar, kecil, angka, dan simbol."
                    wrapper-class="lg:col-span-2"
                />
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Badge ED &amp; stok</h2>
                <p class="text-sm text-slate-500">Ambang ED: merah &lt; 6 bulan, kuning 6–12 bulan, hijau &gt; 12 bulan.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <p class="text-sm font-medium text-slate-700">Kedaluwarsa</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <x-badge-ed :ed-date="now()->subMonth()->toDateString()" />
                        <x-badge-ed :ed-date="now()->addMonths(3)->toDateString()" />
                        <x-badge-ed :ed-date="now()->addMonths(9)->toDateString()" />
                        <x-badge-ed :ed-date="now()->addMonths(20)->toDateString()" />
                        <x-badge-ed :ed-date="null" />
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <p class="text-sm font-medium text-slate-700">Status stok (minimum 10)</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <x-badge-stock :qty="0" :minimum="10" unit="tablet" />
                        <x-badge-stock :qty="5" :minimum="10" unit="tablet" />
                        <x-badge-stock :qty="20" :minimum="10" unit="tablet" />
                        <x-badge-stock :qty="200" :minimum="10" unit="tablet" />
                        <x-badge-stock :qty="20" :minimum="10" :last-used-at="now()->subDays(220)->toDateString()" unit="tablet" />
                        <x-badge-stock :qty="1200.5" :minimum="100" unit="kapsul" label="Stok" />
                    </div>
                </div>
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Pagu &amp; dokumen</h2>
                <p class="text-sm text-slate-500">Meter pagu dengan komitmen/realisasi dan kop dokumen dengan status.</p>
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
                title="Purchase Order"
                number="PO-DINKES01-0007/2026"
                :date="now()"
                status="submitted"
                status-group="po_status"
                facility="Dinas Kesehatan Kabupaten Contoh"
                :meta="$meta"
            />

            <x-doc-header
                title="Surat Bukti Barang Keluar"
                number="SBBK-DINKES01-0012/2026"
                :date="now()->subDays(2)"
                status="in_transit"
                status-group="distribution_status"
                facility="Gudang IFK Dinas Kesehatan"
                :qr="false"
            >
                <p class="text-sm text-slate-600">Tujuan: Puskesmas Induk Contoh · 14 item · FEFO.</p>
            </x-doc-header>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Pemisahan tugas</h2>
                <p class="text-sm text-slate-500">Maker–checker normal dan pelanggaran SoD.</p>
            </div>

            <div class="grid gap-4 lg:grid-cols-2">
                <x-confirm-approve
                    maker="Pembuat PO Dinas"
                    checker="Penyetuju PO Dinas"
                    :maker-at="now()->subDay()"
                    :checker-at="now()"
                >
                    <x-button size="sm" variant="secondary">Lihat riwayat</x-button>
                    <x-button size="sm">Setujui</x-button>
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
                <h2 class="text-lg font-semibold text-slate-900">Feedback</h2>
                <p class="text-sm text-slate-500">Alert inline, toast, dan empty state.</p>
            </div>

            <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-5">
                <x-feedback type="info" title="Informasi" message="Stok opname periode ini belum disubmit." />
                <x-feedback type="success" title="Berhasil" message="PO berhasil diajukan untuk persetujuan." dismissible />
                <x-feedback type="warning" title="Perhatian" message="Terdapat 3 batch yang mendekati kedaluwarsa." />
                <x-feedback type="error" title="Gagal" message="Stok tidak mencukupi untuk memenuhi permintaan." dismissible />
                <x-feedback variant="toast" type="success" message="Perubahan tersimpan." class="max-w-md" />
            </div>

            <x-feedback variant="empty" title="Belum ada permintaan" message="Permintaan dari Puskesmas akan muncul di sini setelah dikirim.">
                <x-button size="sm" variant="secondary">Muat ulang</x-button>
            </x-feedback>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Data table</h2>
                <p class="text-sm text-slate-500">
                    Mode server memakai pagination/sort/search/filter API; mode simple mengambil semua baris sekali lalu memfilter di klien.
                </p>
            </div>

            <div
                x-data
                x-on:table-action.window="$dispatch('toast', { type: 'info', message: 'Aksi ' + $event.detail.action + ' untuk ' + ($event.detail.row.name || $event.detail.row.code) })"
                class="space-y-4"
            >
                <x-data-table
                    title="Fasilitas (mode server)"
                    description="Endpoint /api/v1/facilities — 8 baris, pagination 5."
                    endpoint="/api/v1/facilities"
                    :columns="$facilityColumns"
                    :filters="$facilityFilters"
                    :per-page="5"
                    search-placeholder="Cari kode atau nama…"
                />

                <x-data-table
                    title="Sumber dana (mode simple)"
                    description="Endpoint /api/v1/fund-sources — fetch-all sekali, sort/filter lokal."
                    endpoint="/api/v1/fund-sources"
                    mode="simple"
                    :columns="$fundSourceColumns"
                    empty-title="Belum ada sumber dana"
                    empty-message="Tambahkan sumber dana terlebih dahulu."
                />
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Form async</h2>
                <p class="text-sm text-slate-500">
                    Modal Preline + Axios. Validasi 422 tampil per field; sukses memicu toast dan event <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">form-success</code>.
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <x-form-async
                    id="demo-form-async"
                    title="Tambah fasilitas contoh"
                    description="Endpoint demo lokal — tidak menulis ke database."
                    :endpoint="route('dev.components.demo-form')"
                    trigger="Tambah contoh"
                    success-message="Data contoh berhasil disimpan."
                >
                    <x-inputs.text name="name" label="Nama fasilitas" placeholder="Puskesmas Contoh" hint="Minimal 3 karakter." required />
                    <x-inputs.email name="email" label="Email" placeholder="admin@contoh.go.id" required />
                    <x-inputs.select
                        name="type"
                        label="Tipe"
                        :options="['PKM' => 'Puskesmas', 'RS' => 'Rumah Sakit']"
                        required
                    />
                    <x-inputs.combobox
                        name="demo_drug_modal"
                        label="Obat contoh"
                        :options="$drugOptions"
                        placeholder="Ketik nama obat…"
                    />
                    <x-inputs.checkbox name="agree" label="Saya yakin data ini benar" />
                </x-form-async>
            </div>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Form dinamis</h2>
                <p class="text-sm text-slate-500">
                    Editor baris reusable untuk dokumen multi-item (PO, penerimaan, RKO). Kontrol native agar aman di dalam <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">x-for</code>.
                </p>
            </div>

            <x-line-items
                title="Editor baris dinamis"
                description="Kolom text, number, dan computed (qty × harga) dengan total otomatis."
                add-label="Tambah baris"
                :columns="[
                    ['key' => 'item', 'label' => 'Item', 'type' => 'text', 'col' => 'lg:col-span-5'],
                    ['key' => 'qty', 'label' => 'Qty', 'type' => 'number', 'default' => 1, 'col' => 'lg:col-span-2'],
                    ['key' => 'harga', 'label' => 'Harga', 'type' => 'number', 'default' => 0, 'col' => 'lg:col-span-3'],
                    ['key' => 'subtotal', 'label' => 'Subtotal', 'type' => 'computed', 'product' => ['qty', 'harga'], 'format' => 'money', 'total' => true, 'align' => 'right', 'col' => 'lg:col-span-2'],
                ]"
            />
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Batch 3 — komponen domain</h2>
                <p class="text-sm text-slate-500">FEFO, LPLPO, penerimaan SBBK, opname, dan kartu prediksi ANN.</p>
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
