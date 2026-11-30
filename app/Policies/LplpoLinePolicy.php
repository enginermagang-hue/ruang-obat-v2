<?php

namespace App\Policies;

use App\Models\LplpoLine;

/**
 * Policy LplpoLine: modul permission "lplpo".
 */
class LplpoLinePolicy extends BaseResourcePolicy
{
    protected string $module = 'lplpo';

    protected bool $facilityScoped = false;
}
