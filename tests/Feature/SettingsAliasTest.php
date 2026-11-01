<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function aliasStudent(): User
{
    return User::factory()->create(['password' => 'current-pass-1']);
}

it('suggests a new alias that is different from the current one', function () {
    $student = aliasStudent();

    $this->actingAs($student)->get('/settings/alias')->assertOk();
    $suggested = session('pending_new_alias');

    expect($suggested)->not->toBeNull()->not->toBe($student->alias);
    $this->get('/settings/alias')->assertSee($suggested);
});

it('changes the alias to the suggestion after checking the password', function () {
    $student = aliasStudent();
    $old = $student->alias;

    $this->actingAs($student)->get('/settings/alias');
    $suggested = session('pending_new_alias');

    $this->put('/settings/alias', ['current_password' => 'current-pass-1'])
        ->assertRedirect('/settings')
        ->assertSessionHas('status');

    expect($student->fresh()->alias)->toBe($suggested)
        ->and(User::where('alias', $old)->exists())->toBeFalse();
    $this->assertAuthenticatedAs($student);
});

it('keeps the alias when the current password is wrong', function () {
    $student = aliasStudent();
    $old = $student->alias;

    $this->actingAs($student)->get('/settings/alias');
    $this->put('/settings/alias', ['current_password' => 'a-wrong-guess-9'])
        ->assertSessionHasErrorsIn('alias', 'current_password');

    expect($student->fresh()->alias)->toBe($old);
});

it('ignores an alias typed into the form', function () {
    $student = aliasStudent();

    $this->actingAs($student)->get('/settings/alias');
    $suggested = session('pending_new_alias');

    $this->put('/settings/alias', ['current_password' => 'current-pass-1', 'alias' => 'JohnKamauBSCCS']);

    expect($student->fresh()->alias)->toBe($suggested)->not->toBe('JohnKamauBSCCS');
});

it('gives a different suggestion when asked', function () {
    $student = aliasStudent();

    $this->actingAs($student)->get('/settings/alias');
    $first = session('pending_new_alias');

    $this->post('/settings/alias/suggest')->assertRedirect('/settings/alias');

    expect(session('pending_new_alias'))->not->toBe($first);
});

it('offers a fresh suggestion if the alias was taken in the meantime', function () {
    $student = aliasStudent();
    $old = $student->alias;

    $this->actingAs($student)->get('/settings/alias');
    $suggested = session('pending_new_alias');
    User::factory()->create(['alias' => $suggested]); // someone else takes it first

    $this->put('/settings/alias', ['current_password' => 'current-pass-1'])
        ->assertRedirect('/settings/alias')
        ->assertSessionHasErrorsIn('alias', 'alias');

    expect($student->fresh()->alias)->toBe($old)
        ->and(session('pending_new_alias'))->not->toBe($suggested);
});

it('logs in with the new alias, not the old one', function () {
    $student = aliasStudent();
    $old = $student->alias;

    $this->actingAs($student)->get('/settings/alias');
    $new = session('pending_new_alias');
    $this->put('/settings/alias', ['current_password' => 'current-pass-1']);
    $this->post('/logout');

    $this->post('/login', ['alias' => $old, 'password' => 'current-pass-1'])
        ->assertSessionHasErrors('alias');
    $this->post('/login', ['alias' => $new, 'password' => 'current-pass-1'])
        ->assertRedirect('/dashboard');
});

it('sends guests to the login page instead of changing an alias', function () {
    $this->put('/settings/alias', ['current_password' => 'anything'])->assertRedirect('/login');
});

it('slows down password guessing through the alias form', function () {
    $this->actingAs(aliasStudent());

    foreach (range(1, 10) as $i) {
        $this->put('/settings/alias', ['current_password' => 'wrong-guess-' . $i]);
    }

    $this->put('/settings/alias', ['current_password' => 'wrong-guess-11'])->assertStatus(429);
});