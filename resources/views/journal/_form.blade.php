{{-- Shared by the "new" and "edit" pages. $entry is null when writing a new entry. --}}
<label for="title">Title <span class="muted">(optional)</span></label>
<input id="title" name="title" type="text" maxlength="120"
       value="{{ old('title', $entry?->title) }}"
       @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
@error('title')
    <p class="error" id="title-error">{{ $message }}</p>
@enderror

<label for="body">What's on your mind?</label>
<textarea id="body" name="body" rows="12" maxlength="20000" required
          aria-describedby="body-hint @error('body') body-error @enderror"
          @error('body') aria-invalid="true" @enderror>{{ old('body', $entry?->body) }}</textarea>
<p class="hint" id="body-hint">
    Only you can see your journal in SafeSpace. It is stored encrypted, and it is never read by
    moderators, counsellors or the safety system.
</p>
@error('body')
    <p class="error" id="body-error">{{ $message }}</p>
@enderror