@props([
    'tableId',
    'filterGroups' => [],
    'calendarZIndex' => 'z-[60]',
    'idSuffix' => '',
])

{{--
    Render filter sebagai satu atau beberapa grup grid.

    Setiap grup punya jumlah kolom sendiri (`columns` di data filter), sehingga
    satu panel bisa memuat baris 2 kolom lalu baris 3 kolom. Field dengan
    `colSpan` akan memakai kelas `col-span-*` dari `data-table-filter-fields`.

    Grup implisit dibuat otomatis untuk bentuk `filters` yang datar, jadi
    pemakaian lama tidak berubah.
--}}

<div class="space-y-3">
    @foreach ($filterGroups as $group)
        <div class="{{ $group['gridClass'] }}" data-filter-group data-filter-columns="{{ $group['columns'] }}">
            <x-data-table-filter-fields
                :table-id="$tableId"
                :filter-definitions="$group['filters']"
                context="panel"
                :calendar-z-index="$calendarZIndex"
                :id-suffix="$idSuffix"
            />
        </div>
    @endforeach
</div>
