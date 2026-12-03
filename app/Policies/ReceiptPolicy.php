<?php

namespace App\Policies;

use App\Models\Receipt;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy Receipt: modul permission "receipt".
 */
class ReceiptPolicy extends BaseResourcePolicy
{
    protected string $module = 'receipt';

    protected bool $facilityScoped = true;

    public function verify(User $user, Model $model): bool
    {
        return $this->allows($user, 'verify') && $this->writable($user, $this->facilityOf($model))
            && (int) $model->getAttribute('created_by') !== (int) $user->getKey();
    }

    /**
     * Void penerimaan yang sudah diposting: wewenang verifikator, bukan pembuat.
     */
    public function void(User $user, Model $model): bool
    {
        return $this->allows($user, 'verify') && $this->writable($user, $this->facilityOf($model))
            && (int) $model->getAttribute('created_by') !== (int) $user->getKey();
    }

    /**
     * Hapus hanya draft milik pembuat sendiri (PRD §4.B legenda D).
     */
    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user, 'delete')
            && $model instanceof Receipt
            && $this->writable($user, $this->facilityOf($model))
            && (int) $model->getAttribute('created_by') === (int) $user->getKey();
    }
}
