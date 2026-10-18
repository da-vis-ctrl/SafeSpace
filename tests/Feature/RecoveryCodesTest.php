<?php

use App\Models\RecoveryCode;
use App\Models\User;
use App\Services\RecoveryCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('shows eight recovery codes exactly once, right after sign-up', function () {
    $this->get('/register');
    $this->post('/register', [
        'password' => 'safe-pass-2026',
        'password_confirmation' => 'safe-pass-2026',
        'accept_terms' => '1',
    ])->assertRedirect('/recovery-codes');

    $codes = session('recovery_codes');
    expect($codes)->toHaveCount(8)
        ->and(RecoveryCode::count())->toBe(8);

    $page = $this->get('/recovery-codes')->assertOk()->assertSee($codes[0]);
    expect($page->headers->get('Cache-Control'))->toContain('no-store');

    $this->get('/recovery-codes')->assertRedirect('/dashboard'); // second visit: gone
});

it('uses easy-to-copy codes with no look-alike characters', function () {
    $codes = app(RecoveryCodes::class)->regenerate(User::factory()->create());

    foreach ($codes as $code) {
        expect($code)->toMatch('/^[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/');
    }
});

it('stores only a hash of each code, never the code itself', function () {
    $codes = app(RecoveryCodes::class)->regenerate(User::factory()->create());
    $stored = DB::table('recovery_codes')->pluck('code_hash')->implode(' ');

    expect($stored)->not->toContain($codes[0])
        ->and($stored)->not->toContain(str_replace('-', '', $codes[0]));
});

it('accepts a code only once', function () {
    $user = User::factory()->create();
    $service = app(RecoveryCodes::class);
    $codes = $service->regenerate($user);

    expect($service->consume($user, $codes[0]))->toBeTrue()
        ->and($service->consume($user, $codes[0]))->toBeFalse()
        ->and($service->remaining($user))->toBe(7);
});

it('accepts a code typed in lower case with spaces', function () {
    $user = User::factory()->create();
    $service = app(RecoveryCodes::class);
    $code = $service->regenerate($user)[0];               // e.g. K7PQ-3MXA

    $typed = strtolower(str_replace('-', ' ', $code));    // e.g. k7pq 3mxa
    expect($service->consume($user, $typed))->toBeTrue();
});

it('rejects one student\'s code on another student\'s account', function () {
    $service = app(RecoveryCodes::class);
    $codesForA = $service->regenerate(User::factory()->create());
    $studentB = User::factory()->create();
    $service->regenerate($studentB);

    expect($service->consume($studentB, $codesForA[0]))->toBeFalse();
});

it('makes old codes stop working when new ones are created', function () {
    $user = User::factory()->create();
    $service = app(RecoveryCodes::class);
    $old = $service->regenerate($user);
    $service->regenerate($user);

    expect($service->consume($user, $old[0]))->toBeFalse()
        ->and(RecoveryCode::count())->toBe(8);
});