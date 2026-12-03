<?php

namespace App\Http\Requests;

use App\Models\DrugPrice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DrugPriceRequest extends FormRequest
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
            'drug_id' => ['required', 'integer', Rule::exists('drugs', 'id')],
            'fund_source_id' => ['required', 'integer', Rule::exists('fund_sources', 'id')],
            'price' => ['required', 'numeric', 'min:0'],
            'valid_from' => ['required', 'date'],
            'valid_to' => ['nullable', 'date', 'after:valid_from'],
        ];
    }

    /**
     * Tolak periode yang tumpang tindih untuk (obat, sumber dana) yang sama (Database-Schema.md §3.10).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['drug_id', 'fund_source_id', 'valid_from', 'valid_to'])) {
                    return;
                }

                $from = (string) $this->input('valid_from');
                $to = $this->input('valid_to');
                $to = $to === null || $to === '' ? null : (string) $to;

                $ignoreId = $this->route('drug_price');
                $ignoreId = $ignoreId instanceof DrugPrice ? $ignoreId->getKey() : $ignoreId;

                $overlap = DrugPrice::query()
                    ->where('drug_id', (int) $this->input('drug_id'))
                    ->where('fund_source_id', (int) $this->input('fund_source_id'))
                    ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
                    ->where(function ($q) use ($from, $to): void {
                        $q->where(function ($inner) use ($from): void {
                            $inner->whereNull('valid_to')->orWhere('valid_to', '>=', $from);
                        });

                        if ($to !== null) {
                            $q->where('valid_from', '<=', $to);
                        }
                    })
                    ->exists();

                if ($overlap) {
                    $validator->errors()->add('valid_from', __('validation.custom.drug_price_overlap'));
                }
            },
        ];
    }
}
