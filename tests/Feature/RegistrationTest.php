<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function validSignup(array $overrides = []): array
{
    return array_merge([
        'password' => 'safe-pass-2026',
        'password_confirmation' => 'safe-pass-2026',
        'accept_terms' => '1',
    ], $overrides);
}

it('shows a suggested friendly alias on the sign-up page', function () {
    $this->get('/register')->assertOk()->assertSee('Your alias');

    expect(session('pending_alias'))->toMatch('/^[A-Z][a-z]+[A-Z][a-z]+[1-9][0-9]$/');
});

it('creates a student account with the suggested alias, records consent and logs them in', function () {
    $this->get('/register');
    $alias = session('pending_alias');

    $this->post('/register', validSignup())->assertRedirect('/recovery-codes');

    $user = User::firstWhere('alias', $alias);
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe(Role::Student)
        ->and($user->hasAcceptedCurrent('terms'))->toBeTrue()
        ->and($user->hasAcceptedCurrent('privacy'))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('ignores an alias or role typed into the form', function () {
    $this->get('/register');
    $this->post('/register', validSignup(['alias' => 'JohnKamau', 'role' => 'admin']));

    expect(User::where('alias', 'JohnKamau')->exists())->toBeFalse()
        ->and(User::first()->role)->toBe(Role::Student);
});

it('requires the terms and privacy notice to be accepted', function () {
    $this->get('/register');

    $this->post('/register', validSignup(['accept_terms' => null]))->assertSessionHasErrors('accept_terms');
    expect(User::count())->toBe(0);
});

it('rejects weak or mismatched passwords', function (string $password, string $confirmation) {
    $this->get('/register');

    $this->post('/register', validSignup(['password' => $password, 'password_confirmation' => $confirmation]))
        ->assertSessionHasErrors('password');
    expect(User::count())->toBe(0);
})->with([
    'too short' => ['abc123', 'abc123'],
    'no numbers' => ['onlyletters', 'onlyletters'],
    'do not match' => ['safe-pass-2026', 'different-2026'],
]);

it('gives a new suggestion when asked for a different alias', function () {
    $this->get('/register');
    $first = session('pending_alias');

    $this->post('/register/alias')->assertRedirect('/register');

    expect(session('pending_alias'))->not->toBe($first);
});

it('keeps guests out of the dashboard', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

it('sends logged-in students away from the sign-up page', function () {
    $this->actingAs(User::factory()->create())
        ->get('/register')
        ->assertRedirect('/dashboard');
});