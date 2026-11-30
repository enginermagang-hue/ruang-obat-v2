<?php

namespace App\Policies;

use App\Models\ForecastDataset;

/**
 * Policy ForecastDataset: modul permission "forecast".
 */
class ForecastDatasetPolicy extends BaseResourcePolicy
{
    protected string $module = 'forecast';

    protected bool $facilityScoped = true;
}
