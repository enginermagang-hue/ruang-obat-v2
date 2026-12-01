<?php

if (! function_exists('enum_label')) {
    /**
     * Label tampilan untuk nilai enum (Database-Schema §2.1).
     * Nilai tak dikenal dikembalikan apa adanya agar tidak menyembunyikan data.
     */
    function enum_label(?string $group, ?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $key = "enums.{$group}.{$value}";
        $label = __($key);

        return $label === $key ? $value : $label;
    }
}

if (! function_exists('format_qty')) {
    /**
     * Format kuantitas base unit (maks. 4 desimal) tanpa nol berlebih.
     */
    function format_qty(float|int|string|null $value, int $decimals = 4): string
    {
        $number = (float) ($value ?? 0);
        $formatted = number_format($number, $decimals, ',', '.');

        if ($decimals > 0) {
            $formatted = rtrim(rtrim($formatted, '0'), ',');
        }

        return $formatted === '' || $formatted === '-' ? '0' : $formatted;
    }
}

if (! function_exists('format_rupiah')) {
    /**
     * Format nominal rupiah tanpa desimal, mis. `Rp 1.250.000`.
     */
    function format_rupiah(float|int|string|null $value): string
    {
        return 'Rp '.number_format((float) ($value ?? 0), 0, ',', '.');
    }
}

if (! function_exists('preline_select_config')) {
    /**
     * Konfigurasi dasar Preline Advanced Select (toggle, dropdown, pencarian).
     *
     * Dipakai bersama oleh `x-inputs.select` dan komponen yang menginisialisasi
     * select secara dinamis (`x-preline:select`), agar kelas Tailwind tidak
     * diduplikasi dan tampilan tetap konsisten.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    function preline_select_config(array $overrides = []): array
    {
        $toggleClasses = (string) ($overrides['toggleClasses'] ?? 'flex w-full flex-row-reverse items-center justify-between gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-left text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500');
        $toggleAria = (string) ($overrides['toggleAria'] ?? '');

        $toggleTag = '<button type="button"'.$toggleAria.' class="'.$toggleClasses.'">'
            .'<span data-title class="truncate"></span>'
            .'<svg class="size-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m19.5 8.25-7.5 7.5-7.5-7.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>'
            .'</button>';

        unset($overrides['toggleClasses'], $overrides['toggleAria']);

        return array_merge([
            'placeholder' => __('components.input.select_placeholder'),
            'hasSearch' => false,
            'toggleTag' => $toggleTag,
            'dropdownScope' => 'window',
            'dropdownAutoPlacement' => true,
            'dropdownClasses' => 'z-[110] max-h-72 w-full overflow-auto rounded-lg border border-slate-200 bg-white p-1 shadow-lg',
            'optionClasses' => 'flex cursor-pointer items-center gap-2 rounded-md px-3 py-2 text-sm text-slate-700 hover:bg-slate-100 hs-selected:bg-emerald-50 hs-selected:text-emerald-800',
            'searchWrapperClasses' => 'sticky top-0 bg-white p-2',
            'searchClasses' => 'block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:ring-emerald-600/25',
            'searchPlaceholder' => __('components.input.search_placeholder'),
            'searchNoResultText' => __('components.input.search_no_result'),
        ], $overrides);
    }
}
