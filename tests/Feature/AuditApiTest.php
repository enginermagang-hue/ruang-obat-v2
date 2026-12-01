<?php

use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function auditUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function auditLogAt(?string $facilityCode, string $event = 'user.updated'): AuditLog
{
    return AuditLog::query()->create([
        'user_id' => auditUser('admin@ruang-obat.test')->id,
        'facility_id' => $facilityCode === null ? null : (int) Facility::query()->where('code', $facilityCode)->value('id'),
        'event_group' => 'MASTER',
        'event' => $event,
        'subject_type' => User::class,
        'subject_id' => auditUser('operator.pustu@ruang-obat.test')->id,
        'doc_ref' => 'USR-001',
        'before_json' => ['name' => 'Lama'],
        'after_json' => ['name' => 'Baru'],
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'created_at' => now(),
    ]);
}

it('shows all audit rows to the admin and filters by group', function () {
    auditLogAt(null, 'login.success');
    auditLogAt('DINKES-01', 'user.updated');

    Sanctum::actingAs(auditUser('admin@ruang-obat.test'));

    $this->getJson('/api/v1/audit-logs')->assertOk()->assertJsonCount(2, 'data');

    $this->getJson('/api/v1/audit-logs?event_group=MASTER&event=user.updated')
        ->assertOk()
        ->assertJsonPath('data.0.event', 'user.updated');
});

it('limits audit rows to the facility scope of the warehouse chief', function () {
    auditLogAt(null, 'login.success');
    auditLogAt('DINKES-01', 'user.updated');
    auditLogAt('PKM-01', 'user.updated');

    Sanctum::actingAs(auditUser('kepala.gudang@ruang-obat.test'));

    $this->getJson('/api/v1/audit-logs')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.facility_id', fn ($id): bool => $id !== null);
});

it('forbids audit access to roles without the permission', function () {
    Sanctum::actingAs(auditUser('operator.pustu@ruang-obat.test'));

    $this->getJson('/api/v1/audit-logs')->assertForbidden();
});

it('serves audit detail with before and after payloads', function () {
    $log = auditLogAt('DINKES-01');

    Sanctum::actingAs(auditUser('admin@ruang-obat.test'));

    $this->getJson("/api/v1/audit-logs/{$log->id}")
        ->assertOk()
        ->assertJsonPath('data.event', 'user.updated')
        ->assertJsonPath('data.before_json.name', 'Lama')
        ->assertJsonPath('data.after_json.name', 'Baru');

    Sanctum::actingAs(auditUser('kepala.gudang@ruang-obat.test'));

    $this->getJson("/api/v1/audit-logs/{$log->id}")->assertOk();

    $foreign = auditLogAt('PKM-01');

    $this->getJson("/api/v1/audit-logs/{$foreign->id}")->assertForbidden();
});
