@extends('layouts.app')

@section('title', 'New journal entry')

@section('content')
<a class="back" href="{{ route('journal.index') }}">&larr; Back to your journal</a>

<div class="card">
    <h1>New journal entry</h1>

    <div class="notice" style="margin:0 0 8px">
        Nobody else reads your journal, so it can't alert anyone.
        If you are in danger or thinking about harming yourself,
        <a href="{{ route('help') }}">get help now</a>.
    </div>

    <form method="POST" action="{{ route('journal.store') }}" novalidate>
        @csrf
        @include('journal._form', ['entry' => null])
        <button type="submit" class="btn">Save entry</button>
    </form>
</div>
@endsection