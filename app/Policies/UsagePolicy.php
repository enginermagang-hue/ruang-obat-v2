<?php

namespace App\Policies;

use App\Models\Usage;
use App\Models\User;
use App\Support\FacilityAccess;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy Usage: modul permission "usage".
 * Void dibatasi peran pengawas dan tidak mengubah/menghapus record asli.
 */
class UsagePolicy extends BaseResourcePolicy
{
    protected string $module = 'usage';

    protected bool $facilityScoped = true;

    public function void(User $user, Model $model): bool
    {
        if (! $this->allows($user, 'void') || ! $model instanceof Usage) {
            return false;
        }

        return (new FacilityAccess($user))->canWrite($model->facility_id, allowChildWrite: true);
    }
}
