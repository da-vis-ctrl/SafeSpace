@extends('layouts.app')

@section('title', 'Meet the counselling team')

@push('styles')
<style>
    .team { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px; margin-top: 18px; }
    .person { display: flex; flex-direction: column; gap: 8px; }
    .avatar { width: 52px; height: 52px; border-radius: 50%; background: var(--green-soft); color: var(--green); display: grid; place-items: center; font-weight: 800; font-size: 1.15rem; }
    .person h3 { margin: 0; }
    .person .role { color: var(--muted); font-size: .92rem; margin: 0; }
    .tags { display: flex; flex-wrap: wrap; gap: 6px; }
    .person .next { margin-top: auto; padding-top: 8px; font-size: .92rem; }
</style>
@endpush

@section('content')
<a class="back" href="{{ route('counselling.index') }}">&larr; Counselling</a>
<h1>Meet the counselling team</h1>
<p class="muted" style="max-width:40rem">Choose who you'd like to talk to and book a time that suits you. You stay anonymous: counsellors see your alias, not your name. Prefer not to choose? <a href="{{ route('counselling.create') }}">Ask for any counsellor</a> and the next one available will reply.</p>

@if ($profiles->isEmpty())
    <div class="card" style="text-align:center">@include('partials.empty-art')<p class="muted" style="margin:0">No counsellors are taking bookings yet. You can still <a href="{{ route('counselling.create') }}">ask for a counsellor</a> and one will reply here.</p></div>
@else
    <div class="team">
        @foreach ($profiles as $profile)
            <article class="card person">
                <div class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(preg_replace('/^(Dr\.?|Mr\.?|Ms\.?|Mrs\.?)\s+/i', '', $profile->display_name), 0, 1)) }}</div>
                <div>
                    <h3>{{ $profile->display_name }}</h3>
                    @if ($profile->title)<p class="role">{{ $profile->title }}</p>@endif
                </div>
                @if ($profile->bio)<p style="margin:0">{{ $profile->bio }}</p>@endif
                @if ($profile->specialties)<p style="margin:0"><strong>Helps with:</strong> {{ $profile->specialties }}</p>@endif
                @if ($profile->languages)<p style="margin:0"><strong>Speaks:</strong> {{ $profile->languages }}</p>@endif
                <div class="tags">
                    @foreach ($profile->modes as $mode)<span class="badge badge-plain">{{ $modeLabels[$mode] ?? $mode }}</span>@endforeach
                </div>
                <p class="next">
                    @if ($profile->next_slot)
                        Next available: <strong>{{ $profile->next_slot->format('D j M, g:i a') }}</strong>
                    @else
                        <span class="muted">No times open right now.</span>
                    @endif
                </p>
                <a class="btn" style="margin:0" href="{{ route('counselling.book', $profile) }}">See times and book</a>
            </article>
        @endforeach
    </div>
@endif
@endsection
