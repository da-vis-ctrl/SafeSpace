@extends('layouts.app')

@section('title', $post->title)

@push('styles')
<style>
    .post-room { display: inline-flex; align-items: center; gap: 8px; text-decoration: none; color: var(--muted); font-weight: 700; font-size: .95rem; margin-bottom: 14px; }
    .post-room:hover { color: var(--ink); }
    .post-body { font-size: 1.1rem; line-height: 1.7; margin-top: 14px; }
    .post-tools { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-top: 20px; padding-top: 14px; border-top: 1px solid var(--line); }
    .composer { margin-top: 8px; padding-top: 4px; }
    .composer textarea { min-height: 110px; }
    .composer-foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .composer-foot .btn { margin-top: 12px; }
    .reply-tools { margin-top: 6px; display: flex; gap: 14px; }
    .reply-tools .btn-link { font-size: .88rem; color: var(--muted); }
</style>
@endpush

@section('content')
@php $me = auth()->user(); @endphp

<a class="back" href="{{ route('rooms.show', $post->room) }}">&larr; Back to {{ $post->room->name }}</a>

@if (session('safety_held'))
    @include('partials.safety-held')
    <div style="height:16px"></div>
@endif

<article class="card">
    @if ($post->status === 'held')
        <div class="notice" style="margin:0 0 14px">This post is waiting for a counsellor to look at it. Only you and the support team can see it.</div>
    @elseif ($post->status !== 'visible')
        <div class="notice" style="margin:0 0 14px">This post is hidden from other students. Only you and the moderators can see it.</div>
    @endif

    <a class="post-room" href="{{ route('rooms.show', $post->room) }}">
        @include('partials.room-icon', ['room' => $post->room, 'size' => 'sm'])
        {{ $post->room->name }}
    </a>

    <h1>{{ $post->title }}</h1>
    <div class="meta" style="margin-top:10px">
        @include('partials.author', ['user' => $post->author])
        <span>{{ $post->created_at->diffForHumans() }}</span>
    </div>

    <div class="text post-body">{{ $post->body }}</div>

    @php $authorProfile = $post->author->supporterProfile; @endphp
    @if ($authorProfile && $authorProfile->canTakeChats() && (int) $post->user_id !== $me->id && \App\Support\StudentArea::allows($me))
        <div class="card card-soft" style="margin-top:18px; padding:16px 18px">
            <div class="spread">
                <span><strong>{{ $post->author->alias }}</strong> is a {{ strtolower($authorProfile->kindLabel()) }} checked by the counselling office.</span>
                <a class="btn btn-sm" href="{{ route('supporters.show', $authorProfile) }}">Talk to them one-to-one</a>
            </div>
        </div>
    @endif

    <div class="post-tools">
        <div class="row">
            @includeIf('posts.partials.reactions', ['post' => $post])
        </div>
        <div class="row">
            @includeIf('posts.partials.report', ['item' => $post, 'type' => 'post'])
            @can('delete', $post)
                <details>
                    <summary class="btn-link danger" style="list-style:none; cursor:pointer">Delete post</summary>
                    <form method="POST" action="{{ route('posts.destroy', $post) }}" style="margin-top:8px">
                        @csrf
                        @method('DELETE')
                        <p class="hint" style="margin:0 0 8px">This removes your post and every reply to it. It can't be undone.</p>
                        <button type="submit" class="btn btn-danger btn-sm">Yes, delete my post</button>
                    </form>
                </details>
            @endcan
        </div>
    </div>
</article>

<section class="card" aria-labelledby="replies-heading">
    <h2 id="replies-heading">
        @if ($comments->isEmpty()) Replies @else {{ $comments->count() }} {{ \Illuminate\Support\Str::plural('reply', $comments->count()) }} @endif
    </h2>

    @if ($comments->isEmpty())
        <p class="muted">No replies yet.@if ($canReply) A few kind words can mean a lot.@endif</p>
    @else
        <ol class="replies">
            @foreach ($comments as $comment)
                <li id="reply-{{ $comment->public_id }}">
                    <span class="avatar avatar-sm" aria-hidden="true">{{ strtoupper(substr($comment->author->alias, 0, 1)) }}</span>
                    <div class="meta">
                        @include('partials.author', ['user' => $comment->author, 'avatar' => false])
                        <span>{{ $comment->created_at->diffForHumans() }}</span>
                    </div>
                    @if ($comment->status === 'held')
                        <p class="hint" style="margin:6px 0 0">Waiting for a counsellor to look at it. Only you can see this reply.</p>
                    @elseif ($comment->status !== 'visible')
                        <p class="hint" style="margin:6px 0 0">Hidden from others. Only you can see this reply.</p>
                    @endif
                    <div class="text" style="margin-top:4px">{{ $comment->body }}</div>
                    <div class="reply-tools">
                        @includeIf('posts.partials.report', ['item' => $comment, 'type' => 'comment'])
                        @can('delete', $comment)
                            <form method="POST" action="{{ route('comments.destroy', $comment) }}" class="inline-form">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-link">Delete my reply</button>
                            </form>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ol>
    @endif

    @if ($canReply)
        <form method="POST" action="{{ route('comments.store', $post) }}" class="composer" novalidate>
            @csrf
            @include('posts.partials.reply-coach')
            <label for="reply-body">Write a reply</label>
            <textarea id="reply-body" name="body" rows="4" maxlength="2000" required
                      placeholder="Share what helped you, or just let them know they're not alone."
                      aria-describedby="reply-hint @error('body') reply-error @enderror"
                      @error('body') aria-invalid="true" @enderror>{{ old('body') }}</textarea>
            @error('body') <p class="error" id="reply-error">{{ $message }}</p> @enderror
            <div class="composer-foot">
                <p class="hint" id="reply-hint">Replying as <strong>{{ $me->alias }}</strong></p>
                <button type="submit" class="btn">Reply</button>
            </div>
        </form>
    @elseif (! \App\Support\StudentArea::allows($me))
        <p class="hint">Staff accounts can read rooms but don't post in them.</p>
    @endif
</section>
@endsection
