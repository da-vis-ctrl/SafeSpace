@extends('layouts.app')

@section('title', 'Moderation')

@push('styles')
<style>
    .reported { padding: 18px 20px; }
    .quote { margin: 10px 0; padding: 10px 14px; border-left: 3px solid var(--line); background: var(--bg); border-radius: 0 10px 10px 0; }
    .reasons { list-style: none; margin: 0; padding: 0; display: grid; gap: 4px; font-size: .92rem; }
    .decide { display: flex; gap: 8px; flex-wrap: wrap; align-items: flex-end; margin-top: 12px; }
    .decide input[type=text] { flex: 1; min-width: 200px; margin: 0; }
    .decide .btn { margin: 0; }
</style>
@endpush

@section('content')
<h1>Moderation</h1>
<p class="muted">Reported posts, replies, chat messages and student events. New student events waiting for approval are in <a href="{{ route('events.review') }}">Review events</a>. You see only what was reported: never journals, mood check-ins, counselling conversations or whole chats.</p>

<h2 style="margin-top:24px">Reported <span class="muted" style="font-weight:400">({{ $items->count() }})</span></h2>
@forelse ($items as $row)
    @php
        $item = $row['item'];
        $label = ['post' => 'Room post', 'comment' => 'Room reply', 'chat_message' => 'Chat message', 'event' => 'Student event'][$row['type']];
        $author = match ($row['type']) { 'chat_message' => $item->sender, 'event' => $item->organiser, default => $item->author };
        $text = match ($row['type']) { 'post' => $item->title . "\n\n" . $item->body, 'event' => $item->title . "\n\n" . $item->description, default => $item->body };
    @endphp
    <div class="card reported" style="margin-top:12px">
        <div class="spread">
            <strong>{{ $label }} by {{ $author?->alias ?? 'a deleted account' }}</strong>
            <span class="badge badge-warn">{{ $row['reports']->count() }} {{ \Illuminate\Support\Str::plural('report', $row['reports']->count()) }}</span>
        </div>
        <div class="quote text">{{ \Illuminate\Support\Str::limit($text, 600) }}</div>
        <ul class="reasons">
            @foreach ($row['reports'] as $report)
                <li>{{ config('safespace.report_reasons.' . $report->reason, $report->reason) }}@if ($report->details): <span class="muted">"{{ $report->details }}"</span>@endif <span class="muted">{{ $report->created_at->diffForHumans() }}</span></li>
            @endforeach
        </ul>
        @if ($row['type'] === 'event' && $item->isVisible())
            <p style="margin:8px 0 0"><a href="{{ route('events.show', $item) }}">See the event</a></p>
        @elseif ($row['type'] !== 'chat_message' && $row['type'] !== 'event' && $item->status === 'visible')
            @php $postForLink = $row['type'] === 'post' ? $item : $item->post; @endphp
            <p style="margin:8px 0 0"><a href="{{ route('posts.show', $postForLink) }}@if ($row['type'] === 'comment')#reply-{{ $item->public_id }}@endif">See it in the room</a></p>
        @endif
        <form method="POST" action="{{ route('moderation.decide') }}" class="decide">
            @csrf
            <input type="hidden" name="type" value="{{ $row['type'] }}">
            <input type="hidden" name="item" value="{{ $item->public_id }}">
            <label for="note-{{ $item->public_id }}" style="position:absolute; left:-9999px">Reason for the record</label>
            <input id="note-{{ $item->public_id }}" name="note" type="text" maxlength="255" placeholder="Reason for the record (optional)">
            <button type="submit" name="decision" value="hide" class="btn btn-danger">{{ $row['type'] === 'chat_message' ? 'Remove message' : ($row['type'] === 'event' ? 'Take down' : 'Hide') }}</button>
            <button type="submit" name="decision" value="dismiss" class="btn btn-ghost">Dismiss</button>
        </form>
    </div>
@empty
    <div class="card" style="margin-top:12px"><p class="muted" style="margin:0">Nothing has been reported. Thank you for keeping the rooms kind.</p></div>
@endforelse

@if ($hidden->isNotEmpty())
    <h2 style="margin-top:28px">Recently hidden posts</h2>
    <ul class="threads">
        @foreach ($hidden as $post)
            <li style="padding:14px 20px" class="spread">
                <span><strong>{{ $post->title }}</strong> <span class="muted">in {{ $post->room?->name }}</span></span>
                <form method="POST" action="{{ route('moderation.restore', $post) }}" class="inline-form">
                    @csrf
                    <button type="submit" class="btn-link">Make visible again</button>
                </form>
            </li>
        @endforeach
    </ul>
@endif
@endsection
