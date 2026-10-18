@extends('layouts.app')

@section('title', 'Your recovery codes')

@section('content')
<div class="card">
    <h1>Save your recovery codes</h1>
    <p>Because {{ config('app.name') }} doesn't use your email, these codes are the <strong>only way</strong>
       back into your account if you forget your password. Each code works <strong>once</strong>.</p>

    <ul style="list-style:none; padding:0; display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:8px; font-family:ui-monospace, Consolas, monospace; font-size:1.15rem;">
        @foreach ($codes as $code)
            <li style="background:#f6f8f7; border:1px solid var(--line); border-radius:6px; padding:8px 12px;">{{ $code }}</li>
        @endforeach
    </ul>

    <div class="notice" style="margin-top:16px">
        <strong>Write them on paper and keep them somewhere safe.</strong>
        This page will not be shown again.
    </div>

    <p style="margin-top:24px"><a class="btn" href="{{ route('dashboard') }}">I've saved my codes</a></p>
</div>
@endsection