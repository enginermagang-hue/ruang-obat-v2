<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function notificationPageUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

it('renders the notifications page with the data table endpoint', function () {
    $this->actingAs(notificationPageUser('operator.pkm@ruang-obat.test'))
        ->get('/notifikasi')
        ->assertOk()
        ->assertSee('notificationPage')
        ->assertSee('data-table', false);
});

it('requires authentication for the notifications page', function () {
    $this->get('/notifikasi')->assertRedirect('/login');
});
