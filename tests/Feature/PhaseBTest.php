<?php

use App\Enums\Role;
use App\Enums\SafetyLevel;
use App\Models\AuditLog;
use App\Models\CounsellorQuestion;
use App\Models\MoodEntry;
use App\Models\Post;
use App\Models\SafetyEvent;
use App\Models\SafetyTerm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function askQuestion(User $student, string $body = 'How can I cope with exam pressure when I have three papers in one week?', ?string $topic = 'academic')
{
    return test()->actingAs($student)->post(route('questions.store'), ['body' => $body, 'topic' => $topic]);
}

function answered(array $attrs = []): CounsellorQuestion
{
    $q = new CounsellorQuestion(['topic' => 'academic', 'body' => $attrs['body'] ?? 'Private original wording with my lecturer\'s name']);
    $q->asker()->associate($attrs['asker'] ?? User::factory()->create());
    $q->forceFill(array_merge([
        'status' => 'answered',
        'public_question' => 'A cleaned-up public question',
        'answer' => 'A helpful public answer',
        'answered_at' => now(),
    ], collect($attrs)->except(['asker', 'body'])->all()))->save();

    return $q;
}

// ---- Ask a counsellor ----

it('lets a student ask a question, stored encrypted and not yet public', function () {
    $student = User::factory()->create();

    askQuestion($student)->assertRedirect();

    $q = CounsellorQuestion::sole();
    expect($q->status)->toBe('pending')
        ->and(DB::table('counsellor_questions')->value('body'))->not->toContain('exam pressure');

    // Another student can't open it or see it on the board.
    $other = User::factory()->create();
    $this->actingAs($other)->get(route('questions.show', $q))->assertNotFound();
    $this->actingAs($other)->get(route('questions.index'))->assertDontSee('three papers');
    // The asker can.
    $this->actingAs($student)->get(route('questions.show', $q))->assertOk()->assertSee('three papers');
});

it('refuses questions with contact details or too little detail', function () {
    $student = User::factory()->create();

    askQuestion($student, 'Please call me on 0712 345 678 about my exams')->assertSessionHasErrors('body');
    askQuestion($student, 'Help?')->assertSessionHasErrors('body');
    expect(CounsellorQuestion::count())->toBe(0);
});

it('limits how many questions a student can have waiting', function () {
    config(['safespace.questions.max_pending_per_student' => 2]);
    $student = User::factory()->create();

    askQuestion($student, 'Question one about managing my study timetable');
    askQuestion($student, 'Question two about managing my study timetable');
    askQuestion($student, 'One more question about managing my timetable')->assertSessionHasErrors('body');

    expect(CounsellorQuestion::count())->toBe(2);
});

it('keeps staff from asking questions', function (Role $role) {
    askQuestion(User::factory()->create(['role' => $role]))->assertForbidden();
})->with([Role::Counsellor, Role::Moderator, Role::Admin]);

it('raises a safety alert for a high-risk question and shows the student where to get help', function () {
    SafetyTerm::forceCreate(['phrase' => '[test-high]', 'language' => 'en', 'level' => SafetyLevel::High, 'weight' => 5]);
    $student = User::factory()->create();

    askQuestion($student, 'I keep thinking [test-high] and do not know what to do')
        ->assertSessionHas('safety_flagged', true);

    $q = CounsellorQuestion::sole();
    expect($q->risk_level)->toBe('HIGH')
        ->and(SafetyEvent::where('source_type', 'counsellor_question')->where('source_id', $q->id)->exists())->toBeTrue();

    $this->actingAs($student)->get(route('questions.show', $q))->assertSee('Get help now');
});

