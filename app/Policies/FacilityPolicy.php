<?php

namespace App\Policies;

use App\Models\Facility;
use App\Models\User;
use App\Support\FacilityAccess;
use Illuminate\Database\Eloquent\Model;

/**
 * Fasilitas: Admin penuh; peran lain hanya membaca dirinya (dan anak untuk OWN_CHILD).
 */
class FacilityPolicy extends BaseResourcePolicy
{
    protected string $module = 'facility';

    protected bool $facilityScoped = false;

    public function view(User $user, Model $model): bool
    {
        if (! $this->allows($user, 'read') || ! $model instanceof Facility) {
            return false;
        }

        return (new FacilityAccess($user))->canRead((int) $model->getKey());
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, Model $model): bool
    {
        return $this->allows($user, 'update') && $model instanceof Facility
            && (new FacilityAccess($user))->canWrite((int) $model->getKey());
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user, 'delete') && $model instanceof Facility
            && (new FacilityAccess($user))->canWrite((int) $model->getKey());
    }

    public function approve(User $user, Model $model): bool
    {
        return false;
    }
}
