<?php

namespace App\Policies;

use App\Models\StockLedger;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy StockLedger: modul permission "stock_ledger".
 */
class StockLedgerPolicy extends BaseResourcePolicy
{
    protected string $module = 'stock_ledger';

    protected bool $facilityScoped = true;

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }
}
