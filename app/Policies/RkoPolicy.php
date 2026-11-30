<?php

namespace App\Policies;

use App\Models\Rko;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy Rko: modul permission "rko".
 */
class RkoPolicy extends BaseResourcePolicy
{
    protected string $module = 'rko';

    protected bool $facilityScoped = true;

    public function submit(User $user, Model $model): bool
    {
        return $this->allows($user, 'submit') && $this->writable($user, $this->facilityOf($model));
    }

    public function verify(User $user, Model $model): bool
    {
        return $this->allows($user, 'verify') && $this->writable($user, $this->facilityOf($model))
            && (int) $model->getAttribute('created_by') !== (int) $user->getKey();
    }
}
