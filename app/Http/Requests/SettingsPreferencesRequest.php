<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi preferensi notifikasi & tampilan yang disimpan di kolom `users.preferences`.
 */
class SettingsPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'notify_near_ed' => ['sometimes', 'boolean'],
            'notify_in_transit' => ['sometimes', 'boolean'],
            'notify_approval' => ['sometimes', 'boolean'],
            'notify_email' => ['sometimes', 'boolean'],
            'rows_per_page' => ['sometimes', 'integer', Rule::in([20, 50, 100])],
            'table_density' => ['sometimes', Rule::in(['comfortable', 'compact'])],
            'reduce_motion' => ['sometimes', 'boolean'],
            'content_width' => ['sometimes', Rule::in(['maxwidth', 'fullwidth'])],
            'menu_layout' => ['sometimes', Rule::in(['sidebar', 'topbar'])],
        ];
    }
}
