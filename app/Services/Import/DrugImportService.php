<?php

namespace App\Services\Import;

use App\Imports\DrugRowsImport;
use App\Models\Drug;
use App\Support\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Impor obat dari XLSX/XLS/CSV.
 *
 * Baris valid disimpan, baris gagal dilaporkan per nomor baris. Pencocokan
 * memakai kunci alami nama generik + kekuatan + bentuk sediaan (case-insensitive,
 * sama seperti DrugSeeder); obat yang sudah dihapus tidak dipulihkan otomatis.
 */
final class DrugImportService
{
    public const MAX_ROWS = 1000;

    /**
     * @var array<string, array<int, string>>
     */
    private const HEADER_ALIASES = [
        'generic_name' => ['nama_generik', 'generic_name'],
        'brand_name' => ['nama_dagang', 'brand_name'],
        'strength' => ['kekuatan', 'strength'],
        'dosage_form' => ['bentuk_sediaan', 'dosage_form'],
        'ucum_unit' => ['satuan_base', 'ucum_unit'],
        'category' => ['kategori', 'category'],
        'kfa_poak_code' => ['kode_kfa_poak', 'kfa_poak_code'],
        'kfa_bza_code' => ['kode_kfa_bza', 'kfa_bza_code'],
        'kfa_pov_code' => ['kode_kfa_pov', 'kfa_pov_code'],
        'kfa_poa_code' => ['kode_kfa_poa', 'kfa_poa_code'],
        'abc_class' => ['kelas_abc', 'abc_class'],
        'ven_class' => ['kelas_ven', 'ven_class'],
        'near_ed_months' => ['ambang_near_ed_bulan', 'near_ed_months'],
        'is_lasa' => ['lasa', 'is_lasa'],
        'is_high_alert' => ['high_alert', 'is_high_alert'],
        'is_narcotic' => ['narkotika', 'is_narcotic'],
        'is_vaccine' => ['vaksin', 'is_vaccine'],
        'is_active' => ['aktif', 'is_active'],
    ];

    /**
     * @var array<string, string>
     */
    private const BOOLEAN_FIELDS = [
        'is_lasa' => 'lasa',
        'is_high_alert' => 'high_alert',
        'is_narcotic' => 'narcotic',
        'is_vaccine' => 'vaccine',
        'is_active' => 'active',
    ];

    /**
     * @return array{created: int, updated: int, skipped: int, failed: int, errors: array<int, array{row: int, message: string}>}
     */
    public function import(UploadedFile $file): array
    {
        $import = new DrugRowsImport;
        Excel::import($import, $file);

        if ($import->rows->count() > self::MAX_ROWS) {
            throw ValidationException::withMessages([
                'file' => __('master.drugs.import.too_many_rows', ['max' => self::MAX_ROWS]),
            ]);
        }

        $headerMap = $this->headerMap($import->rows->first()?->keys()->all() ?? []);

        if (! isset($headerMap['generic_name']) || ! isset($headerMap['dosage_form'])) {
            throw ValidationException::withMessages([
                'file' => __('master.drugs.import.header_invalid'),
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

            $matchKey = $this->matchKey($data);

            if (isset($seen[$matchKey])) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => __('master.drugs.import.duplicate_in_file', ['row' => $seen[$matchKey]]),
                ];

                continue;
            }

            $invalid = false;

            foreach (self::BOOLEAN_FIELDS as $field => $labelKey) {
                $raw = $data[$field] ?? null;
                unset($data[$field]);

                if ($raw === null || $raw === '') {
                    continue;
                }

                $parsed = $this->parseBool((string) $raw);

                if ($parsed === null) {
                    $errors[] = [
                        'row' => $rowNumber,
                        'message' => __('master.drugs.import.bool_invalid', ['column' => __('master.drugs.form.'.$labelKey)]),
                    ];
                    $invalid = true;

                    break;
                }

                $data[$field] = $parsed;
            }

            if ($invalid) {
                continue;
            }

            $validator = Validator::make($data, [
                'kfa_bza_code' => ['nullable', 'string', 'size:8'],
                'kfa_pov_code' => ['nullable', 'string', 'size:8'],
                'kfa_poa_code' => ['nullable', 'string', 'size:8'],
                'kfa_poak_code' => ['nullable', 'string', 'size:8'],
                'generic_name' => ['required', 'string', 'max:200'],
                'brand_name' => ['nullable', 'string', 'max:200'],
                'strength' => ['nullable', 'string', 'max:100'],
                'dosage_form' => ['required', 'string', 'max:100'],
                'ucum_unit' => ['nullable', 'string', 'max:64'],
                'category' => ['required', 'string', 'max:100'],
                'abc_class' => ['nullable', Rule::in(['A', 'B', 'C'])],
                'ven_class' => ['nullable', Rule::in(['V', 'E', 'N'])],
                'near_ed_months' => ['nullable', 'integer', 'min:1', 'max:24'],
                'is_lasa' => ['nullable', 'boolean'],
                'is_high_alert' => ['nullable', 'boolean'],
                'is_narcotic' => ['nullable', 'boolean'],
                'is_vaccine' => ['nullable', 'boolean'],
                'is_active' => ['nullable', 'boolean'],
            ], [], [
                'kfa_bza_code' => __('master.drugs.form.kfa_bza'),
                'kfa_pov_code' => __('master.drugs.form.kfa_pov'),
                'kfa_poa_code' => __('master.drugs.form.kfa_poa'),
                'kfa_poak_code' => __('master.drugs.form.kfa_poak'),
                'generic_name' => __('master.drugs.form.generic_name'),
                'brand_name' => __('master.drugs.form.brand_name'),
                'strength' => __('master.drugs.form.strength'),
                'dosage_form' => __('master.drugs.form.dosage_form'),
                'ucum_unit' => __('master.drugs.form.base_unit'),
                'category' => __('master.drugs.form.category'),
                'abc_class' => __('master.drugs.form.abc_class'),
                'ven_class' => __('master.drugs.form.ven_class'),
                'near_ed_months' => __('master.drugs.form.near_ed_months'),
            ]);

            if ($validator->fails()) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => implode(' ', $validator->errors()->all()),
                ];

                continue;
            }