it('lets a counsellor publish an edited version, never showing who asked', function () {
    $student = User::factory()->create(['alias' => 'QuietRiver42']);
    askQuestion($student, 'My lecturer Dr Otieno shouts at me in class. How do I cope with this?');
    $q = CounsellorQuestion::sole();
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->get(route('questions.answer.edit', $q))
        ->assertOk()->assertSee('Dr Otieno')->assertDontSee('QuietRiver42');

    $this->actingAs($counsellor)->put(route('questions.answer.update', $q), [
        'decision' => 'answer',
        'public_question' => 'A lecturer shouts at me in class. How do I cope with this?',
        'answer' => 'You can speak to your class rep or the dean of students.',
    ])->assertRedirect(route('questions.answer.index'));

    expect(AuditLog::where('action', 'QUESTION_ANSWERED')->exists())->toBeTrue();

    $reader = User::factory()->create();
    $this->actingAs($reader)->get(route('questions.index'))
        ->assertSee('A lecturer shouts at me in class')
        ->assertDontSee('Dr Otieno')
        ->assertDontSee('QuietRiver42');
    $this->actingAs($reader)->get(route('questions.show', $q))
        ->assertOk()->assertSee('dean of students')->assertDontSee('Dr Otieno')->assertDontSee('Remove my question');
});

it('stops a counsellor publishing a question that still has contact details', function () {
    askQuestion(User::factory()->create());
    $q = CounsellorQuestion::sole();

    $this->actingAs(User::factory()->create(['role' => Role::Counsellor]))->put(route('questions.answer.update', $q), [
        'decision' => 'answer', 'public_question' => 'Email me at someone@example.com', 'answer' => 'Answer',
    ])->assertSessionHasErrors('public_question');

    expect($q->fresh()->status)->toBe('pending');
});

it('lets a counsellor decline with a private note only the student sees', function () {
    $student = User::factory()->create();
    askQuestion($student);
    $q = CounsellorQuestion::sole();
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->put(route('questions.answer.update', $q), ['decision' => 'decline'])
        ->assertSessionHasErrors('note_to_student');

    $this->actingAs($counsellor)->put(route('questions.answer.update', $q), [
        'decision' => 'decline', 'note_to_student' => 'This sounds personal, so please ask for a counsellor.',
    ]);

    $this->actingAs($student)->get(route('questions.show', $q))->assertSee('please ask for a counsellor');
    $this->actingAs(User::factory()->create())->get(route('questions.show', $q))->assertNotFound();
});

it('keeps the answering pages for counsellors only', function (Role $role) {
    $q = answered();
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get(route('questions.answer.index'))->assertForbidden();
    $this->actingAs($user)->put(route('questions.answer.update', $q), ['decision' => 'decline', 'note_to_student' => 'x'])->assertForbidden();
})->with([Role::Student, Role::PeerSupporter, Role::Moderator, Role::Admin]);

it('lets only the asker withdraw their question', function () {
    $student = User::factory()->create();
    $q = answered(['asker' => $student]);

    $this->actingAs(User::factory()->create())->delete(route('questions.destroy', $q))->assertNotFound();
    expect($q->fresh())->not->toBeNull();

    $this->actingAs($student)->delete(route('questions.destroy', $q))->assertRedirect(route('questions.index'));
    expect(CounsellorQuestion::count())->toBe(0);
});

it('never puts the asker in the page source or JSON of a question', function () {
    $q = answered();

    expect($q->toArray())->not->toHaveKeys(['user_id', 'body', 'note_to_student', 'answered_by']);
});

it('includes questions in the data download and deletes them with the account', function () {
    $student = User::factory()->create();
    answered(['asker' => $student, 'body' => 'My own original words']);

    $export = app(\App\Services\PersonalDataExport::class)->build($student);
    expect($export['ask_a_counsellor_questions'][0]['your_question'])->toBe('My own original words');

    app(\App\Services\AccountDeletion::class)->delete($student);
    expect(CounsellorQuestion::count())->toBe(0);
});

// ---- Who has seen my data ----

it('shows a student staff actions on their content, by role only', function () {
    $student = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $student->id]);
    $moderator = User::factory()->create(['role' => Role::Moderator, 'alias' => 'ModAlias77']);
    AuditLog::record($moderator, 'POST_HIDDEN', $post, 'Shared someone else\'s photo');

    // Actions on someone else's things are not listed.
    AuditLog::record($moderator, 'POST_HIDDEN', Post::factory()->create(), 'Not yours');

    $this->actingAs($student)->get(route('settings.data-access'))
        ->assertOk()
        ->assertSee('A moderator')
        ->assertSee('hid one of your posts')
        ->assertSee('Shared someone else')
        ->assertDontSee('ModAlias77')
        ->assertDontSee('Not yours');
});

