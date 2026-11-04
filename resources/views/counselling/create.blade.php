@extends('layouts.app')

@section('title', 'Ask for a counsellor')

@push('styles')
<style>
    .choice-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-top: 8px; }
    .choice { position: relative; margin: 0; font-weight: 400; cursor: pointer; }
    .choice input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .choice span { display: block; padding: 12px 14px; border: 1px solid var(--line); border-radius: 12px; background: var(--surface); }
    .choice input:checked + span { border: 2px solid var(--green); background: var(--green-soft); padding: 11px 13px; font-weight: 700; }
    .choice input:focus-visible + span { outline: 3px solid #f2b84b; outline-offset: 2px; }
    fieldset.plain { border: 0; padding: 0; margin: 20px 0 0; min-width: 0; }
    fieldset.plain legend { font-weight: 700; padding: 0; }
    @media (max-width: 480px) { .choice-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<a class="back" href="{{ route('counselling.index') }}">&larr; Counselling</a>

<div class="card">
    <h1>Ask for a counsellor</h1>
    <p>A counsellor will read this and reply on SafeSpace. You'll see their reply on the request page.</p>

    <form method="POST" action="{{ route('counselling.store') }}" novalidate>
        @csrf

        <fieldset class="plain" @error('topic') aria-describedby="topic-error" @enderror>
            <legend>What would you like to talk about?</legend>
            <div class="choice-grid">
                @foreach ($topics as $key => $label)
                    <label class="choice"><input type="radio" name="topic" value="{{ $key }}" @checked(old('topic') === $key)><span>{{ $label }}</span></label>
                @endforeach
            </div>
            @error('topic') <p class="error" id="topic-error">{{ $message }}</p> @enderror
        </fieldset>

        <fieldset class="plain" @error('preferred_mode') aria-describedby="mode-error" @enderror>
            <legend>How would you like to talk?</legend>
            <div class="choice-grid">
                @foreach ($modes as $key => $label)
                    <label class="choice"><input type="radio" name="preferred_mode" value="{{ $key }}" @checked(old('preferred_mode') === $key)><span>{{ $label }}</span></label>
                @endforeach
            </div>
            @error('preferred_mode') <p class="error" id="mode-error">{{ $message }}</p> @enderror
        </fieldset>

        <label for="message">What's going on?</label>
        <textarea id="message" name="message" rows="7" maxlength="3000" required
                  aria-describedby="message-hint @error('message') message-error @enderror"
                  @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>
        <p class="hint" id="message-hint">
            Only the counsellor who takes your request will read this. It's stored encrypted.
            If you'd like a phone call, you can include a number here; only your counsellor will see it.
        </p>
        @error('message') <p class="error" id="message-error">{{ $message }}</p> @enderror

        @if (auth()->user()->campus)
            <p class="hint">Your request will go to counsellors at <strong>{{ auth()->user()->campus->name }}</strong> first.</p>
        @elseif (Route::has('settings.campus.edit'))
            <p class="hint">Tip: <a href="{{ route('settings.campus.edit') }}">choose your campus</a> so your request reaches the right counsellors.</p>
        @endif

        <button type="submit" class="btn">Send request</button>
    </form>
</div>
@endsection
