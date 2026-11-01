@extends('layouts.app')

@section('title', 'Get help now')

@section('content')
<div class="card">
    <h1>Get help now</h1>

    <div class="notice" style="margin-top:0">
        <strong>If you are in immediate danger or thinking about harming yourself,</strong>
        contact emergency services or go to the nearest hospital now.
        {{ config('app.name') }} is not an emergency service.
    </div>

    <h2 style="margin-top:24px">People you can contact</h2>

    @if ($contacts->isEmpty())
        <p>Verified emergency and counselling contacts will be listed here once they have been
           confirmed with the university counselling office.</p>
    @else
        <ul class="contacts">
            @foreach ($contacts as $contact)
                <li>
                    <strong>{{ $contact->title }}</strong>
                    @if ($contact->description)
                        <div class="muted">{{ $contact->description }}</div>
                    @endif
                    @if ($contact->phone)
                        <div>Call: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact->phone) }}">{{ $contact->phone }}</a></div>
                    @endif
                    @if ($contact->url)
                        <div><a href="{{ $contact->url }}" target="_blank" rel="noopener noreferrer">Website</a></div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <h2 style="margin-top:24px">At the university</h2>
    <p>You can visit the university counselling office. Talking to someone you trust, such as a friend,
       family member or lecturer, can also help.</p>
</div>
@endsection