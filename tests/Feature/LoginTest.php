<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function studentWithPassword(array $attributes = []): User
{
    return User::factory()->create(array_merge(['password' => 'safe-pass-2026'], $attributes));
}

it('shows the login page', function () {
    $this->get('/login')->assertOk()->assertSee('Your alias');
});

it('logs a student in with their alias and password', function () {
    $student = studentWithPassword();

    $this->post('/login', ['alias' => $student->alias, 'password' => 'safe-pass-2026'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($student);
});

it('accepts the alias typed in any capitals', function () {
    $student = studentWithPassword();

    $this->post('/login', ['alias' => strtolower($student->alias), 'password' => 'safe-pass-2026'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($student);
});

it('gives the same message for a wrong password and an unknown alias', function () {
    $student = studentWithPassword();
    $sameMessage = ['alias' => "That alias and password don't match. Check both and try again."];

    // Real alias, wrong password
    $this->post('/login', ['alias' => $student->alias, 'password' => 'not-the-password1'])
        ->assertSessionHasErrors($sameMessage);

    // Alias that doesn't exist: exactly the same message, so no hint for guessers
    $this->post('/login', ['alias' => 'NoSuchAlias99', 'password' => 'not-the-password1'])
        ->assertSessionHasErrors($sameMessage);

    $this->assertGuest();
});

it('does not let a suspended account sign in', function () {
    $student = User::factory()->suspended()->create(['password' => 'safe-pass-2026']);

    $this->post('/login', ['alias' => $student->alias, 'password' => 'safe-pass-2026'])
        ->assertSessionHasErrors('alias');

    $this->assertGuest();
});

it('locks an alias for a minute after five wrong passwords', function () {
    $student = studentWithPassword();

    foreach (range(1, 5) as $i) {
        $this->post('/login', ['alias' => $student->alias, 'password' => 'wrong-pass-' . $i]);
    }

    // Even the RIGHT password is refused while locked.
    $this->post('/login', ['alias' => $student->alias, 'password' => 'safe-pass-2026'])
        ->assertSessionHasErrors('alias');
    $this->assertGuest();

    $this->travel(61)->seconds(); // pretend a minute has passed

    $this->post('/login', ['alias' => $student->alias, 'password' => 'safe-pass-2026'])
        ->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($student);
});

it('does not lock other students out when one alias is attacked', function () {
    $victim = studentWithPassword();
    $other = studentWithPassword();

    foreach (range(1, 6) as $i) {
        $this->post('/login', ['alias' => $victim->alias, 'password' => 'wrong-pass-' . $i]);
    }

    // Same network (same test IP), different alias: still works.
    $this->post('/login', ['alias' => $other->alias, 'password' => 'safe-pass-2026'])
        ->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($other);
});

it('logs out only with the button; a plain link just goes home', function () {
    $student = studentWithPassword();

    $this->actingAs($student)->get('/logout')->assertRedirect('/');
    $this->assertAuthenticatedAs($student); // a link must never log anyone out

    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest();
});

it('sends logged-in students away from the login page', function () {
    $this->actingAs(studentWithPassword())->get('/login')->assertRedirect('/dashboard');
});
