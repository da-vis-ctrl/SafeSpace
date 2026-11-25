@extends('layouts.app')

@section('title', 'Counsellor area')

@push('styles')
<style>
    .alert-row { display: grid; grid-template-columns: auto 1fr auto; gap: 14px; align-items: start; padding: 16px 20px; }
    .level { display: inline-flex; align-items: center; justify-content: center; min-width: 74px; padding: 4px 10px; border-radius: 999px; font-weight: 700; font-size: .82rem; }
    .level-CRISIS { background: var(--danger); color: #fff; }
    .level-HIGH { background: var(--danger-soft); color: var(--danger); }
    .alert-actions { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
    .alert-actions form { margin: 0; }
    .section-head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin-top: 28px; }
    .section-head h2 { margin: 0; }
    .threads .item { padding: 16px 20px; display: flex; justify-content: space-between; gap: 12px; align-items: center; flex-wrap: wrap; }
    @media (max-width: 560px) { .alert-row { grid-template-columns: 1fr; } .alert-actions { justify-content: flex-start; } }
</style>
@endpush

@section('content')
<h1>Counsellor area</h1>
<p class="muted">Safety alerts first, then the students you're supporting. Everything here is confidential.</p>

<div class="row" style="margin:12px 0 0">
    <a class="btn btn-ghost" style="margin:0" href="{{ route('counsellor.sessions') }}">My sessions</a>
    <a class="btn btn-ghost" style="margin:0" href="{{ route('counsellor.availability') }}">My hours</a>
    <a class="btn btn-ghost" style="margin:0" href="{{ route('counsellor.profile') }}">My profile</a>
    <a class="btn btn-ghost" style="margin:0" href="{{ route('counsellor.tips') }}">Room tips</a>
</div>

<div class="section-head">
    <h2>Safety alerts</h2>
    <span class="muted">{{ $alerts->count() }} open</span>
</div>
@if ($alerts->isEmpty())
    <div class="card" style="margin-top:12px"><p class="muted" style="margin:0">No open alerts. When something written in a room, a chat or a request needs a person to look at it, it appears here.</p></div>
@else
    <ul class="threads">
        @foreach ($alerts as $alert)
            @php
                $source = $alert->source;
                $where = ['post' => 'Room post', 'comment' => 'Room reply', 'support_request' => 'Counselling request', 'chat_message' => 'Peer chat message', 'counsellor_question' => 'Ask a counsellor question'][$alert->source_type] ?? 'Content';
                $link = null;
                if ($source && $alert->source_type === 'post') $link = route('posts.show', $source);
                if ($source && $alert->source_type === 'comment' && $source->post) $link = route('posts.show', $source->post) . '#reply-' . $source->public_id;
                if ($source && $alert->source_type === 'support_request' && auth()->user()->can('view', $source)) $link = route('counselling.show', $source);
                if ($source && $alert->source_type === 'chat_message' && Route::has('counsellor.chat-alerts.show')) $link = route('counsellor.chat-alerts.show', $alert);
                if ($source && $alert->source_type === 'counsellor_question' && Route::has('questions.answer.edit')) $link = route('questions.answer.edit', $source);
                $held = $source && in_array($alert->source_type, ['post', 'comment'], true) && $source->status === 'held';
            @endphp
            <li class="alert-row">
                <span class="level level-{{ $alert->level->value }}">{{ ucfirst(strtolower($alert->level->value)) }}</span>
                <div>
                    <strong>{{ $where }}</strong> by {{ $alert->user?->alias ?? 'a deleted account' }}
                    <div class="meta">
                        <span>{{ $alert->created_at->diffForHumans() }}</span>
                        @if ($alert->status === 'acknowledged')<span class="badge badge-plain">Seen by {{ $alert->handler?->alias ?? 'a counsellor' }}</span>@endif
                        @if ($held)<span class="badge badge-warn">Held back from the room</span>@endif
                        @if (! $source)<span>The content has since been deleted</span>@endif
                    </div>
                    @if ($link)<a href="{{ $link }}">Open</a>@endif
                    @if ($alert->user?->emergencyContact && config('safespace.emergency_contact.enabled') && $alert->level->isAtLeast(\App\Enums\SafetyLevel::from(config('safespace.emergency_contact.min_level', 'HIGH'))) && in_array($alert->status, ['open', 'acknowledged'], true))
                        <form method="POST" action="{{ route('counsellor.safety-events.contact', $alert) }}" class="inline-form">
                            @csrf
                            <button class="btn-link" type="submit">This student left an emergency contact: view it (recorded)</button>
                        </form>
                    @endif
                    @if ($source && $alert->source_type === 'support_request' && auth()->user()->can('claim', $source))
                        <form method="POST" action="{{ route('counsellor.requests.claim', $source) }}" class="inline-form">
                            @csrf
                            <button class="btn-link" type="submit">Take this request</button>
                        </form>
                    @endif
                </div>
                <div class="alert-actions">
                    @if ($alert->status === 'open')
                        <form method="POST" action="{{ route('counsellor.safety-events.update', $alert) }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="status" value="acknowledged">
                            <button class="btn btn-ghost btn-sm" type="submit">I'm on it</button>
                        </form>
                    @endif
                    @if ($held)
                        <form method="POST" action="{{ route('counsellor.safety-events.update', $alert) }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="status" value="closed">
                            <input type="hidden" name="release" value="1">
                            <button class="btn btn-ghost btn-sm" type="submit">Close and show in room</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('counsellor.safety-events.update', $alert) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="status" value="closed">
                        <button class="btn btn-sm" type="submit">Close</button>
                    </form>
                </div>
            </li>
        @endforeach
    </ul>
@endif

<div class="section-head">
    <h2>Your students</h2>
    <span class="muted">{{ $mine->count() }} open {{ \Illuminate\Support\Str::plural('request', $mine->count()) }}</span>
</div>
@if ($mine->isEmpty())
    <div class="card" style="margin-top:12px"><p class="muted" style="margin:0">You haven't taken any requests yet.</p></div>
@else
    <ul class="threads">
        @foreach ($mine as $item)
            <li>
                <a class="thread" href="{{ route('counselling.show', $item) }}">
                    <div class="spread">
                        <h3 style="margin:0">{{ $item->student->alias }}: {{ $topics[$item->topic] ?? $item->topic }}</h3>
                        <span class="row">
                            @if ($item->priority === 'urgent')<span class="badge badge-danger">Urgent</span>@endif
                            <span class="badge">{{ $item->statusLabel() }}</span>
                        </span>
                    </div>
                    <div class="meta" style="margin-top:6px">
                        <span>{{ $modes[$item->preferred_mode] ?? $item->preferred_mode }}</span>
                        @if ($item->scheduled_for && $item->status === 'scheduled')<span>Session {{ $item->scheduled_for->format('D j M, g:i a') }}</span>@endif
                        <span>Updated {{ $item->updated_at->diffForHumans() }}</span>
                    </div>
                </a>
            </li>
        @endforeach
    </ul>
@endif

@if (config('safespace.support_request.show_unassigned_queue'))
    <div class="section-head">
        <h2>Waiting for a counsellor</h2>
        <span class="muted">{{ $queue->count() }} waiting</span>
    </div>
    <p class="hint">The student's message is shown only after you take a request.</p>
    @if ($queue->isEmpty())
        <div class="card" style="margin-top:12px"><p class="muted" style="margin:0">Nobody is waiting right now.</p></div>
    @else
        <ul class="threads">
            @foreach ($queue as $item)
                <li class="item">
                    <div>
                        <strong>{{ $topics[$item->topic] ?? $item->topic }}</strong>
                        <div class="meta">
                            @if ($item->priority === 'urgent')<span class="badge badge-danger">Urgent</span>@endif
                            <span>{{ $modes[$item->preferred_mode] ?? $item->preferred_mode }}</span>
                            <span>{{ $item->campus?->name ?? 'No campus given' }}</span>
                            <span>Waiting {{ $item->created_at->diffForHumans(null, true) }}</span>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('counsellor.requests.claim', $item) }}" style="margin:0">
                        @csrf
                        <button type="submit" class="btn btn-sm">Take this request</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
@endif

@includeIf('counsellor.partials.peer-work')
@endsection
