<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DrugPackagingRequest extends FormRequest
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
        $drug = $this->route('drug');
        $drugId = is_object($drug) ? $drug->getKey() : $drug;
        $packaging = $this->route('packaging');

        return [
            'level' => [
                'required', 'integer', 'min:1', 'max:4',
                Rule::unique('drug_packagings', 'level')
                    ->where('drug_id', $drugId)
                    ->where('unit_name', $this->input('unit_name'))
                    ->ignore($packaging?->getKey()),
            ],
            'unit_name' => ['required', 'string', 'max:50'],
            'qty_in_base' => ['required', 'numeric', 'gt:0'],
            'parent_id' => ['nullable', 'integer', Rule::exists('drug_packagings', 'id')],
            'is_default_purchase' => ['boolean'],
        ];
    }
}
