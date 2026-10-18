<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('keeps real names and emails off the public users table', function () {
    expect(Schema::hasColumns('users', ['public_id', 'alias', 'password', 'role', 'status', 'is_seed']))->toBeTrue();
    expect(Schema::hasColumn('users', 'name'))->toBeFalse();
    expect(Schema::hasColumn('users', 'email'))->toBeFalse();
});

it('stores identity data in a separate table', function () {
    expect(Schema::hasColumns('identity_records', ['user_id', 'reg_number_hash', 'contact_email', 'student_verified']))->toBeTrue();
});