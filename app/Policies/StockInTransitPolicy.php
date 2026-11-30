<?php

namespace App\Policies;

use App\Models\StockInTransit;
use App\Models\User;
use App\Support\FacilityAccess;
use Illuminate\Database\Eloquent\Model;

/**
 * In-Transit: gudang pengirim & penerima sama-sama boleh membaca (aging alert),
 * tetapi penulisan hanya di sisi pengirim. Scope mengikuti from/to_facility_id.
 */
class StockInTransitPolicy extends BaseResourcePolicy
{
    protected string $module = 'distribution';

    protected bool $facilityScoped = false;

    public function view(User $user, Model $model): bool
    {
        if (! $this->allows($user, 'read') || ! $model instanceof StockInTransit) {
            return false;
        }

        $access = new FacilityAccess($user);

        return $access->canRead($model->from_facility_id) || $access->canRead($model->to_facility_id);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, Model $model): bool
    {
        return $this->allows($user, 'update') && $model instanceof StockInTransit
            && (new FacilityAccess($user))->canWrite($model->from_facility_id, allowChildWrite: true);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user, 'delete') && $model instanceof StockInTransit
            && (new FacilityAccess($user))->canWrite($model->from_facility_id, allowChildWrite: true);
    }
}
