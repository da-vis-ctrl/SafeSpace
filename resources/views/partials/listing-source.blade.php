{{-- Where a directory entry's details came from. Only shown for entries taken from a public source. --}}
@if ($place->isPublicListing())
    <span class="hint" style="display:block; margin-top:6px">
        Publicly listed, checked {{ $place->last_checked_on?->format('j M Y') ?? 'recently' }}.
        @if ($place->source_url)<a href="{{ $place->source_url }}" target="_blank" rel="noopener noreferrer">See the source</a>.@endif
        Numbers and hours can change.
    </span>
@endif
