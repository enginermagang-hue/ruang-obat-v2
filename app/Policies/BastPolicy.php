<?php

namespace App\Policies;

use App\Models\Bast;
use App\Models\User;
use App\Support\FacilityAccess;
use Illuminate\Database\Eloquent\Model;

/**
 * BAST tidak punya facility_id; scope mengikuti distribusi induknya.
 */
class BastPolicy extends BaseResourcePolicy
{
    protected string $module = 'bast';

    protected bool $facilityScoped = false;

    public function view(User $user, Model $model): bool
    {
        if (! $this->allows($user, 'read') || ! $model instanceof Bast) {
            return false;
        }

        $access = new FacilityAccess($user);

        return $access->canRead($model->distribution?->from_facility_id)
            || $access->canRead($model->distribution?->to_facility_id);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->allows($user, 'update') && $this->ownsDistributingFacility($user, $model, write: true);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user, 'delete') && $this->ownsDistributingFacility($user, $model, write: true);
    }

    public function approve(User $user, Model $model): bool
    {
        return $this->allows($user, 'approve') && $this->ownsDistributingFacility($user, $model, write: true);
    }

    private function ownsDistributingFacility(User $user, Model $model, bool $write): bool
    {
        if (! $model instanceof Bast) {
            return false;
        }

        $fromFacilityId = $model->distribution?->from_facility_id;

        if ($fromFacilityId === null) {
            return false;
        }

        $access = new FacilityAccess($user);

        return $write
            ? $access->canWrite($fromFacilityId, allowChildWrite: true)
            : $access->canRead($fromFacilityId);
    }
}
