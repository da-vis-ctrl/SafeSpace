{{-- "Report" for something someone else wrote. The author is never told who reported it. --}}
@php
    $me = auth()->user();
    $ownerId = match ($type) { 'chat_message' => (int) $item->sender_id, 'event' => (int) $item->organiser_id, default => (int) $item->user_id };
    $visible = match ($type) { 'chat_message' => ! $item->is_removed, 'event' => $item->isVisible(), default => $item->status === 'visible' };
@endphp
@if ($ownerId !== $me->id && $visible)
    <details class="report" @if ($compact ?? false) style="margin-top:4px" @endif>
        <summary class="btn-link" style="list-style:none; cursor:pointer; font-size:.85rem; color:var(--muted)">Report</summary>
        <form method="POST" action="{{ route('reports.store') }}" style="margin-top:8px; min-width:240px">
            @csrf
            <input type="hidden" name="type" value="{{ $type }}">
            <input type="hidden" name="item" value="{{ $item->public_id }}">
            <label for="reason-{{ $item->public_id }}" style="margin-top:0">What's wrong?</label>
            <select id="reason-{{ $item->public_id }}" name="reason" required>
                @foreach (config('safespace.report_reasons') as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <label for="details-{{ $item->public_id }}">Anything else? <span class="muted">(optional)</span></label>
            <input id="details-{{ $item->public_id }}" name="details" type="text" maxlength="500">
            <button type="submit" class="btn btn-ghost btn-sm" style="margin-top:8px">Send report</button>
            <p class="hint">They won't be told who reported them.</p>
        </form>
    </details>
@endif
