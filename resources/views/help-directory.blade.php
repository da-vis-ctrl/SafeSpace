@extends('layouts.app')

@section('title', 'Places that can help')

@push('styles')
<style>
    .place { padding: 18px 20px; }
    .place h3 { margin: 0; }
    .place-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
    .place-actions a { margin: 0; }
    .distance { font-weight: 700; color: var(--green); }
    .filters { display: flex; flex-wrap: wrap; gap: 6px; margin: 16px 0 0; }
    .filters a { padding: 6px 14px; border-radius: 999px; border: 1px solid var(--line); background: var(--surface); text-decoration: none; color: var(--ink); font-size: .92rem; }
    .filters a[aria-current="true"] { background: var(--green); border-color: var(--green); color: var(--on-primary); }
</style>
@endpush

@section('content')
<a class="back" href="{{ route('help') }}">&larr; Get help now</a>
<h1>Places that can help</h1>
<p class="muted" style="margin:0">Helplines, counselling, clinics and hospitals. Each one was either confirmed by the counselling office or checked against a public source, and says which.</p>

<div class="notice">
    <strong>Calling, WhatsApp and maps open outside SafeSpace.</strong>
    The service will see your phone number, and your maps app will see your search. SafeSpace can't keep you anonymous there.
</div>

<nav class="filters" aria-label="Filter by type">
    <a href="{{ route('help.directory') }}" @if (! $type) aria-current="true" @endif>All</a>
    @foreach ($types as $key => $label)
        <a href="{{ route('help.directory', ['type' => $key]) }}" @if ($type === $key) aria-current="true" @endif>{{ $label }}</a>
    @endforeach
</nav>

@if ($places->isEmpty())
    <div class="card" style="margin-top:16px">
        <h2>No confirmed places yet</h2>
        <p style="margin:0">Places will be listed here once the counselling office has confirmed their details. We never list numbers or addresses that haven't been checked.</p>
        <p style="margin:8px 0 0"><strong>If you are in danger now</strong>, contact emergency services or go to the nearest hospital.</p>
    </div>
@else
    <p style="margin:16px 0 0">
        <button type="button" class="btn btn-ghost btn-sm" id="near-me" hidden>Sort by distance from me</button>
        <span class="hint" id="near-me-note" hidden>Your location stays on your device. It is never sent to SafeSpace.</span>
    </p>
    <ul class="threads" id="places">
        @foreach ($places as $place)
            <li class="place" @if ($place->latitude !== null) data-lat="{{ $place->latitude }}" data-lng="{{ $place->longitude }}" @endif>
                <div class="spread">
                    <h3>{{ $place->title }}</h3>
                    <span class="badge">{{ $types[$place->service_type] ?? 'Service' }}</span>
                </div>
                @if ($place->description)<p style="margin:6px 0 0">{{ $place->description }}</p>@endif
                <div class="meta" style="margin-top:6px">
                    @if ($place->address)<span>{{ $place->address }}</span>@endif
                    @if ($place->opening_hours)<span>{{ $place->opening_hours }}</span>@endif
                    @if ($place->campus)<span>{{ $place->campus->name }}</span>@endif
                    <span class="distance" data-distance></span>
                </div>
                @include('partials.listing-source', ['place' => $place])
                <div class="place-actions">
                    @if ($place->telHref())<a class="btn btn-sm" href="{{ $place->telHref() }}">Call {{ $place->phone }}</a>@endif
                    @if ($place->whatsappHref())<a class="btn btn-ghost btn-sm" href="{{ $place->whatsappHref() }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>@endif
                    @if ($place->mapsHref())<a class="btn btn-ghost btn-sm" href="{{ $place->mapsHref() }}" target="_blank" rel="noopener noreferrer">Open in Maps</a>@endif
                    @if ($place->url)<a class="btn btn-ghost btn-sm" href="{{ $place->url }}" target="_blank" rel="noopener noreferrer">Website</a>@endif
                </div>
            </li>
        @endforeach
    </ul>
@endif
@endsection

@push('scripts')
<script>
    // "Near me": works out distances ON THE DEVICE. The location is never sent anywhere.
    (function () {
        var button = document.getElementById('near-me');
        var list = document.getElementById('places');
        if (!button || !list || !navigator.geolocation || !list.querySelector('[data-lat]')) return;
        button.hidden = false;
        document.getElementById('near-me-note').hidden = false;

        function km(aLat, aLng, bLat, bLng) {
            var r = Math.PI / 180, dLat = (bLat - aLat) * r, dLng = (bLng - aLng) * r;
            var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(aLat * r) * Math.cos(bLat * r) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
            return 12742 * Math.asin(Math.sqrt(h));
        }

        button.addEventListener('click', function () {
            button.textContent = 'Finding you...';
            navigator.geolocation.getCurrentPosition(function (pos) {
                var items = Array.prototype.slice.call(list.children);
                items.forEach(function (li) {
                    if (!li.dataset.lat) { li.dataset.km = 99999; return; }
                    var d = km(pos.coords.latitude, pos.coords.longitude, +li.dataset.lat, +li.dataset.lng);
                    li.dataset.km = d;
                    li.querySelector('[data-distance]').textContent = (d < 1 ? Math.round(d * 1000) + ' m' : d.toFixed(1) + ' km') + ' away';
                });
                items.sort(function (a, b) { return a.dataset.km - b.dataset.km; }).forEach(function (li) { list.appendChild(li); });
                button.textContent = 'Sorted by distance';
            }, function () {
                button.textContent = "Couldn't get your location";
            }, { maximumAge: 600000, timeout: 10000 });
        });
    })();
</script>
@endpush
