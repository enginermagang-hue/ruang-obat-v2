<?php

namespace App\Policies;

use App\Models\DocumentSequence;

/**
 * Policy DocumentSequence: modul permission "report".
 */
class DocumentSequencePolicy extends BaseResourcePolicy
{
    protected string $module = 'report';

    protected bool $facilityScoped = true;
}
