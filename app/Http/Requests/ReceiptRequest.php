<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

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
}
