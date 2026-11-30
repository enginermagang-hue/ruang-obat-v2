<?php

namespace App\Policies;

use App\Models\LplpoReport;
use App\Models\User;
use App\Support\FacilityAccess;
use Illuminate\Database\Eloquent\Model;

/**
 * LPLPO: Pustu diajukan, PKM mengonsolidasi (OWN_CHILD) dan menyetujui sub-unit.
 * Pembuat tidak boleh menyetujui dokumennya sendiri.
 */
class LplpoReportPolicy extends BaseResourcePolicy
{
    protected string $module = 'lplpo';

    protected bool $facilityScoped = false;

    public function view(User $user, Model $model): bool
    {
        return $this->allows($user, 'read') && $model instanceof LplpoReport
            && (new FacilityAccess($user))->canRead($model->facility_id);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, Model $model): bool
    {
        return $this->allows($user, 'update') && $model instanceof LplpoReport
            && (new FacilityAccess($user))->canWrite($model->facility_id);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user, 'delete') && $model instanceof LplpoReport
            && (new FacilityAccess($user))->canWrite($model->facility_id);
    }

    public function approve(User $user, Model $model): bool
    {
        if (! $this->allows($user, 'approve') || ! $model instanceof LplpoReport) {
            return false;
        }

        if ((int) $model->generated_by === (int) $user->getKey()) {
            return false;
        }

        return (new FacilityAccess($user))->canWrite($model->facility_id, allowChildWrite: true);
    }
}
