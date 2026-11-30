<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LplpoRequest extends FormRequest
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
            'period_month' => ['required', 'date_format:Y-m'],
            'period_type' => ['nullable', Rule::in(['MONTHLY', 'QUARTERLY'])],
            'buffer_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lead_time_months' => ['nullable', 'numeric', 'min:0', 'max:12'],
            'distribution_interval_months' => ['nullable', 'numeric', 'min:1', 'max:3'],
        ];
    }
}
