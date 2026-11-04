{{-- An author as others see them: alias only, plus a badge for trained peer supporters and counsellors. --}}
<span class="row" style="gap:8px">
    @if ($avatar ?? true)
        <span class="avatar avatar-sm" aria-hidden="true">{{ strtoupper(substr($user->alias, 0, 1)) }}</span>
    @endif
    <strong style="color: var(--ink)">{{ $user->alias }}</strong>
    @if ($user->hasRole(\App\Enums\Role::PeerSupporter))
        <span class="badge badge-accent">Peer supporter</span>
    @elseif ($user->hasRole(\App\Enums\Role::Counsellor))
        <span class="badge">Counsellor</span>
    @endif
</span>
