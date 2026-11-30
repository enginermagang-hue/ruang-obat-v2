<?php

namespace App\Policies;

use App\Models\ReceiptItem;

/**
 * Policy ReceiptItem: modul permission "receipt".
 */
class ReceiptItemPolicy extends BaseResourcePolicy
{
    protected string $module = 'receipt';

    protected bool $facilityScoped = false;
}
