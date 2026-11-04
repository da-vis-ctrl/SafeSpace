@extends('layouts.app')

@section('title', 'Mentors and peer supporters')

@push('styles')
<style>
    .filters { display: flex; flex-wrap: wrap; gap: 6px; margin: 18px 0 0; }
    .filters a { padding: 6px 14px; border-radius: 999px; border: 1px solid var(--line); background: var(--surface); text-decoration: none; color: var(--ink); font-size: .92rem; }
    .filters a[aria-current="true"] { background: var(--accent); border-color: var(--accent); color: #fff; }
    [data-mode="dark"] .filters a[aria-current="true"] { color: #1b1530; }
    .people { list-style: none; margin: 16px 0 0; padding: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .people > li { display: flex; flex-direction: column; gap: 12px; padding: 20px; background: var(--surface); border: 1px solid var(--line); border-radius: 16px; }
    .people .headline { margin: 0; }
    .people .foot { margin-top: auto; display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; }
    @media (max-width: 640px) { .people { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<h1>Mentors and peer supporters</h1>
<p class="muted" style="margin:0">Students and graduates who've been where you are, trained to listen. Every profile is checked by the counselling office. You start the chat, and you can end it any time.</p>

<nav class="filters" aria-label="Filter by topic">
    <a href="{{ route('supporters.index') }}" @if (! $topic) aria-current="true" @endif>Everyone</a>
    @foreach ($topics as $key => $label)
        <a href="{{ route('supporters.index', ['topic' => $key]) }}" @if ($topic === $key) aria-current="true" @endif>{{ $label }}</a>
    @endforeach
</nav>

@if ($profiles->isEmpty())
    <div class="card" style="margin-top:16px">
        <h2>No one here yet{{ $topic ? ' for this topic' : '' }}</h2>
        <p class="muted" style="margin:0">Peer supporters appear once the counselling office has checked their profile. In the meantime, the <a href="{{ route('rooms.index') }}">support rooms</a> and <a href="{{ route('counselling.index') }}">counsellors</a> are here for you.</p>
    </div>
@else
    <ul class="people">
        @foreach ($profiles as $profile)
            <li>
                <a href="{{ route('supporters.show', $profile) }}" style="text-decoration:none">
                    @include('supporters.partials.person', ['profile' => $profile])
                </a>
                <p class="headline">{{ $profile->headline }}</p>
                @if ($profile->topics)
                    <ul class="chips">
                        @foreach ($profile->topics as $key)
                            <li>{{ $topics[$key] ?? $key }}</li>
                        @endforeach
                    </ul>
                @endif
                <div class="foot">
                    @include('supporters.partials.verified')
                    @if ($profile->accepting_chats)
                        <a class="btn btn-sm" href="{{ route('supporters.show', $profile) }}">View and talk</a>
                    @else
                        <span class="badge badge-plain">Not taking new chats</span>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
@endif

@if (auth()->user()->hasRole(\App\Enums\Role::Student))
    <p class="hint" style="margin-top:20px">Been through something and want to help others? <a href="{{ route('peer.apply') }}">Become a peer supporter</a>.</p>
@endif
@endsection
