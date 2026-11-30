<?php

namespace App\Policies;

use App\Models\ForecastTrainLog;

/**
 * Policy ForecastTrainLog: modul permission "forecast".
 */
class ForecastTrainLogPolicy extends BaseResourcePolicy
{
    protected string $module = 'forecast';

    protected bool $facilityScoped = false;
}
