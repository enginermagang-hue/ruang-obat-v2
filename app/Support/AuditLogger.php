<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Menulis audit trail (FR-04): who/when/IP/doc-ref/before-after, retensi 5 tahun.
 */
final class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function write(
        string $eventGroup,
        string $event,
        Model $subject,
        ?array $before = null,
        ?array $after = null,
        ?string $docRef = null,
        ?User $actor = null,
    ): void {
        $user = $actor ?? auth()->user();
        $request = request();

        $facilityId = $subject->getAttribute('facility_id') ?? $user?->facility_id;

        DB::table('audit_logs')->insert([
            'user_id' => $user?->getKey(),
            'facility_id' => $facilityId,
            'event_group' => $eventGroup,
            'event' => $event,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'doc_ref' => $docRef,
            'before_json' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
            'after_json' => $after === null ? null : json_encode($after, JSON_THROW_ON_ERROR),
            'ip_address' => (string) $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'created_at' => now(),
        ]);
    }
}
