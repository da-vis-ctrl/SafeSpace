@extends('layouts.app')

@section('title', 'Edit journal entry')

@section('content')
<a class="back" href="{{ route('journal.show', $entry) }}">&larr; Back to this entry</a>

<div class="card">
    <h1>Edit entry</h1>

    <form method="POST" action="{{ route('journal.update', $entry) }}" novalidate>
        @csrf
        @method('PUT')
        @include('journal._form', ['entry' => $entry])
        <button type="submit" class="btn">Save changes</button>
    </form>
</div>
@endsection