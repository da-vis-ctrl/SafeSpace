@extends('layouts.app')

@section('title', 'Ask a question')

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
    .how { margin: 18px 0 0; padding: 14px 18px; border-radius: 14px; background: var(--green-soft); }
    .how ol { margin: 6px 0 0; padding-left: 20px; }
    .how li { margin: 2px 0; }
    @media (max-width: 480px) { .choice-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<a class="back" href="{{ route('questions.index') }}">&larr; Ask a counsellor</a>

<div class="card">
    <h1>Ask a question</h1>

    <div class="how">
        <strong>How it works</strong>
        <ol>
            <li>A university counsellor reads your question. They don't see who you are.</li>
            <li>They may reword it slightly to take out anything that could identify you.</li>
            <li>The question and answer are published for all students. You can remove yours at any time.</li>
        </ol>
    </div>

    <form method="POST" action="{{ route('questions.store') }}" novalidate>
        @csrf

        <fieldset class="plain">
            <legend>Topic <span class="muted" style="font-weight:400">(optional)</span></legend>
            <div class="choice-grid">
                @foreach ($topics as $key => $label)
                    <label class="choice"><input type="radio" name="topic" value="{{ $key }}" @checked(old('topic') === $key)><span>{{ $label }}</span></label>
                @endforeach
            </div>
            @error('topic') <p class="error">{{ $message }}</p> @enderror
        </fieldset>

        <label for="body">Your question</label>
        <textarea id="body" name="body" rows="6" maxlength="{{ config('safespace.questions.max_length') }}" required
                  aria-describedby="body-hint @error('body') body-error @enderror"
                  @error('body') aria-invalid="true" @enderror>{{ old('body') }}</textarea>
        <p class="hint" id="body-hint">Leave out names, your course, phone numbers and anything else that could identify you or someone else.</p>
        @error('body') <p class="error" id="body-error">{{ $message }}</p> @enderror

        <button type="submit" class="btn">Send question</button>
    </form>

    <p class="hint" style="margin-top:20px">Need to talk about something personal, or want a reply just for you?
        <a href="{{ route('counselling.create') }}">Ask for a counsellor</a> instead. If you need help right now, <a href="{{ route('help') }}">get help now</a>.</p>
</div>
@endsection
