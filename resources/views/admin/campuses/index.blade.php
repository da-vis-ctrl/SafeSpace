@extends('layouts.app')

@section('title', 'Campuses')

@section('content')
<a class="back" href="{{ route('admin.home') }}">&larr; Admin area</a>
<h1>Campuses</h1>
<p class="muted">Students can choose a campus so counselling requests and help reach the right place. A student's campus is never shown to other students.</p>

<ul class="threads">
    @foreach ($campuses as $campus)
        <li style="padding:14px 20px">
            <form method="POST" action="{{ route('admin.campuses.update', $campus) }}" class="row" style="margin:0">
                @csrf @method('PUT')
                <label for="campus-{{ $campus->id }}" style="position:absolute; left:-9999px">Campus name</label>
                <input id="campus-{{ $campus->id }}" name="name" type="text" maxlength="100" value="{{ $campus->name }}" style="flex:1; min-width:180px; margin:0">
                <label class="check" style="margin:0"><input type="checkbox" name="is_active" value="1" @checked($campus->is_active)><span>Active</span></label>
                <span class="muted">{{ $campus->users_count }} {{ \Illuminate\Support\Str::plural('student', $campus->users_count) }}</span>
                <button type="submit" class="btn btn-ghost btn-sm">Save</button>
            </form>
        </li>
    @endforeach
</ul>

<div class="card">
    <h2>Add a campus</h2>
    <form method="POST" action="{{ route('admin.campuses.store') }}" class="row" novalidate style="margin:0">
        @csrf
        <label for="new-campus" style="position:absolute; left:-9999px">New campus name</label>
        <input id="new-campus" name="name" type="text" maxlength="100" required style="flex:1; margin:0" placeholder="Campus name" @error('name') aria-invalid="true" @enderror>
        <button type="submit" class="btn" style="margin:0">Add</button>
    </form>
    @error('name') <p class="error">{{ $message }}</p> @enderror
</div>
@endsection
