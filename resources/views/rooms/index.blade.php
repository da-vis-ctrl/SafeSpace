@extends('layouts.app')

@section('title', 'Support rooms')

@push('styles')
<style>
    .rooms-intro { margin-bottom: 20px; }
    .rooms-intro p { color: var(--muted); margin: 0; }
    .room-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin: 0; padding: 0; list-style: none; }
    .room-card { display: flex; gap: 16px; height: 100%; padding: 18px; background: var(--surface); border: 1px solid var(--line); border-radius: 16px; text-decoration: none; color: var(--ink); }
    .room-card:hover { color: var(--ink); border-color: hsl(var(--room-h) 45% 55%); background: hsl(var(--room-h) 60% 98%); }
    [data-mode="dark"] .room-card:hover { background: hsl(var(--room-h) 25% 14%); }
    .room-card .name { display: block; font-weight: 700; font-size: 1.05rem; }
    .room-card .desc { display: block; color: var(--muted); font-size: .95rem; margin-top: 2px; }
    .room-card .activity { display: block; color: var(--muted); font-size: .85rem; margin-top: 10px; }
    .room-card .activity strong { color: var(--ink); }
    @media (max-width: 600px) { .room-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<div class="rooms-intro">
    <h1>Support rooms</h1>
    <p>Talk with students who understand. Everyone appears by their alias, and you can read without posting.</p>
</div>

@if ($rooms->isEmpty())
    <div class="card"><p class="muted" style="margin:0">There are no rooms open right now.</p></div>
@else
    <ul class="room-grid">
        @foreach ($rooms as $room)
            <li>
                <a class="room-card" href="{{ route('rooms.show', $room) }}" style="--room-h: {{ \App\Support\RoomStyle::hue($room->slug) }}">
                    @include('partials.room-icon', ['room' => $room])
                    <span>
                        <span class="name">{{ $room->name }}@if ($room->isSeasonal() && $room->season_ends_on) <span class="badge badge-plain" style="margin-left:6px">Open until {{ $room->season_ends_on->format('j M') }}</span>@endif</span>
                        <span class="desc">{{ $room->description }}</span>
                        <span class="activity">
                            <strong>{{ $room->posts_count }}</strong> {{ \Illuminate\Support\Str::plural('post', $room->posts_count) }}@if ($room->posts_max_created_at), latest {{ \Illuminate\Support\Carbon::parse($room->posts_max_created_at)->diffForHumans() }}@endif
                        </span>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
@endif

<p class="hint" style="margin-top:20px">Keep it anonymous: don't share your real name, phone number or registration number, or anyone else's.</p>
@endsection
