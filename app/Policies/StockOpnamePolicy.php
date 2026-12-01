<?php

namespace App\Policies;

use App\Models\StockOpname;
use App\Models\User;
use App\Support\FacilityAccess;
use Illuminate\Database\Eloquent\Model;

/**
 * Opname berjenjang: Pustu diajukan → disetujui PKM (OWN_CHILD boleh menulis ke anak).
 * Pembuat tidak boleh menyetujui dokumennya sendiri (BR-06).
 */
class StockOpnamePolicy extends BaseResourcePolicy
{
    protected string $module = 'opname';

    protected bool $facilityScoped = false;

    public function view(User $user, Model $model): bool
    {
        return $this->allows($user, 'read') && $model instanceof StockOpname
            && (new FacilityAccess($user))->canRead($model->facility_id);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, Model $model): bool
    {
        return $this->allows($user, 'update') && $model instanceof StockOpname
            && $model->status === 'draft'
            && (int) $model->created_by === (int) $user->getKey()
            && (new FacilityAccess($user))->canWrite($model->facility_id);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user, 'delete') && $model instanceof StockOpname
            && $model->status === 'draft'
            && (int) $model->created_by === (int) $user->getKey()
            && (new FacilityAccess($user))->canWrite($model->facility_id);
    }

    public function approve(User $user, Model $model): bool
    {
        if (! $this->allows($user, 'approve') || ! $model instanceof StockOpname) {
            return false;
        }

        if ((int) $model->created_by === (int) $user->getKey()) {
            return false;
        }

        return (new FacilityAccess($user))->canWrite($model->facility_id, allowChildWrite: true);
    }
}
