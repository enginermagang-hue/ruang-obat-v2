<?php

namespace App\Policies;

use App\Models\Supplier;

/**
 * Policy Supplier: modul permission "supplier".
 */
class SupplierPolicy extends BaseResourcePolicy
{
    protected string $module = 'supplier';

    protected bool $facilityScoped = false;
}
