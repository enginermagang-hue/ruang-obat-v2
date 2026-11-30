<?php

namespace App\Policies;

use App\Models\BastDiscrepancy;

/**
 * Policy BastDiscrepancy: modul permission "bast".
 */
class BastDiscrepancyPolicy extends BaseResourcePolicy
{
    protected string $module = 'bast';

    protected bool $facilityScoped = false;
}
