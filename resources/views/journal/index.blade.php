@extends('layouts.app')

@section('title', 'Your journal')

@section('content')
<div class="card">
    <h1>Your journal</h1>
    <p>A private place to write things down. Only you can see it in SafeSpace.</p>
    <a class="btn" href="{{ route('journal.create') }}">New entry</a>
</div>

@if ($entries->isEmpty())
    <p class="muted" style="margin-top:16px">You haven't written anything yet. Your entries will appear here.</p>
@else
    <ul class="settings-list">
        @foreach ($entries as $entry)
            <li>
                <a href="{{ route('journal.show', $entry) }}">
                    <span>
                        <span class="what">{{ $entry->title ?: 'Untitled entry' }}</span>
                        <span class="detail">
                            {{ $entry->created_at->format('D j M Y') }}
                            · {{ mb_substr($entry->body, 0, 80) }}{{ mb_strlen($entry->body) > 80 ? '…' : '' }}
                        </span>
                    </span>
                    <span class="go" aria-hidden="true">&rsaquo;</span>
                </a>
            </li>
        @endforeach
    </ul>

    @if ($entries->hasPages())
        <nav aria-label="Journal pages" style="display:flex; justify-content:space-between; margin-top:16px">
            @if ($entries->previousPageUrl())
                <a href="{{ $entries->previousPageUrl() }}">&larr; Newer</a>
            @else
                <span></span>
            @endif

            <span class="muted">Page {{ $entries->currentPage() }} of {{ $entries->lastPage() }}</span>

            @if ($entries->nextPageUrl())
                <a href="{{ $entries->nextPageUrl() }}">Older &rarr;</a>
            @else
                <span></span>
            @endif
        </nav>
    @endif
@endif
@endsection