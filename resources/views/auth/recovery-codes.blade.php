@extends('layouts.app')

@section('title', 'Your recovery codes')

@section('content')
<div class="card">
    <h1>Save your recovery codes</h1>
    <p>Because {{ config('app.name') }} doesn't use your email, these codes are the <strong>only way</strong>
       back into your account if you forget your password. Each code works <strong>once</strong>.</p>

    <ul class="codes">
        @foreach ($codes as $code)
            <li>{{ $code }}</li>
        @endforeach
    </ul>

    <div class="notice">
        <strong>Write them on paper and keep them somewhere safe.</strong>
        This page will not be shown again.
    </div>

    <a class="btn" href="{{ route('dashboard') }}">I've saved my codes</a>
</div>
@endsection