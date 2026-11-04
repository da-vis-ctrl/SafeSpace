{{-- Supportive reactions. Only counts are shown, never who reacted. --}}
@php
    $icons = [
        'support' => 'M12 20s-7-4.4-9-8.6C1.6 8.2 3.6 5 6.8 5c2 0 3.4 1.1 5.2 3 1.8-1.9 3.2-3 5.2-3 3.2 0 5.2 3.2 3.8 6.4C19 15.6 12 20 12 20z',
        'relate' => 'M7 11v9H4v-9zM7 11l4-7c1.4 0 2.3 1 2 2.4L12.4 10H18a2 2 0 0 1 2 2.3l-1.1 6A2 2 0 0 1 16.9 20H7',
        'hug' => 'M8 8a3 3 0 1 0 0-.01M16 8a3 3 0 1 0 0-.01M3 20c.5-3.3 2.4-5.5 5-5.5 1.6 0 3 .8 4 2 1-1.2 2.4-2 4-2 2.6 0 4.5 2.2 5 5.5',
    ];
    $canReact = $post->status === 'visible' && \App\Support\StudentArea::allows(auth()->user());
@endphp
<div class="row" id="reactions" style="gap:8px">
    @foreach (config('safespace.reaction_types') as $type => $label)
        @php $count = (int) ($reactionCounts[$type] ?? 0); $mine = in_array($type, $myReactions ?? [], true); @endphp
        @if ($canReact)
            <form method="POST" action="{{ route('reactions.toggle', $post) }}" class="inline-form">
                @csrf
                <input type="hidden" name="type" value="{{ $type }}">
                <button type="submit" class="reaction {{ $mine ? 'on' : '' }}" aria-pressed="{{ $mine ? 'true' : 'false' }}" title="{{ $label }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icons[$type] ?? $icons['support'] }}"/></svg>
                    <span>{{ $label }}</span>@if ($count)<strong>{{ $count }}</strong>@endif
                </button>
            </form>
        @elseif ($count)
            <span class="reaction" aria-label="{{ $count }} {{ $label }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="{{ $icons[$type] ?? $icons['support'] }}"/></svg>
                <span>{{ $label }}</span><strong>{{ $count }}</strong>
            </span>
        @endif
    @endforeach
</div>
