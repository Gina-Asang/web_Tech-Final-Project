{{-- All the boxes of the job form. Shared by jobs/create.blade.php and jobs/edit.blade.php, so both forms always match.
     Needs: $job (empty for "create", the saved job for "edit"), $types, $arrangements, $experienceLevels.

     HOW THE BOXES ARE FILLED IN:
       old('title', $job->title)
       -> if the form was just sent back with errors, old('title') is what the user typed (so they don't lose it);
       -> otherwise use the job's saved value (edit), which is empty for a new job (create).
     HOW ERRORS ARE SHOWN:
       @error('title') ... @enderror only shows its content if the server found a problem with that field.
       "is-invalid" makes the box red; <div class="invalid-feedback"> is Bootstrap's red message under the box. --}}

{{-- ===== THE BASICS ===== --}}
<h2 class="h6 fw-bold text-navy mb-3">The basics</h2>

<div class="mb-3">
    <label for="title" class="form-label fw-semibold">Job title <span class="text-danger">*</span></label>
    <input type="text" id="title" name="title" maxlength="255" required
           class="form-control @error('title') is-invalid @enderror"
           value="{{ old('title', $job->title) }}" placeholder="e.g. Junior Web Developer">
    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

{{-- two boxes side by side on bigger screens; stacked on phones (col-md-6 = half width from 768px up) --}}
<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label for="opportunity_type" class="form-label fw-semibold">Job type <span class="text-danger">*</span></label>
        <select id="opportunity_type" name="opportunity_type" required
                class="form-select @error('opportunity_type') is-invalid @enderror">
            <option value="">Choose…</option>
            @foreach ($types as $value => $label)
                <option value="{{ $value }}" @selected(old('opportunity_type', $job->opportunity_type) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('opportunity_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="experience_level" class="form-label fw-semibold">Experience level</label>
        <select id="experience_level" name="experience_level"
                class="form-select @error('experience_level') is-invalid @enderror">
            <option value="">Not specified</option>
            @foreach ($experienceLevels as $value => $label)
                <option value="{{ $value }}" @selected(old('experience_level', $job->experience_level) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('experience_level') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <label for="location" class="form-label fw-semibold">Location <span class="text-danger">*</span></label>
        <input type="text" id="location" name="location" maxlength="255" required
               class="form-control @error('location') is-invalid @enderror"
               value="{{ old('location', $job->location) }}" placeholder="e.g. Airport City, Accra">
        @error('location') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="work_arrangement" class="form-label fw-semibold">Work arrangement <span class="text-danger">*</span></label>
        <select id="work_arrangement" name="work_arrangement" required
                class="form-select @error('work_arrangement') is-invalid @enderror">
            <option value="">Choose…</option>
            @foreach ($arrangements as $value => $label)
                <option value="{{ $value }}" @selected(old('work_arrangement', $job->work_arrangement) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('work_arrangement') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

{{-- ===== THE DETAILS ===== --}}
<h2 class="h6 fw-bold text-navy mb-3">About the job</h2>

<div class="mb-3">
    <label for="description" class="form-label fw-semibold">Description <span class="text-danger">*</span></label>
    <textarea id="description" name="description" rows="5" minlength="30" maxlength="5000" required
              class="form-control @error('description') is-invalid @enderror"
              placeholder="What is the job about? Who would enjoy it?">{{ old('description', $job->description) }}</textarea>
    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label for="responsibilities" class="form-label fw-semibold">Responsibilities</label>
    <textarea id="responsibilities" name="responsibilities" rows="4" maxlength="5000"
              class="form-control @error('responsibilities') is-invalid @enderror"
              aria-describedby="responsibilitiesHelp">{{ old('responsibilities', $job->responsibilities) }}</textarea>
    {{-- form-text = small grey hint under the box. aria-describedby links it to the box for screen readers --}}
    <div id="responsibilitiesHelp" class="form-text">Put each one on its own line; they'll show as bullet points.</div>
    @error('responsibilities') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label for="required_skills" class="form-label fw-semibold">Required skills</label>
    <input type="text" id="required_skills" name="required_skills" maxlength="2000"
           class="form-control @error('required_skills') is-invalid @enderror"
           value="{{ old('required_skills', $job->required_skills) }}" placeholder="e.g. HTML, CSS, PHP"
           aria-describedby="skillsHelp">
    <div id="skillsHelp" class="form-text">Separate skills with commas.</div>
    @error('required_skills') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-4">
    <label for="qualifications" class="form-label fw-semibold">Qualifications</label>
    <textarea id="qualifications" name="qualifications" rows="3" maxlength="2000"
              class="form-control @error('qualifications') is-invalid @enderror"
              placeholder="e.g. BSc Computer Science or similar">{{ old('qualifications', $job->qualifications) }}</textarea>
    @error('qualifications') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

{{-- ===== PAY AND DEADLINE ===== --}}
<h2 class="h6 fw-bold text-navy mb-3">Pay and deadline</h2>

<div class="row g-3 mb-1">
    <div class="col-sm-6">
        <label for="compensation_min" class="form-label fw-semibold">Lowest pay (GH₵)</label>
        {{-- type="number" shows a number keyboard on phones. step="0.01" allows pesewas --}}
        <input type="number" id="compensation_min" name="compensation_min" min="0" step="0.01"
               class="form-control @error('compensation_min') is-invalid @enderror"
               value="{{ old('compensation_min', $job->compensation_min) }}" placeholder="e.g. 2000">
        @error('compensation_min') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-sm-6">
        <label for="compensation_max" class="form-label fw-semibold">Highest pay (GH₵)</label>
        <input type="number" id="compensation_max" name="compensation_max" min="0" step="0.01"
               class="form-control @error('compensation_max') is-invalid @enderror"
               value="{{ old('compensation_max', $job->compensation_max) }}" placeholder="e.g. 3000">
        @error('compensation_max') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
<p class="form-text mb-3">Optional. Leave both empty to show "Not stated", or fill in just one.</p>

<div class="mb-2" style="max-width: 280px;">
    <label for="deadline" class="form-label fw-semibold">Application deadline <span class="text-danger">*</span></label>
    {{-- type="date" shows a calendar picker. Its value must look like 2026-12-31 (Y-m-d).
         ?-> = if there is no deadline yet (a new job), give null instead of crashing --}}
    <input type="date" id="deadline" name="deadline" required
           class="form-control @error('deadline') is-invalid @enderror"
           value="{{ old('deadline', $job->deadline?->format('Y-m-d')) }}">
    @error('deadline') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
<p class="form-text mb-0">The last day people can apply. The job is hidden from Browse Jobs after this day.</p>
