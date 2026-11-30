<?php

namespace App\Policies;

use App\Models\QuarantineLot;

/**
 * Policy QuarantineLot: modul permission "opname".
 */
class QuarantineLotPolicy extends BaseResourcePolicy
{
    protected string $module = 'opname';

    protected bool $facilityScoped = true;
}
