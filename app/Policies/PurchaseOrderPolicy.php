<?php

namespace App\Policies;

use App\Models\PurchaseOrder;

/**
 * Policy PurchaseOrder: modul permission "purchase_order".
 */
class PurchaseOrderPolicy extends BaseResourcePolicy
{
    protected string $module = 'purchase_order';

    protected bool $facilityScoped = true;
}
