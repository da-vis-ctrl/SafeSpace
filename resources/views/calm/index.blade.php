@extends('layouts.app')

@section('title', __('Calm tools'))

@push('styles')
<style>
    .breathe { display: grid; place-items: center; padding: 28px 0 8px; }
    .bubble-stage { position: relative; width: 240px; height: 240px; display: grid; place-items: center; }
    .bubble-ring { position: absolute; inset: 0; border-radius: 50%; border: 2px dashed var(--line); }
    .bubble-core { width: 110px; height: 110px; border-radius: 50%; background: radial-gradient(circle at 35% 30%, var(--green-soft), var(--green)); box-shadow: 0 0 0 10px color-mix(in srgb, var(--green) 12%, transparent); transition: transform 4s ease-in-out; }
    .bubble-stage[data-phase="in"] .bubble-core, .bubble-stage[data-phase="hold-full"] .bubble-core { transform: scale(2); }
    .bubble-stage[data-phase="out"] .bubble-core, .bubble-stage[data-phase="hold-empty"] .bubble-core { transform: scale(1); }
    .bubble-words { position: absolute; text-align: center; color: var(--on-primary); font-weight: 700; font-size: 1.15rem; text-shadow: 0 1px 2px rgba(0,0,0,.25); }
    .bubble-words small { display: block; font-size: 2rem; line-height: 1; }
    .breathe-controls { display: flex; gap: 10px; justify-content: center; margin-top: 18px; }
    .breathe-controls .btn { margin: 0; }
    @media (prefers-reduced-motion: reduce) { .bubble-core { transition: none; } }

    .steps-ground { list-style: none; margin: 16px 0 0; padding: 0; display: grid; gap: 10px; }
    .steps-ground li { display: grid; grid-template-columns: 52px 1fr; gap: 14px; align-items: center; padding: 14px 16px; border-radius: 14px; border: 1px solid var(--line); background: var(--surface); }
    .steps-ground li[aria-current="step"] { border-color: var(--green); background: var(--green-soft); }
    .steps-ground li.done { opacity: .6; }
    .count { width: 52px; height: 52px; border-radius: 50%; display: grid; place-items: center; font-weight: 700; font-size: 1.4rem; background: var(--accent-soft); color: var(--accent); }
</style>
@endpush

@section('content')
<h1>{{ __('Calm tools') }}</h1>
<p class="muted" style="margin:0">{{ __('Two short exercises for when everything feels like too much. Nothing here is saved.') }}</p>

<section class="card" style="margin-top:20px" aria-labelledby="breathing">
    <h2 id="breathing">{{ __('Box breathing') }}</h2>
    <p style="margin:0">{{ __('Breathe in for 4, hold for 4, breathe out for 4, hold for 4. Follow the bubble.') }}</p>

    <div class="breathe">
        <div class="bubble-stage" id="bubble" data-phase="idle">
            <span class="bubble-ring" aria-hidden="true"></span>
            <span class="bubble-core" aria-hidden="true"></span>
            <span class="bubble-words" id="bubble-words" aria-live="polite">{{ __('Ready') }}</span>
        </div>
        <div class="breathe-controls">
            <button type="button" class="btn" id="bubble-start">{{ __('Start') }}</button>
            <button type="button" class="btn btn-ghost" id="bubble-stop" hidden>{{ __('Stop') }}</button>
        </div>
        <noscript><p class="hint">{{ __('Count slowly to 4 for each step, and repeat four times.') }}</p></noscript>
    </div>
</section>

<section class="card" aria-labelledby="grounding">
    <h2 id="grounding">{{ __('5-4-3-2-1 grounding') }}</h2>
    <p style="margin:0">{{ __('Bring yourself back to the present by noticing what is around you. Take your time with each step.') }}</p>
    <ol class="steps-ground" id="ground">
        <li><span class="count" aria-hidden="true">5</span><span>{{ __('Notice five things you can see.') }}</span></li>
        <li><span class="count" aria-hidden="true">4</span><span>{{ __('Notice four things you can touch.') }}</span></li>
        <li><span class="count" aria-hidden="true">3</span><span>{{ __('Notice three things you can hear.') }}</span></li>
        <li><span class="count" aria-hidden="true">2</span><span>{{ __('Notice two things you can smell.') }}</span></li>
        <li><span class="count" aria-hidden="true">1</span><span>{{ __('Notice one thing you can taste.') }}</span></li>
    </ol>
    <div class="row" style="margin-top:14px">
        <button type="button" class="btn" style="margin:0" id="ground-next" hidden>{{ __('Begin') }}</button>
        <span class="muted" id="ground-done" hidden>{{ __('Well done. Notice how you feel now.') }}</span>
    </div>
</section>

<div class="card card-soft">
    <p style="margin:0">{{ __('Still feeling unsafe?') }} <a href="{{ route('help') }}">{{ __('Get help now') }}</a>@auth @if (\App\Support\StudentArea::allows(auth()->user()) && Route::has('counselling.create')) · <a href="{{ route('counselling.create') }}">{{ __('Talk to a counsellor') }}</a>@endif @endauth</p>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        // Breathing bubble: four phases of four seconds each.
        var stage = document.getElementById('bubble');
        var words = document.getElementById('bubble-words');
        var start = document.getElementById('bubble-start');
        var stop = document.getElementById('bubble-stop');
        var phases = [
            ['in', @json(__('Breathe in'))],
            ['hold-full', @json(__('Hold'))],
            ['out', @json(__('Breathe out'))],
            ['hold-empty', @json(__('Hold'))]
        ];
        var timer = null, phase = 0, count = 4;

        function show() {
            stage.dataset.phase = phases[phase][0];
            words.innerHTML = phases[phase][1] + '<small>' + count + '</small>';
        }
        function tick() {
            count--;
            if (count === 0) { phase = (phase + 1) % phases.length; count = 4; }
            show();
        }
        start.addEventListener('click', function () {
            if (timer) return;
            phase = 0; count = 4; show();
            timer = setInterval(tick, 1000);
            start.hidden = true; stop.hidden = false; stop.focus();
        });
        stop.addEventListener('click', function () {
            clearInterval(timer); timer = null;
            stage.dataset.phase = 'idle'; words.textContent = @json(__('Ready'));
            stop.hidden = true; start.hidden = false; start.focus();
        });

        // Grounding: one step at a time.
        var items = Array.prototype.slice.call(document.querySelectorAll('#ground li'));
        var next = document.getElementById('ground-next');
        var done = document.getElementById('ground-done');
        var current = -1;
        next.hidden = false;
        next.addEventListener('click', function () {
            if (current >= 0) { items[current].removeAttribute('aria-current'); items[current].classList.add('done'); }
            current++;
            if (current < items.length) {
                items[current].setAttribute('aria-current', 'step');
                next.textContent = current === items.length - 1 ? @json(__('Finish')) : @json(__('Next'));
            } else {
                next.hidden = true; done.hidden = false;
            }
        });
    })();
</script>
@endpush
