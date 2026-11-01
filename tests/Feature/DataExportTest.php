<?php

use App\Models\JournalEntry;
use App\Models\MoodEntry;
use App\Models\Post;
use App\Models\SupportRequest;
use App\Models\User;
use App\Services\RecoveryCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function exportStudent(): User
{
    return User::factory()->create(['password' => 'current-pass-1']);
}

it('downloads a private JSON file after checking the password', function () {
    $student = exportStudent();

    $response = $this->actingAs($student)
        ->post('/settings/export', ['current_password' => 'current-pass-1'])
        ->assertOk()
        ->assertJsonPath('account.alias', $student->alias);

    expect($response->headers->get('Content-Disposition'))->toContain('attachment')->toContain('.json')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('includes the student\'s own journal, mood notes, posts and counselling requests, readable', function () {
    $student = exportStudent();
    JournalEntry::factory()->create(['user_id' => $student->id, 'body' => 'My private words']);
    MoodEntry::factory()->create(['user_id' => $student->id, 'note' => 'Tired today']);
    Post::factory()->create(['user_id' => $student->id, 'title' => 'My post title']);
    SupportRequest::factory()->create(['student_id' => $student->id, 'message' => 'I need to talk']);

    $this->actingAs($student)
        ->post('/settings/export', ['current_password' => 'current-pass-1'])
        ->assertJsonFragment(['body' => 'My private words'])
        ->assertJsonFragment(['note' => 'Tired today'])
        ->assertJsonFragment(['title' => 'My post title'])
        ->assertJsonFragment(['message' => 'I need to talk']);
});

it('never includes another student\'s data', function () {
    $student = exportStudent();
    $other = User::factory()->create();
    JournalEntry::factory()->create(['user_id' => $other->id, 'body' => 'Not yours to see']);

    $content = $this->actingAs($student)
        ->post('/settings/export', ['current_password' => 'current-pass-1'])
        ->getContent();

    expect($content)->not->toContain('Not yours to see')
        ->and($content)->not->toContain($other->alias);
});

it('never includes the password hash, recovery code hashes or internal IDs', function () {
    $student = exportStudent();
    app(RecoveryCodes::class)->regenerate($student);

    $response = $this->actingAs($student)->post('/settings/export', ['current_password' => 'current-pass-1']);
    $content = $response->getContent();

    expect($content)->not->toContain($student->fresh()->password)
        ->and($content)->not->toContain('code_hash')
        ->and($content)->not->toContain('remember_token')
        ->and($response->json('account'))->not->toHaveKey('id');
});

it('refuses the download when the password is wrong', function () {
    $this->actingAs(exportStudent())
        ->post('/settings/export', ['current_password' => 'a-wrong-guess-9'])
        ->assertRedirect()
        ->assertSessionHasErrorsIn('export', 'current_password');
});

it('sends guests to the login page instead of exporting', function () {
    $this->post('/settings/export', ['current_password' => 'anything'])->assertRedirect('/login');
});

it('shows the export page on a plain link, but only downloads from the button', function () {
    $response = $this->actingAs(exportStudent())->get('/settings/export')->assertOk();

    expect($response->headers->get('Content-Disposition'))->toBeNull(); // a page, not a file
});

it('limits how often the export can be tried', function () {
    $this->actingAs(exportStudent());

    foreach (range(1, 5) as $i) {
        $this->post('/settings/export', ['current_password' => 'wrong-guess-' . $i]);
    }

    $this->post('/settings/export', ['current_password' => 'wrong-guess-6'])->assertStatus(429);
});