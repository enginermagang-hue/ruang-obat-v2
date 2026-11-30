<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuarantineLotRequest extends FormRequest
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
            'stock_lot_id' => ['required', 'integer', Rule::exists('stock_lots', 'id')],
            'reason' => ['required', Rule::in(['expired', 'damaged'])],
        ];
    }
}
