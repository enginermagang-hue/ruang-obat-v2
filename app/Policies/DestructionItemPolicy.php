<?php

namespace App\Policies;

use App\Models\DestructionItem;

/**
 * Policy DestructionItem: modul permission "destruction".
 */
class DestructionItemPolicy extends BaseResourcePolicy
{
    protected string $module = 'destruction';

    protected bool $facilityScoped = false;
}
