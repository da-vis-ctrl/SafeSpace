<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('marks a field with an error so screen readers announce it', function () {
    $this->get('/login');

    $this->followingRedirects()
        ->post('/login', ['alias' => '', 'password' => ''])
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('aria-describedby="alias-error"', false)
        ->assertSee('Please fill in this box.');
});

it('uses kind, plain wording for common mistakes', function () {
    $this->post('/login', ['alias' => '', 'password' => ''])
        ->assertSessionHasErrors([
            'alias' => 'Please fill in this box.',
            'password' => 'Please fill in this box.',
        ]);
});

it('has a skip link, and every settings section can be reached from the menu', function () {
    $this->get('/')->assertSee('Skip to main content');

    $page = $this->actingAs(User::factory()->create())->get('/settings');
    foreach (['alias', 'password', 'codes', 'export', 'delete'] as $section) {
        $page->assertSee('id="' . $section . '"', false)
             ->assertSee(route('settings.show') . '#' . $section, false);
    }
});