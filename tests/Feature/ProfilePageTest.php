<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function profileUser(string $email = 'operator.pustu@ruang-obat.test'): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

it('renders the profile page for any authenticated user', function () {
    $this->actingAs(profileUser())
        ->get('/profil')
        ->assertOk()
        ->assertSee('Profil saya')
        ->assertSee('Informasi pribadi')
        ->assertSee('Detail akun');
});

it('guests cannot reach the profile page', function () {
    $this->get('/profil')->assertRedirect('/login');
});

it('updates personal information and writes an audit entry', function () {
    $user = profileUser();

    $this->actingAs($user)
        ->putJson('/profil', [
            'name' => 'Nama Baru',
            'email' => 'baru@ruang-obat.test',
            'phone' => '0812-1111-2222',
            'job_title' => 'Apoteker',
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Nama Baru')
        ->assertJsonPath('data.phone', '0812-1111-2222');

    $user->refresh();

    expect($user->name)->toBe('Nama Baru')
        ->and($user->email)->toBe('baru@ruang-obat.test')
        ->and($user->job_title)->toBe('Apoteker');

    $this->assertDatabaseHas('audit_logs', [
        'event' => 'user.profile_updated',
        'subject_id' => $user->id,
    ]);
});

it('rejects an email already used by another user', function () {
    $this->actingAs(profileUser())
        ->putJson('/profil', [
            'name' => 'Duplikat',
            'email' => 'admin@ruang-obat.test',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');
});

it('uploads an avatar to the private disk', function () {
    Storage::fake('local');
    $user = profileUser();

    $this->actingAs($user)
        ->postJson('/profil/avatar', [
            'avatar' => UploadedFile::fake()->image('me.jpg', 200, 200),
        ])
        ->assertOk();

    $user->refresh();

    expect($user->avatar_path)->not->toBeNull();
    Storage::disk('local')->assertExists($user->avatar_path);

    $this->actingAs($user)
        ->get('/profil/avatar')
        ->assertOk();
});

it('replaces the previous avatar file on a new upload', function () {
    Storage::fake('local');
    $user = profileUser();

    $this->actingAs($user)->postJson('/profil/avatar', [
        'avatar' => UploadedFile::fake()->image('first.jpg'),
    ])->assertOk();
    $first = $user->refresh()->avatar_path;

    $this->actingAs($user)->postJson('/profil/avatar', [
        'avatar' => UploadedFile::fake()->image('second.png'),
    ])->assertOk();

    expect($user->refresh()->avatar_path)->not->toBe($first);
    Storage::disk('local')->assertMissing($first);
});

it('removes the avatar', function () {
    Storage::fake('local');
    $user = profileUser();

    $this->actingAs($user)->postJson('/profil/avatar', [
        'avatar' => UploadedFile::fake()->image('me.jpg'),
    ])->assertOk();
    $path = $user->refresh()->avatar_path;

    $this->actingAs($user)->deleteJson('/profil/avatar')->assertOk();

    expect($user->refresh()->avatar_path)->toBeNull();
    Storage::disk('local')->assertMissing($path);
});
