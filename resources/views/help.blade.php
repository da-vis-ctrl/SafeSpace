@extends('layouts.app')

@section('title', 'Get help now')

@push('styles')
<style>
    .urgent { background: var(--danger-soft); border: 2px solid var(--danger); border-radius: 18px; padding: 22px 24px; }
    .urgent h1 { color: var(--danger); margin-bottom: 6px; }
    .urgent p { margin: 0; font-size: 1.1rem; }
    .contact { display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap; padding: 16px 20px; }
    .contact .actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .contact .actions .btn { margin: 0; }
    .ways { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-top: 12px; }
    .way { display: block; padding: 18px; border-radius: 16px; border: 1px solid var(--line); background: var(--surface); text-decoration: none; color: var(--ink); }
    .way:hover { border-color: var(--green); color: var(--ink); }
    .way strong { display: block; font-size: 1.05rem; }
    .way span { color: var(--muted); font-size: .93rem; }
    @media (max-width: 640px) { .ways { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<div class="urgent" role="note">
    <h1>Get help now</h1>
    <p><strong>If you are in immediate danger or thinking about harming yourself,</strong> contact emergency services or go to the nearest hospital now.</p>
    <p class="hint" style="margin-top:8px">{{ config('app.name') }} is not an emergency service.</p>
</div>

@if (! empty($trusted) && $trusted->hasTrustedPerson())
    <div class="card card-soft" style="margin-top:20px">
        <strong>{{ $trusted->trusted_name ?: 'Someone you trust' }}</strong>
        <div class="row" style="margin-top:8px">
            <a class="btn" style="margin:0" href="{{ $trusted->trustedSmsHref() }}">Text them: "I'm not doing okay"</a>
            <a class="btn btn-ghost" style="margin:0" href="{{ $trusted->trustedTelHref() }}">Call them</a>
        </div>
    </div>
@endif

<p style="margin-top:20px"><a class="btn btn-ghost" style="margin:0" href="/safety-kit.html">Open the safety kit</a> <span class="hint">Breathing, grounding and these contacts. Works without internet after you open it once.</span></p>

<h2 style="margin-top:28px">People you can contact</h2>
@if ($contacts->isEmpty())
    <div class="card">
        <p style="margin:0">Verified emergency and counselling contacts will be listed here once they have been
           confirmed with the university counselling office.</p>
    </div>
@else
    <ul class="threads" style="margin-top:8px">
        @foreach ($contacts as $contact)
            <li class="contact">
                <span>
                    <strong>{{ $contact->title }}</strong>
                    @if ($contact->description)<span class="muted" style="display:block">{{ $contact->description }}</span>@endif
                    @if ($contact->opening_hours)<span class="muted" style="display:block">{{ $contact->opening_hours }}</span>@endif
                    @include('partials.listing-source', ['place' => $contact])
                </span>
                <span class="actions">
                    @if ($contact->telHref())<a class="btn btn-danger" href="{{ $contact->telHref() }}">Call {{ $contact->phone }}</a>@endif
                    @if ($contact->whatsappHref())<a class="btn btn-ghost" href="{{ $contact->whatsappHref() }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>@endif
                    @if ($contact->url)<a class="btn btn-ghost" href="{{ $contact->url }}" target="_blank" rel="noopener noreferrer">Website</a>@endif
                </span>
            </li>
        @endforeach
    </ul>
    <p class="hint">Calling or using WhatsApp shares your phone number with the service you contact.</p>
@endif

<h2 style="margin-top:28px">Other ways to get support</h2>
<div class="ways">
    <a class="way" href="{{ route('help.directory') }}">
        <strong>Places that can help</strong>
        <span>Counselling, clinics and hospitals, with directions</span>
    </a>
    @if (Route::has('calm.index'))
        <a class="way" href="{{ route('calm.index') }}">
            <strong>Calm down right now</strong>
            <span>A breathing exercise and grounding, in two minutes</span>
        </a>
    @endif
    @auth
        @if (\App\Support\StudentArea::allows(auth()->user()))
            <a class="way" href="{{ route('counselling.create') }}">
                <strong>Talk to a counsellor</strong>
                <span>Send a confidential request from SafeSpace</span>
            </a>
        @endif
    @else
        <a class="way" href="{{ route('register') }}">
            <strong>Join anonymously</strong>
            <span>Talk to a counsellor or peer supporter without your name</span>
        </a>
    @endauth
</div>

<div class="card" style="margin-top:28px">
    <h2>At the university</h2>
    <p style="margin:0">You can visit the university counselling office. Talking to someone you trust, such as a friend,
       family member or lecturer, can also help.</p>
    <p class="hint" style="margin-top:12px">Worried someone might see this page? Use the <strong>Quick exit</strong> button, and browse in a private window so it isn't saved in your history.</p>
</div>
@endsection
