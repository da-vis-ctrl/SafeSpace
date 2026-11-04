{{-- A room's coloured icon tile. Decorative only: the room name is always written next to it. --}}
<span class="room-tile {{ $size ?? '' }}" style="--room-h: {{ \App\Support\RoomStyle::hue($room->slug) }}" aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ \App\Support\RoomStyle::iconPath($room->slug) }}"/></svg>
</span>
