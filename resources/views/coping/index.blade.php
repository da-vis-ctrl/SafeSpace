@extends('layouts.app')

@section('title', __('Coping toolbox'))

@push('styles')
<style>
    .tools { list-style: none; margin: 14px 0 0; padding: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .tools li { display: flex; justify-content: space-between; gap: 10px; align-items: flex-start; padding: 14px 16px; border-radius: 14px; background: var(--green-soft); }
    .tools li span { font-weight: 700; }
    .tools form { margin: 0; flex: none; }
    .tools .remove { background: none; border: 0; color: var(--muted); cursor: pointer; font-size: 1.2rem; line-height: 1; padding: 2px 6px; }
    .ideas { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
    .ideas form { margin: 0; }
    .idea { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 999px; border: 1px dashed var(--field); background: var(--surface); color: var(--ink); font: inherit; font-size: .93rem; cursor: pointer; }
    .idea:hover { border-style: solid; border-color: var(--green); }
    @media (max-width: 560px) { .tools { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<h1>{{ __('Coping toolbox') }}</h1>
<p class="muted" style="margin:0">Things that help you when it's hard. When your mind goes blank, they're here. Only you can see your toolbox.</p>

<div class="card" style="margin-top:20px">
    <h2>My toolbox</h2>
    @if ($items->isEmpty())
        <p class="muted" style="margin:0">Nothing here yet. Add your own ideas, or tap one of the suggestions below.</p>
    @else
        <ul class="tools">
            @foreach ($items as $item)
                <li>
                    <span>{{ $item->text }}</span>
                    <form method="POST" action="{{ route('coping.destroy', $item) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="remove" aria-label="Remove {{ $item->text }}">&times;</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('coping.store') }}" class="row" style="margin-top:16px" novalidate>
        @csrf
        <label for="text" style="position:absolute; left:-9999px">Something that helps me</label>
        <input id="text" name="text" type="text" maxlength="200" required placeholder="Something that helps me..." style="flex:1; min-width:200px; margin:0" @error('text') aria-invalid="true" aria-describedby="text-error" @enderror>
        <button type="submit" class="btn" style="margin:0">Add</button>
    </form>
    @error('text') <p class="error" id="text-error">{{ $message }}</p> @enderror
</div>

@if ($suggestions->isNotEmpty())
    <div class="card">
        <h2>Ideas other students find helpful</h2>
        <p class="hint" style="margin-top:0">Tap one to add it to your toolbox.</p>
        <div class="ideas">
            @foreach ($suggestions as $suggestion)
                <form method="POST" action="{{ route('coping.store') }}">
                    @csrf
                    <input type="hidden" name="text" value="{{ $suggestion }}">
                    <button type="submit" class="idea"><span aria-hidden="true">+</span> {{ $suggestion }}</button>
                </form>
            @endforeach
        </div>
    </div>
@endif

<div class="card card-soft">
    <p style="margin:0">Need something right now? Try the <a href="{{ route('calm.index') }}">calm tools</a>, or make a <a href="{{ route('safety-plan.show') }}">safety plan</a> for harder moments.</p>
</div>
@endsection
