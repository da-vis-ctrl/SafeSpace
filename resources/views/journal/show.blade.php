@extends('layouts.app')

@section('title', $entry->title ?: 'Journal entry')

@section('content')
@php $deleteError = $errors->getBag('delete')->first('confirm'); @endphp

<a class="back" href="{{ route('journal.index') }}">&larr; Back to your journal</a>

<div class="card">
    <h1>{{ $entry->title ?: 'Untitled entry' }}</h1>
    <p class="muted" style="margin-top:0">
        Written {{ $entry->created_at->format('l j F Y, g:i a') }}
        @if ($entry->updated_at->gt($entry->created_at))
            · edited {{ $entry->updated_at->diffForHumans() }}
        @endif
    </p>

    <div style="white-space: pre-line; overflow-wrap: anywhere; margin-top:16px">{{ $entry->body }}</div>

    <a class="btn" href="{{ route('journal.edit', $entry) }}">Edit</a>
</div>

<div class="card card-danger">
    <details @if ($deleteError) open @endif>
        <summary><strong>Delete this entry</strong></summary>

        <p style="margin-top:12px">This can't be undone. The entry is removed permanently.</p>

        <form method="POST" action="{{ route('journal.destroy', $entry) }}" novalidate>
            @csrf
            @method('DELETE')

            <label class="check">
                <input type="checkbox" name="confirm" value="1"
                       @if ($deleteError) aria-invalid="true" aria-describedby="confirm-error" @endif>
                <span>Yes, delete this entry permanently</span>
            </label>
            @if ($deleteError)
                <p class="error" id="confirm-error">{{ $deleteError }}</p>
            @endif

            <button type="submit" class="btn btn-danger">Delete entry</button>
        </form>
    </details>
</div>
@endsection