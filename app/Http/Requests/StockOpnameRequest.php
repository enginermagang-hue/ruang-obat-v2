<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockOpnameRequest extends FormRequest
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
        $ignoreId = $this->route('stock_opname');
        $ignoreId = is_object($ignoreId) ? $ignoreId->getKey() : $ignoreId;

        return [
            'facility_id' => ['required', 'integer', Rule::exists('facilities', 'id')],
            'period' => [
                'required', 'date',
                Rule::unique('stock_opnames', 'period')
                    ->where(fn ($q) => $q->where('facility_id', (int) $this->input('facility_id')))
                    ->ignore($ignoreId),
            ],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.stock_lot_id' => ['required', 'integer', Rule::exists('stock_lots', 'id')],
            'lines.*.physical_qty_base' => ['required', 'numeric', 'min:0'],
            'lines.*.reason' => ['nullable', 'string', 'max:500'],
            'lines.*.photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }
}
