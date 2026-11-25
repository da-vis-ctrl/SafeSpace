@extends('layouts.app')

@section('title', 'Counselling request')

@push('styles')
<style>
    .steps { display: flex; gap: 0; margin: 18px 0 4px; padding: 0; list-style: none; }
    .steps li { flex: 1; position: relative; padding-top: 22px; font-size: .9rem; color: var(--muted); text-align: center; }
    .steps li::before { content: ""; position: absolute; top: 6px; left: 0; right: 0; height: 3px; background: var(--line); }
    .steps li::after { content: ""; position: absolute; top: 0; left: calc(50% - 7px); width: 14px; height: 14px; border-radius: 50%; background: var(--surface); border: 3px solid var(--line); }
    .steps li.done { color: var(--ink); font-weight: 700; }
    .steps li.done::before, .steps li.done::after { background: var(--green); border-color: var(--green); }
    .facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; margin: 18px 0 0; }
    .facts div { background: var(--bg); border-radius: 12px; padding: 10px 14px; }
    .facts dt { font-size: .85rem; color: var(--muted); }
    .facts dd { margin: 2px 0 0; font-weight: 700; }
    .bubbles { list-style: none; margin: 8px 0 0; padding: 0; display: grid; gap: 10px; }
    .bubble { max-width: 85%; padding: 12px 16px; border-radius: 16px; background: var(--bg); }
    .bubble.mine { margin-left: auto; background: var(--green-soft); border-bottom-right-radius: 6px; }
    .bubble.theirs { border-bottom-left-radius: 6px; }
    .bubble .who { font-size: .85rem; color: var(--muted); margin-bottom: 2px; }
</style>
@endpush

@section('content')
@php
    $me = auth()->user();
    $order = ['submitted' => 0, 'accepted' => 1, 'scheduled' => 2, 'closed' => 3];
    $reached = $order[$supportRequest->status] ?? -1;
    $isStudent = (int) $supportRequest->student_id === $me->id;
@endphp

<a class="back" href="{{ $isCounsellor ? route('counsellor.home') : route('counselling.index') }}">&larr; {{ $isCounsellor ? 'Counsellor area' : 'Counselling' }}</a>

@if (session('safety_urgent') && $isStudent)
    <div class="card card-soft" role="alert" style="margin-bottom:16px">
        <h2>We've marked this as urgent</h2>
        <p style="margin:0 0 4px">A counsellor will see it first. If you are in danger or thinking about harming yourself, please don't wait.</p>
        <a class="btn" href="{{ route('help') }}">Get help now</a>
    </div>
@endif

<div class="card">
    <div class="spread">
        <h1 style="margin:0">{{ $topics[$supportRequest->topic] ?? 'Counselling request' }}</h1>
        <span class="badge {{ $supportRequest->priority === 'urgent' && $isCounsellor ? 'badge-danger' : '' }}">
            {{ $supportRequest->statusLabel() }}@if ($isCounsellor && $supportRequest->priority === 'urgent'), urgent @endif
        </span>
    </div>

    @if ($supportRequest->status === 'cancelled')
        <p class="muted">This request was cancelled{{ $supportRequest->closed_at ? ' ' . $supportRequest->closed_at->diffForHumans() : '' }}.</p>
    @else
        <ol class="steps" aria-label="Progress">
            <li class="{{ $reached >= 0 ? 'done' : '' }}">Sent</li>
            <li class="{{ $reached >= 1 ? 'done' : '' }}">Counsellor on it</li>
            <li class="{{ $reached >= 2 ? 'done' : '' }}">Session booked</li>
            <li class="{{ $reached >= 3 ? 'done' : '' }}">Closed</li>
        </ol>
    @endif

    <dl class="facts">
        <div><dt>Way to talk</dt><dd>{{ $modes[$supportRequest->preferred_mode] ?? $supportRequest->preferred_mode }}</dd></div>
        <div><dt>Counsellor</dt><dd>{{ $supportRequest->counsellor?->alias ?? 'Not assigned yet' }}</dd></div>
        @if ($supportRequest->scheduled_for && $supportRequest->status === 'scheduled' && ! $supportRequest->isBookedSession())
            <div><dt>Session</dt><dd>{{ $supportRequest->scheduled_for->format('l j M, g:i a') }}</dd></div>
        @endif
        @if ($isCounsellor)
            <div><dt>Student</dt><dd>{{ $supportRequest->student->alias }}</dd></div>
        @endif
    </dl>
</div>

