<?php

namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy PurchaseOrder: modul permission "purchase_order".
 */
class PurchaseOrderPolicy extends BaseResourcePolicy
{
    protected string $module = 'purchase_order';

    protected bool $facilityScoped = true;

    /**
     * Hapus hanya draft milik pembuat sendiri (PRD §4.B legenda D).
     */
    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user, 'delete')
            && $model instanceof PurchaseOrder
            && $this->writable($user, $this->facilityOf($model))
            && (int) $model->getAttribute('created_by') === (int) $user->getKey();
    }
}
