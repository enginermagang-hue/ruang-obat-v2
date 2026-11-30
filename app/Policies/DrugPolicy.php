<?php

namespace App\Policies;

use App\Models\Drug;

/**
 * Policy Drug: modul permission "drug".
 */
class DrugPolicy extends BaseResourcePolicy
{
    protected string $module = 'drug';

    protected bool $facilityScoped = false;
}
