<?php

namespace App\Policies;

use App\Models\Distribution;
use App\Models\User;
use App\Support\FacilityAccess;
use Illuminate\Database\Eloquent\Model;

/**
 * Distribusi memakai from_facility_id/to_facility_id, bukan facility_id.
 * OWN_CHILD boleh menulis ke fasilitas anak (satu-satunya alur yang diizinkan PRD §4.1).
 */
class DistributionPolicy extends BaseResourcePolicy
{
    protected string $module = 'distribution';

    protected bool $facilityScoped = false;

    public function view(User $user, Model $model): bool
    {
        if (! $this->allows($user, 'read') || ! $model instanceof Distribution) {
            return false;
        }

        $access = new FacilityAccess($user);

        return $access->canRead($model->from_facility_id) || $access->canRead($model->to_facility_id);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create')
            && (new FacilityAccess($user))->canWrite($user->facility_id);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->allows($user, 'update') && $model instanceof Distribution
            && (new FacilityAccess($user))->canWrite($model->from_facility_id, allowChildWrite: true);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user, 'delete') && $model instanceof Distribution
            && (new FacilityAccess($user))->canWrite($model->from_facility_id, allowChildWrite: true);
    }

    public function approve(User $user, Model $model): bool
    {
        if (! $this->allows($user, 'approve') || ! $model instanceof Distribution) {
            return false;
        }

        $issuedBy = $model->getAttribute('issued_by');

        return (new FacilityAccess($user))->canWrite($model->from_facility_id, allowChildWrite: true)
            && ($issuedBy === null || (int) $issuedBy !== (int) $user->getKey());
    }
}
