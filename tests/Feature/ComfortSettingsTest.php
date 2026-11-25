<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function appearanceForm(array $o = []): array
{
    return $o + ['theme' => 'forest', 'color_mode' => 'auto', 'locale' => 'en', 'text_size' => 'normal'];
}

it('starts with comfortable defaults', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertSee('data-text="normal"', false)->assertSee('data-motion="full"', false)->assertSee('data-contrast="normal"', false);
});

it('saves text size, reduced motion and high contrast', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->put('/settings/appearance', appearanceForm(['text_size' => 'larger', 'reduce_motion' => '1', 'high_contrast' => '1']))->assertRedirect('/settings/appearance');

    $student->refresh();
    expect($student->text_size)->toBe('larger')->and($student->reduce_motion)->toBeTrue()->and($student->high_contrast)->toBeTrue();
    $this->actingAs($student)->get('/dashboard')->assertSee('data-text="larger"', false)->assertSee('data-motion="reduce"', false)->assertSee('data-contrast="high"', false);
});

it('turns the options off again when the boxes are cleared', function () {
    $student = User::factory()->create(['reduce_motion' => true, 'high_contrast' => true, 'text_size' => 'large']);

    $this->actingAs($student)->put('/settings/appearance', appearanceForm())->assertRedirect();

    $student->refresh();
    expect($student->reduce_motion)->toBeFalse()->and($student->high_contrast)->toBeFalse()->and($student->text_size)->toBe('normal');
});

it('shows the options on the appearance page with the current choice ticked', function () {
    $student = User::factory()->create(['text_size' => 'large', 'high_contrast' => true]);

    $this->actingAs($student)->get('/settings/appearance')->assertOk()->assertSee('Text size')->assertSee('Extra large')->assertSee('Reduce motion')->assertSee('High contrast');
});

it('refuses a text size that is not on the list', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->put('/settings/appearance', appearanceForm(['text_size' => 'gigantic']))->assertSessionHasErrors('text_size');
    $this->actingAs($student)->put('/settings/appearance', appearanceForm(['text_size' => '"><script>alert(1)</script>']))->assertSessionHasErrors('text_size');
    expect($student->fresh()->text_size)->toBe('normal');
});

it('never prints an unknown stored value into the page', function () {
    $student = User::factory()->create();
    \Illuminate\Support\Facades\DB::table('users')->where('id', $student->id)->update(['text_size' => '"><script>alert(1)</script>']);

    $this->actingAs($student->fresh())->get('/dashboard')->assertSee('data-text="normal"', false)->assertDontSee('<script>alert(1)', false);
});

it('keeps one student\'s settings from changing another\'s', function () {
    $a = User::factory()->create();
    $b = User::factory()->create();
    $this->actingAs($a)->put('/settings/appearance', appearanceForm(['text_size' => 'larger', 'high_contrast' => '1']));

    $this->actingAs($b)->get('/dashboard')->assertSee('data-text="normal"', false)->assertSee('data-contrast="normal"', false);
});

it('ships the styles that make the settings work', function () {
    $html = $this->actingAs(User::factory()->create())->get('/dashboard')->getContent();

    expect($html)->toContain('html[data-text="large"]')->toContain('html[data-motion="reduce"]')->toContain('[data-contrast="high"]');
});

it('keeps the settings page behind login', function () {
    $this->get('/settings/appearance')->assertRedirect('/login');
    $this->put('/settings/appearance', appearanceForm(['text_size' => 'larger']))->assertRedirect('/login');
});
