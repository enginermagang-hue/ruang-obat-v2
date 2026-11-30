<?php

namespace App\Policies;

use App\Models\RkoLine;

/**
 * Policy RkoLine: modul permission "rko".
 */
class RkoLinePolicy extends BaseResourcePolicy
{
    protected string $module = 'rko';

    protected bool $facilityScoped = false;
}
