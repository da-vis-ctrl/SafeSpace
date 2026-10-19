<?php

use App\Models\User;
use App\Services\RecoveryCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/** A student with password "old-pass-2026" and 8 fresh recovery codes. */
function studentWithRecoveryCodes(array $attributes = []): array
{
    $student = User::factory()->create(array_merge(['password' => 'old-pass-2026'], $attributes));

    return [$student, app(RecoveryCodes::class)->regenerate($student)];
}

function recoveryForm(string $alias, string $code, string $newPassword = 'new-pass-2026'): array
{
    return [
        'alias' => $alias,
        'recovery_code' => $code,
        'password' => $newPassword,
        'password_confirmation' => $newPassword,
    ];
}

it('links to account recovery from the login page', function () {
    $this->get('/login')->assertSee(route('password.forgot'));
    $this->get('/forgot-password')->assertOk()->assertSee('recovery code');
});

it('changes the password with a valid recovery code and logs the student in', function () {
    [$student, $codes] = studentWithRecoveryCodes();

    $this->post('/forgot-password', recoveryForm($student->alias, $codes[0]))
        ->assertRedirect('/dashboard')
        ->assertSessionHas('status');

    $this->assertAuthenticatedAs($student);
    expect(Hash::check('new-pass-2026', $student->fresh()->password))->toBeTrue()
        ->and(Hash::check('old-pass-2026', $student->fresh()->password))->toBeFalse()
        ->and(app(RecoveryCodes::class)->remaining($student))->toBe(7);
});

it('accepts each recovery code only once', function () {
    [$student, $codes] = studentWithRecoveryCodes();

    $this->post('/forgot-password', recoveryForm($student->alias, $codes[0], 'first-new-pass-1'));
    $this->post('/logout');

    $this->post('/forgot-password', recoveryForm($student->alias, $codes[0], 'second-new-pass-2'))
        ->assertSessionHasErrors('recovery_code');

    expect(Hash::check('first-new-pass-1', $student->fresh()->password))->toBeTrue();
    $this->assertGuest();
});

it('gives the same message for a wrong code and an unknown alias', function () {
    [$student] = studentWithRecoveryCodes();
    $sameMessage = ['recovery_code' => "That alias and recovery code don't match. Check both and try again."];

    $this->post('/forgot-password', recoveryForm($student->alias, 'XXXX-0000'))
        ->assertSessionHasErrors($sameMessage);
    $this->post('/forgot-password', recoveryForm('NoSuchAlias99', 'XXXX-0000'))
        ->assertSessionHasErrors($sameMessage);

    expect(Hash::check('old-pass-2026', $student->fresh()->password))->toBeTrue();
    $this->assertGuest();
});

it('rejects one student\'s code on another student\'s account', function () {
    [, $codesForA] = studentWithRecoveryCodes();
    [$studentB] = studentWithRecoveryCodes();

    $this->post('/forgot-password', recoveryForm($studentB->alias, $codesForA[0]))
        ->assertSessionHasErrors('recovery_code');

    expect(Hash::check('old-pass-2026', $studentB->fresh()->password))->toBeTrue();
});

it('does not waste a code when the new password is too weak', function () {
    [$student, $codes] = studentWithRecoveryCodes();

    $this->post('/forgot-password', recoveryForm($student->alias, $codes[0], 'short'))
        ->assertSessionHasErrors('password');

    expect(app(RecoveryCodes::class)->remaining($student))->toBe(8);
});

it('locks recovery for an alias after five wrong codes', function () {
    [$student, $codes] = studentWithRecoveryCodes();

    foreach (range(1, 5) as $i) {
        $this->post('/forgot-password', recoveryForm($student->alias, 'XXXX-000' . $i));
    }

    // Even a RIGHT code is refused while locked, and it is not used up.
    $this->post('/forgot-password', recoveryForm($student->alias, $codes[0]))
        ->assertSessionHasErrors('recovery_code');

    expect(app(RecoveryCodes::class)->remaining($student))->toBe(8);
    $this->assertGuest();
});

it('signs the account out on every other device', function () {
    [$student, $codes] = studentWithRecoveryCodes();

    // Pretend the account is logged in on another device.
    DB::table('sessions')->insert([
        'id' => 'other-device-session',
        'user_id' => $student->id,
        'ip_address' => '10.0.0.1',
        'user_agent' => 'test',
        'payload' => '',
        'last_activity' => time(),
    ]);

    $this->post('/forgot-password', recoveryForm($student->alias, $codes[0]));

    $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session']);
});

it('does not let a suspended account recover, and keeps its codes', function () {
    [$student, $codes] = studentWithRecoveryCodes(['status' => 'suspended']);

    $this->post('/forgot-password', recoveryForm($student->alias, $codes[0]))
        ->assertSessionHasErrors('recovery_code');

    expect(app(RecoveryCodes::class)->remaining($student))->toBe(8);
    $this->assertGuest();
});

it('sends logged-in students away from the recovery page', function () {
    [$student] = studentWithRecoveryCodes();

    $this->actingAs($student)->get('/forgot-password')->assertRedirect('/dashboard');
});