it('records when a counsellor reads a flagged chat message, and tells the sender', function () {
    SafetyTerm::forceCreate(['phrase' => '[test-high]', 'language' => 'en', 'level' => SafetyLevel::High, 'weight' => 5]);
    $student = User::factory()->create();
    $profile = \App\Models\SupporterProfile::forceCreate([
        'user_id' => User::factory()->create(['role' => Role::PeerSupporter])->id,
        'kind' => 'peer', 'headline' => 'Here to listen', 'story' => 'I found first year hard and got through it with help.',
        'topics' => ['academic'], 'accepting_chats' => true, 'is_verified' => true, 'verified_at' => now(),
    ]);
    $this->actingAs($student)->post(route('chats.start', $profile));
    $conversation = \App\Models\Conversation::where('student_id', $student->id)->sole();
    $this->actingAs($student)->post(route('chats.send', $conversation), ['body' => 'I feel [test-high] tonight']);
    $alert = SafetyEvent::where('source_type', 'chat_message')->sole();

    $this->actingAs(User::factory()->create(['role' => Role::Counsellor]))->get(route('counsellor.chat-alerts.show', $alert))->assertOk();

    $this->actingAs($student)->get(route('settings.data-access'))
        ->assertSee('A counsellor')
        ->assertSee('read one flagged message');
});

it('shows an empty state when nobody has acted on the account', function () {
    $this->actingAs(User::factory()->create())->get(route('settings.data-access'))
        ->assertOk()->assertSee('Nothing to show');
});

// ---- Anonymous insights ----

it('keeps insights for admins only', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))->get(route('admin.insights'))->assertForbidden();
})->with([Role::Student, Role::PeerSupporter, Role::Counsellor, Role::Moderator]);

it('hides any figure from fewer than the minimum number of students', function () {
    config(['safespace.insights.min_group_size' => 10]);
    $admin = User::factory()->create(['role' => Role::Admin]);

    // 9 students checked in this week: too few to show.
    User::factory()->count(9)->create()->each(fn ($u) => MoodEntry::forceCreate(['user_id' => $u->id, 'mood' => 1, 'entry_date' => now()->toDateString()]));
    $mood = app(\App\Services\Insights::class)->moodByWeek()->last();
    expect($mood['average'])->toBeNull()->and($mood['students'])->toBeNull();

    // The 10th makes it visible.
    MoodEntry::forceCreate(['user_id' => User::factory()->create()->id, 'mood' => 5, 'entry_date' => now()->toDateString()]);
    $mood = app(\App\Services\Insights::class)->moodByWeek()->last();
    expect($mood['students'])->toBe(10)->and($mood['average'])->toBe(1.4);

    $this->actingAs($admin)->get(route('admin.insights'))->assertOk()->assertSee('1.4')->assertSee('Fewer than 10 students');
});

it('hides room totals when fewer than the minimum number of students posted', function () {
    $post = Post::factory()->create();
    Post::factory()->count(30)->create(['room_id' => $post->room_id, 'user_id' => $post->user_id]); // 31 posts, 1 author

    $row = app(\App\Services\Insights::class)->roomActivity()->firstWhere('room', $post->room->name);
    expect($row['posts'])->toBeNull();
});

it('never shows aliases or written content on the insights page', function () {
    $student = User::factory()->create(['alias' => 'SecretAlias11']);
    Post::factory()->count(12)->create(['title' => 'Very private title']);
    MoodEntry::forceCreate(['user_id' => $student->id, 'mood' => 2, 'note' => 'my private note', 'entry_date' => now()->toDateString()]);

    $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get(route('admin.insights'))
        ->assertOk()
        ->assertDontSee('SecretAlias11')
        ->assertDontSee('Very private title')
        ->assertDontSee('my private note');
});
