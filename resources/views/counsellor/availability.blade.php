@extends('layouts.app')

@section('title', 'My hours')

@section('content')
<a class="back" href="{{ route('counsellor.home') }}">&larr; Counsellor area</a>
<h1>My hours</h1>
<p class="muted" style="max-width:40rem">Add the times you can see students each week. Slots are made from these hours using your session length. Times are in {{ config('app.timezone') }}.</p>

@unless ($hasProfile)
    <div class="card card-soft" role="note"><p style="margin:0">You haven't set up your profile yet. <a href="{{ route('counsellor.profile') }}">Set it up</a> so students can see and book you.</p></div>
@endunless

<div class="card" style="margin-top:16px">
    <h2 style="margin-top:0">Weekly hours</h2>
    @forelse ($rules as $rule)
        <div class="spread" style="padding:8px 0; border-bottom:1px solid var(--line)">
            <span><strong>{{ $days[$rule->weekday] }}</strong>, {{ substr($rule->start_time, 0, 5) }} to {{ substr($rule->end_time, 0, 5) }}</span>
            <form method="POST" action="{{ route('counsellor.availability.destroy', $rule) }}" class="inline-form">@csrf @method('DELETE')<button type="submit" class="btn-link danger">Remove</button></form>
        </div>
    @empty
        <p class="muted">No hours yet. Add your first below.</p>
    @endforelse

    <form method="POST" action="{{ route('counsellor.availability.store') }}" style="margin-top:16px" novalidate>
        @csrf
        <div class="grid-2" style="margin-top:0">
            <div>
                <label for="weekday">Day</label>
                <select id="weekday" name="weekday">@foreach ($days as $n => $name)<option value="{{ $n }}" @selected((int) old('weekday', 1) === $n)>{{ $name }}</option>@endforeach</select>
            </div>
            <div></div>
            <div>
                <label for="start_time">From</label>
                <input id="start_time" name="start_time" type="time" required value="{{ old('start_time', '09:00') }}" @error('start_time') aria-invalid="true" @enderror>
                @error('start_time') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="end_time">To</label>
                <input id="end_time" name="end_time" type="time" required value="{{ old('end_time', '12:00') }}" @error('end_time') aria-invalid="true" @enderror>
                @error('end_time') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>
        <button type="submit" class="btn">Add hours</button>
    </form>
</div>

<div class="card" style="margin-top:16px">
    <h2 style="margin-top:0">Days off</h2>
    @forelse ($timeOff as $off)
        <div class="spread" style="padding:8px 0; border-bottom:1px solid var(--line)">
            <span>{{ $off->on_date->format('l j M Y') }}</span>
            <form method="POST" action="{{ route('counsellor.timeoff.destroy', $off) }}" class="inline-form">@csrf @method('DELETE')<button type="submit" class="btn-link danger">Remove</button></form>
        </div>
    @empty
        <p class="muted">No days off coming up.</p>
    @endforelse

    <form method="POST" action="{{ route('counsellor.timeoff.store') }}" style="margin-top:16px" novalidate>
        @csrf
        <label for="on_date">Block a day</label>
        <input id="on_date" name="on_date" type="date" required min="{{ now()->format('Y-m-d') }}" @error('on_date') aria-invalid="true" @enderror>
        @error('on_date') <p class="error">{{ $message }}</p> @enderror
        <button type="submit" class="btn btn-ghost">Add day off</button>
    </form>
    <p class="hint">Sessions already booked on that day stay booked. Message those students if you need to move them.</p>
</div>
@endsection
