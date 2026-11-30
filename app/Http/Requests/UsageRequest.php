<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsageRequest extends FormRequest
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
            'stock_lot_id' => ['required', 'integer', Rule::exists('stock_lots', 'id')],
            'drug_id' => ['required', 'integer', Rule::exists('drugs', 'id')],
            'qty_base' => ['required', 'numeric', 'gt:0'],
            'unit_label' => ['nullable', 'string', 'max:50'],
            'activity_type' => ['required', Rule::in(['prescription', 'procedure', 'outreach', 'damaged', 'expired', 'shrinkage'])],
            'fund_source_id' => ['required', 'integer', Rule::exists('fund_sources', 'id')],
            'used_at' => ['required', 'date', 'before_or_equal:today'],
        ];
    }
}
