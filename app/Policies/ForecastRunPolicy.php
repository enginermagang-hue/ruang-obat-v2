<?php

namespace App\Policies;

use App\Models\ForecastRun;

/**
 * Policy ForecastRun: modul permission "forecast".
 */
class ForecastRunPolicy extends BaseResourcePolicy
{
    protected string $module = 'forecast';

    protected bool $facilityScoped = true;
}
