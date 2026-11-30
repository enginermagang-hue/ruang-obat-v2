<?php

namespace App\Policies;

use App\Models\FundSource;

/**
 * Policy FundSource: modul permission "fund_source".
 */
class FundSourcePolicy extends BaseResourcePolicy
{
    protected string $module = 'fund_source';

    protected bool $facilityScoped = false;
}
