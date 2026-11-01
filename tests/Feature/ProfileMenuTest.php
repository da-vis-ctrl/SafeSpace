<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows guests Log in and Join, and no profile menu', function () {
    $this->get('/')
        ->assertSee('Log in')
        ->assertSee('Join')
        ->assertDontSee('id="profile-menu"', false);
});

it('gives a logged-in student a profile menu with settings options and log out', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->get('/dashboard')
        ->assertSee('My profile')
        ->assertSee('id="profile-menu"', false)
        ->assertSee($student->alias)
        ->assertSee(route('settings.password.edit'), false)
        ->assertSee(route('settings.delete'), false)
        ->assertSee(route('logout'), false)
        ->assertDontSee(route('counsellor.home'), false); // students see no staff links
});

it('shows each staff member only the link to their own area', function () {
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->get('/dashboard')
        ->assertSee(route('counsellor.home'), false)
        ->assertDontSee(route('admin.home'), false)
        ->assertDontSee(route('moderation.home'), false);
});
it('keeps the profile button named for screen readers when the text is hidden on phones', function () {
    $this->actingAs(\App\Models\User::factory()->create())
        ->get('/dashboard')
        ->assertSee('aria-label="My profile"', false)
        ->assertSee('class="profile-label"', false);
});