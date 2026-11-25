@extends('layouts.app')

@section('title', 'Peer supporter applications')

@section('content')
<a class="back" href="{{ route('counsellor.home') }}">&larr; Counsellor area</a>
<h1>Peer supporter applications</h1>
<p class="muted">Approve a student only after they've completed the counselling office's peer supporter training. Approving changes their account to Peer supporter.</p>

@forelse ($pending as $application)
    <div class="card" style="margin-top:16px">
        <div class="spread">
            <h2 style="margin:0">{{ $application->user->alias }}</h2>
            <span class="muted">Applied {{ $application->created_at->diffForHumans() }}, member since {{ $application->user->created_at->format('M Y') }}</span>
        </div>
        @php $modulesDone = \App\Models\TrainingCompletion::modulesPassedBy($application->user); @endphp
        <p style="margin:8px 0 0"><span class="badge {{ $modulesDone >= \App\Models\TrainingCompletion::moduleCount() ? 'badge-accent' : 'badge-plain' }}">Academy: {{ $modulesDone }} of {{ \App\Models\TrainingCompletion::moduleCount() }} modules passed</span></p>
        <h3 style="margin-top:14px">Why they want to help</h3>
        <div class="text">{{ $application->motivation }}</div>
        @if ($application->experience)
            <h3 style="margin-top:14px">What they've been through</h3>
            <div class="text">{{ $application->experience }}</div>
        @endif
        @if ($application->availability)
            <p class="muted" style="margin-top:14px">Usually free: {{ $application->availability }}</p>
        @endif

        <form method="POST" action="{{ route('counsellor.applications.decide', $application) }}" novalidate style="margin-top:8px">
            @csrf
            @method('PUT')
            <label class="check">
                <input type="checkbox" name="trained" value="1">
                <span>They have completed peer supporter training</span>
            </label>
            <label for="note-{{ $application->public_id }}">Note to the student <span class="muted">(optional, they will see it)</span></label>
            <input id="note-{{ $application->public_id }}" name="decision_note" type="text" maxlength="255">
            @error('trained') <p class="error">{{ $message }}</p> @enderror
            <div class="row" style="margin-top:4px">
                <button type="submit" name="decision" value="approve" class="btn">Approve</button>
                <button type="submit" name="decision" value="decline" class="btn btn-ghost">Decline</button>
            </div>
        </form>
    </div>
@empty
    <div class="card" style="margin-top:16px"><p class="muted" style="margin:0">No applications are waiting.</p></div>
@endforelse

@if ($recent->isNotEmpty())
    <h2 style="margin-top:28px">Recent decisions</h2>
    <ul class="threads">
        @foreach ($recent as $application)
            <li style="padding:14px 20px" class="spread">
                <span><strong>{{ $application->user->alias }}</strong> <span class="muted">{{ $application->status }} by {{ $application->reviewer?->alias ?? 'a counsellor' }}</span></span>
                <span class="muted">{{ $application->reviewed_at?->diffForHumans() }}</span>
            </li>
        @endforeach
    </ul>
@endif
@endsection
