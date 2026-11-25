@extends('layouts.app')

@section('title', $room->name)

@push('styles')
<style>
    .room-head { display: flex; gap: 18px; align-items: center; margin-bottom: 8px; }
    .room-head h1 { margin: 0; }
    .room-head p { margin: 4px 0 0; color: var(--muted); }
    .room-actions { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 18px; flex-wrap: wrap; }
</style>
@endpush

@section('content')
<a class="back" href="{{ route('rooms.index') }}">&larr; All rooms</a>

<div class="room-head">
    @include('partials.room-icon', ['room' => $room, 'size' => 'lg'])
    <div>
        <h1>{{ $room->name }}</h1>
        @if ($room->description)<p>{{ $room->description }}</p>@endif
    </div>
</div>

@if ($tips->isNotEmpty())
    <section class="card card-soft" style="margin-top:16px" aria-label="Tips from the counselling team">
        <strong>From the counselling team</strong>
        <ul style="margin:8px 0 0; padding-left:20px">@foreach ($tips as $tip)<li>{{ $tip->body }}</li>@endforeach</ul>
    </section>
@endif

<div class="room-actions">
    <span class="muted">{{ $posts->total() }} {{ \Illuminate\Support\Str::plural('post', $posts->total()) }}, newest first</span>
    @if (\App\Support\StudentArea::allows(auth()->user()))
        <a class="btn" style="margin-top:0" href="{{ route('posts.create', $room) }}">Write a post</a>
    @endif
</div>

@if ($posts->isEmpty())
    <div class="card" style="margin-top:16px">
        <h2>Nobody has posted here yet</h2>
        <p class="muted" style="margin:0">If something's on your mind, you could be the first. Someone else is probably wondering the same thing.</p>
    </div>
@else
    <ul class="threads">
        @foreach ($posts as $post)
            <li>
                <a class="thread" href="{{ route('posts.show', $post) }}">
                    <h3>{{ $post->title }}</h3>
                    <p class="excerpt">{{ \Illuminate\Support\Str::limit($post->body, 170) }}</p>
                    <div class="meta">
                        @include('partials.author', ['user' => $post->author])
                        <span>{{ $post->created_at->diffForHumans() }}</span>
                        <span class="count-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5.5A1.5 1.5 0 0 1 5.5 4h13A1.5 1.5 0 0 1 20 5.5v9a1.5 1.5 0 0 1-1.5 1.5H9l-5 4z"/></svg>
                            {{ $post->comments_count }} {{ \Illuminate\Support\Str::plural('reply', $post->comments_count) }}
                        </span>
                    </div>
                </a>
            </li>
        @endforeach
    </ul>

    @if ($posts->hasPages())
        <nav class="pager" aria-label="Room pages">
            @if ($posts->previousPageUrl()) <a href="{{ $posts->previousPageUrl() }}">&larr; Newer</a> @else <span></span> @endif
            <span class="muted">Page {{ $posts->currentPage() }} of {{ $posts->lastPage() }}</span>
            @if ($posts->nextPageUrl()) <a href="{{ $posts->nextPageUrl() }}">Older &rarr;</a> @else <span></span> @endif
        </nav>
    @endif
@endif
@endsection
