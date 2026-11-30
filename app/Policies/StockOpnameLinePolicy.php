<?php

namespace App\Policies;

use App\Models\StockOpnameLine;

/**
 * Policy StockOpnameLine: modul permission "opname".
 */
class StockOpnameLinePolicy extends BaseResourcePolicy
{
    protected string $module = 'opname';

    protected bool $facilityScoped = false;
}
