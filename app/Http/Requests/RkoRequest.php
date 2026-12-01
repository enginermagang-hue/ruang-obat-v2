<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RkoRequest extends FormRequest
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
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'buffer_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lead_time_months' => ['nullable', 'numeric', 'min:0', 'max:12'],
            'distribution_interval_months' => ['nullable', 'numeric', 'min:1', 'max:3'],
            'lines' => ['nullable', 'array'],
            'lines.*.drug_id' => ['required_with:lines', 'integer', 'distinct', Rule::exists('drugs', 'id')],
            'lines.*.avg_usage_12m' => ['nullable', 'numeric', 'min:0'],
            'lines.*.stock_end_base' => ['nullable', 'numeric', 'min:0'],
            'lines.*.need_base' => ['nullable', 'numeric', 'min:0'],
            'lines.*.justification' => ['nullable', 'string', 'max:500'],
        ];
    }
}
