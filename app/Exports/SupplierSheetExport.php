<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * Satu sheet tabel serbaguna untuk ekspor dan template supplier.
 */
final class SupplierSheetExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithTitle
{
    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $headings
     * @param  array<int, string>  $textColumns  Kolom (mis. 'B') yang tetap teks.
     */
    public function __construct(
        private readonly array $rows,
        private readonly array $headings,
        private readonly string $title,
        private readonly array $textColumns = [],
    ) {}

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        return $this->rows;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return $this->headings;
    }

    public function title(): string
    {
        return $this->title;
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return collect($this->textColumns)
            ->mapWithKeys(fn (string $column): array => [$column => NumberFormat::FORMAT_TEXT])
            ->all();
    }
}
