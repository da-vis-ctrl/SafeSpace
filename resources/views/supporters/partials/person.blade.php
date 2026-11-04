{{-- A supporter's portrait: a coloured initial (no photos), their shown name and what they are. --}}
@php $initial = strtoupper(mb_substr($profile->shownName(), 0, 1)); @endphp
<span class="person">
    <span class="person-mark {{ $size ?? '' }}" aria-hidden="true">{{ $initial }}</span>
    <span>
        <span class="person-name">{{ $profile->shownName() }}</span>
        <span class="person-kind">
            {{ $profile->kindLabel() }}@if ($profile->display_name) <span class="muted">({{ $profile->user->alias }})</span>@endif
        </span>
    </span>
</span>
