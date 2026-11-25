@extends('layouts.app')

@section('title', __('My safety plan'))

@push('styles')
<style>
    .plan { list-style: none; margin: 16px 0 0; padding: 0; display: grid; gap: 12px; }
    .plan li { display: grid; grid-template-columns: 40px 1fr; gap: 14px; padding: 16px 18px; border: 1px solid var(--line); border-radius: 14px; background: var(--surface); }
    .plan .n { width: 40px; height: 40px; border-radius: 50%; display: grid; place-items: center; background: var(--green-soft); color: var(--green-dark); font-weight: 700; }
    .plan h2 { font-size: 1.05rem; margin: 0; }
    .plan p.why { margin: 2px 0 0; color: var(--muted); font-size: .92rem; }
    .plan textarea { min-height: 80px; }
    @media print {
        header, footer, .quick-exit, .no-print, .back { display: none !important; }
        body { background: #fff; }
        .plan li { break-inside: avoid; }
    }
</style>
@endpush

@section('content')
<a class="back" href="{{ route('dashboard') }}">&larr; {{ __('Home') }}</a>
<h1>{{ __('My safety plan') }}</h1>
<p class="muted" style="margin:0">A plan you write when you're feeling okay, for the moments when you're not. Work through it step by step. Only you can see it.</p>
<p class="hint no-print">You could fill this in with a counsellor too. The steps are a draft that the counselling office will review.</p>

@if ($editing || $plan->isEmpty())
    <form method="POST" action="{{ route('safety-plan.update') }}" novalidate>
        @csrf
        @method('PUT')
        <ol class="plan">
            @foreach ($sections as $key => [$title, $why])
                <li>
                    <span class="n" aria-hidden="true">{{ $loop->iteration }}</span>
                    <div>
                        <label for="{{ $key }}" style="margin:0"><h2>{{ $title }}</h2></label>
                        <p class="why" id="{{ $key }}-why">{{ $why }}</p>
                        <textarea id="{{ $key }}" name="{{ $key }}" rows="3" maxlength="2000" aria-describedby="{{ $key }}-why">{{ old($key, $plan->{$key}) }}</textarea>
                    </div>
                </li>
            @endforeach
        </ol>
        <div class="card" style="margin-top:12px">
            <h2 style="margin-top:0; font-size:1.05rem">Someone I trust <span class="muted">(optional)</span></h2>
            <p class="why" style="margin:0 0 8px; color:var(--muted)">One person you could text in a hard moment. A "Text them" button will appear on this page and on Get help now. The message is sent from your own phone, not through SafeSpace.</p>
            <div class="grid-2" style="margin-top:0">
                <div>
                    <label for="trusted_name">Their name</label>
                    <input id="trusted_name" name="trusted_name" type="text" maxlength="60" autocomplete="off" value="{{ old('trusted_name', $plan->trusted_name) }}">
                </div>
                <div>
                    <label for="trusted_phone">Their number</label>
                    <input id="trusted_phone" name="trusted_phone" type="tel" inputmode="tel" autocomplete="off" maxlength="20" value="{{ old('trusted_phone', $plan->trusted_phone) }}" @error('trusted_phone') aria-invalid="true" @enderror>
                    @error('trusted_phone') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>
        <button type="submit" class="btn">Save my plan</button>
    </form>
@else
    <ol class="plan">
        @foreach ($sections as $key => [$title, $why])
            <li>
                <span class="n" aria-hidden="true">{{ $loop->iteration }}</span>
                <div>
                    <h2>{{ $title }}</h2>
                    @if (filled($plan->{$key}))
                        <div class="text" style="margin-top:4px">{{ $plan->{$key} }}</div>
                    @else
                        <p class="why">Not filled in yet.</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
    @if ($plan->hasTrustedPerson())
        <div class="card card-soft no-print" style="margin-top:16px">
            <strong>{{ $plan->trusted_name ?: 'Someone I trust' }}</strong>
            <div class="row" style="margin-top:8px">
                <a class="btn" style="margin:0" href="{{ $plan->trustedSmsHref() }}">Text them: "I'm not doing okay"</a>
                <a class="btn btn-ghost" style="margin:0" href="{{ $plan->trustedTelHref() }}">Call them</a>
            </div>
            <p class="hint" style="margin:8px 0 0">Opens your own messages or phone app. SafeSpace never sees it.</p>
        </div>
    @endif
    <div class="row no-print" style="margin-top:16px">
        <a class="btn" style="margin:0" href="{{ route('safety-plan.show', ['edit' => 1]) }}">Edit my plan</a>
        <button type="button" class="btn btn-ghost" style="margin:0" onclick="window.print()">Print or save as PDF</button>
    </div>
@endif

<div class="card card-soft no-print" style="margin-top:20px">
    <p style="margin:0"><strong>If you are in danger right now</strong>, don't work through the plan. <a href="{{ route('help') }}">Get help now</a>.</p>
</div>
@endsection
