@extends('layouts.app')

@section('title', 'Reports')

@section('content')
<a class="back" href="{{ route('admin.home') }}">&larr; Admin area</a>
<h1>Reports</h1>
<p class="muted" style="max-width:40rem">Create a wellbeing and usage report for any period: how many students are using SafeSpace, how they are feeling overall, which rooms are busy, what counselling is asked about, and how quickly safety alerts are handled. Print it or save it as a PDF, or download the numbers as a spreadsheet.</p>

<div class="card">
    <h2 style="margin-top:0">Quick choices</h2>
    <div class="row">
        @foreach ($presets as $key => [$label, $from, $to])
            <a class="btn btn-ghost" style="margin:0" href="{{ route('admin.reports.view', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}">{{ $label }}</a>
        @endforeach
    </div>
</div>

<div class="card" style="margin-top:16px">
    <h2 style="margin-top:0">Choose your own dates</h2>
    <form method="GET" action="{{ route('admin.reports.view') }}" novalidate>
        <div class="grid-2" style="margin-top:0">
            <div>
                <label for="from">From</label>
                <input id="from" name="from" type="date" required value="{{ old('from', request('from', now()->subDays(29)->format('Y-m-d'))) }}" max="{{ now()->format('Y-m-d') }}" @error('from') aria-invalid="true" @enderror>
                @error('from') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="to">To</label>
                <input id="to" name="to" type="date" required value="{{ old('to', request('to', now()->format('Y-m-d'))) }}" max="{{ now()->format('Y-m-d') }}" @error('to') aria-invalid="true" @enderror>
                @error('to') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>
        <p class="hint">Up to one year at a time.</p>
        <button type="submit" class="btn">Create report</button>
        <button type="submit" class="btn btn-ghost" formaction="{{ route('admin.reports.csv') }}">Download spreadsheet</button>
    </form>
</div>

<p class="hint" style="margin-top:16px">Reports contain totals and averages only. Any figure from fewer than {{ $min }} different students is hidden, and every report you create is recorded in the audit log.</p>
@endsection
