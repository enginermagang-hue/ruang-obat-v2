<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FacilityRequest extends FormRequest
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
        $facility = $this->route('facility');

        return [
            'code' => ['required', 'string', 'max:32', Rule::unique('facilities', 'code')->ignore($facility?->getKey())],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(['DINKES', 'RS', 'PKM', 'PUSTU', 'PUSKEL', 'POLINDES', 'POSYANDU'])],
            'parent_id' => ['nullable', 'integer', Rule::exists('facilities', 'id')->whereNot('id', $facility?->getKey())],
            'is_blud' => ['boolean'],
            'emonev_account' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'is_active' => ['boolean'],
        ];
    }
}
