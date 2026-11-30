<?php

namespace App\Policies;

use App\Models\DistributionItem;

/**
 * Policy DistributionItem: modul permission "distribution".
 */
class DistributionItemPolicy extends BaseResourcePolicy
{
    protected string $module = 'distribution';

    protected bool $facilityScoped = false;
}
