@extends('layouts.app')

@section('title', 'New journal entry')

@section('content')
<a class="back" href="{{ route('journal.index') }}">&larr; Back to your journal</a>

<div class="card">
    <h1>New journal entry</h1>

    <div class="notice" style="margin:0 0 8px">
        Nobody else reads your journal, so it can't alert anyone.
        If you are in danger or thinking about harming yourself,
        <a href="{{ route('help') }}">get help now</a>.
    </div>

    @php $prompts = config('safespace.journal_prompts', []); @endphp
    @if ($prompts)
        <div class="card card-soft" style="padding:14px 18px; margin:8px 0 4px">
            <p class="hint" style="margin:0">Not sure what to write? Try this:</p>
            <p style="margin:4px 0 0; font-weight:700" id="prompt-text">{{ \Illuminate\Support\Arr::random($prompts) }}</p>
            <div class="row" style="margin-top:8px">
                <button type="button" class="btn-link" id="prompt-use" hidden>Use this prompt</button>
                <button type="button" class="btn-link" id="prompt-next" hidden>Another one</button>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('journal.store') }}" novalidate>
        @csrf
        @include('journal._form', ['entry' => null])
        <button type="submit" class="btn">Save entry</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var prompts = @json(config('safespace.journal_prompts', []));
        var text = document.getElementById('prompt-text');
        var use = document.getElementById('prompt-use');
        var next = document.getElementById('prompt-next');
        if (!text || !prompts.length) return;
        use.hidden = false; next.hidden = false;
        next.addEventListener('click', function () {
            var options = prompts.filter(function (p) { return p !== text.textContent; });
            text.textContent = options[Math.floor(Math.random() * options.length)] || text.textContent;
        });
        use.addEventListener('click', function () {
            var title = document.getElementById('title');
            if (title && !title.value) title.value = text.textContent;
            document.getElementById('body').focus();
        });
    })();
</script>
@endpush