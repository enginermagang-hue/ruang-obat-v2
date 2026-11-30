<?php

namespace App\Policies;

use App\Models\StockLot;

/**
 * Policy StockLot: modul permission "stock".
 */
class StockLotPolicy extends BaseResourcePolicy
{
    protected string $module = 'stock';

    protected bool $facilityScoped = true;
}
