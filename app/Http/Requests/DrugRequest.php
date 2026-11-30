<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DrugRequest extends FormRequest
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
            'kfa_bza_code' => ['nullable', 'string', 'size:8'],
            'kfa_pov_code' => ['nullable', 'string', 'size:8'],
            'kfa_poa_code' => ['nullable', 'string', 'size:8'],
            'kfa_poak_code' => ['nullable', 'string', 'size:8'],
            'generic_name' => ['required', 'string', 'max:200'],
            'brand_name' => ['nullable', 'string', 'max:200'],
            'strength' => ['nullable', 'string', 'max:100'],
            'dosage_form' => ['required', 'string', 'max:100'],
            'ucum_unit' => ['nullable', 'string', 'max:64'],
            'category' => ['required', 'string', 'max:100'],
            'abc_class' => ['nullable', Rule::in(['A', 'B', 'C'])],
            'ven_class' => ['nullable', Rule::in(['V', 'E', 'N'])],
            'is_lasa' => ['boolean'],
            'is_high_alert' => ['boolean'],
            'is_narcotic' => ['boolean'],
            'is_vaccine' => ['boolean'],
            'min_stock_base' => ['numeric', 'min:0'],
            'near_ed_months' => ['integer', 'min:1', 'max:24'],
            'is_active' => ['boolean'],
        ];
    }
}
