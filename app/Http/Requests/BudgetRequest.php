<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BudgetRequest extends FormRequest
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
        $budget = $this->route('budget');

        return [
            'year' => [
                'required', 'integer', 'min:2000', 'max:2100',
                Rule::unique('budgets', 'year')
                    ->where('fund_source_id', $this->input('fund_source_id'))
                    ->where('facility_id', $this->input('facility_id'))
                    ->ignore($budget?->getKey()),
            ],
            'fund_source_id' => ['required', 'integer', Rule::exists('fund_sources', 'id')],
            'facility_id' => ['required', 'integer', Rule::exists('facilities', 'id')],
            'pagu' => ['required', 'numeric', 'min:0'],
        ];
    }
}
