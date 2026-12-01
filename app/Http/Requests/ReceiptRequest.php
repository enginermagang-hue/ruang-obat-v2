<?php

namespace App\Http\Requests;

use App\Models\PurchaseOrderItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * ED `YYYY-MM` = hari terakhir bulan tersebut (BR-08).
     */
    protected function prepareForValidation(): void
    {
        $items = $this->input('items');

        if (! is_array($items)) {
            return;
        }

        foreach ($items as $index => $item) {
            if (! is_array($item) || ! isset($item['expired_date'])) {
                continue;
            }

            $value = (string) $item['expired_date'];

            if (preg_match('/^\d{4}-\d{2}$/', $value) === 1) {
                $items[$index]['expired_date'] = Carbon::createFromFormat('Y-m', $value)->endOfMonth()->toDateString();
            }
        }

        $this->merge(['items' => $items]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'purchase_order_id' => ['nullable', 'integer', Rule::exists('purchase_orders', 'id')],
            'facility_id' => ['required', 'integer', Rule::exists('facilities', 'id')],
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')],
            'invoice_no' => ['nullable', 'string', 'max:100'],
            'received_at' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.po_item_id' => ['nullable', 'integer', Rule::exists('purchase_order_items', 'id')],
            'items.*.drug_id' => ['required', 'integer', Rule::exists('drugs', 'id')],
            'items.*.batch_no' => ['required', 'string', 'max:64'],
            'items.*.expired_date' => ['required', 'date'],
            'items.*.qty_pack' => ['required', 'numeric', 'gt:0'],
            'items.*.qty_base' => ['required', 'numeric', 'gt:0'],
            'items.*.fund_source_id' => ['required', 'integer', Rule::exists('fund_sources', 'id')],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.condition' => ['nullable', Rule::in(['good', 'damaged'])],
        ];
    }

    /**
     * Menolak penerimaan yang melebihi sisa PO dan item PO milik dokumen lain.
     * Guard otoritatif tetap di `ReceiptPoster` (row lock saat posting).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $orderId = $this->input('purchase_order_id');

            if ($orderId === null || $orderId === '') {
                return;
            }

            $orderItems = PurchaseOrderItem::query()
                ->where('purchase_order_id', (int) $orderId)
                ->get(['id', 'qty_base', 'received_base'])
                ->keyBy('id');

            /** @var array<int, float> $requested */
            $requested = [];
            /** @var array<int, array<int, int|string>> $indexes */
            $indexes = [];

            foreach ((array) $this->input('items', []) as $index => $item) {
                if (! is_array($item) || empty($item['po_item_id'])) {
                    continue;
                }

                $poItemId = (int) $item['po_item_id'];

                if (! $orderItems->has($poItemId)) {
                    $validator->errors()->add(
                        "items.{$index}.po_item_id",
                        __('procurement.receipts.errors.po_item_mismatch'),
                    );

                    continue;
                }

                $requested[$poItemId] = ($requested[$poItemId] ?? 0) + (float) ($item['qty_base'] ?? 0);
                $indexes[$poItemId][] = $index;
            }

            foreach ($requested as $poItemId => $quantity) {
                $orderItem = $orderItems->get($poItemId);
                $remaining = (float) $orderItem->qty_base - (float) $orderItem->received_base;

                if ($quantity <= $remaining + 0.0001) {
                    continue;
                }

                foreach ($indexes[$poItemId] as $index) {
                    $validator->errors()->add(
                        "items.{$index}.qty_base",
                        __('procurement.receipts.errors.over_remaining', [
                            'remaining' => format_qty(max(0, $remaining)),
                        ]),
                    );
                }
            }
        });
    }
}
