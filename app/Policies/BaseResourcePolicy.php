<?php

namespace App\Policies;

use App\Enums\FacilityScope;
use App\Models\User;
use App\Support\FacilityAccess;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy generik: nama permission `<modul>.<aksi>` + isolasi fasilitas + SoD.
 * Policy per model hanya menetapkan nama modul dan apakah record punya facility_id.
 */
abstract class BaseResourcePolicy
{
    /**
     * Nama modul pada tabel permissions (contoh: purchase_order).
     */
    protected string $module = '';

    /**
     * Set false untuk master global atau baris anak (scope mengikuti header).
     */
    protected bool $facilityScoped = true;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'read');
    }

    public function view(User $user, Model $model): bool
    {
        return $this->allows($user, 'read') && $this->withinFacility($user, $model);
    }

    public function create(User $user): bool
    {
        if (! $this->allows($user, 'create')) {
            return false;
        }

        return ! $this->facilityScoped || $this->writable($user, $user->facility_id);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->allows($user, 'update') && $this->writable($user, $this->facilityOf($model));
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user, 'delete') && $this->writable($user, $this->facilityOf($model));
    }

    /**
     * SoD: pembuat tidak boleh menyetujui dokumen yang sama (PRD BR-05/BR-06).
     */
    public function approve(User $user, Model $model): bool
    {
        if (! $this->allows($user, 'approve') || ! $this->writable($user, $this->facilityOf($model))) {
            return false;
        }

        $creatorId = $model->getAttribute('created_by');

        return $creatorId === null || (int) $creatorId !== (int) $user->getKey();
    }

    protected function allows(User $user, string $ability): bool
    {
        return $this->module !== '' && $user->can("{$this->module}.{$ability}");
    }

    protected function withinFacility(User $user, Model $model): bool
    {
        if (! $this->facilityScoped) {
            return true;
        }

        return (new FacilityAccess($user))->canRead($this->facilityOf($model));
    }

    protected function writable(User $user, ?int $facilityId): bool
    {
        if (! $this->facilityScoped) {
            return true;
        }

        return (new FacilityAccess($user))->canWrite($facilityId);
    }

    protected function facilityOf(Model $model): ?int
    {
        $value = $model->getAttribute('facility_id');

        return $value === null ? null : (int) $value;
    }

    protected function scopeOf(User $user): FacilityScope
    {
        return (new FacilityAccess($user))->scope();
    }
}
