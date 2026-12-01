<div class="row g-3">
    <div class="col-md">
        <label class="form-label" for="entry_date">Update date</label>
        <input class="form-control" id="entry_date" name="entry_date" type="date" value="{{ old('entry_date', now()->toDateString()) }}" required>
    </div>
    <div class="col-md">
        <label class="form-label" for="status">Claim status</label>
        <select class="form-select" id="status" name="status" required>
            <option value="">Select status</option>
            @foreach ($statuses as $status)
                <option @selected(old('status', isset($claim) ? $claim->entries->first()?->status : '') === $status)>{{ $status }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md">
        <label class="form-label" for="amount">Claim amount</label>
        <input class="form-control" id="amount" name="amount" type="number" min="0" step="0.01" value="{{ old('amount') }}">
    </div>
    <div class="col-md">
        <label class="form-label" for="received_date">File received</label>
        <input class="form-control" id="received_date" name="received_date" type="date" value="{{ old('received_date') }}">
    </div>
    <div class="col-md">
        <label class="form-label" for="submitted_date">File submitted</label>
        <input class="form-control" id="submitted_date" name="submitted_date" type="date" value="{{ old('submitted_date') }}">
    </div>
    <div class="col-12">
        <label class="form-label" for="riskon-notes">Claim notes</label>
        <div class="btn-group btn-group-sm d-flex justify-content-start mb-2" role="group" aria-label="Format claim notes">
            <button type="button" class="btn btn-outline-secondary flex-grow-0" data-prefix="**" data-suffix="**">Bold</button>
            <button type="button" class="btn btn-outline-secondary flex-grow-0" data-prefix="_" data-suffix="_">Italic</button>
            <button type="button" class="btn btn-outline-secondary flex-grow-0" data-prefix="## ">Heading</button>
            <button type="button" class="btn btn-outline-secondary flex-grow-0" data-prefix="- ">Bullet</button>
        </div>
        <textarea class="form-control" id="riskon-notes" name="notes" rows="7" maxlength="30000" aria-describedby="riskon-notes-help">{{ old('notes', isset($claim) ? $claim->entries->first(fn ($entry) => filled($entry->notes))?->notes : '') }}</textarea>
        <div class="form-text" id="riskon-notes-help">Select text to apply formatting. Saved notes display as formatted text.</div>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="documents">Document attachments</label>
        <input class="form-control" id="documents" name="documents[]" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.txt,.jpg,.jpeg,.png,.webp" multiple>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="photos">Accident vehicle photos</label>
        <input class="form-control" id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
    </div>
    <div class="col-12 form-text">Maximum 10 MB per file. Documents can be PDF, Word, Excel, text, JPEG, PNG or WebP. Photos can be JPEG, PNG or WebP.</div>
</div>
@push('scripts')
<script>
    (() => {
        const notes = document.getElementById('riskon-notes');
        document.querySelectorAll('[data-prefix]').forEach(button => {
            button.addEventListener('click', () => {
                const start = notes.selectionStart;
                const end = notes.selectionEnd;
                const selected = notes.value.slice(start, end);
                const prefix = button.dataset.prefix;
                const suffix = button.dataset.suffix || '';
                const lineBreak = !suffix && start > 0 && notes.value[start - 1] !== '\n' ? '\n' : '';
                notes.setRangeText(lineBreak + prefix + selected + suffix, start, end, 'end');
                notes.focus();
                const selectionStart = start + lineBreak.length + prefix.length;
                notes.setSelectionRange(selectionStart, selectionStart + selected.length);
            });
        });

    })();
</script>
@endpush
