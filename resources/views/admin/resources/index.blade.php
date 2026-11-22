@extends('layouts.app')

@section('title', 'Help contacts and places')

@section('content')
<a class="back" href="{{ route('admin.home') }}">&larr; Admin area</a>
<div class="spread">
    <h1 style="margin:0">Help contacts and places</h1>
    <a class="btn" style="margin:0" href="{{ route('admin.resources.create') }}">Add an entry</a>
</div>
<p class="muted">Students only see entries marked as confirmed by the counselling office.</p>

<ul class="threads">
    @foreach ($resources as $resource)
        <li style="padding:14px 20px" class="spread">
            <span>
                <strong>{{ $resource->title }}</strong>
                <span class="meta">
                    <span>{{ ucfirst(str_replace('_', ' ', $resource->category)) }}</span>
                    @if ($resource->service_type)<span>In directory as {{ config('safespace.service_types.' . $resource->service_type) }}</span>@endif
                    @if ($resource->is_verified)
                        <span class="badge">{{ $resource->isPublicListing() ? 'Public listing' : 'Confirmed' }} {{ ($resource->isPublicListing() ? $resource->last_checked_on : $resource->verified_at)?->format('j M Y') }}</span>
                    @else
                        <span class="badge badge-warn">Not confirmed</span>
                    @endif
                    @unless ($resource->is_active)<span class="badge badge-plain">Switched off</span>@endunless
                    @if ($resource->show_in_crisis_panel)<span class="badge badge-danger">Crisis panel</span>@endif
                </span>
            </span>
            <a href="{{ route('admin.resources.edit', $resource) }}">Edit</a>
        </li>
    @endforeach
</ul>
@endsection
