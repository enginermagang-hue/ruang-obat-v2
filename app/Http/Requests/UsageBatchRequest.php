<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsageBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'facility_id' => ['required', 'integer', Rule::exists('facilities', 'id')],
            'used_at' => ['required', 'date', 'before_or_equal:today'],
            'activity_type' => ['required', Rule::in(['prescription', 'procedure', 'outreach', 'damaged', 'expired', 'shrinkage'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.stock_lot_id' => ['required', 'integer', Rule::exists('stock_lots', 'id')],
            'items.*.drug_id' => ['required', 'integer', Rule::exists('drugs', 'id')],
            'items.*.qty_base' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_label' => ['nullable', 'string', 'max:50'],
            'items.*.fund_source_id' => ['required', 'integer', Rule::exists('fund_sources', 'id')],
        ];
    }
}
