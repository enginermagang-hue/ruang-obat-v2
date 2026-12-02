<?php

use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function notificationApiUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

it('requires authentication', function () {
    $this->getJson('/api/v1/notifications')->assertUnauthorized();
    $this->getJson('/api/v1/notifications/unread-count')->assertUnauthorized();
});

it('returns an empty paginated list and zero unread for a fresh user', function () {
    $this->actingAs(notificationApiUser('operator.pkm@ruang-obat.test'));

    $this->getJson('/api/v1/notifications')
        ->assertOk()
        ->assertJsonPath('meta.total', 0);

    $this->getJson('/api/v1/notifications/unread-count')
        ->assertOk()
        ->assertJsonPath('data.count', 0);
});

it('marks a notification read and reports the unread count', function () {
    $user = notificationApiUser('operator.pkm@ruang-obat.test');

    $user->notify(new AppNotification(
        'approval',
        'notifications.approval.request_approved',
        'notifications.approval.request_approved_body',
        ['ref' => 'REQ-1'],
    ));

    $this->actingAs($user);

    $this->getJson('/api/v1/notifications/unread-count')->assertJsonPath('data.count', 1);

    $id = $this->getJson('/api/v1/notifications')->json('data.0.id');

    $this->postJson('/api/v1/notifications/'.$id.'/read')
        ->assertOk()
        ->assertJsonPath('data.read', true);

    $this->getJson('/api/v1/notifications/unread-count')->assertJsonPath('data.count', 0);
});

it('does not let a user read another user\'s notification', function () {
    $owner = notificationApiUser('operator.pkm@ruang-obat.test');
    $other = notificationApiUser('operator.pustu@ruang-obat.test');

    $owner->notify(new AppNotification(
        'approval',
        'notifications.approval.request_approved',
        'notifications.approval.request_approved_body',
        ['ref' => 'REQ-1'],
    ));

    $id = $owner->notifications()->firstOrFail()->id;

    $this->actingAs($other)
        ->postJson('/api/v1/notifications/'.$id.'/read')
        ->assertNotFound();
});

it('marks all as read', function () {
    $user = notificationApiUser('operator.pkm@ruang-obat.test');

    foreach ([1, 2, 3] as $i) {
        $user->notify(new AppNotification(
            'approval',
            'notifications.approval.request_approved',
            'notifications.approval.request_approved_body',
            ['ref' => 'REQ-'.$i],
        ));
    }

    $this->actingAs($user);

    $this->postJson('/api/v1/notifications/read-all')->assertOk();
    $this->getJson('/api/v1/notifications/unread-count')->assertJsonPath('data.count', 0);
});
