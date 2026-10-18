<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('makes every new account a student, even if someone tries to send a role', function () {
    $user = User::create(['alias' => 'CalmRiver42', 'password' => 'secret-pass-123', 'role' => 'admin']);

    expect($user->fresh()->role)->toBe(Role::Student);
});

it('never stores the password in plain text', function () {
    $user = User::create(['alias' => 'BraveMango17', 'password' => 'secret-pass-123']);
    $stored = DB::table('users')->where('id', $user->id)->value('password');

    expect($stored)->not->toBe('secret-pass-123');
    expect(Hash::check('secret-pass-123', $stored))->toBeTrue();
});

it('gives every account a random public ID', function () {
    $user = User::factory()->create();

    expect(Str::isUlid($user->public_id))->toBeTrue();
});

it('hides the password from any output', function () {
    $user = User::factory()->create();

    expect($user->toArray())->not->toHaveKeys(['password', 'remember_token']);
});

it('encrypts the contact email in the database', function () {
    $user = User::factory()->create();
    $user->identity()->create(['contact_email' => 'student@example.com']);
    $stored = DB::table('identity_records')->where('user_id', $user->id)->value('contact_email');

    expect($stored)->not->toContain('student@example.com');          // scrambled in the database
    expect($user->identity->contact_email)->toBe('student@example.com'); // readable through the model
});

it('deletes identity data when the account is deleted', function () {
    $user = User::factory()->create();
    $user->identity()->create(['contact_email' => 'student@example.com']);

    $user->delete();

    expect(DB::table('identity_records')->count())->toBe(0);
});