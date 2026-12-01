<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BastRequest extends FormRequest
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
            'distribution_id' => ['required', 'integer', Rule::exists('distributions', 'id')],
            'received_at' => ['nullable', 'date'],
            'signed_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.distribution_item_id' => ['required', 'integer', Rule::exists('distribution_items', 'id')],
            'items.*.qty_received_base' => ['required', 'numeric', 'min:0'],
            'items.*.discrepancy_reason' => ['nullable', Rule::in(['damaged', 'lost', 'short_shipped'])],
            'items.*.discrepancy_notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
