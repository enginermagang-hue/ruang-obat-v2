<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DistributionRequest extends FormRequest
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
            'from_facility_id' => ['required', 'integer', Rule::exists('facilities', 'id')],
            'to_facility_id' => ['required', 'integer', Rule::exists('facilities', 'id')],
            'request_id' => ['nullable', 'integer', Rule::exists('stock_requests', 'id')],
            'fund_source_id' => ['required', 'integer', Rule::exists('fund_sources', 'id')],
            'items' => ['required', 'array', 'min:1'],
            'items.*.drug_id' => ['required', 'integer', Rule::exists('drugs', 'id')],
            'items.*.fund_source_id' => ['required', 'integer', Rule::exists('fund_sources', 'id')],
            'items.*.qty_issued_base' => ['required', 'numeric', 'gt:0'],
            'items.*.batch_no' => ['nullable', 'required_with:items.*.expired_date', 'string', 'max:64'],
            'items.*.expired_date' => ['nullable', 'required_with:items.*.batch_no', 'date'],
            'items.*.reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
