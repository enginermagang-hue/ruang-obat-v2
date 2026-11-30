<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DestructionRequest extends FormRequest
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
            'method' => ['required', 'string', 'max:64'],
            'scheduled_at' => ['nullable', 'date'],
            'witness_1' => ['required', 'string', 'max:150'],
            'witness_2' => ['required', 'string', 'max:150'],
            'witness_role' => ['required', 'string', 'max:100'],
            'file_path' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.stock_lot_id' => ['required', 'integer', Rule::exists('stock_lots', 'id')],
            'items.*.qty_base' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
