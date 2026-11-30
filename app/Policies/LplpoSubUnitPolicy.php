<?php

namespace App\Policies;

use App\Models\LplpoSubUnit;

/**
 * Policy LplpoSubUnit: modul permission "lplpo".
 */
class LplpoSubUnitPolicy extends BaseResourcePolicy
{
    protected string $module = 'lplpo';

    protected bool $facilityScoped = false;
}
