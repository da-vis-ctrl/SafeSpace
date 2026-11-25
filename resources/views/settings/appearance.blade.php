@extends('layouts.app')

@section('title', __('Appearance and language'))

@push('styles')
<style>
    .swatches { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-top: 8px; }
    .swatch { position: relative; margin: 0; cursor: pointer; font-weight: 500; }
    .swatch input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .swatch-box { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 12px 6px; border: 1px solid var(--line); border-radius: 12px; background: var(--surface); text-align: center; font-size: .9rem; }
    .swatch-dot { width: 34px; height: 34px; border-radius: 50%; }
    .swatch input:checked + .swatch-box { border: 2px solid var(--green); background: var(--green-soft); }
    .swatch input:focus-visible + .swatch-box { outline: 3px solid #f2b84b; outline-offset: 2px; }
    .options { display: grid; gap: 8px; margin-top: 8px; }
    .options .check { margin: 0; padding: 10px 12px; border: 1px solid var(--line); border-radius: 10px; background: var(--surface); }
    @media (max-width: 420px) { .swatches { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
@endpush

@section('content')
@php
    $dots = ['forest' => '#2f6f62', 'ocean' => '#1f5f8b', 'sunset' => '#a4462a', 'lavender' => '#5b4b8a'];
    $currentTheme = old('theme', $user->theme);
    $currentMode = old('color_mode', $user->color_mode);
    $currentLocale = old('locale', $user->locale);
@endphp

<a class="back" href="{{ route('settings.show') }}">&larr; {{ __('Settings') }}</a>

<div class="card">
    <h1>{{ __('Appearance and language') }}</h1>
    <p>{{ __('Make SafeSpace feel comfortable. Only you see these choices.') }}</p>

    <form method="POST" action="{{ route('settings.appearance') }}" novalidate>
        @csrf
        @method('PUT')

        <fieldset style="border:0; padding:0; margin:20px 0 0">
            <legend><strong>{{ __('Colour theme') }}</strong></legend>
            <div class="swatches">
                @foreach ($themes as $key => $label)
                    <label class="swatch">
                        <input type="radio" name="theme" value="{{ $key }}" @checked($currentTheme === $key)>
                        <span class="swatch-box">
                            <span class="swatch-dot" style="background: {{ $dots[$key] ?? '#2f6f62' }}" aria-hidden="true"></span>
                            {{ __($label) }}
                        </span>
                    </label>
                @endforeach
            </div>
            @error('theme') <p class="error">{{ $message }}</p> @enderror
        </fieldset>

        <fieldset style="border:0; padding:0; margin:20px 0 0">
            <legend><strong>Text size</strong></legend>
            <div class="options">
                @foreach ($textSizes as $key => $label)
                    <label class="check"><input type="radio" name="text_size" value="{{ $key }}" @checked(old('text_size', $user->text_size) === $key)><span>{{ $label }}</span></label>
                @endforeach
            </div>
            @error('text_size') <p class="error">{{ $message }}</p> @enderror
        </fieldset>

        <fieldset style="border:0; padding:0; margin:20px 0 0">
            <legend><strong>Comfort</strong></legend>
            <div class="options">
                <label class="check"><input type="checkbox" name="reduce_motion" value="1" @checked(old('reduce_motion', $user->reduce_motion))><span>Reduce motion: turn off animations and movement</span></label>
                <label class="check"><input type="checkbox" name="high_contrast" value="1" @checked(old('high_contrast', $user->high_contrast))><span>High contrast: stronger text and borders, underlined links</span></label>
            </div>
        </fieldset>

        <fieldset style="border:0; padding:0; margin:20px 0 0">
            <legend><strong>{{ __('Light or dark') }}</strong></legend>
            <div class="options">
                @foreach ($modes as $key => $label)
                    <label class="check">
                        <input type="radio" name="color_mode" value="{{ $key }}" @checked($currentMode === $key)>
                        <span>{{ __($label) }}</span>
                    </label>
                @endforeach
            </div>
            @error('color_mode') <p class="error">{{ $message }}</p> @enderror
        </fieldset>

        <fieldset style="border:0; padding:0; margin:20px 0 0">
            <legend><strong>{{ __('Language') }}</strong></legend>
            <div class="options">
                @foreach ($locales as $key => $label)
                    <label class="check">
                        <input type="radio" name="locale" value="{{ $key }}" @checked($currentLocale === $key)>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            <p class="hint">{{ __('The Kiswahili translation is new and is still being checked.') }}</p>
            @error('locale') <p class="error">{{ $message }}</p> @enderror
        </fieldset>

        <button type="submit" class="btn">{{ __('Save') }}</button>
    </form>
</div>
@endsection
