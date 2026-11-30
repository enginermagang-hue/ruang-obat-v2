<?php

namespace App\Policies;

use App\Models\Destruction;

/**
 * Policy Destruction: modul permission "destruction".
 */
class DestructionPolicy extends BaseResourcePolicy
{
    protected string $module = 'destruction';

    protected bool $facilityScoped = true;
}
