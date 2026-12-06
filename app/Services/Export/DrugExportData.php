<?php

namespace App\Services\Export;

use App\Models\Drug;
use Illuminate\Http\Request;

/**
 * Menyiapkan baris obat untuk ekspor XLSX. Filter mengikuti daftar obat:
 * pencarian nama generik/dagang/KFA POAK, kategori, dan status aktif.
 */
final class DrugExportData
{
    /**
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, filters: array<string, mixed>, total: int}
     */
    public function build(Request $request): array
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'category' => trim((string) $request->query('category', '')),
            'is_active' => $request->query('is_active'),
        ];

        $query = Drug::query()
            ->when($filters['q'] !== '', function ($builder) use ($filters): void {
                $term = '%'.$filters['q'].'%';
                $builder->where(function ($inner) use ($term): void {
                    $inner->where('generic_name', 'like', $term)
                        ->orWhere('brand_name', 'like', $term)
                        ->orWhere('kfa_poak_code', 'like', $term);
                });
            })
            ->when($filters['category'] !== '', fn ($builder) => $builder->where('category', $filters['category']))
            ->when($filters['is_active'] !== null && $filters['is_active'] !== '', fn ($builder) => $builder->where('is_active', $request->boolean('is_active')))
            ->orderBy('generic_name')
            ->orderBy('strength')
            ->orderBy('dosage_form');

        $rows = $query->cursor()->map(fn (Drug $drug): array => [
            (string) $drug->generic_name,
            (string) ($drug->brand_name ?? ''),
            (string) ($drug->strength ?? ''),
            (string) ($drug->dosage_form ?? ''),
            (string) ($drug->ucum_unit ?? ''),
            (string) $drug->category,
            (string) ($drug->kfa_poak_code ?? ''),
            (string) ($drug->kfa_bza_code ?? ''),
            (string) ($drug->kfa_pov_code ?? ''),
            (string) ($drug->kfa_poa_code ?? ''),
            (string) ($drug->abc_class ?? ''),
            (string) ($drug->ven_class ?? ''),
            (int) $drug->near_ed_months,
            $drug->is_lasa ? __('common.state.yes') : __('common.state.no'),
            $drug->is_high_alert ? __('common.state.yes') : __('common.state.no'),
            $drug->is_narcotic ? __('common.state.yes') : __('common.state.no'),
            $drug->is_vaccine ? __('common.state.yes') : __('common.state.no'),
            $drug->is_active ? __('common.state.active') : __('common.state.inactive'),
        ])->all();

        return [
            'headings' => $this->headings(),
            'rows' => $rows,
            'filters' => $filters,
            'total' => count($rows),
        ];
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            __('master.drugs.form.generic_name'),
            __('master.drugs.form.brand_name'),
            __('master.drugs.form.strength'),
            __('master.drugs.form.dosage_form'),
            __('master.drugs.form.base_unit'),
            __('master.drugs.form.category'),
            __('master.drugs.form.kfa_poak'),
            __('master.drugs.form.kfa_bza'),
            __('master.drugs.form.kfa_pov'),
            __('master.drugs.form.kfa_poa'),
            __('master.drugs.form.abc_class'),
            __('master.drugs.form.ven_class'),
            __('master.drugs.form.near_ed_months'),
            __('master.drugs.form.lasa'),
            __('master.drugs.form.high_alert'),
            __('master.drugs.form.narcotic'),
            __('master.drugs.form.vaccine'),
            __('master.drugs.form.active'),
        ];
    }
}
