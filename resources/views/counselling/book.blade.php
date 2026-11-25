@extends('layouts.app')

@section('title', 'Book a session')

@push('styles')
<style>
    .day { margin-top: 14px; }
    .day h3 { margin: 0 0 8px; font-size: 1rem; }
    .slots { display: flex; flex-wrap: wrap; gap: 8px; }
    .slot input { position: absolute; opacity: 0; pointer-events: none; }
    .slot span { display: inline-block; padding: 9px 14px; border: 2px solid var(--line); border-radius: 999px; background: var(--surface); cursor: pointer; font-weight: 600; }
    .slot input:checked + span { border-color: var(--green); background: var(--green-soft); color: var(--green); }
    .slot input:focus-visible + span { outline: 3px solid var(--green); outline-offset: 2px; }
</style>
@endpush

@section('content')
<a class="back" href="{{ route('counselling.team') }}">&larr; Counselling team</a>

<div class="card">
    <h1 style="margin-bottom:4px">{{ $profile->display_name }}</h1>
    @if ($profile->title)<p class="muted" style="margin:0">{{ $profile->title }}</p>@endif
    @if ($profile->bio)<p>{{ $profile->bio }}</p>@endif
    <p class="hint" style="margin:0">Sessions are {{ $profile->session_minutes }} minutes. You can book up to {{ $profile->max_days_ahead }} days ahead.</p>
</div>

<form method="POST" action="{{ route('counselling.book.store', $profile) }}" novalidate>
    @csrf
    <div class="card" style="margin-top:16px">
        <h2 style="margin-top:0">1. Choose a time</h2>
        @if ($days->isEmpty())
            <p class="muted" style="margin:0">No times are open right now. Please check again soon, or <a href="{{ route('counselling.create') }}">ask for any counsellor</a>.</p>
        @else
            @foreach ($days as $date => $starts)
                <div class="day">
                    <h3>{{ \Illuminate\Support\Carbon::parse($date)->format('l j M') }}</h3>
                    <div class="slots" role="radiogroup" aria-label="Times on {{ \Illuminate\Support\Carbon::parse($date)->format('l j M') }}">
                        @foreach ($starts as $start)
                            <label class="slot"><input type="radio" name="slot" value="{{ $start->format('Y-m-d\TH:i') }}" @checked(old('slot') === $start->format('Y-m-d\TH:i'))><span>{{ $start->format('g:i a') }}</span></label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        @endif
        @error('slot') <p class="error" style="margin-top:10px">{{ $message }}</p> @enderror
    </div>

    @if ($days->isNotEmpty())
        <div class="card" style="margin-top:16px">
            <h2 style="margin-top:0">2. Tell us a little</h2>

            <label for="topic">What would you like to talk about?</label>
            <select id="topic" name="topic" required @error('topic') aria-invalid="true" @enderror>
                <option value="">Choose one</option>
                @foreach ($topics as $key => $label)<option value="{{ $key }}" @selected(old('topic') === $key)>{{ $label }}</option>@endforeach
            </select>
            @error('topic') <p class="error">{{ $message }}</p> @enderror

            <label for="mode">How would you like to talk?</label>
            <select id="mode" name="mode" required @error('mode') aria-invalid="true" @enderror>
                <option value="">Choose one</option>
                @foreach ($profile->modes as $mode)<option value="{{ $mode }}" @selected(old('mode') === $mode)>{{ $modeLabels[$mode] ?? $mode }}</option>@endforeach
            </select>
            @error('mode') <p class="error">{{ $message }}</p> @enderror

            <div id="phone-field" @if (old('mode') !== 'phone') hidden @endif>
                <label for="phone">Number for your counsellor to call</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="off" maxlength="20" value="{{ old('phone') }}" placeholder="For example: 0712 345 678" @error('phone') aria-invalid="true" @enderror>
                <p class="hint">Only this counsellor can see it, and it is deleted after your session.</p>
                @error('phone') <p class="error">{{ $message }}</p> @enderror
            </div>
            <p class="hint" id="video-hint" @if (old('mode') !== 'online') hidden @endif>The video link appears here 10 minutes before your session. Heads up: on Google Meet or Teams your counsellor may see the name on your account, so you may prefer a phone call if you want to stay anonymous.</p>
            @if ($profile->office_note)<p class="hint" id="office-hint" @if (old('mode') !== 'in_person') hidden @endif>In person: {{ $profile->office_note }}</p>@endif

            <label for="note">Anything you'd like your counsellor to know? <span class="muted">(optional)</span></label>
            <textarea id="note" name="note" rows="3" maxlength="1000" @error('note') aria-invalid="true" @enderror>{{ old('note') }}</textarea>
            <p class="hint">{{ config('safespace.booking.topics_note') }}</p>
            @error('note') <p class="error">{{ $message }}</p> @enderror

            <button type="submit" class="btn">Book this session</button>
        </div>
    @endif
</form>

<div class="card card-soft" style="margin-top:16px">
    <p style="margin:0">If you are in danger right now, don't wait for a session. <a href="{{ route('help') }}">Get help now</a>.</p>
</div>

<script>
    (function () {
        var mode = document.getElementById('mode');
        if (!mode) return;
        function show() {
            var phone = document.getElementById('phone-field'), video = document.getElementById('video-hint'), office = document.getElementById('office-hint');
            if (phone) phone.hidden = mode.value !== 'phone';
            if (video) video.hidden = mode.value !== 'online';
            if (office) office.hidden = mode.value !== 'in_person';
        }
        mode.addEventListener('change', show);
        show();
    })();
</script>
@endsection
