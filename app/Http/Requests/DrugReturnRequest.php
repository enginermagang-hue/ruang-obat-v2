<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DrugReturnRequest extends FormRequest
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
            'stock_lot_id' => ['required', 'integer', Rule::exists('stock_lots', 'id')],
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')],
            'qty_base' => ['required', 'numeric', 'gt:0'],
            'ttrb_no' => ['required', 'string', 'max:50'],
            'rma_no' => ['nullable', 'string', 'max:50'],
        ];
    }
}
