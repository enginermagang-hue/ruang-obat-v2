<?php

namespace App\Policies;

use App\Models\PurchaseOrderItem;

/**
 * Policy PurchaseOrderItem: modul permission "purchase_order".
 */
class PurchaseOrderItemPolicy extends BaseResourcePolicy
{
    protected string $module = 'purchase_order';

    protected bool $facilityScoped = false;
}