            [$genericName, $strength, $dosageForm] = $this->normalizeKey($data);

            $existing = Drug::withTrashed()
                ->whereRaw('LOWER(TRIM(generic_name)) = ?', [$genericName])
                ->whereRaw('LOWER(TRIM(COALESCE(strength, ?))) = ?', ['', $strength])
                ->whereRaw('LOWER(TRIM(COALESCE(dosage_form, ?))) = ?', ['', $dosageForm])
                ->first();

            if ($existing !== null && $existing->trashed()) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => __('master.drugs.import.soft_deleted'),
                ];

                continue;
            }

            $seen[$matchKey] = $rowNumber;
            $valid[] = ['row' => $rowNumber, 'data' => $data, 'existing' => $existing];
        }

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($valid, &$created, &$updated): void {
            foreach ($valid as $item) {
                $data = $item['data'];
                /** @var Drug|null $existing */
                $existing = $item['existing'];

                if ($existing !== null) {
                    $before = $existing->toArray();
                    $existing->update(array_filter($data, fn (mixed $value): bool => $value !== null));

                    AuditLogger::write('MASTER', 'drug.updated', $existing, $before, $existing->fresh()->toArray());
                    $updated++;

                    continue;
                }

                // Nilai kosong tidak dikirim agar default kolom (mis. near_ed_months) berlaku.
                $drug = Drug::query()->create(array_filter($data, fn (mixed $value): bool => $value !== null));

                AuditLogger::write('MASTER', 'drug.created', $drug, null, $drug->toArray());
                $created++;
            }
        });

        AuditLogger::writeBatch(
            'MASTER',
            'drug.imported',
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
            $value = $key === null ? null : $this->normalizeValue($row->get($key));

            // Data obat memakai koma sebagai pemisah desimal (12,5 mg).
            if ($field === 'strength' && $value !== null && preg_match('/^-?\d+\.\d+$/', $value) === 1) {
                $value = str_replace('.', ',', $value);
            }

            $data[$field] = $field === 'abc_class' || $field === 'ven_class'
                ? ($value === null ? null : mb_strtoupper($value))
                : $value;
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

    private function parseBool(string $value): ?bool
    {
        $normalized = mb_strtolower(trim($value));

        if (in_array($normalized, ['1', 'true', 'ya', 'y', 'aktif', 'active'], true)) {
            return true;
        }

        if (in_array($normalized, ['0', 'false', 'tidak', 'n', 'nonaktif', 'inactive'], true)) {
            return false;
        }

        return null;
    }

    /**
     * Kunci alami obat: nama generik + kekuatan + bentuk sediaan, huruf kecil.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: string, 2: string}
     */
    private function normalizeKey(array $data): array
    {
        return [
            mb_strtolower(trim((string) ($data['generic_name'] ?? ''))),
            mb_strtolower(trim((string) ($data['strength'] ?? ''))),
            mb_strtolower(trim((string) ($data['dosage_form'] ?? ''))),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function matchKey(array $data): string
    {
        return implode('|', $this->normalizeKey($data));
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
