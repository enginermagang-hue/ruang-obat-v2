<?php

namespace App\Policies;

use App\Models\StockRequest;
use App\Models\User;
use App\Support\FacilityAccess;
use Illuminate\Database\Eloquent\Model;

/**
 * Permintaan: pembuat di fasilitas peminta, penyetuju di fasilitas induk
 * (OWN_CHILD boleh menulis ke anak untuk alur ini).
 */
class StockRequestPolicy extends BaseResourcePolicy
{
    protected string $module = 'stock_request';

    protected bool $facilityScoped = false;

    public function view(User $user, Model $model): bool
    {
        if (! $this->allows($user, 'read') || ! $model instanceof StockRequest) {
            return false;
        }

        $access = new FacilityAccess($user);

        return $access->canRead($model->facility_id) || $access->canRead($model->parent_facility_id);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, Model $model): bool
    {
        return $this->allows($user, 'update') && $model instanceof StockRequest
            && (new FacilityAccess($user))->canWrite($model->facility_id)
            && (int) $model->created_by === (int) $user->getKey();
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user, 'delete') && $model instanceof StockRequest
            && (new FacilityAccess($user))->canWrite($model->facility_id)
            && (int) $model->created_by === (int) $user->getKey();
    }

    public function approve(User $user, Model $model): bool
    {
        if (! $this->allows($user, 'approve') || ! $model instanceof StockRequest) {
            return false;
        }

        if ((int) $model->created_by === (int) $user->getKey()) {
            return false;
        }

        return (new FacilityAccess($user))->canWrite($model->parent_facility_id, allowChildWrite: true);
    }
}
