<?php

namespace App\Policies;

use App\Models\PustuDraftNeed;

/**
 * Policy PustuDraftNeed: modul permission "pustu_draft".
 */
class PustuDraftNeedPolicy extends BaseResourcePolicy
{
    protected string $module = 'pustu_draft';

    protected bool $facilityScoped = true;
}
