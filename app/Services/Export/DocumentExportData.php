<?php

namespace App\Services\Export;

use App\Models\Bast;
use App\Models\Distribution;
use App\Models\Drug;
use App\Models\LplpoReport;
use App\Models\PurchaseOrder;
use App\Models\Rko;
use App\Models\StockOpname;
use App\Support\QrCode;
use Illuminate\Support\Carbon;

/**
 * Menyiapkan data siap cetak (PDF) dan siap ekspor (XLSX) untuk dokumen
 * operasional. Format kolom dipakai template PDF untuk menampilkan angka.
 */
final class DocumentExportData
{
    /**
     * @return array<string, mixed>
     */
    public function purchaseOrder(PurchaseOrder $order): array
    {
        $order->loadMissing([
            'items.drug', 'items.packaging', 'supplier', 'fundSource', 'facility',
            'creator:id,name', 'approver:id,name',
        ]);

        $rows = $order->items->map(fn ($item): array => [
            $this->drugLabel($item->drug),
            $item->packaging === null ? __('export.values.base_unit') : $item->packaging->unit_name,
            (float) $item->qty_pack,
            (float) $item->qty_base,
            (float) $item->unit_price,
            (float) $item->subtotal,
        ])->values()->all();

        return [
            'title' => __('export.documents.po'),
            'number' => $order->po_number,
            'date' => $order->created_at,
            'facility' => $order->facility?->name,
            'status' => enum_label('po_status', $order->status),
            'meta' => [
                __('export.meta.supplier') => $order->supplier?->name,
                __('export.meta.fund_source') => $order->fundSource?->name,
                __('export.meta.sp') => $order->external_sp_no,
                __('export.meta.dpa') => $order->dpa_ref,
                __('export.meta.channel') => enum_label('source_channel', $order->source_channel),
            ],
            'columns' => [
                ['label' => __('export.columns.drug'), 'format' => 'text'],
                ['label' => __('export.columns.packaging'), 'format' => 'text'],
                ['label' => __('export.columns.qty_pack'), 'format' => 'qty'],
                ['label' => __('export.columns.qty_base'), 'format' => 'qty'],
                ['label' => __('export.columns.unit_price'), 'format' => 'money'],
                ['label' => __('export.columns.subtotal'), 'format' => 'money'],
            ],
            'rows' => $rows,
            'totals' => [
                ['label' => __('export.columns.total'), 'value' => format_rupiah($order->total_amount)],
            ],
            'notes' => $order->notes,
            'signatures' => $this->signatures([
                [__('export.signatures.maker'), $order->creator?->name],
                [__('export.signatures.approver'), $order->approver?->name],
            ]),
            'qr' => QrCode::svgDataUri('PO|'.$order->po_number),
            'file' => $this->filename('PO', $order->po_number),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function distribution(Distribution $distribution): array
    {
        $distribution->loadMissing([
            'items.drug', 'fromFacility', 'toFacility', 'fundSource', 'issuer:id,name', 'request:id,request_number',
        ]);

        $rows = $distribution->items->map(fn ($item): array => [
            $this->drugLabel($item->drug),
            $item->batch_no,
            $item->expired_date,
            (float) $item->qty_issued_base,
            (float) $item->unit_cost,
            (float) $item->qty_issued_base * (float) $item->unit_cost,
        ])->values()->all();

        return [
            'title' => __('export.documents.sbbk'),
            'number' => $distribution->sbbk_number,
            'date' => $distribution->issued_at,
            'facility' => $distribution->fromFacility?->name,
            'status' => enum_label('distribution_status', $distribution->status),
            'meta' => [
                __('export.meta.from') => $distribution->fromFacility?->name,
                __('export.meta.to') => $distribution->toFacility?->name,
                __('export.meta.fund_source') => $distribution->fundSource?->name,
                __('export.meta.request') => $distribution->request?->request_number,
                __('export.meta.issued_at') => $this->dateLabel($distribution->issued_at),
            ],
            'columns' => [
                ['label' => __('export.columns.drug'), 'format' => 'text'],
                ['label' => __('export.columns.batch'), 'format' => 'text'],
                ['label' => __('export.columns.expired'), 'format' => 'month'],
                ['label' => __('export.columns.qty_base'), 'format' => 'qty'],
                ['label' => __('export.columns.unit_cost'), 'format' => 'money'],
                ['label' => __('export.columns.subtotal'), 'format' => 'money'],
            ],
            'rows' => $rows,
            'totals' => [
                ['label' => __('export.columns.total'), 'value' => format_rupiah($distribution->total_value)],
            ],
            'notes' => null,
            'signatures' => $this->signatures([
                [__('export.signatures.issuer'), $distribution->issuer?->name],
                [__('export.signatures.receiver'), null],
            ]),
            'qr' => QrCode::svgDataUri('SBBK|'.$distribution->sbbk_number),
            'file' => $this->filename('SBBK', $distribution->sbbk_number),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function bast(Bast $bast): array
    {
        $bast->loadMissing([
            'distribution.items.drug', 'distribution.fromFacility', 'distribution.toFacility',
            'discrepancies', 'receiver:id,name',
        ]);

        $distribution = $bast->distribution;
        $discrepancies = $bast->discrepancies->keyBy('distribution_item_id');

        $rows = ($distribution === null ? collect() : $distribution->items)->map(function ($item) use ($discrepancies): array {
            $received = $item->qty_received_base === null ? null : (float) $item->qty_received_base;
            $shortage = $received === null ? null : max(0, (float) $item->qty_issued_base - $received);
            $discrepancy = $discrepancies->get($item->getKey());

            return [
                $this->drugLabel($item->drug),
                $item->batch_no,
                $item->expired_date,
                (float) $item->qty_issued_base,
                $received,
                $shortage,
                $discrepancy === null ? null : enum_label('discrepancy_reason', $discrepancy->reason),
            ];
        })->values()->all();

        return [
            'title' => __('export.documents.bast'),
            'number' => $bast->bast_number,
            'date' => $bast->received_at,
            'facility' => $distribution?->toFacility?->name,
            'status' => $distribution === null ? null : enum_label('distribution_status', $distribution->status),
            'meta' => [
                __('export.meta.sbbk') => $distribution?->sbbk_number,
                __('export.meta.from') => $distribution?->fromFacility?->name,
                __('export.meta.to') => $distribution?->toFacility?->name,
                __('export.meta.receiver') => $bast->receiver?->name,
                __('export.meta.received_at') => $this->dateLabel($bast->received_at),
            ],
            'columns' => [
                ['label' => __('export.columns.drug'), 'format' => 'text'],
                ['label' => __('export.columns.batch'), 'format' => 'text'],
                ['label' => __('export.columns.expired'), 'format' => 'month'],
                ['label' => __('export.columns.qty_issued'), 'format' => 'qty'],
                ['label' => __('export.columns.qty_received'), 'format' => 'qty'],
                ['label' => __('export.columns.shortage'), 'format' => 'qty'],
                ['label' => __('export.columns.reason'), 'format' => 'text'],
            ],
            'rows' => $rows,
            'totals' => [],
            'notes' => $bast->notes,
            'signatures' => $this->signatures([
                [__('export.signatures.sender'), $distribution?->fromFacility?->name],
                [__('export.signatures.receiver'), $bast->receiver?->name],
            ]),
            'qr' => QrCode::svgDataUri('BAST|'.$bast->bast_number),
            'file' => $this->filename('BAST', $bast->bast_number),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function lplpo(LplpoReport $report): array
    {
        $report->loadMissing(['lines.drug', 'facility', 'generator:id,name', 'approver:id,name']);

        $showGranted = $report->status === 'approved';

        $columns = [
            ['label' => __('export.columns.drug'), 'format' => 'text'],
            ['label' => __('export.columns.stock_start'), 'format' => 'qty'],
            ['label' => __('export.columns.received'), 'format' => 'qty'],
            ['label' => __('export.columns.provision'), 'format' => 'qty'],
            ['label' => __('export.columns.usage'), 'format' => 'qty'],
            ['label' => __('export.columns.stock_end'), 'format' => 'qty'],
            ['label' => __('export.columns.stock_optimum'), 'format' => 'qty'],
            ['label' => __('export.columns.requested'), 'format' => 'qty'],
        ];

        if ($showGranted) {
            $columns[] = ['label' => __('export.columns.granted'), 'format' => 'qty'];
        }

        $rows = $report->lines->map(function ($line) use ($showGranted): array {
            $row = [
                $this->drugLabel($line->drug),
                (float) $line->stock_start_base,
                (float) $line->received_base,
                (float) $line->provision_base,
                (float) $line->usage_base,
                (float) $line->stock_end_base,
                (float) $line->stock_optimum_base,
                (float) $line->requested_base,
            ];

            if ($showGranted) {
                $row[] = $line->granted_base === null ? null : (float) $line->granted_base;
            }

            return $row;
        })->values()->all();

        return [
            'title' => __('export.documents.lplpo'),
            'number' => 'LPLPO-'.str_pad((string) $report->getKey(), 5, '0', STR_PAD_LEFT),
            'date' => $report->period_month,
            'facility' => $report->facility?->name,
            'status' => enum_label('lplpo_status', $report->status),
            'meta' => [
                __('export.meta.period') => $this->dateLabel($report->period_month, 'F Y'),
                __('export.meta.period_type') => enum_label('period_type', $report->period_type),
                __('export.meta.maker') => $report->generator?->name,
                __('export.meta.approver') => $report->approver?->name,
            ],
            'columns' => $columns,
            'rows' => $rows,
            'totals' => [],
            'notes' => null,
            'signatures' => $this->signatures([
                [__('export.signatures.maker'), $report->generator?->name],
                [__('export.signatures.approver'), $report->approver?->name],
            ]),
            'qr' => QrCode::svgDataUri('LPLPO|'.$report->getKey()),
            'file' => $this->filename('LPLPO', (string) $report->getKey()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rko(Rko $rko): array
    {
        $rko->loadMissing(['lines.drug', 'facility', 'creator:id,name', 'verifiedBy:id,name']);

        $rows = $rko->lines->map(fn ($line): array => [
            $this->drugLabel($line->drug),
            (float) $line->avg_usage_12m,
            (float) $line->stock_end_base,
            (float) $line->need_base,
            $line->justification,
        ])->values()->all();

        return [
            'title' => __('export.documents.rko'),
            'number' => 'RKO-'.str_pad((string) $rko->getKey(), 5, '0', STR_PAD_LEFT),
            'date' => $rko->created_at,
            'facility' => $rko->facility?->name,
            'status' => enum_label('rko_status', $rko->status),
            'meta' => [
                __('export.meta.year') => (string) $rko->year,
                __('export.meta.channel') => enum_label('source_channel', $rko->source_channel),
                __('export.meta.maker') => $rko->creator?->name,
                __('export.meta.verifier') => $rko->verifiedBy?->name,
            ],
            'columns' => [
                ['label' => __('export.columns.drug'), 'format' => 'text'],
                ['label' => __('export.columns.avg_usage'), 'format' => 'qty'],
                ['label' => __('export.columns.stock_end'), 'format' => 'qty'],
                ['label' => __('export.columns.need'), 'format' => 'qty'],
                ['label' => __('export.columns.justification'), 'format' => 'text'],
            ],
            'rows' => $rows,
            'totals' => [
                ['label' => __('export.columns.total_need'), 'value' => format_qty($rko->lines->sum(fn ($line): float => (float) $line->need_base))],
            ],
            'notes' => $rko->rejection_note,
            'signatures' => $this->signatures([
                [__('export.signatures.maker'), $rko->creator?->name],
                [__('export.signatures.verifier'), $rko->verifiedBy?->name],
            ]),
            'qr' => QrCode::svgDataUri('RKO|'.$rko->getKey()),
            'file' => $this->filename('RKO', (string) $rko->getKey()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function opname(StockOpname $opname): array
    {
        $opname->loadMissing(['lines.stockLot.drug', 'facility', 'creator:id,name', 'approver:id,name']);

        $rows = $opname->lines->map(fn ($line): array => [
            $this->drugLabel($line->stockLot?->drug),
            $line->stockLot?->batch_no,
            $line->stockLot?->expired_date,
            (float) $line->system_qty_base,
            (float) $line->physical_qty_base,
            (float) $line->diff_base,
            $line->reason,
        ])->values()->all();

        return [
            'title' => __('export.documents.opname'),
            'number' => 'OPN-'.str_pad((string) $opname->getKey(), 6, '0', STR_PAD_LEFT),
            'date' => $opname->period,
            'facility' => $opname->facility?->name,
            'status' => enum_label('opname_status', $opname->status),
            'meta' => [
                __('export.meta.period') => $this->dateLabel($opname->period, 'F Y'),
                __('export.meta.maker') => $opname->creator?->name,
                __('export.meta.approver') => $opname->approver?->name,
            ],
            'columns' => [
                ['label' => __('export.columns.drug'), 'format' => 'text'],
                ['label' => __('export.columns.batch'), 'format' => 'text'],
                ['label' => __('export.columns.expired'), 'format' => 'month'],
                ['label' => __('export.columns.system'), 'format' => 'qty'],
                ['label' => __('export.columns.physical'), 'format' => 'qty'],
                ['label' => __('export.columns.difference'), 'format' => 'signed_qty'],
                ['label' => __('export.columns.reason'), 'format' => 'text'],
            ],
            'rows' => $rows,
            'totals' => [],
            'notes' => null,
            'signatures' => $this->signatures([
                [__('export.signatures.maker'), $opname->creator?->name],
                [__('export.signatures.approver'), $opname->approver?->name],
            ]),
            'qr' => QrCode::svgDataUri('OPNAME|'.$opname->getKey()),
            'file' => $this->filename('OPNAME', (string) $opname->getKey()),
        ];
    }

    private function drugLabel(?Drug $drug): string
    {
        if ($drug === null) {
            return '—';
        }

        return collect([$drug->generic_name, $drug->strength, $drug->dosage_form])->filter()->join(' · ');
    }

    private function dateLabel(mixed $value, string $format = 'j M Y H:i'): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->translatedFormat($format);
    }

    /**
     * @param  array<int, array{0: string, 1: string|null}>  $people
     * @return array<int, array{label: string, name: string}>
     */
    private function signatures(array $people): array
    {
        return collect($people)
            ->map(fn (array $person): array => [
                'label' => $person[0],
                'name' => $person[1] ?? '',
            ])
            ->all();
    }

    private function filename(string $type, string $number): string
    {
        $safe = str_replace(['/', '\\', ' '], '-', $number);

        return $type.'-'.$safe;
    }
}
