<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Audit trail hanya bisa dibaca; tidak ada create/update/delete lewat aplikasi.
 */
class AuditLogPolicy extends BaseResourcePolicy
{
    protected string $module = 'audit_trail';

    protected bool $facilityScoped = true;

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }

    public function approve(User $user, Model $model): bool
    {
        return false;
    }

    public function view(User $user, Model $model): bool
    {
        if (! $this->allows($user, 'read') || ! $model instanceof AuditLog) {
            return false;
        }

        // Log auth (gagal login) tidak punya facility_id; hanya scope ALL yang boleh.
        return $this->withinFacility($user, $model);
    }
}
