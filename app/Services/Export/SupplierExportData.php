<?php

namespace App\Services\Export;

use App\Models\Supplier;
use Illuminate\Http\Request;

/**
 * Menyiapkan baris supplier untuk ekspor XLSX. Filter mengikuti daftar
 * supplier: pencarian nama dan status aktif.
 */
final class SupplierExportData
{
    /**
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, filters: array<string, mixed>, total: int}
     */
    public function build(Request $request): array
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'is_active' => $request->query('is_active'),
        ];

        $query = Supplier::query()
            ->when($filters['q'] !== '', fn ($builder) => $builder->where('name', 'like', '%'.$filters['q'].'%'))
            ->when($filters['is_active'] !== null && $filters['is_active'] !== '', fn ($builder) => $builder->where('is_active', $request->boolean('is_active')))
            ->orderBy('name');

        $rows = $query->cursor()->map(fn (Supplier $supplier): array => [
            (string) $supplier->name,
            (string) ($supplier->pbf_license_no ?? ''),
            (string) ($supplier->cdob_cert_no ?? ''),
            (string) ($supplier->address ?? ''),
            (string) ($supplier->phone ?? ''),
            (string) ($supplier->email ?? ''),
            $supplier->is_active ? __('common.state.active') : __('common.state.inactive'),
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
            __('master.suppliers.form.name'),
            __('master.suppliers.form.pbf_license'),
            __('master.suppliers.form.cdob_cert'),
            __('master.suppliers.form.address'),
            __('master.suppliers.form.phone'),
            __('master.suppliers.form.email'),
            __('master.suppliers.form.active'),
        ];
    }
}
