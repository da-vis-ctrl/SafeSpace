@extends('layouts.app')

@section('title', 'Mood check-in')

@push('styles')
<style>
    .mood-form fieldset { border: 0; padding: 0; margin: 20px 0 0; min-width: 0; }
    .mood-form legend { font-weight: 600; padding: 0; }
    .pick { position: relative; margin: 0; font-weight: 400; cursor: pointer; }
    .pick input { position: absolute; opacity: 0; width: 1px; height: 1px; }

    /* Faces (one choice) */
    .faces { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px; margin-top: 8px; }
    .face-box { display: flex; flex-direction: column; align-items: center; gap: 4px; min-height: 80px; padding: 10px 4px; border: 1px solid var(--line); border-radius: 10px; background: var(--surface); text-align: center; }
    .face-box .emoji { font-size: 1.9rem; line-height: 1; }
    .face-box .word { font-size: .8rem; line-height: 1.2; color: var(--muted); }
    .pick input:checked + .face-box { border: 2px solid var(--green); background: var(--green-soft); }
    .pick input:checked + .face-box .word { color: var(--ink); font-weight: 600; }

    /* Feeling chips (many choices) */
    .chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
    .chips .pick { display: inline-block; }
    .chip-box { display: inline-block; padding: 8px 14px; border: 1px solid var(--field); border-radius: 999px; background: var(--surface); font-size: .95rem; }
    .pick input:checked + .chip-box { background: var(--green); border-color: var(--green); color: var(--on-primary); }

    .pick input:focus-visible + .face-box,
    .pick input:focus-visible + .chip-box { outline: 3px solid #f2b84b; outline-offset: 2px; }

    /* History */
    .mood-history { list-style: none; margin: 12px 0 0; padding: 0; }
    .mood-history li { display: flex; gap: 12px; align-items: flex-start; padding: 12px 0; }
    .mood-history li + li { border-top: 1px solid var(--line); }
    .mood-history .emoji { font-size: 1.6rem; line-height: 1.2; }
    .mood-history .note { margin-top: 4px; white-space: pre-line; overflow-wrap: anywhere; }

    @media (max-width: 380px) {
        .face-box .word { font-size: .72rem; }
    }
</style>
@endpush

@section('content')
@php
    $chosenMood = (int) old('mood', $today?->mood);
    $chosenFeelings = old('feelings', $today?->feelings ?? []);
@endphp

<div class="card">
    <h1>How are you today?</h1>
    @if ($today)
        <p class="hint">You've already checked in today. You can change it until midnight.</p>
    @else
        <p class="hint">Pick the face closest to how you feel. There's no right or wrong answer.</p>
    @endif

    <form method="POST" action="{{ route('mood.store') }}" class="mood-form" novalidate>
        @csrf

        <fieldset @error('mood') aria-describedby="mood-error" @enderror>
            <legend>Your mood</legend>
            <div class="faces">
                @foreach ($levels as $value => $level)
                    <label class="pick">
                        <input type="radio" name="mood" value="{{ $value }}" @checked($chosenMood === $value) required>
                        <span class="face-box">
                            <span class="emoji" aria-hidden="true">{{ $level['emoji'] }}</span>
                            <span class="word">{{ $level['label'] }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('mood')
                <p class="error" id="mood-error">{{ $message }}</p>
            @enderror
        </fieldset>

        <fieldset>
            <legend>What are you feeling? <span class="muted">(optional, pick any)</span></legend>
            <div class="chips">
                @foreach ($feelings as $key => $label)
                    <label class="pick">
                        <input type="checkbox" name="feelings[]" value="{{ $key }}" @checked(in_array($key, $chosenFeelings, true))>
                        <span class="chip-box">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('feelings.*')
                <p class="error">{{ $message }}</p>
            @enderror
        </fieldset>

        <label for="note">Anything you want to remember about today? <span class="muted">(optional)</span></label>
        <textarea id="note" name="note" rows="3" maxlength="1000"
                  aria-describedby="note-hint @error('note') note-error @enderror"
                  @error('note') aria-invalid="true" @enderror>{{ old('note', $today?->note) }}</textarea>
        <p class="hint" id="note-hint">Only you can see this. Notes and feelings are stored encrypted.</p>
        @error('note')
            <p class="error" id="note-error">{{ $message }}</p>
        @enderror

        <button type="submit" class="btn">{{ $today ? "Update today's check-in" : 'Save check-in' }}</button>
    </form>
</div>

<div class="card">
    <div class="spread">
        <h2 style="margin:0">Your last 30 days</h2>
        <a href="{{ route('mood.year') }}">See your year in colour</a>
    </div>

    @if ($entries->isEmpty())
        <p class="muted">Your check-ins will appear here.</p>
    @else
        <ul class="mood-history">
            @foreach ($entries as $entry)
                @php $level = \App\Support\Moods::level($entry->mood); @endphp
                <li>
                    <span class="emoji" aria-hidden="true">{{ $level['emoji'] }}</span>
                    <div>
                        <strong>{{ $entry->entry_date->isToday() ? 'Today' : $entry->entry_date->format('D j M') }}</strong>
                        · {{ $level['label'] }}
                        @if ($entry->feelings)
                            <div class="muted">
                                {{ collect($entry->feelings)->map(fn ($key) => $feelings[$key] ?? $key)->join(', ') }}
                            </div>
                        @endif
                        @if ($entry->note)
                            <div class="note">{{ $entry->note }}</div>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    <p class="hint" style="margin-top:16px">
        Feeling low for a while? You don't have to manage it alone.
        <a href="{{ route('help') }}">Get help now</a>
    </p>
</div>
@endsection