<?php

namespace App\Policies;

use App\Models\ForecastModel;
use App\Models\User;
use App\Support\FacilityAccess;
use Illuminate\Database\Eloquent\Model;

/**
 * Prediksi: baca untuk semua peran terkait; training hanya peran berwenang
 * (Admin Dinas, Kepala Gudang, Apoteker PJ) dan hanya pada fasilitasnya.
 */
class ForecastModelPolicy extends BaseResourcePolicy
{
    protected string $module = 'forecast';

    protected bool $facilityScoped = false;

    public function view(User $user, Model $model): bool
    {
        return $this->allows($user, 'read') && $model instanceof ForecastModel
            && (new FacilityAccess($user))->canRead($model->facility_id);
    }

    public function create(User $user): bool
    {
        return $user->can('forecast.train');
    }

    public function update(User $user, Model $model): bool
    {
        return $user->can('forecast.train') && $model instanceof ForecastModel
            && (new FacilityAccess($user))->canWrite($model->facility_id);
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }

    public function approve(User $user, Model $model): bool
    {
        return false;
    }
}
