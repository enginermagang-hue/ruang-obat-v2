<?php

namespace App\Policies;

use App\Models\Budget;

/**
 * Policy Budget: modul permission "budget".
 */
class BudgetPolicy extends BaseResourcePolicy
{
    protected string $module = 'budget';

    protected bool $facilityScoped = true;
}
