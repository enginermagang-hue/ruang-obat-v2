<?php

namespace App\Services\Import;

use App\Imports\SupplierRowsImport;
use App\Models\Supplier;
use App\Support\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Impor supplier dari XLSX/XLS/CSV.
 *
 * Baris valid disimpan, baris gagal dilaporkan per nomor baris. Pencocokan
 * memakai nama PBF (case-insensitive); supplier yang sudah dihapus tidak
 * dipulihkan otomatis.
 */
final class SupplierImportService
{
    public const MAX_ROWS = 1000;

    /**
     * @var array<string, array<int, string>>
     */
    private const HEADER_ALIASES = [
        'name' => ['nama_pbf', 'name'],
        'pbf_license_no' => ['nomor_izin_pbf', 'pbf_license_no', 'pbf_license'],
        'cdob_cert_no' => ['sertifikat_cdob', 'cdob_cert_no', 'cdob_cert'],
        'address' => ['alamat', 'address'],
        'phone' => ['telepon', 'phone'],
        'email' => ['email'],
        'is_active' => ['aktif', 'is_active', 'status'],
    ];

    /**
     * @return array{created: int, updated: int, skipped: int, failed: int, errors: array<int, array{row: int, message: string}>}
     */
    public function import(UploadedFile $file): array
    {
        $import = new SupplierRowsImport;
        Excel::import($import, $file);

        if ($import->rows->count() > self::MAX_ROWS) {
            throw ValidationException::withMessages([
                'file' => __('master.suppliers.import.too_many_rows', ['max' => self::MAX_ROWS]),
            ]);
        }

        $headerMap = $this->headerMap($import->rows->first()?->keys()->all() ?? []);

        if (! isset($headerMap['name'])) {
            throw ValidationException::withMessages([
                'file' => __('master.suppliers.import.header_invalid'),
            ]);
        }

        $errors = [];
        $valid = [];
        $skipped = 0;
        $seen = [];

        foreach ($import->rows as $index => $row) {
            $rowNumber = (int) $index + 2;
            $data = $this->mapRow($row, $headerMap);

            if ($this->isBlank($data)) {
                $skipped++;

                continue;
            }

            $normalizedName = mb_strtolower((string) ($data['name'] ?? ''));

            if ($normalizedName !== '' && isset($seen[$normalizedName])) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => __('master.suppliers.import.duplicate_in_file', ['row' => $seen[$normalizedName]]),
                ];

                continue;
            }

            $activeRaw = $data['is_active'] ?? null;
            unset($data['is_active']);

            if ($activeRaw !== null && $activeRaw !== '') {
                $parsedActive = $this->parseActive((string) $activeRaw);

                if ($parsedActive === null) {
                    $errors[] = [
                        'row' => $rowNumber,
                        'message' => __('master.suppliers.import.active_invalid'),
                    ];

                    continue;
                }

                $data['is_active'] = $parsedActive;
            }

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'pbf_license_no' => ['nullable', 'string', 'max:255'],
                'cdob_cert_no' => ['nullable', 'string', 'max:255'],
                'address' => ['nullable', 'string', 'max:255'],
                'phone' => ['nullable', 'string', 'max:32'],
                'email' => ['nullable', 'email:rfc', 'max:255'],
                'is_active' => ['boolean'],
            ], [], [
                'name' => __('master.suppliers.form.name'),
                'pbf_license_no' => __('master.suppliers.form.pbf_license'),
                'cdob_cert_no' => __('master.suppliers.form.cdob_cert'),
                'address' => __('master.suppliers.form.address'),
                'phone' => __('master.suppliers.form.phone'),
                'email' => __('master.suppliers.form.email'),
                'is_active' => __('master.suppliers.form.active'),
            ]);

            if ($validator->fails()) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => implode(' ', $validator->errors()->all()),
                ];

                continue;
            }

            $existing = Supplier::withTrashed()
                ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedName])
                ->first();

            if ($existing !== null && $existing->trashed()) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => __('master.suppliers.import.soft_deleted'),
                ];

                continue;
            }

            $seen[$normalizedName] = $rowNumber;
            $valid[] = ['row' => $rowNumber, 'data' => $data, 'existing' => $existing];
        }

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($valid, &$created, &$updated): void {
            foreach ($valid as $item) {
                $data = $item['data'];
                /** @var Supplier|null $existing */
                $existing = $item['existing'];

                if ($existing !== null) {
                    $before = $existing->toArray();
                    $existing->update(array_filter($data, fn (mixed $value): bool => $value !== null));

                    AuditLogger::write('MASTER', 'supplier.updated', $existing, $before, $existing->fresh()->toArray());
                    $updated++;

                    continue;
                }

                $supplier = Supplier::query()->create($data);

                AuditLogger::write('MASTER', 'supplier.created', $supplier, null, $supplier->toArray());
                $created++;
            }
        });

        AuditLogger::writeBatch(
            'MASTER',
            'supplier.imported',
            null,
            [
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
                'failed' => count($errors),
            ],
            substr($file->getClientOriginalName(), 0, 100),
        );

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'failed' => count($errors),
            'errors' => $errors,
        ];
    }

    /**
     * @param  Collection<string, mixed>  $row
     * @param  array<string, string>  $headerMap
     * @return array<string, mixed>
     */
    private function mapRow(Collection $row, array $headerMap): array
    {
        $data = [];

        foreach (self::HEADER_ALIASES as $field => $aliases) {
            $key = $headerMap[$field] ?? null;
            $data[$field] = $key === null ? null : $this->normalizeValue($row->get($key));
        }

        return $data;
    }

    private function normalizeValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_float($value) && floor($value) === $value) {
            return number_format($value, 0, '', '');
        }

        if (is_int($value)) {
            return (string) $value;
        }

        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function isBlank(array $data): bool
    {
        foreach ($data as $value) {
            if ($value !== null && $value !== '') {
                return false;
            }
        }

        return true;
    }

    private function parseActive(string $value): ?bool
    {
        $normalized = mb_strtolower(trim($value));

        if (in_array($normalized, ['1', 'true', 'ya', 'aktif', 'active'], true)) {
            return true;
        }

        if (in_array($normalized, ['0', 'false', 'tidak', 'nonaktif', 'inactive'], true)) {
            return false;
        }

        return null;
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<string, string>
     */
    private function headerMap(array $keys): array
    {
        $map = [];

        foreach (self::HEADER_ALIASES as $field => $aliases) {
            $match = collect($aliases)->first(fn (string $alias): bool => in_array($alias, $keys, true));

            if ($match !== null) {
                $map[$field] = $match;
            }
        }

        return $map;
    }
}
