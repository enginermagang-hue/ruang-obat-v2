<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy User: modul permission "user".
 */
class UserPolicy extends BaseResourcePolicy
{
    protected string $module = 'user';

    protected bool $facilityScoped = true;

    public function whitelist(User $user, Model $model): bool
    {
        return $this->allows($user, 'whitelist');
    }
}
