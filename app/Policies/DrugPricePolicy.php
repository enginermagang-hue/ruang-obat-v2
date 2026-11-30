<?php

namespace App\Policies;

use App\Models\DrugPrice;

/**
 * Policy DrugPrice: modul permission "drug".
 */
class DrugPricePolicy extends BaseResourcePolicy
{
    protected string $module = 'drug';

    protected bool $facilityScoped = false;
}
