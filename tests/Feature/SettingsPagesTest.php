<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

dataset('settings pages', [
    'alias' => ['/settings/alias', 'Change my alias'],
    'password' => ['/settings/password', 'Change password'],
    'recovery codes' => ['/settings/recovery-codes', 'Create new recovery codes'],
    'export' => ['/settings/export', 'Download my data'],
    'delete' => ['/settings/delete', 'Delete my account forever'],
]);

it('opens each settings option on its own page, with a way back', function (string $url, string $button) {
    $this->actingAs(User::factory()->create())
        ->get($url)
        ->assertOk()
        ->assertSee($button)
        ->assertSee(route('settings.show'), false);
})->with('settings pages');

it('sends guests to the login page instead of a settings page', function (string $url) {
    $this->get($url)->assertRedirect('/login');
})->with('settings pages');

it('shows a list of options on the main settings page, not the forms', function () {
    $page = $this->actingAs(User::factory()->create())->get('/settings')->assertOk();

    foreach (['settings.alias.edit', 'settings.password.edit', 'settings.recovery-codes.edit', 'settings.export.edit', 'settings.delete'] as $name) {
        $page->assertSee(route($name), false);
    }
    $page->assertDontSee('name="current_password"', false); // no password boxes on the list
});