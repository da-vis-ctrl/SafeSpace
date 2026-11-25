<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\Report;
use App\Models\Room;
use App\Models\User;
use App\Support\Moods; // NEW: turns mood numbers and feeling keys into words
use DateTimeInterface;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Builds a copy of everything SafeSpace holds that belongs to ONE student
 * (Kenya Data Protection Act, 2019: right of access).
 *
 * SECURITY: every field is chosen by name. Nothing is dumped wholesale, so
 * internal IDs, password hashes and recovery-code hashes can never leak,
 * even if new columns are added to a table later.
 */
class PersonalDataExport
{
    public function build(User $user): array
    {
        $posts = $user->posts()->get();
        $comments = Comment::where('user_id', $user->id)->get();
        $reactions = Reaction::where('user_id', $user->id)->get();
        $reports = Report::where('reporter_id', $user->id)->get();

        // Look up public IDs and room names once, instead of one query per row.
        $postIds = $comments->pluck('post_id')->merge($reactions->pluck('post_id'))->unique();
        $postPublicIds = Post::whereIn('id', $postIds)->pluck('public_id', 'id');
        $roomNames = Room::whereIn('id', $posts->pluck('room_id'))->pluck('name', 'id');

        return [
            'about' => 'This file contains the data SafeSpace holds about your account. Keep it private: it includes your journal.',
            'exported_at' => now()->format(DATE_ATOM),

            'account' => [
                'alias' => $user->alias,
                'public_id' => $user->public_id,
                'role' => $user->role->value,
                'status' => $user->status,
                'joined_at' => $this->date($user->created_at),
            ],

            'contact_details' => $user->identity ? [
                'contact_email' => $user->identity->contact_email,
            ] : null,

            'consents' => $user->consents()->get()->map(fn ($c) => [
                'document' => $c->document,
                'version' => $c->version,
                'accepted_at' => $this->date($c->accepted_at),
                'withdrawn_at' => $this->date($c->withdrawn_at),
            ])->values(),

            // NEW: the mood word and the feelings, written as words a student can read.
            'mood_entries' => $user->moodEntries()->orderBy('entry_date')->get()->map(fn ($m) => [
                'date' => $this->date($m->entry_date),
                'mood' => $m->mood,
                'mood_label' => Moods::level($m->mood)['label'],
                'feelings' => collect($m->feelings ?? [])
                    ->map(fn ($key) => Moods::FEELINGS[$key] ?? $key)
                    ->values()
                    ->all(),
                'note' => $m->note,
            ])->values(),

            'journal_entries' => $user->journalEntries()->oldest()->get()->map(fn ($j) => [
                'id' => $j->public_id,
                'title' => $j->title,
                'body' => $j->body,
                'written_at' => $this->date($j->created_at),
                'updated_at' => $this->date($j->updated_at),
            ])->values(),

            'posts' => $posts->map(fn ($p) => [
                'id' => $p->public_id,
                'room' => $roomNames[$p->room_id] ?? null,
                'title' => $p->title,
                'body' => $p->body,
                'status' => $p->status,
                'posted_at' => $this->date($p->created_at),
            ])->values(),

            'comments' => $comments->map(fn ($c) => [
                'id' => $c->public_id,
                'on_post' => $postPublicIds[$c->post_id] ?? null,
                'body' => $c->body,
                'status' => $c->status,
                'posted_at' => $this->date($c->created_at),
            ])->values(),

            'reactions' => $reactions->map(fn ($r) => [
                'on_post' => $postPublicIds[$r->post_id] ?? null,
                'type' => $r->type,
            ])->values(),

            'reports_made' => $reports->map(fn ($r) => [
                'about' => $r->reportable_type,
                'item' => $this->publicIdOf($r->reportable_type, $r->reportable_id),
                'reason' => $r->reason,
                'details' => $r->details,
                'status' => $r->status,
                'reported_at' => $this->date($r->created_at),
            ])->values(),

            'counselling_requests' => $user->supportRequests()->with('messages')->get()->map(fn ($s) => [
                'id' => $s->public_id,
                'topic' => $s->topic,
                'preferred_mode' => $s->preferred_mode,
                'message' => $s->message,
                'identity_shared' => (bool) $s->identity_disclosed,
                'counsellor_assigned' => $s->counsellor_id !== null,
                'status' => $s->status,
                'scheduled_for' => $this->date($s->scheduled_for),
                'requested_at' => $this->date($s->created_at),
                'messages' => $s->messages->map(fn ($m) => [
                    'from' => (int) $m->sender_id === $user->id ? 'you' : 'your counsellor',
                    'message' => $m->body,
                    'sent_at' => $this->date($m->created_at),
                ])->values()->all(),
            ])->values(),

            'coping_toolbox' => $user->copingItems()->oldest()->get()->map(fn ($c) => [
                'idea' => $c->text,
                'added_at' => $this->date($c->created_at),
            ])->values(),

            'emergency_contact' => $user->emergencyContact
                ? ['phone' => $user->emergencyContact->phone, 'school' => $user->emergencyContact->school, 'saved_at' => $this->date($user->emergencyContact->consented_at)]
                : null,

            'programme_days_done' => \App\Models\ProgrammeProgress::where('user_id', $user->id)->get()->map(fn ($p) => [
                'programme' => $p->programme, 'day' => $p->day, 'done_on' => $this->date($p->done_at),
            ])->all(),

            'peer_academy' => $user->trainingCompletions()->get()->map(fn ($t) => [
                'module' => $t->module, 'best_score_percent' => $t->best_percent, 'passed_on' => $this->date($t->passed_at),
            ])->all(),

            'safety_plan' => $user->safetyPlan
                ? collect(\App\Models\SafetyPlan::SECTIONS)->mapWithKeys(fn ($s) => [$s => $user->safetyPlan->{$s}])->all()
                : null,

            'ask_a_counsellor_questions' => \App\Models\CounsellorQuestion::where('user_id', $user->id)->oldest()->get()->map(fn ($q) => [
                'id' => $q->public_id,
                'topic' => $q->topic,
                'your_question' => $q->body,
                'status' => $q->status,
                'published_question' => $q->public_question,
                'answer' => $q->answer,
                'note_to_you' => $q->note_to_student,
                'asked_at' => $this->date($q->created_at),
                'answered_at' => $this->date($q->answered_at),
            ])->values(),

            'peer_supporter_applications' => $user->peerApplications()->get()->map(fn ($a) => [
                'id' => $a->public_id,
                'motivation' => $a->motivation,
                'experience' => $a->experience,
                'availability' => $a->availability,
                'status' => $a->status,
                'decision_note' => $a->decision_note,
                'applied_at' => $this->date($a->created_at),
            ])->values(),

            'supporter_profile' => $user->supporterProfile ? [
                'kind' => $user->supporterProfile->kind,
                'shown_name' => $user->supporterProfile->display_name,
                'headline' => $user->supporterProfile->headline,
                'story' => $user->supporterProfile->story,
                'credentials' => $user->supporterProfile->credentials,
                'checked_by_counselling_office' => $user->supporterProfile->is_verified,
            ] : null,

            'chats' => Conversation::where('student_id', $user->id)->orWhere('supporter_id', $user->id)
                ->with(['student:id,alias', 'supporter:id,alias'])->get()
                ->map(fn ($c) => [
                    'id' => $c->public_id,
                    'with' => (int) $c->student_id === $user->id ? $c->supporter?->alias : $c->student?->alias,
                    'your_role' => (int) $c->student_id === $user->id ? 'student' : 'supporter',
                    'status' => $c->status,
                    'started_at' => $this->date($c->created_at),
                    'messages_you_sent' => ChatMessage::where('conversation_id', $c->id)->where('sender_id', $user->id)
                        ->oldest()->get()->map(fn ($m) => ['message' => $m->body, 'sent_at' => $this->date($m->created_at)])->all(),
                ])->values(),

            'not_included' => [
                'Messages other people sent you in chats: they belong to the person who wrote them. You can still read them in the chat.',
                'Your password and recovery codes: stored only as one-way hashes that cannot be turned back into the originals.',
                'Technical session records (kept for 30 minutes of activity for security).',
                'Safety screening records: how these are shared is awaiting guidance from the university counselling office.',
            ],
        ];
    }

    private function date($value): ?string
    {
        if ($value === null) {
            return null;
        }

        return $value instanceof DateTimeInterface ? $value->format(DATE_ATOM) : (string) $value;
    }

    /** The public ID of a reported post or comment (never its internal number). */
    private function publicIdOf(?string $type, $id): ?string
    {
        $class = $type ? Relation::getMorphedModel($type) : null;

        return $class ? $class::whereKey($id)->value('public_id') : null;
    }
}