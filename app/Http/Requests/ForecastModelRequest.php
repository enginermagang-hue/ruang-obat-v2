<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ForecastModelRequest extends FormRequest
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
            'drug_id' => ['required', 'integer', Rule::exists('drugs', 'id')],
            'learning_rate' => ['nullable', 'numeric', 'gt:0', 'max:1'],
            'max_epochs' => ['nullable', 'integer', 'min:10', 'max:5000'],
            'target_error' => ['nullable', 'numeric', 'gt:0', 'max:1'],
            'split_ratio' => ['nullable', 'numeric', 'gt:0', 'lt:1'],
            'random_seed' => ['nullable', 'integer', 'min:0'],
            'hidden_units' => ['nullable', 'integer', 'min:1', 'max:64'],
        ];
    }
}
