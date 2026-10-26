<?php

use App\Models\User;
use App\Services\RecoveryCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/** A logged-out student whose password is "current-pass-1". */
function settingsStudent(): User
{
    return User::factory()->create(['password' => 'current-pass-1']);
}

function passwordForm(string $current, string $new): array
{
    return [
        'current_password' => $current,
        'password' => $new,
        'password_confirmation' => $new,
    ];
}

it('sends guests to the login page instead of settings', function () {
    $this->get('/settings')->assertRedirect('/login');
});

it('shows the alias, account type and recovery codes left, linked from the header', function () {
    $student = settingsStudent();
    app(RecoveryCodes::class)->regenerate($student);

    $this->actingAs($student)->get('/dashboard')->assertSee(route('settings.show'));

    $this->get('/settings')
        ->assertOk()
        ->assertSee($student->alias)
        ->assertSee('Student')
        ->assertSee('8');
});

it('changes the password when the current one is right, and stays logged in', function () {
    $student = settingsStudent();

    $this->actingAs($student)
        ->put('/settings/password', passwordForm('current-pass-1', 'brand-new-pass-2'))
        ->assertRedirect('/settings')
        ->assertSessionHas('status');

    expect(Hash::check('brand-new-pass-2', $student->fresh()->password))->toBeTrue();
    $this->assertAuthenticatedAs($student);
});

it('refuses to change the password when the current one is wrong', function () {
    $student = settingsStudent();

    $this->actingAs($student)
        ->put('/settings/password', passwordForm('a-wrong-guess-9', 'brand-new-pass-2'))
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('current-pass-1', $student->fresh()->password))->toBeTrue();
});

it('rejects a weak new password', function () {
    $student = settingsStudent();

    $this->actingAs($student)
        ->put('/settings/password', passwordForm('current-pass-1', 'short'))
        ->assertSessionHasErrors('password');

    expect(Hash::check('current-pass-1', $student->fresh()->password))->toBeTrue();
});

it('rejects a new password that is the same as the current one', function () {
    $student = settingsStudent();

    $this->actingAs($student)
        ->put('/settings/password', passwordForm('current-pass-1', 'current-pass-1'))
        ->assertSessionHasErrors('password');
});

it('signs out other devices but keeps this one logged in', function () {
    $student = settingsStudent();

    DB::table('sessions')->insert([
        'id' => 'other-device-session',
        'user_id' => $student->id,
        'ip_address' => '10.0.0.1',
        'user_agent' => 'test',
        'payload' => '',
        'last_activity' => time(),
    ]);

    $this->actingAs($student)->put('/settings/password', passwordForm('current-pass-1', 'brand-new-pass-2'));

    $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session']);
    $this->assertAuthenticatedAs($student);
});

it('slows down guessing of the current password', function () {
    $student = settingsStudent();
    $this->actingAs($student);

    foreach (range(1, 10) as $i) {
        $this->put('/settings/password', passwordForm('wrong-guess-' . $i, 'brand-new-pass-2'));
    }

    $this->put('/settings/password', passwordForm('wrong-guess-11', 'brand-new-pass-2'))
        ->assertStatus(429); // 429 = "Too Many Requests"
});

it('only accepts a password change sent with PUT', function () {
    $this->actingAs(settingsStudent())
        ->post('/settings/password', passwordForm('current-pass-1', 'brand-new-pass-2'))
        ->assertStatus(405);
});