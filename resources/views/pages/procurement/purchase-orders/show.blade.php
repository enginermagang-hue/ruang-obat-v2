@extends('layouts.app')

@section('title', 'PO '.$order->po_number.' — Ruang Obat')

@section('content')
    @php
        $status = $order->status;
        $canEdit = $canUpdate && $status === 'draft';
        $canSubmit = $canUpdate && $status === 'draft';
        $canCancel = $canUpdate && in_array($status, ['draft', 'submitted', 'approved'], true);
        $canApproveAction = $canApprove && $status === 'submitted';

        $actions = [];
        $messages = [];

        if ($canSubmit) {
            $actions['submit'] = url("/api/v1/purchase-orders/{$order->getKey()}/submit");
            $messages['submit'] = 'PO diajukan untuk persetujuan.';
        }

        if ($canApproveAction) {
            $actions['approve'] = url("/api/v1/purchase-orders/{$order->getKey()}/approve");
            $messages['approve'] = 'PO disetujui dan komitmen pagu dikunci.';
        }

        if ($canCancel) {
            $actions['cancel'] = url("/api/v1/purchase-orders/{$order->getKey()}/cancel");
            $messages['cancel'] = 'PO dibatalkan.';
        }

        $meta = [
            'Fasilitas' => $order->facility?->name ?? '—',
            'Supplier' => $order->supplier?->name ?? '—',
            'Sumber dana' => $order->fundSource?->name ?? '—',
            'No. SP' => $order->external_sp_no ?? '—',
            'Ref. DPA' => $order->dpa_ref ?? '—',
            'Total' => format_rupiah($order->total_amount),
        ];
    @endphp

    <div
        x-data="poDetail(@js(['endpoints' => $actions, 'messages' => $messages]))"
        class="space-y-6"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Pengadaan</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Detail purchase order</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($canEdit)
                    <x-button variant="secondary" :href="route('procurement.purchase-orders.edit', $order)">
                        <x-slot:icon><x-icon name="document" class="size-4" /></x-slot:icon>
                        Ubah
                    </x-button>
                @endif
                <x-button size="sm" variant="secondary" :href="route('procurement.purchase-orders.index')">
                    <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                    Daftar PO
                </x-button>
            </div>
        </div>

        <x-doc-header
            title="Purchase Order"
            :number="$order->po_number"
            :date="$order->created_at"
            :status="$status"
            status-group="po_status"
            :facility="$order->facility?->name"
            :meta="$meta"
            :qr="false"
        >
            @if ($order->notes)
                <p class="text-sm text-slate-600">{{ $order->notes }}</p>
            @endif
        </x-doc-header>

        <div class="grid gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">Item PO</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Sisa adalah qty base yang belum diterima.</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50/70">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Obat</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 sm:table-cell">Kemasan</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Qty</th>
                                    <th scope="col" class="hidden px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 md:table-cell">Base</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Sisa</th>
                                    <th scope="col" class="hidden px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 sm:table-cell">Harga</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($order->items as $item)
                                    @php($remaining = (float) $item->qty_base - (float) $item->received_base)
                                    <tr class="transition hover:bg-slate-50/70">
                                        <td class="px-4 py-3 text-sm text-slate-700">
                                            <span class="font-medium text-slate-900">{{ $item->drug?->generic_name }}</span>
                                            <span class="block text-xs text-slate-500">
                                                {{ collect([$item->drug?->strength, $item->drug?->dosage_form])->filter()->join(' · ') }}
                                            </span>
                                        </td>
                                        <td class="hidden px-4 py-3 text-sm text-slate-600 sm:table-cell">{{ $item->packaging?->unit_name ?? 'Base unit' }}</td>
                                        <td class="px-4 py-3 text-right text-sm text-slate-700">{{ format_qty($item->qty_pack) }}</td>
                                        <td class="hidden px-4 py-3 text-right text-sm text-slate-700 md:table-cell">{{ format_qty($item->qty_base) }}</td>
                                        <td class="px-4 py-3 text-right text-sm {{ $remaining > 0 ? 'text-slate-700' : 'text-emerald-700' }}">
                                            {{ format_qty($remaining) }}
                                        </td>
                                        <td class="hidden px-4 py-3 text-right text-sm text-slate-700 sm:table-cell">{{ format_rupiah($item->unit_price) }}</td>
                                        <td class="px-4 py-3 text-right text-sm font-medium text-slate-900">{{ format_rupiah($item->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t border-slate-200 bg-slate-50/70">
                                <tr>
                                    <td colspan="6" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Total</td>
                                    <td class="px-4 py-3 text-right text-sm font-semibold text-slate-900">{{ format_rupiah($order->total_amount) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">Penerimaan terkait</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Penerimaan diinput di modul penerimaan, lalu diposting oleh verifikator.</p>
                    </div>

                    @if ($order->receipts->isEmpty())
                        <p class="px-5 py-5 text-sm text-slate-500">Belum ada penerimaan untuk PO ini.</p>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($order->receipts as $receipt)
                                <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3">
                                    <div>
                                        <p class="font-mono text-xs text-slate-700">{{ $receipt->receipt_number }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $receipt->received_at?->translatedFormat('j M Y') }}</p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="text-sm text-slate-700">{{ format_rupiah($receipt->total_amount) }}</span>
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                            {{ enum_label('receipt_status', $receipt->status) }}
                                        </span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">Tindakan</h2>

                    @if ($actions === [])
                        <p class="mt-3 text-xs text-slate-500">Tidak ada tindakan yang tersedia untuk Anda pada status ini.</p>
                    @else
                        <div class="mt-3 space-y-2">
                            @if (isset($actions['submit']))
                                <x-button
                                    x-on:click="run('submit')"
                                    x-bind:disabled="loading"
                                    loading-bind="loading"
                                    loading-text="Memproses…"
                                    class="w-full"
                                >
                                    Ajukan untuk persetujuan
                                </x-button>
                            @endif

                            @if (isset($actions['approve']))
                                <template x-if="confirming !== 'approve'">
                                    <x-button x-on:click="ask('approve')" class="w-full">
                                        Setujui PO
                                    </x-button>
                                </template>
                                <div x-show="confirming === 'approve'" x-cloak class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                    <p class="text-xs font-medium text-emerald-900">Setujui PO ini? Komitmen pagu akan dikunci.</p>
                                    <div class="mt-2 flex gap-2">
                                        <x-button
                                            size="sm"
                                            x-on:click="run('approve')"
                                            x-bind:disabled="loading"
                                            loading-bind="loading"
                                            loading-text="Memproses…"
                                            class="flex-1"
                                        >
                                            Ya, setujui
                                        </x-button>
                                        <x-button size="sm" variant="secondary" x-on:click="ask('approve')" class="flex-1">
                                            Batal
                                        </x-button>
                                    </div>
                                </div>
                            @endif

                            @if (isset($actions['cancel']))
                                <template x-if="confirming !== 'cancel'">
                                    <x-button variant="danger" x-on:click="ask('cancel')" class="w-full">
                                        Batalkan PO
                                    </x-button>
                                </template>
                                <div x-show="confirming === 'cancel'" x-cloak class="rounded-lg border border-red-200 bg-red-50 p-3">
                                    <p class="text-xs font-medium text-red-900">Batalkan PO ini? Komitmen yang belum terealisasi akan dilepas.</p>
                                    <div class="mt-2 flex gap-2">
                                        <x-button
                                            size="sm"
                                            variant="danger"
                                            x-on:click="run('cancel')"
                                            x-bind:disabled="loading"
                                            loading-bind="loading"
                                            loading-text="Memproses…"
                                            class="flex-1"
                                        >
                                            Ya, batalkan
                                        </x-button>
                                        <x-button size="sm" variant="secondary" x-on:click="ask('cancel')" class="flex-1">
                                            Tutup
                                        </x-button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if ($isMaker && $status === 'submitted')
                        <p class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                            Anda pembuat PO ini, jadi tidak dapat menyetujuinya (segregation of duties).
                        </p>
                    @endif

                    <p x-show="message" x-cloak class="mt-3 text-xs text-red-600" x-text="message"></p>
                </div>

                @if ($budget !== null)
                    <x-pagu-meter
                        :fund-source="$order->fundSource?->name"
                        :year="$order->fundSource === null ? null : $budget->year"
                        :pagu="$budget->pagu"
                        :committed="$budget->committed"
                        :actual="$budget->actual"
                    />
                @else
                    <div class="rounded-xl border border-dashed border-slate-300 bg-white p-5">
                        <p class="text-sm font-medium text-slate-700">Pagu belum tersedia</p>
                        <p class="mt-1 text-xs text-slate-500">Tidak ada pagu untuk sumber dana dan fasilitas ini pada tahun berjalan.</p>
                    </div>
                @endif

                <x-confirm-approve
                    :maker="$order->creator?->name"
                    :checker="$order->approver?->name"
                    :maker-at="$order->created_at"
                    :checker-at="$order->approved_at"
                    :locked="$isMaker"
                />
            </div>
        </div>
    </div>
@endsection
