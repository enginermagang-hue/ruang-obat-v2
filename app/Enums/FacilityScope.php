<?php

namespace App\Enums;

/**
 * Scope isolasi fasilitas (PRD §4.1). Nilai disimpan di model_has_roles.facility_scope.
 */
enum FacilityScope: string
{
    case ALL = 'ALL';
    case IFK = 'IFK';
    case OWN_CHILD = 'OWN_CHILD';
    case OWN = 'OWN';

    /**
     * Semakin besar semakin luas. Dipakai saat user punya >1 role.
     */
    public function rank(): int
    {
        return match ($this) {
            self::ALL => 4,
            self::IFK => 3,
            self::OWN_CHILD => 2,
            self::OWN => 1,
        };
    }

    /**
     * Boleh menulis ke fasilitas anak hanya untuk alur distribusi (PRD §4.1).
     */
    public function allowsChildWrite(): bool
    {
        return $this === self::OWN_CHILD;
    }
}
