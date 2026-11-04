{{-- The message list. Also returned on its own when the page checks for new messages. --}}
<ol class="bubbles" id="messages" data-count="{{ $conversation->messages->count() }}">
    @php $lastDay = null; @endphp
    @forelse ($conversation->messages as $message)
        @php
            $mine = (int) $message->sender_id === $me->id;
            $day = $message->created_at->isToday() ? 'Today' : ($message->created_at->isYesterday() ? 'Yesterday' : $message->created_at->format('l j F'));
            $flagged = \App\Enums\SafetyLevel::tryFrom($message->risk_level)?->needsCounsellorReview();
        @endphp
        @if ($day !== $lastDay)
            <li class="day" aria-hidden="true">{{ $day }}</li>
            @php $lastDay = $day; @endphp
        @endif
        <li class="bubble {{ $mine ? 'mine' : 'theirs' }}" id="m-{{ $message->public_id }}" @if ($loop->last) data-last="1" @endif>
            <div class="who">{{ $mine ? 'You' : $message->sender->alias }}, {{ $message->created_at->format('g:i a') }}</div>
            @if ($message->is_removed)
                <div class="text muted"><em>This message was removed by a moderator.</em></div>
            @else
                <div class="text">{{ $message->body }}</div>
            @endif
            @if ($flagged)
                <div class="bubble-flag">
                    @if ($mine)
                        A counsellor has been told about this message so they can check you're okay.
                    @else
                        This message may mean they need more support. A counsellor has been alerted. Please don't promise to keep it secret.
                    @endif
                </div>
            @endif
            @if (! $mine && ! $message->is_removed)
                @includeIf('posts.partials.report', ['item' => $message, 'type' => 'chat_message', 'compact' => true])
            @endif
        </li>
    @empty
        <li class="muted" style="text-align:center; padding:20px 0">No messages yet. Say hello and share as much or as little as you like.</li>
    @endforelse
</ol>
<span id="latest"></span>
