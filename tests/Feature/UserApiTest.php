<?php

use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function adminUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

it('lets only the admin manage users', function () {
    Sanctum::actingAs(adminUser('admin@ruang-obat.test'));

    $this->getJson('/api/v1/users')->assertOk()->assertJsonStructure(['data', 'meta']);

    Sanctum::actingAs(adminUser('kepala.gudang@ruang-obat.test'));

    $this->getJson('/api/v1/users')->assertForbidden();
});

it('creates a user with roles and writes an audit entry', function () {
    Sanctum::actingAs(adminUser('admin@ruang-obat.test'));

    $response = $this->postJson('/api/v1/users', [
        'name' => 'Operator Baru',
        'email' => 'operator.baru@ruang-obat.test',
        'password' => 'rahasia123',
        'facility_id' => (int) Facility::query()->where('code', 'PKM-01')->value('id'),
        'status' => 'active',
        'risk_role' => 'OPERATOR',
        'is_whitelisted' => true,
        'roles' => ['operator_pkm'],
    ])->assertCreated()
        ->assertJsonPath('data.email', 'operator.baru@ruang-obat.test');

    $user = User::query()->where('email', 'operator.baru@ruang-obat.test')->firstOrFail();

    expect($user->hasRole('operator_pkm'))->toBeTrue()
        ->and($user->is_whitelisted)->toBeTrue();

    $this->assertDatabaseHas('audit_logs', ['event' => 'user.created']);
    expect($response->json('data.roles'))->toContain('operator_pkm');
});

it('updates a user without changing the password when it is blank', function () {
    Sanctum::actingAs(adminUser('admin@ruang-obat.test'));

    $user = User::query()->where('email', 'operator.pkm@ruang-obat.test')->firstOrFail();
    $oldPassword = $user->password;

    $this->putJson("/api/v1/users/{$user->id}", [
        'name' => 'Operator PKM Diubah',
        'email' => $user->email,
        'password' => '',
        'facility_id' => $user->facility_id,
        'status' => 'suspended',
        'risk_role' => 'OPERATOR',
        'roles' => ['operator_pkm', 'apoteker_pj'],
    ])->assertOk()
        ->assertJsonPath('data.name', 'Operator PKM Diubah');

    $user->refresh();

    expect($user->status)->toBe('suspended')
        ->and($user->password)->toBe($oldPassword)
        ->and($user->hasRole('apoteker_pj'))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', ['event' => 'user.updated']);
});

it('prevents deleting your own account but allows soft deleting others', function () {
    Sanctum::actingAs(adminUser('admin@ruang-obat.test'));

    $self = adminUser('admin@ruang-obat.test');

    $this->deleteJson("/api/v1/users/{$self->id}")->assertStatus(422);

    $other = User::query()->where('email', 'operator.pustu@ruang-obat.test')->firstOrFail();

    $this->deleteJson("/api/v1/users/{$other->id}")->assertOk();

    $this->assertSoftDeleted('users', ['id' => $other->id]);
    $this->assertDatabaseHas('audit_logs', ['event' => 'user.deleted']);
});
