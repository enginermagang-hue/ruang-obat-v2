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
