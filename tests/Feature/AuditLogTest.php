<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('records who did what to which record', function () {
    $admin = User::factory()->role(Role::Admin)->create();
    $student = User::factory()->create();

    $log = AuditLog::record($admin, 'ROLE_CHANGED', $student, 'Approved as peer supporter');

    expect($log->fresh())
        ->actor_id->toBe($admin->id)
        ->target_type->toBe('User')
        ->target_id->toBe($student->id);
});

it('cannot be edited or deleted', function () {
    $log = AuditLog::record(null, 'TEST_ACTION');

    expect(fn () => $log->update(['reason' => 'covering my tracks']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);
});

it('keeps the log when the staff account is deleted', function () {
    $moderator = User::factory()->role(Role::Moderator)->create();
    $log = AuditLog::record($moderator, 'POST_HIDDEN');

    $moderator->delete();

    expect($log->fresh())->not->toBeNull()
        ->and($log->fresh()->actor_id)->toBeNull();
});