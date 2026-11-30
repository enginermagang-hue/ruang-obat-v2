<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockRequestRequest extends FormRequest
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
            'parent_facility_id' => ['required', 'integer', Rule::exists('facilities', 'id')],
            'request_type' => ['required', Rule::in(['ROUTINE', 'PROGRAM'])],
            'fund_source_id' => ['required', 'integer', Rule::exists('fund_sources', 'id')],
            'period' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.drug_id' => ['required', 'integer', Rule::exists('drugs', 'id')],
            'items.*.qty_requested_base' => ['required', 'numeric', 'gt:0'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