@if ($supportRequest->isBookedSession())
    @php
        $profile = $supportRequest->counsellor?->counsellorProfile;
        $joinOpens = $supportRequest->scheduled_for->copy()->subMinutes((int) config('safespace.booking.join_minutes_before', 10));
    @endphp
    <section class="card" aria-labelledby="session-card">
        <h2 id="session-card" style="margin-top:0">Your session</h2>
        <p style="margin:0 0 4px"><strong>{{ $supportRequest->scheduled_for->format('l j M Y, g:i a') }}</strong> to {{ $supportRequest->endsAt()->format('g:i a') }}@if ($profile), with {{ $profile->display_name }}@endif</p>

        @if ($supportRequest->preferred_mode === 'online')
            @if ($isCounsellor || $supportRequest->canJoinNow())
                <p style="margin:8px 0 0"><a class="btn" href="{{ $supportRequest->meeting_url }}" target="_blank" rel="noopener noreferrer">Join video session</a></p>
                <p class="hint">Opens Google Meet or Teams in a new tab. @unless ($isCounsellor) Your counsellor may see the name on your account there. @endunless</p>
            @else
                <p class="muted" style="margin:8px 0 0">Video session. The join button appears here at {{ $joinOpens->format('g:i a') }}, {{ config('safespace.booking.join_minutes_before') }} minutes before it starts.</p>
            @endif
        @elseif ($supportRequest->preferred_mode === 'phone')
            @if ($isCounsellor && $supportRequest->session_phone)
                <p style="margin:8px 0 0">Call the student on <strong>{{ $supportRequest->session_phone }}</strong> at the session time. This number is deleted when you close the session.</p>
                <p><a class="btn" href="tel:{{ preg_replace('/[^0-9+]/', '', $supportRequest->session_phone) }}">Call now</a></p>
            @else
                <p class="muted" style="margin:8px 0 0">Phone session. Your counsellor will call the number you gave. Keep your phone nearby.</p>
            @endif
        @else
            <p class="muted" style="margin:8px 0 0">In person{{ $profile?->office_note ? ': ' . $profile->office_note : '' }}.</p>
        @endif

        <p style="margin:12px 0 0"><a href="{{ route('counselling.calendar', $supportRequest) }}">Add to my calendar</a></p>
    </section>
@endif

<section class="card" aria-labelledby="conversation">
    <h2 id="conversation">Conversation</h2>
    <ul class="bubbles">
        <li class="bubble {{ $isStudent ? 'mine' : 'theirs' }}">
            <div class="who">{{ $isStudent ? 'You' : $supportRequest->student->alias }}, {{ $supportRequest->created_at->format('j M, g:i a') }}</div>
            <div class="text">{{ $supportRequest->message }}</div>
        </li>
        @foreach ($supportRequest->messages as $message)
            @php $mine = (int) $message->sender_id === $me->id; @endphp
            <li class="bubble {{ $mine ? 'mine' : 'theirs' }}" @if ($loop->last) id="latest" @endif>
                <div class="who">{{ $mine ? 'You' : ($message->sender?->alias ?? 'Former counsellor') }}, {{ $message->created_at->format('j M, g:i a') }}</div>
                <div class="text">{{ $message->body }}</div>
            </li>
        @endforeach
    </ul>

    @if ($supportRequest->counsellor_id === null && $isStudent)
        <p class="hint" style="margin-top:14px">A counsellor hasn't picked this up yet. You'll be able to message each other once they do.</p>
    @endif

    @can('message', $supportRequest)
        @if ($supportRequest->counsellor_id !== null)
            <form method="POST" action="{{ route('counselling.message', $supportRequest) }}" novalidate style="margin-top:14px">
                @csrf
                <label for="body">Write a message</label>
                <textarea id="body" name="body" rows="3" maxlength="3000" required
                          @if ($errors->message->has('body')) aria-invalid="true" aria-describedby="body-error" @endif>{{ old('body') }}</textarea>
                @if ($errors->message->has('body'))
                    <p class="error" id="body-error">{{ $errors->message->first('body') }}</p>
                @endif
                <button type="submit" class="btn">Send</button>
            </form>
        @endif
    @endcan
</section>

@if ($isCounsellor)
    <section class="card" aria-labelledby="manage">
        <h2 id="manage">Manage this request</h2>
        <form method="POST" action="{{ route('counsellor.requests.update', $supportRequest) }}" novalidate>
            @csrf
            @method('PUT')
            <div class="grid-2" style="margin-top:0">
                <div>
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        @foreach (['accepted' => 'A counsellor is on it', 'scheduled' => 'Session booked', 'closed' => 'Closed'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $supportRequest->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="priority">Priority</label>
                    <select id="priority" name="priority">
                        <option value="normal" @selected(old('priority', $supportRequest->priority) === 'normal')>Normal</option>
                        <option value="urgent" @selected(old('priority', $supportRequest->priority) === 'urgent')>Urgent</option>
                    </select>
                </div>
            </div>
            <label for="scheduled_for">Session date and time <span class="muted">(when booked)</span></label>
            <input id="scheduled_for" name="scheduled_for" type="datetime-local"
                   value="{{ old('scheduled_for', $supportRequest->scheduled_for?->format('Y-m-d\TH:i')) }}"
                   @if ($errors->manage->has('scheduled_for')) aria-invalid="true" aria-describedby="scheduled-error" @endif>
            @if ($errors->manage->has('scheduled_for'))
                <p class="error" id="scheduled-error">{{ $errors->manage->first('scheduled_for') }}</p>
            @endif
            <button type="submit" class="btn">Save</button>
        </form>
    </section>
@endif

@can('cancel', $supportRequest)
    <details class="card" style="margin-top:16px">
        <summary><strong>Cancel this request</strong></summary>
        <p>If you no longer need to talk, you can cancel. You can always ask again.</p>
        <form method="POST" action="{{ route('counselling.cancel', $supportRequest) }}">
            @csrf
            <button type="submit" class="btn btn-ghost">Yes, cancel my request</button>
        </form>
    </details>
@endcan
@endsection
