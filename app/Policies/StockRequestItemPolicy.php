<?php

namespace App\Policies;

use App\Models\StockRequestItem;

/**
 * Policy StockRequestItem: modul permission "stock_request".
 */
class StockRequestItemPolicy extends BaseResourcePolicy
{
    protected string $module = 'stock_request';

    protected bool $facilityScoped = false;
}
