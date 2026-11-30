<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FundSourceRequest extends FormRequest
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
        $fundSource = $this->route('fund_source');

        return [
            'code' => ['required', 'string', 'max:32', Rule::unique('fund_sources', 'code')->ignore($fundSource?->getKey())],
            'name' => ['required', 'string', 'max:100'],
            'tipe_penyaluran' => ['required', Rule::in(['VIA_IFK', 'SELF_MANAGED'])],
            'owner_type' => ['required', Rule::in(['DINKES', 'RS', 'PKM'])],
            'is_active' => ['boolean'],
        ];
    }
}
