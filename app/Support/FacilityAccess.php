<?php

namespace App\Support;

use App\Enums\FacilityScope;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung hak akses fasilitas seorang user berdasarkan role + facility_scope.
 * Dipakai Policy (per-record) dan macro query `visibleTo` (per-query).
 */
final class FacilityAccess
{
    private ?FacilityScope $resolved = null;

    public function __construct(private readonly User $user) {}

    public function scope(): FacilityScope
    {
        if ($this->resolved instanceof FacilityScope) {
            return $this->resolved;
        }

        $scopes = DB::table('model_has_roles')
            ->where('model_type', $this->user->getMorphClass())
            ->where('model_id', $this->user->getKey())
            ->pluck('facility_scope')
            ->map(fn (?string $value): FacilityScope => FacilityScope::tryFrom((string) $value) ?? FacilityScope::OWN);

        return $this->resolved = $scopes->sortByDesc(fn (FacilityScope $scope): int => $scope->rank())->first()
            ?? FacilityScope::OWN;
    }

    public function canRead(?int $facilityId): bool
    {
        if ($this->scope() === FacilityScope::ALL) {
            return true;
        }

        if ($facilityId === null) {
            return false;
        }

        return in_array($facilityId, $this->visibleFacilityIds(), true);
    }

    public function canWrite(?int $facilityId, bool $allowChildWrite = false): bool
    {
        if ($this->scope() === FacilityScope::ALL) {
            return true;
        }

        if ($facilityId === null) {
            return false;
        }

        if ($facilityId === $this->user->facility_id) {
            return true;
        }

        return $allowChildWrite
            && $this->scope()->allowsChildWrite()
            && $this->canRead($facilityId);
    }

    /**
     * @return array<int, int>
     */
    public function visibleFacilityIds(): array
    {
        $own = $this->user->facility_id;

        if ($own === null) {
            return [];
        }

        return match ($this->scope()) {
            FacilityScope::ALL => Facility::query()->pluck('id')->all(),
            FacilityScope::IFK, FacilityScope::OWN => [$own],
            FacilityScope::OWN_CHILD => [
                $own,
                ...Facility::query()->where('parent_id', $own)->pluck('id')->all(),
            ],
        };
    }
}
