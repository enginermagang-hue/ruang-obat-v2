<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function settingsUser(string $email = 'admin@ruang-obat.test'): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

it('renders the settings page', function () {
    $this->actingAs(settingsUser())
        ->get('/pengaturan')
        ->assertOk()
        ->assertSee('Ubah kata sandi')
        ->assertSee('Autentikasi dua faktor')
        ->assertSee('Sesi & perangkat')
        ->assertSee('Notifikasi')
        ->assertSee('Tampilan');
});

it('binds notification switches to the alpine state so changes are submitted', function () {
    $html = $this->actingAs(settingsUser())->get('/pengaturan')->getContent();

    foreach (['notify_near_ed', 'notify_in_transit', 'notify_approval', 'notify_email'] as $key) {
        expect($html)->toMatch('/<input[^>]*name="'.$key.'"[^>]*x-model="notifications.'.$key.'"/s');
    }
});

it('guests cannot reach the settings page', function () {
    $this->get('/pengaturan')->assertRedirect('/login');
});

it('stores notification preferences in the json column', function () {
    $user = settingsUser();

    $this->actingAs($user)
        ->putJson('/pengaturan/notifikasi', [
            'notify_near_ed' => false,
            'notify_in_transit' => true,
            'notify_approval' => false,
            'notify_email' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.notify_near_ed', false)
        ->assertJsonPath('data.notify_email', true);

    $user->refresh();

    expect($user->preference('notify_near_ed'))->toBeFalse()
        ->and($user->preference('notify_approval'))->toBeFalse()
        ->and($user->preference('notify_email'))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'event' => 'user.notifications_updated',
        'subject_id' => $user->id,
    ]);
});

it('stores appearance preferences and keeps other keys', function () {
    $user = settingsUser();
    $user->setPreferences(['notify_email' => true]);

    $this->actingAs($user)
        ->putJson('/pengaturan/tampilan', [
            'rows_per_page' => 50,
            'table_density' => 'compact',
            'reduce_motion' => true,
            'content_width' => 'fullwidth',
            'menu_layout' => 'topbar',
        ])
        ->assertOk();

    $user->refresh();

    expect($user->preference('rows_per_page'))->toBe(50)
        ->and($user->preference('table_density'))->toBe('compact')
        ->and($user->preference('reduce_motion'))->toBeTrue()
        ->and($user->preference('content_width'))->toBe('fullwidth')
        ->and($user->preference('menu_layout'))->toBe('topbar')
        ->and($user->preference('notify_email'))->toBeTrue();
});

it('rejects an out-of-range rows_per_page', function () {
    $this->actingAs(settingsUser())
        ->putJson('/pengaturan/tampilan', ['rows_per_page' => 999])
        ->assertStatus(422)
        ->assertJsonValidationErrors('rows_per_page');
});

it('rejects unknown appearance layout options', function () {
    $this->actingAs(settingsUser())
        ->putJson('/pengaturan/tampilan', [
            'content_width' => 'wide',
            'menu_layout' => 'mega',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['content_width', 'menu_layout']);
});

it('applies appearance layout preferences to the app shell', function () {
    $user = settingsUser();
    $user->setPreferences(['content_width' => 'fullwidth', 'menu_layout' => 'topbar']);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('data-content-width="fullwidth"', false)
        ->assertSee('data-menu-layout="topbar"', false)
        ->assertSee('id="app-topbar-nav"', false)
        ->assertDontSee('id="app-sidebar"', false)
        ->assertSee('max-w-[1600px]', false);

    $user->setPreferences(['content_width' => 'maxwidth', 'menu_layout' => 'sidebar']);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('data-content-width="maxwidth"', false)
        ->assertSee('data-menu-layout="sidebar"', false)
        ->assertSee('id="app-sidebar"', false)
        ->assertSee('max-w-7xl', false)
        ->assertDontSee('id="app-topbar-nav"', false);
});

it('changes the password through the fortify endpoint', function () {
    $user = settingsUser();
    $before = $user->password;

    $this->actingAs($user)
        ->put('/user/password', [
            'current_password' => 'password',
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ]);

    expect(Hash::check('NewSecret123!', $user->refresh()->password))->toBeTrue()
        ->and($user->password)->not->toBe($before);
});

it('revokes every api token for the user', function () {
    $user = settingsUser();
    $user->createToken('pest-one');
    $user->createToken('pest-two');

    expect($user->tokens()->count())->toBe(2);

    $this->actingAs($user)
        ->deleteJson('/pengaturan/sesi')
        ->assertOk();

    expect($user->tokens()->count())->toBe(0);

    $this->assertDatabaseHas('audit_logs', [
        'event' => 'user.sessions_revoked',
        'subject_id' => $user->id,
    ]);
});
