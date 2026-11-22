@extends('layouts.app')

@section('title', 'Emergency contact')

@section('content')
<a class="back" href="{{ route('settings.show') }}">&larr; Settings</a>

<div class="card">
    <h1>Emergency contact</h1>
    <p>This is <strong>optional</strong>. If something you write suggests you may be in danger, a counsellor may use this number to try to reach you.</p>

    <div class="notice">
        <strong>Please read how this works.</strong>
        <ul style="margin:6px 0 0; padding-left:20px">
            <li>Only counsellors can see it, only for a serious safety alert, and each time it is viewed it is recorded. You can see this under <a href="{{ route('settings.data-access') }}">Who has seen my data</a>.</li>
            <li>We don't check the number. Please make sure it is yours and that it's one you answer.</li>
            <li>A counsellor <em>may try</em> to reach you, but we can't promise a call or a reply. SafeSpace is not an emergency service.</li>
            <li>Having this number means a counsellor could work out who you are. Leave it blank if you'd rather stay unnamed.</li>
        </ul>
    </div>

    @if (! $enabled)
        <p class="muted">This feature is switched off right now.</p>
    @else
        <form method="POST" action="{{ route('settings.emergency') }}" novalidate>
            @csrf @method('PUT')

            <label for="phone">Phone number</label>
            <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="off" maxlength="20" required value="{{ old('phone', $contact?->phone) }}" placeholder="For example: 0712 345 678" @error('phone') aria-invalid="true" @enderror>
            @error('phone') <p class="error">{{ $message }}</p> @enderror

            <label for="school">School or campus</label>
            <input id="school" name="school" type="text" maxlength="120" autocomplete="off" required value="{{ old('school', $contact?->school) }}" placeholder="For example: School of Computing, Nairobi campus" @error('school') aria-invalid="true" @enderror>
            @error('school') <p class="error">{{ $message }}</p> @enderror

            <label class="check"><input type="checkbox" name="consent" value="1" @checked(old('consent', (bool) $contact))><span>I understand how this is used, and I choose to share it.</span></label>
            @error('consent') <p class="error">{{ $message }}</p> @enderror

            <button type="submit" class="btn">{{ $contact ? 'Update' : 'Save' }}</button>
        </form>

        @if ($contact)
            <form method="POST" action="{{ route('settings.emergency.destroy') }}" style="margin-top:14px">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-ghost">Remove my number</button>
            </form>
        @endif
    @endif
</div>
@endsection
