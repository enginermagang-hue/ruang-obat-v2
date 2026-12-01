<?php

use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function administrationUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

it('renders the user management page for the admin only', function () {
    $this->actingAs(administrationUser('admin@ruang-obat.test'))
        ->get('/pengguna')
        ->assertOk()
        ->assertSee('Manajemen pengguna')
        ->assertSee('Tambah pengguna');

    $this->actingAs(administrationUser('kepala.gudang@ruang-obat.test'))
        ->get('/pengguna')
        ->assertForbidden();
});

it('renders the audit list for admin and warehouse chief', function () {
    $this->actingAs(administrationUser('admin@ruang-obat.test'))
        ->get('/audit')
        ->assertOk()
        ->assertSee('Audit trail');

    $this->actingAs(administrationUser('kepala.gudang@ruang-obat.test'))
        ->get('/audit')
        ->assertOk()
        ->assertSee('Daftar audit');

    $this->actingAs(administrationUser('operator.pustu@ruang-obat.test'))
        ->get('/audit')
        ->assertForbidden();
});

it('shows audit detail with before and after payloads', function () {
    $log = AuditLog::query()->create([
        'user_id' => administrationUser('admin@ruang-obat.test')->id,
        'facility_id' => (int) Facility::query()->where('code', 'DINKES-01')->value('id'),
        'event_group' => 'MASTER',
        'event' => 'user.updated',
        'subject_type' => User::class,
        'subject_id' => administrationUser('operator.pustu@ruang-obat.test')->id,
        'doc_ref' => 'USR-001',
        'before_json' => ['name' => 'Lama'],
        'after_json' => ['name' => 'Baru'],
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'created_at' => now(),
    ]);

    $this->actingAs(administrationUser('admin@ruang-obat.test'))
        ->get('/audit/'.$log->id)
        ->assertOk()
        ->assertSee('Sebelum')
        ->assertSee('Sesudah')
        ->assertSee('Lama')
        ->assertSee('Baru');
});
