<?php

use App\Models\User;
use App\Models\WellnessResource;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets anyone open the help page, without an account', function () {
    $this->get('/help')
        ->assertOk()
        ->assertSee('Get help now')
        ->assertSee('immediate danger');
});

it('lists only verified, active crisis contacts', function () {
    WellnessResource::factory()->create([
        'title' => 'Verified Helpline', 'is_verified' => true, 'show_in_crisis_panel' => true, 'is_active' => true,
    ]);
    WellnessResource::factory()->create([
        'title' => 'Unverified Helpline', 'is_verified' => false, 'show_in_crisis_panel' => true, 'is_active' => true,
    ]);
    WellnessResource::factory()->create([
        'title' => 'Switched Off Helpline', 'is_verified' => true, 'show_in_crisis_panel' => true, 'is_active' => false,
    ]);

    $this->get('/help')
        ->assertSee('Verified Helpline')
        ->assertDontSee('Unverified Helpline')
        ->assertDontSee('Switched Off Helpline');
});

it('says contacts are coming instead of inventing any', function () {
    $this->get('/help')->assertSee('will be listed here once they have been');
});

it('shows "Get help now" in the header for guests and logged-in students', function () {
    $this->get('/')->assertSee(route('help'), false);

    $this->actingAs(User::factory()->create())->get('/dashboard')->assertSee(route('help'), false);
});

it('offers a copy button for the suggested alias on sign-up', function () {
    $this->get('/register');
    $alias = session('pending_alias');

    $this->get('/register')->assertSee('data-copy="' . $alias . '"', false);
});

it('sends a typed /logout address to the home page for guests too', function () {
    $this->get('/logout')->assertRedirect('/');
});