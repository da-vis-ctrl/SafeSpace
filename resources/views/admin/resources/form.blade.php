@extends('layouts.app')

@section('title', $resource->exists ? 'Edit entry' : 'Add an entry')

@section('content')
<a class="back" href="{{ route('admin.resources.index') }}">&larr; Help contacts and places</a>

<div class="card">
    <h1>{{ $resource->exists ? 'Edit entry' : 'Add an entry' }}</h1>
    <form method="POST" action="{{ $resource->exists ? route('admin.resources.update', $resource) : route('admin.resources.store') }}" novalidate>
        @csrf
        @if ($resource->exists) @method('PUT') @endif

        <div class="grid-2" style="margin-top:0">
            <div>
                <label for="category">Kind</label>
                <select id="category" name="category">
                    @foreach (['emergency' => 'Emergency contact', 'counselling' => 'Counselling contact', 'self_help' => 'Self-help guide', 'article' => 'Article'] as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', $resource->category) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="service_type">Show in "Places that can help" as</label>
                <select id="service_type" name="service_type">
                    <option value="">Not in the directory</option>
                    @foreach (config('safespace.service_types') as $key => $label)
                        <option value="{{ $key }}" @selected(old('service_type', $resource->service_type) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <label for="title">Name</label>
        <input id="title" name="title" type="text" maxlength="150" required value="{{ old('title', $resource->title) }}" @error('title') aria-invalid="true" @enderror>
        @error('title') <p class="error">{{ $message }}</p> @enderror

        <label for="description">Short description</label>
        <input id="description" name="description" type="text" maxlength="255" value="{{ old('description', $resource->description) }}">

        <div class="grid-2" style="margin-top:0">
            <div>
                <label for="phone">Phone</label>
                <input id="phone" name="phone" type="text" maxlength="40" value="{{ old('phone', $resource->phone) }}" @error('phone') aria-invalid="true" @enderror>
                @error('phone') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="whatsapp">WhatsApp <span class="muted">(with country code)</span></label>
                <input id="whatsapp" name="whatsapp" type="text" maxlength="40" value="{{ old('whatsapp', $resource->whatsapp) }}" placeholder="+254..." @error('whatsapp') aria-invalid="true" @enderror>
                @error('whatsapp') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>

        <label for="url">Website</label>
        <input id="url" name="url" type="url" maxlength="255" value="{{ old('url', $resource->url) }}" placeholder="https://" @error('url') aria-invalid="true" @enderror>
        @error('url') <p class="error">{{ $message }}</p> @enderror

        <label for="address">Address</label>
        <input id="address" name="address" type="text" maxlength="255" value="{{ old('address', $resource->address) }}">

        <div class="grid-2" style="margin-top:0">
            <div>
                <label for="latitude">Latitude <span class="muted">(optional)</span></label>
                <input id="latitude" name="latitude" type="text" value="{{ old('latitude', $resource->latitude) }}" @error('latitude') aria-invalid="true" @enderror>
                @error('latitude') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="longitude">Longitude <span class="muted">(optional)</span></label>
                <input id="longitude" name="longitude" type="text" value="{{ old('longitude', $resource->longitude) }}" @error('longitude') aria-invalid="true" @enderror>
                @error('longitude') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>
        <p class="hint">With latitude and longitude, students can sort places by distance on their own phone.</p>

        <div class="grid-2" style="margin-top:0">
            <div>
                <label for="opening_hours">Opening hours</label>
                <input id="opening_hours" name="opening_hours" type="text" maxlength="150" value="{{ old('opening_hours', $resource->opening_hours) }}" placeholder="For example: Mon to Fri, 8am to 5pm">
            </div>
            <div>
                <label for="campus_id">Campus</label>
                <select id="campus_id" name="campus_id">
                    <option value="">Not tied to a campus</option>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}" @selected((int) old('campus_id', $resource->campus_id) === $campus->id)>{{ $campus->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <label for="body">Full text <span class="muted">(self-help guides and articles)</span></label>
        <textarea id="body" name="body" rows="4" maxlength="5000">{{ old('body', $resource->body) }}</textarea>

        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $resource->is_active))><span>Switched on</span></label>
        <label class="check"><input type="checkbox" name="show_in_crisis_panel" value="1" @checked(old('show_in_crisis_panel', $resource->show_in_crisis_panel))><span>Show on the "Get help now" page</span></label>
        <div class="danger-box" style="margin-top:16px">
            <label class="check" style="margin:0"><input type="checkbox" name="confirmed" value="1" @checked(old('confirmed', $resource->is_verified))>
                <span><strong>The counselling office has confirmed these details.</strong> Only confirmed entries are shown to students. Never tick this for details you haven't checked with them.</span></label>
        </div>

        <button type="submit" class="btn">{{ $resource->exists ? 'Save changes' : 'Add entry' }}</button>
    </form>
</div>
@endsection
