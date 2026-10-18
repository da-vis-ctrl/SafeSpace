<?php

use App\Models\User;
use App\Services\AliasGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates easy aliases like CalmRiver42, with letters and two digits only', function () {
    $generator = app(AliasGenerator::class);

    foreach (range(1, 50) as $i) {
        expect($generator->generate())->toMatch('/^[A-Z][a-z]+[A-Z][a-z]+[1-9][0-9]$/');
    }
});

it('treats an alias as taken whatever the capital letters', function () {
    User::factory()->create(['alias' => 'CalmRiver42']);
    $generator = app(AliasGenerator::class);

    expect($generator->isTaken('calmriver42'))->toBeTrue();
    expect($generator->isTaken('CALMRIVER42'))->toBeTrue();
    expect($generator->isTaken('BraveMango17'))->toBeFalse();
});

it('never hands out an alias that is already in use', function () {
    $generator = app(AliasGenerator::class);

    $aliases = collect(range(1, 30))->map(function () use ($generator) {
        $alias = $generator->generate();
        User::factory()->create(['alias' => $alias]);

        return strtolower($alias);
    });

    expect($aliases->unique()->count())->toBe(30);
});
