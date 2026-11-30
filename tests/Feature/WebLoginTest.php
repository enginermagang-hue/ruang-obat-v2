<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function webLoginUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

it('shows the login page to guests', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Masuk ke akun Anda')
        ->assertSee('Masuk dengan Google');
});

it('redirects authenticated users away from the login page', function () {
    $this->actingAs(webLoginUser('admin@ruang-obat.test'))
        ->get('/login')
        ->assertRedirect('/dashboard');
});

it('redirects the root path and protects the dashboard', function () {
    $this->get('/')->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertRedirect('/login');
});

it('renders the dashboard for authenticated users', function () {
    $this->actingAs(webLoginUser('admin@ruang-obat.test'))
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Admin Dinas')
        ->assertSee('DINKES-01');
});

it('authenticates via ajax and records the login', function () {
    $this->postJson('/login', [
        'email' => 'admin@ruang-obat.test',
        'password' => 'password',
    ])
        ->assertOk()
        ->assertJson(['two_factor' => false]);

    $user = webLoginUser('admin@ruang-obat.test');

    $this->assertAuthenticatedAs($user);

    expect($user->fresh()->last_login_at)->not->toBeNull()
        ->and($user->fresh()->last_login_ip)->not->toBeNull();

    expect(
        DB::table('audit_logs')
            ->where('event_group', 'AUTH')
            ->where('event', 'login.success')
            ->where('user_id', $user->getKey())
            ->count()
    )->toBe(1);
});

it('rejects wrong credentials with an indonesian message', function () {
    $this->postJson('/login', [
        'email' => 'admin@ruang-obat.test',
        'password' => 'kata-sandi-salah',
    ])
        ->assertStatus(422)
        ->assertJsonPath('errors.email.0', 'Email atau kata sandi salah.');

    $this->assertGuest();
});

it('rejects accounts that are not active or whitelisted', function () {
    webLoginUser('operator.pkm@ruang-obat.test')
        ->forceFill(['status' => 'suspended'])
        ->save();

    $this->postJson('/login', [
        'email' => 'operator.pkm@ruang-obat.test',
        'password' => 'password',
    ])
        ->assertStatus(422)
        ->assertJsonPath('errors.email.0', 'Akun belum aktif atau belum di-whitelist. Hubungi Admin Dinas.');

    $this->assertGuest();
});

it('validates the email field via ajax', function () {
    $this->postJson('/login', [
        'email' => 'bukan-email',
        'password' => 'apapun',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');
});

it('throttles repeated failed logins', function () {
    $statuses = [];

    for ($attempt = 0; $attempt < 6; $attempt++) {
        $statuses[] = $this->postJson('/login', [
            'email' => 'admin@ruang-obat.test',
            'password' => 'salah',
        ])->getStatusCode();
    }

    expect($statuses)->toContain(429);
});

it('authenticates api calls from the blade shell using the session cookie', function () {
    $this->postJson('/login', [
        'email' => 'operator.pkm@ruang-obat.test',
        'password' => 'password',
    ])->assertOk();

    // Host dev non-standar tetap stateful lewat wildcard port; tanpa ini
    // Axios dari data-table akan menerima 401 meski halaman sudah login.
    $this->withHeader('Referer', 'http://localhost:8000/stok')
        ->getJson('/api/v1/stock-lots')
        ->assertOk()
        ->assertJsonStructure(['data', 'meta']);
});

it('treats wildcard local hosts as stateful and foreign hosts as stateless', function () {
    $stateful = fn (string $referer): bool => EnsureFrontendRequestsAreStateful::fromFrontend(
        Request::create('/api/v1/stock-lots', 'GET', server: ['HTTP_REFERER' => $referer]),
    );

    expect($stateful('http://localhost:8000/stok'))->toBeTrue()
        ->and($stateful('http://127.0.0.1:8765/stok'))->toBeTrue()
        ->and($stateful('http://tidak-dikenal.test/stok'))->toBeFalse();
});
