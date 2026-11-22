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

        <div class="grid-2" style="margin-top:0">
            <div>
                <label for="listing_basis">Where do these details come from?</label>
                <select id="listing_basis" name="listing_basis">
                    <option value="office" @selected(old('listing_basis', $resource->listing_basis ?? 'office') === 'office')>The counselling office</option>
                    <option value="public" @selected(old('listing_basis', $resource->listing_basis) === 'public')>A public source (the service's own page or a public listing)</option>
                </select>
            </div>
            <div>
                <label for="last_checked_on">Date checked <span class="muted">(public sources)</span></label>
                <input id="last_checked_on" name="last_checked_on" type="date" value="{{ old('last_checked_on', $resource->last_checked_on?->format('Y-m-d')) }}" @error('last_checked_on') aria-invalid="true" @enderror>
                @error('last_checked_on') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>
        <label for="source_url">Source page <span class="muted">(public sources: where you checked the details)</span></label>
        <input id="source_url" name="source_url" type="url" maxlength="255" value="{{ old('source_url', $resource->source_url) }}" placeholder="https://" @error('source_url') aria-invalid="true" @enderror>
        @error('source_url') <p class="error">{{ $message }}</p> @enderror
        <p class="hint">Students see "Publicly listed", the date and a link to this page. Numbers and hours change, so check again from time to time.</p>

        <label for="body">Full text <span class="muted">(self-help guides and articles)</span></label>
        <textarea id="body" name="body" rows="4" maxlength="5000">{{ old('body', $resource->body) }}</textarea>

        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $resource->is_active))><span>Switched on</span></label>
        <label class="check"><input type="checkbox" name="show_in_crisis_panel" value="1" @checked(old('show_in_crisis_panel', $resource->show_in_crisis_panel))><span>Show on the "Get help now" page</span></label>
        <div class="danger-box" style="margin-top:16px">
            <label class="check" style="margin:0"><input type="checkbox" name="confirmed" value="1" @checked(old('confirmed', $resource->is_verified))>
                <span><strong>These details are confirmed.</strong> Tick this only if the counselling office confirmed them, or, for a public source, you checked them against the source page above. Only confirmed entries are shown to students.</span></label>
        </div>

        <button type="submit" class="btn">{{ $resource->exists ? 'Save changes' : 'Add entry' }}</button>
    </form>
</div>
@endsection
