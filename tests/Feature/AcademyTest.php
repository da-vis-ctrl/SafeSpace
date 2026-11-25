<?php

use App\Enums\Role;
use App\Models\PeerApplication;
use App\Models\TrainingCompletion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function answersFor(string $slug, bool $allRight = true): array
{
    $module = collect(config('training.modules'))->firstWhere('slug', $slug);

    return collect($module['quiz'])->map(fn ($q) => $allRight ? $q['correct'] : ($q['correct'] + 1) % count($q['options']))->all();
}

function passAll(User $user): void
{
    foreach (config('training.modules') as $m) {
        TrainingCompletion::forceCreate(['user_id' => $user->id, 'module' => $m['slug'], 'best_percent' => 100, 'passed_at' => now()]);
    }
}

it('lists the modules for students and peer supporters', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))->get('/academy')->assertOk()->assertSee('What a peer supporter is (and is not)')->assertSee('0 of 5 modules done');
})->with([Role::Student, Role::PeerSupporter]);

it('keeps the academy to students and peer supporters', function () {
    foreach ([Role::Counsellor, Role::Moderator, Role::Admin] as $role) {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)->get('/academy')->assertForbidden();
        $this->actingAs($user)->get('/academy/role')->assertForbidden();
        $this->actingAs($user)->post('/academy/role', ['answers' => answersFor('role')])->assertForbidden();
    }
    auth()->logout();
    $this->get('/academy')->assertRedirect('/login');
});

it('shows a module and 404s for one that does not exist', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->get('/academy/listening')->assertOk()->assertSee('Listening well')->assertSee('Check your understanding');
    $this->actingAs($student)->get('/academy/nonsense')->assertNotFound();
    $this->actingAs($student)->post('/academy/nonsense', ['answers' => [0, 0, 0]])->assertNotFound();
});

it('marks a module passed with enough right answers and shows why', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->post('/academy/role', ['answers' => answersFor('role')])->assertOk()->assertSee('Well done, you passed')->assertSee('3 of 3');

    $row = TrainingCompletion::where('user_id', $student->id)->sole();
    expect($row->module)->toBe('role')->and($row->best_percent)->toBe(100)->and($row->passed_at)->not->toBeNull();
});

it('lets a student try again after a failed attempt, and keeps the best score', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->post('/academy/role', ['answers' => answersFor('role', false)])->assertOk()->assertSee('Not quite yet')->assertSee('Best answer');
    $row = TrainingCompletion::sole();
    expect($row->passed_at)->toBeNull()->and($row->best_percent)->toBe(0);

    $this->actingAs($student)->post('/academy/role', ['answers' => answersFor('role')])->assertSee('Well done');
    expect(TrainingCompletion::count())->toBe(1)->and(TrainingCompletion::sole()->passed_at)->not->toBeNull();

    $this->actingAs($student)->post('/academy/role', ['answers' => answersFor('role', false)]);   // a later bad attempt never undoes a pass
    expect(TrainingCompletion::sole()->passed_at)->not->toBeNull()->and(TrainingCompletion::sole()->best_percent)->toBe(100);
});

it('needs every question answered with a real option', function (array $answers) {
    $student = User::factory()->create();

    $this->actingAs($student)->post('/academy/role', ['answers' => $answers])->assertSessionHasErrors();
    expect(TrainingCompletion::count())->toBe(0);
})->with([
    'none' => [[]],
    'one missing' => [[1, 1]],
    'out of range' => [[1, 1, 9]],
    'not numbers' => [['a', 'b', 'c']],
]);

it('keeps each student\'s progress to themselves', function () {
    $a = User::factory()->create();
    $b = User::factory()->create();
    TrainingCompletion::forceCreate(['user_id' => $a->id, 'module' => 'role', 'best_percent' => 100, 'passed_at' => now()]);

    $this->actingAs($b)->get('/academy')->assertSee('0 of 5 modules done');
    $this->actingAs($a)->get('/academy')->assertSee('1 of 5 modules done');
});

it('stops applications until the academy is finished', function () {
    config(['safespace.peer_training.required' => true]);
    $student = User::factory()->create();
    $form = ['motivation' => str_repeat('I want to help other students. ', 3), 'agree' => '1'];

    $this->actingAs($student)->post('/peer-support', $form)->assertRedirect('/academy');
    expect(PeerApplication::count())->toBe(0);

    $this->actingAs($student)->get('/peer-support')->assertSee('0 of 5 modules done');

    passAll($student);
    $this->actingAs($student)->post('/peer-support', $form)->assertRedirect('/peer-support');
    expect(PeerApplication::count())->toBe(1);
});

it('lets the rule be switched off in the settings file', function () {
    config(['safespace.peer_training.required' => false]);
    $student = User::factory()->create();

    $this->actingAs($student)->post('/peer-support', ['motivation' => str_repeat('I want to help other students. ', 3), 'agree' => '1'])->assertRedirect('/peer-support');
    expect(PeerApplication::count())->toBe(1);
});

it('shows counsellors how far an applicant got in the academy', function () {
    $student = User::factory()->create(['alias' => 'QuietOtter42']);
    TrainingCompletion::forceCreate(['user_id' => $student->id, 'module' => 'role', 'best_percent' => 100, 'passed_at' => now()]);
    $application = new PeerApplication(['motivation' => str_repeat('I want to help. ', 5)]);
    $application->user()->associate($student);
    $application->save();

    $this->actingAs(User::factory()->create(['role' => Role::Counsellor]))->get('/counsellor/applications')->assertOk()->assertSee('Academy: 1 of 5 modules passed');
});

it('gives a certificate only after every module is passed, with the alias and nothing else', function () {
    $student = User::factory()->create(['alias' => 'QuietOtter42']);

    $this->actingAs($student)->get('/academy/certificate')->assertNotFound();

    passAll($student);
    $this->actingAs($student)->get('/academy/certificate')->assertOk()->assertSee('QuietOtter42')->assertSee('Peer supporter academy');
});

it('includes academy progress in the student\'s own data export and removes it with the account', function () {
    $student = User::factory()->create();
    passAll($student);

    $export = app(\App\Services\PersonalDataExport::class)->build($student);
    expect($export['peer_academy'])->toHaveCount(5);

    app(\App\Services\AccountDeletion::class)->delete($student);
    expect(TrainingCompletion::count())->toBe(0);
});
