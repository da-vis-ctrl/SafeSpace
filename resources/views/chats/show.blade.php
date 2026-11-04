@extends('layouts.app')

@section('title', 'Chat')

@push('styles')
<style>
    .chat-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .chat-box { max-height: 60vh; overflow-y: auto; padding: 4px 2px; }
    .chat-actions { display: flex; gap: 16px; flex-wrap: wrap; margin-top: 12px; }
    .chat-actions form { margin: 0; }
    .composer-row { display: flex; gap: 10px; align-items: flex-end; margin-top: 14px; }
    .composer-row textarea { margin: 0; min-height: 52px; resize: vertical; }
    .composer-row .btn { margin: 0; }
</style>
@endpush

@section('content')
@php
    $iAmStudent = (int) $conversation->student_id === $me->id;
    $other = $conversation->otherPerson($me);
    $profile = $conversation->supporter->supporterProfile;
    $name = $iAmStudent ? ($profile?->display_name ?: $other->alias) : $other->alias;
@endphp

<a class="back" href="{{ route('chats.index') }}">&larr; Chats</a>

@if (session('safety_held'))
    @include('partials.safety-held', ['delivered' => true])
    <div style="height:16px"></div>
@endif

<div class="card">
    <div class="chat-head">
        <span class="person">
            <span class="person-mark" aria-hidden="true">{{ strtoupper(mb_substr($name, 0, 1)) }}</span>
            <span>
                <span class="person-name">{{ $name }}</span>
                <span class="person-kind">{{ $iAmStudent ? ($profile?->kindLabel() ?? 'Supporter') : 'Student you are supporting' }}</span>
            </span>
        </span>
        @if (! $conversation->isOpen())
            <span class="badge badge-plain">Ended {{ $conversation->ended_at?->diffForHumans() }}</span>
        @endif
    </div>

    @unless ($iAmStudent)
        <details style="margin-top:14px">
            <summary><strong>Supporting someone well</strong></summary>
            <ul style="margin:8px 0 0; padding-left:20px">
                <li>Listen first. Ask how they feel before sharing your own story.</li>
                <li>Share what helped you, not what they "should" do. Don't diagnose.</li>
                <li>If they might be in danger, tell them about <a href="{{ route('help') }}">Get help now</a> and encourage a counsellor. Never promise to keep danger secret.</li>
                <li>Keep the chat here. Don't swap numbers or arrange to meet.</li>
            </ul>
        </details>
    @endunless

    <div class="chat-box" id="chat-box" style="margin-top:16px" aria-live="polite">
        @include('chats.partials.messages')
    </div>

    @can('send', $conversation)
        <form method="POST" action="{{ route('chats.send', $conversation) }}" novalidate id="chat-form">
            @csrf
            <label for="body" class="visually-hidden" style="position:absolute; left:-9999px">Message</label>
            <div class="composer-row">
                <textarea id="body" name="body" rows="2" maxlength="2000" required placeholder="Write a message"
                          @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body') }}</textarea>
                <button type="submit" class="btn">Send</button>
            </div>
            @error('body') <p class="error" id="body-error">{{ $message }}</p> @enderror
            <p class="hint">Phone numbers, emails and links can't be shared here.</p>
        </form>
    @else
        <p class="muted" style="margin-top:14px">This chat has ended, so no new messages can be sent.
            @if ($iAmStudent) You can <a href="{{ route('supporters.index') }}">talk to someone else</a> or <a href="{{ route('counselling.index') }}">ask for a counsellor</a>.@endif
        </p>
    @endcan

    <div class="chat-actions">
        @can('end', $conversation)
            <details>
                <summary class="btn-link" style="list-style:none; cursor:pointer">End this chat</summary>
                <form method="POST" action="{{ route('chats.end', $conversation) }}" style="margin-top:8px">
                    @csrf
                    <p class="hint" style="margin:0 0 8px">Neither of you will be able to send more messages. You can still read this chat.</p>
                    <button type="submit" class="btn btn-ghost btn-sm">Yes, end the chat</button>
                </form>
            </details>
        @endcan
        @can('block', $conversation)
            <details>
                <summary class="btn-link danger" style="list-style:none; cursor:pointer">Block {{ $name }}</summary>
                <form method="POST" action="{{ route('chats.block', $conversation) }}" style="margin-top:8px">
                    @csrf
                    <p class="hint" style="margin:0 0 8px">The chat ends and they can't message you again. They aren't told why. If something worried you, report the message too.</p>
                    <button type="submit" class="btn btn-danger btn-sm">Block</button>
                </form>
            </details>
        @endcan
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Keep the newest message in view, and check for new messages every 10 seconds while the chat is open.
    (function () {
        var box = document.getElementById('chat-box');
        if (!box) return;
        box.scrollTop = box.scrollHeight;

        @if ($conversation->isOpen())
        var url = @json(route('chats.show', $conversation)) + '?fragment=1';
        setInterval(function () {
            if (document.hidden) return;
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.text() : null; })
                .then(function (html) {
                    if (!html) return;
                    var wrap = document.createElement('div');
                    wrap.innerHTML = html;
                    var fresh = wrap.querySelector('#messages');
                    var current = document.getElementById('messages');
                    if (fresh && current && fresh.dataset.count !== current.dataset.count) {
                        var atBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 80;
                        current.replaceWith(fresh);
                        if (atBottom) box.scrollTop = box.scrollHeight;
                    }
                })
                .catch(function () {});
        }, 10000);
        @endif
    })();
</script>
@endpush
