<?php

use App\Models\User;
use App\Services\RecoveryCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function codesStudent(): User
{
    return User::factory()->create(['password' => 'current-pass-1']);
}

it('replaces all recovery codes after checking the current password', function () {
    $student = codesStudent();
    $service = app(RecoveryCodes::class);
    $old = $service->regenerate($student);

    $this->actingAs($student)
        ->post('/settings/recovery-codes', ['current_password' => 'current-pass-1'])
        ->assertRedirect('/recovery-codes');

    $new = session('recovery_codes');
    expect($new)->toHaveCount(8);

    $this->get('/recovery-codes')->assertOk()->assertSee($new[0]); // shown once
    $this->get('/recovery-codes')->assertRedirect('/dashboard');   // then gone

    expect($service->consume($student, $old[0]))->toBeFalse()  // old codes dead
        ->and($service->consume($student, $new[0]))->toBeTrue(); // new codes work
});

it('keeps the old codes when the current password is wrong', function () {
    $student = codesStudent();
    $service = app(RecoveryCodes::class);
    $old = $service->regenerate($student);

    $this->actingAs($student)
        ->post('/settings/recovery-codes', ['current_password' => 'a-wrong-guess-9'])
        ->assertSessionHasErrorsIn('recoveryCodes', 'current_password');

    expect($service->consume($student, $old[0]))->toBeTrue();
});

it('warns only when two or fewer codes are left', function () {
    $student = codesStudent();
    $service = app(RecoveryCodes::class);
    $codes = $service->regenerate($student);

    $this->actingAs($student)->get('/settings')->assertDontSee('running low');

    foreach (array_slice($codes, 0, 6) as $code) {
        $service->consume($student, $code); // use 6 of 8
    }

    $this->get('/settings')->assertSee('running low');
});

it('sends guests to the login page instead of creating codes', function () {
    $this->post('/settings/recovery-codes', ['current_password' => 'anything'])
        ->assertRedirect('/login');
});

it('slows down password guessing through the recovery-codes form', function () {
    $this->actingAs(codesStudent());

    foreach (range(1, 10) as $i) {
        $this->post('/settings/recovery-codes', ['current_password' => 'wrong-guess-' . $i]);
    }

    $this->post('/settings/recovery-codes', ['current_password' => 'wrong-guess-11'])
        ->assertStatus(429);
});
it('says "none left" rather than "running low" when every code is used', function () {
    $student = codesStudent(); // has no codes yet

    $this->actingAs($student)->get('/settings')
        ->assertSee('None left')
        ->assertDontSee('running low');

    $this->get('/settings/recovery-codes')->assertSee('You have no recovery codes left');
});