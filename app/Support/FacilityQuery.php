<?php

namespace App\Support;

use App\Enums\FacilityScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Terapkan isolasi fasilitas ke query Eloquent (padanan `visibleTo`).
 * Policy menjaga per-record; helper ini menjaga daftar/indeks agar tidak ada kebocoran baris.
 */
final class FacilityQuery
{
    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function apply(Builder $query, User $user, string $column = 'facility_id'): Builder
    {
        $access = new FacilityAccess($user);

        if ($access->scope() === FacilityScope::ALL) {
            return $query;
        }

        $facilityIds = $access->visibleFacilityIds();

        if ($facilityIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($query->getModel()->qualifyColumn($column), $facilityIds);
    }
}
