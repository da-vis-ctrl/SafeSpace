<?php

use App\Enums\Role;
use App\Models\ProgrammeProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists the programmes for students and peer supporters', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))->get('/programmes')->assertOk()->assertSee('7-day exam stress reset')->assertSee('First-year settling in')->assertSee('0 of 7 days done');
})->with([Role::Student, Role::PeerSupporter]);

it('keeps programmes to students and peer supporters', function () {
    foreach ([Role::Counsellor, Role::Moderator, Role::Admin] as $role) {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)->get('/programmes')->assertForbidden();
        $this->actingAs($user)->get('/programmes/exam-reset')->assertForbidden();
        $this->actingAs($user)->post('/programmes/exam-reset/days/1')->assertForbidden();
    }
    auth()->logout();
    $this->get('/programmes')->assertRedirect('/login');
});

it('shows all seven days with a first step to try', function () {
    $this->actingAs(User::factory()->create())->get('/programmes/exam-reset')->assertOk()
        ->assertSee('Day 1: Name what is worrying you')->assertSee('Day 7: Look at what you did')->assertSee('Try this:')->assertSee('Up next');
});

it('404s for a programme that does not exist or a day out of range', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->get('/programmes/nonsense')->assertNotFound();
    $this->actingAs($student)->post('/programmes/nonsense/days/1')->assertNotFound();
    $this->actingAs($student)->post('/programmes/exam-reset/days/8')->assertNotFound();
    $this->actingAs($student)->post('/programmes/exam-reset/days/0')->assertNotFound();
    expect(ProgrammeProgress::count())->toBe(0);
});

it('ticks a day off and takes the tick away, in any order', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->post('/programmes/exam-reset/days/3')->assertRedirect('/programmes/exam-reset');
    $this->actingAs($student)->post('/programmes/exam-reset/days/1');
    expect(ProgrammeProgress::where('user_id', $student->id)->pluck('day')->sort()->values()->all())->toBe([1, 3]);

    $this->actingAs($student)->get('/programmes/exam-reset')->assertSee('2 of 7 days done');
    $this->actingAs($student)->get('/programmes')->assertSee('2 of 7 days done');

    $this->actingAs($student)->post('/programmes/exam-reset/days/3');
    expect(ProgrammeProgress::where('user_id', $student->id)->pluck('day')->all())->toBe([1]);
});

it('never makes a fuss about missed days', function () {
    $this->actingAs(User::factory()->create())->get('/programmes')->assertSee('no streaks')->assertDontSee('streak broken')->assertDontSee('you missed');
});

it('keeps progress separate for each student and each programme', function () {
    $a = User::factory()->create();
    $b = User::factory()->create();
    $this->actingAs($a)->post('/programmes/exam-reset/days/1');
    $this->actingAs($a)->post('/programmes/first-year/days/2');

    $this->actingAs($b)->get('/programmes/exam-reset')->assertSee('0 of 7 days done');
    $this->actingAs($a)->get('/programmes/first-year')->assertSee('1 of 7 days done');
});

it('includes progress in the student\'s own data export and removes it with the account', function () {
    $student = User::factory()->create();
    $this->actingAs($student)->post('/programmes/exam-reset/days/2');

    expect(app(\App\Services\PersonalDataExport::class)->build($student)['programme_days_done'])->toHaveCount(1);

    app(\App\Services\AccountDeletion::class)->delete($student);
    expect(ProgrammeProgress::count())->toBe(0);
});

it('links to the programmes from the student home page', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertSee('Guided programmes');
});
