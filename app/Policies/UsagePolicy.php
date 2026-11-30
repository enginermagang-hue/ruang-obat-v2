<?php

namespace App\Policies;

use App\Models\Usage;

/**
 * Policy Usage: modul permission "usage".
 */
class UsagePolicy extends BaseResourcePolicy
{
    protected string $module = 'usage';

    protected bool $facilityScoped = true;
}
