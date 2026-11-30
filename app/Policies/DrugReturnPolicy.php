<?php

namespace App\Policies;

use App\Models\DrugReturn;

/**
 * Policy DrugReturn: modul permission "return".
 */
class DrugReturnPolicy extends BaseResourcePolicy
{
    protected string $module = 'return';

    protected bool $facilityScoped = true;
}
