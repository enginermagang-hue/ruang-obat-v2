<?php

namespace App\Policies;

use App\Models\DrugPackaging;

/**
 * Policy DrugPackaging: modul permission "drug".
 */
class DrugPackagingPolicy extends BaseResourcePolicy
{
    protected string $module = 'drug';

    protected bool $facilityScoped = false;
}
