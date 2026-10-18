<?php

use App\Enums\Role;
use App\Enums\SafetyLevel;
use App\Models\JournalEntry;
use App\Models\Post;
use App\Models\SafetyEvent;
use App\Models\SafetyTerm;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function flag(Model $source, SafetyLevel $level): SafetyEvent
{
    $event = new SafetyEvent(['level' => $level, 'score' => 5]);
    $event->user()->associate(User::factory()->create());
    $event->source()->associate($source);
    $event->save();

    return $event;
}

it('ranks safety levels so higher risk always outranks lower', function () {
    expect(SafetyLevel::Crisis->isAtLeast(SafetyLevel::High))->toBeTrue()
        ->and(SafetyLevel::Low->isAtLeast(SafetyLevel::Moderate))->toBeFalse()
        ->and(SafetyLevel::High->needsCounsellorReview())->toBeTrue()
        ->and(SafetyLevel::Moderate->needsCounsellorReview())->toBeFalse();
});

it('stores terms in lower case and allows the same phrase once per language', function () {
    $term = SafetyTerm::create(['phrase' => '  Overwhelmed ', 'language' => 'en', 'level' => SafetyLevel::Low]);
    expect($term->fresh()->phrase)->toBe('overwhelmed');

    SafetyTerm::create(['phrase' => 'overwhelmed', 'language' => 'sheng', 'level' => SafetyLevel::Low]); // different language: fine

    expect(fn () => SafetyTerm::create(['phrase' => 'OVERWHELMED', 'language' => 'en', 'level' => SafetyLevel::Low]))
        ->toThrow(QueryException::class);
});

it('links a safety event to the flagged post using a short type name', function () {
    $post = Post::factory()->create();
    $event = flag($post, SafetyLevel::High);

    expect($event->fresh()->source->is($post))->toBeTrue()
        ->and(DB::table('safety_events')->value('source_type'))->toBe('post');
});

it('refuses to create safety events for private journals', function () {
    $journal = JournalEntry::factory()->create();
    $event = new SafetyEvent(['level' => SafetyLevel::Crisis, 'score' => 10]);
    $event->user()->associate($journal->user);
    $event->source_type = 'journal';
    $event->source_id = $journal->id;

    expect(fn () => $event->save())->toThrow(LogicException::class);
});

it('keeps the event when the counsellor who handled it is deleted', function () {
    $counsellor = User::factory()->role(Role::Counsellor)->create();
    $event = flag(Post::factory()->create(), SafetyLevel::High);
    $event->forceFill(['handled_by' => $counsellor->id, 'handled_at' => now(), 'status' => 'acknowledged'])->save();

    $counsellor->delete();

    expect($event->fresh())->not->toBeNull()
        ->and($event->fresh()->handled_by)->toBeNull();
});

it('seeds only placeholder safety terms', function () {
    $this->seed();

    expect(SafetyTerm::count())->toBe(9)
        ->and(SafetyTerm::where('is_placeholder', false)->count())->toBe(0);
});