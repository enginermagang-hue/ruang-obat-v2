<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\FacilityAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Penentu penerima notifikasi dan pengirim `AppNotification`.
 *
 * Approver ditentukan berbasis *permission* (bukan nama peran) — sama dengan
 * cara `DashboardSummary::approvals()` menghitung antrean approval — lalu
 * disaring dengan isolasi fasilitas. Pembuat dokumen tidak pernah menjadi
 * penerima notifikasinya sendiri (SoD).
 */
final class NotificationDispatcher
{
    /**
     * Kirim ke seluruh pengguna yang memiliki `$permission` dan berhak menulis
     * pada fasilitas dokumen. Mengembalikan jumlah penerima.
     *
     * @param  array<string, string|int>  $params
     */
    public function notifyApprovers(
        Model $subject,
        string $permission,
        int $facilityId,
        string $titleKey,
        string $bodyKey,
        array $params = [],
        ?string $url = null,
        ?int $excludeUserId = null,
    ): int {
        $candidates = User::query()
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->permission($permission)
            ->get();

        $recipients = $candidates->filter(fn (User $user): bool => (new FacilityAccess($user))->canWrite($facilityId)
            && (int) $user->getKey() !== (int) $excludeUserId);

        foreach ($recipients as $user) {
            $user->notify(new AppNotification(
                'approval',
                $titleKey,
                $bodyKey,
                $params,
                $url,
                'info',
                $subject->getMorphClass(),
                (int) $subject->getKey(),
            ));
        }

        return $recipients->count();
    }

    /**
     * Kirim notifikasi hasil (keputusan) ke satu pengguna, mis. pembuat dokumen.
     *
     * @param  array<string, string|int>  $params
     */
    public function notifyUser(
        int $userId,
        string $titleKey,
        string $bodyKey,
        array $params = [],
        ?string $url = null,
        string $level = 'info',
        string $category = 'approval',
        ?Model $subject = null,
    ): void {
        $user = User::query()->where('status', 'active')->find($userId);

        if ($user === null) {
            return;
        }

        $user->notify(new AppNotification(
            $category,
            $titleKey,
            $bodyKey,
            $params,
            $url,
            $level,
            $subject?->getMorphClass(),
            $subject === null ? null : (int) $subject->getKey(),
        ));
    }

    /**
     * Kirim alert ke pengguna aktif pada fasilitas tertentu yang memiliki
     * `$permission` (mis. alert near-ED ke pemegang `stock.read`).
     *
     * @param  array<int, int>  $facilityIds
     * @param  array<string, string|int>  $params
     */
    public function notifyFacilityAudience(
        array $facilityIds,
        string $permission,
        string $category,
        string $titleKey,
        string $bodyKey,
        array $params = [],
        ?string $url = null,
        string $level = 'warning',
        ?Model $subject = null,
    ): int {
        if ($facilityIds === []) {
            return 0;
        }

        $recipients = User::query()
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->whereIn('facility_id', $facilityIds)
            ->permission($permission)
            ->get();

        $sent = 0;

        foreach ($recipients as $user) {
            $user->notify(new AppNotification(
                $category,
                $titleKey,
                $bodyKey,
                $params,
                $url,
                $level,
                $subject?->getMorphClass(),
                $subject === null ? null : (int) $subject->getKey(),
            ));
            $sent++;
        }

        return $sent;
    }

    /**
     * Cegah duplikasi alert harian untuk subject + kategori yang sama.
     * Memakai LIKE potabel di kolom `data` (SQLite & MySQL sama-sama mendukung)
     * tanpa bergantung pada fungsi JSON vendor-specific.
     */
    public function alreadyNotifiedToday(Model $subject, string $category): bool
    {
        // `data` disimpan sebagai JSON: backslash pada FQCN ter-escape (`App\\Models\\...`).
        // Pakai json_encode agar pola LIKE cocok persis dengan bentuk tersimpan.
        $needleParts = [
            '"category":'.json_encode($category),
            '"subject_type":'.json_encode($subject->getMorphClass()),
            '"subject_id":'.(int) $subject->getKey(),
        ];

        $query = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->whereDate('created_at', now()->toDateString());

        foreach ($needleParts as $part) {
            $query->where('data', 'like', '%'.$part.'%');
        }

        return $query->exists();
    }
}
