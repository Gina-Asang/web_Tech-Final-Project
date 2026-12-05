<form method="POST" action="{{ $formAction }}">
    @csrf
    @if ($formMethod !== 'POST')
        @method($formMethod)
    @endif

    <div class="mb-3">
        <label for="title" class="form-label fw-semibold">Opportunity title</label>
        <input id="title" name="title" maxlength="255" required
               class="form-control @error('title') is-invalid @enderror"
               value="{{ old('title', $jobPosting?->title) }}" placeholder="e.g. Junior Marketing Associate">
        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="employment_type" class="form-label fw-semibold">Opportunity type</label>
            <select id="employment_type" name="employment_type" class="form-select @error('employment_type') is-invalid @enderror" required>
                <option value="">Choose a type</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected(old('employment_type', $jobPosting?->employment_type) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('employment_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="location" class="form-label fw-semibold">Location</label>
            <input id="location" name="location" maxlength="255" required
                   class="form-control @error('location') is-invalid @enderror"
                   value="{{ old('location', $jobPosting?->location) }}" placeholder="City, region or remote">
            @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="mb-3">
        <label for="description" class="form-label fw-semibold">Description and requirements</label>
        <textarea id="description" name="description" rows="9" maxlength="12000" required
                  class="form-control @error('description') is-invalid @enderror"
                  placeholder="Describe the responsibilities, qualifications and how to apply">{{ old('description', $jobPosting?->description) }}</textarea>
        <div class="form-text">Include the main responsibilities, required experience and any application instructions.</div>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="mb-4">
        <label for="deadline" class="form-label fw-semibold">Application deadline <span class="text-muted fw-normal">(optional)</span></label>
        <input type="date" id="deadline" name="deadline" min="{{ today()->toDateString() }}"
               class="form-control @error('deadline') is-invalid @enderror"
               value="{{ old('deadline', $jobPosting?->deadline?->format('Y-m-d')) }}">
        <div class="form-text">If set, the opportunity stops accepting applications after this date.</div>
        @error('deadline')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <button class="btn btn-teal" type="submit">{{ $submitLabel }}</button>
    <a href="{{ route('business.jobs.index') }}" class="btn btn-light ms-1">Cancel</a>
</form>
