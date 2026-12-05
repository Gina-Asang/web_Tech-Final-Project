@extends('layouts.services')

@section('title', 'Apply for ' . $jobPosting->title . ' | SkillConnect')

@section('content')
<div class="container py-4 py-lg-5" style="max-width: 980px;">
    <a href="{{ route('opportunities.show', $jobPosting) }}" class="text-teal text-decoration-none">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to opportunity
    </a>
    <section class="card border-0 shadow-sm rounded-4 mt-3">
        <div class="card-body p-4 p-md-5">
            <p class="small text-teal fw-bold text-uppercase mb-1">Career application</p>
            <h1 class="h3 fw-bold text-navy">Apply for {{ $jobPosting->title }}</h1>
            <p class="text-muted mb-4">
                Your application will be shared privately with
                {{ $jobPosting->organisation->businessProfile?->organisation_name ?: $jobPosting->organisation->name }}.
                Application details will be saved as a snapshot so later profile edits do not change this submission.
            </p>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    Please review the highlighted fields. Your application has not been submitted.
                </div>
            @endif

            <form method="POST" action="{{ route('opportunities.apply.store', $jobPosting) }}" enctype="multipart/form-data">
                @csrf
                <h2 class="h5 fw-bold text-navy mb-3">Contact information</h2>
                <div class="row g-3">
                    @foreach ([
                        'full_name' => ['Full name', old('full_name', $user->name), 'text'],
                        'email' => ['Email address', old('email', $user->email), 'email'],
                        'phone' => ['Phone number', old('phone', $user->phone), 'tel'],
                        'address' => ['Street address', old('address', $profile?->address), 'text'],
                        'city' => ['City or town', old('city', $profile?->location), 'text'],
                        'country' => ['Country', old('country', $profile?->country), 'text'],
                        'current_occupation' => ['Current occupation', old('current_occupation', $profile?->headline), 'text'],
                    ] as $field => [$label, $value, $type])
                        <div class="col-md-6">
                            <label for="{{ $field }}" class="form-label fw-semibold">{{ $label }}{{ in_array($field, ['current_occupation']) ? ' (optional)' : '' }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ $value }}"
                                   class="form-control @error($field) is-invalid @enderror"
                                   @if ($field !== 'current_occupation') required @endif>
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>

                <hr class="my-4">
                <h2 class="h5 fw-bold text-navy mb-3">Professional background</h2>
                <div class="mb-3">
                    <label for="education" class="form-label fw-semibold">Education and qualifications</label>
                    <textarea id="education" name="education" rows="4" required maxlength="5000"
                              class="form-control @error('education') is-invalid @enderror"
                              placeholder="List relevant qualifications, institutions and completion dates">{{ old('education', $profile?->education) }}</textarea>
                    @error('education')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="work_experience" class="form-label fw-semibold">Work experience</label>
                    <textarea id="work_experience" name="work_experience" rows="5" required maxlength="8000"
                              class="form-control @error('work_experience') is-invalid @enderror"
                              placeholder="Describe relevant roles, responsibilities and achievements">{{ old('work_experience', $profile?->work_experience) }}</textarea>
                    @error('work_experience')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="skills" class="form-label fw-semibold">Relevant skills</label>
                    <textarea id="skills" name="skills" rows="3" required maxlength="3000"
                              class="form-control @error('skills') is-invalid @enderror"
                              placeholder="Separate skills with commas or use short phrases">{{ old('skills', $profile?->skills) }}</textarea>
                    @error('skills')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="row g-3">
                    @foreach (['linkedin_url' => 'LinkedIn profile', 'github_url' => 'GitHub profile', 'portfolio_url' => 'Portfolio website'] as $field => $label)
                        <div class="col-md-4">
                            <label for="{{ $field }}" class="form-label fw-semibold">{{ $label }} <span class="text-muted fw-normal">(optional)</span></label>
                            <input id="{{ $field }}" name="{{ $field }}" type="url" value="{{ old($field, $profile?->{$field}) }}"
                                   class="form-control @error($field) is-invalid @enderror" placeholder="https://">
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>

                <hr class="my-4">
                <h2 class="h5 fw-bold text-navy mb-3">Your application</h2>
                <div class="mb-3">
                    <label for="interest_reason" class="form-label fw-semibold">Why are you interested in this opportunity?</label>
                    <textarea id="interest_reason" name="interest_reason" rows="4" minlength="20" maxlength="3000" required
                              class="form-control @error('interest_reason') is-invalid @enderror"
                              placeholder="Tell the organisation what attracts you to this role">{{ old('interest_reason') }}</textarea>
                    @error('interest_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="suitability_reason" class="form-label fw-semibold">Why are you a suitable candidate?</label>
                    <textarea id="suitability_reason" name="suitability_reason" rows="4" minlength="20" maxlength="3000" required
                              class="form-control @error('suitability_reason') is-invalid @enderror"
                              placeholder="Connect your experience and skills to the opportunity requirements">{{ old('suitability_reason') }}</textarea>
                    @error('suitability_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="availability" class="form-label fw-semibold">Availability</label>
                        <input id="availability" name="availability" value="{{ old('availability') }}" required maxlength="255"
                               class="form-control @error('availability') is-invalid @enderror"
                               placeholder="For example, available from 1 September">
                        @error('availability')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="expected_salary" class="form-label fw-semibold">Expected salary <span class="text-muted fw-normal">(optional)</span></label>
                        <input id="expected_salary" name="expected_salary" value="{{ old('expected_salary') }}" maxlength="100"
                               class="form-control @error('expected_salary') is-invalid @enderror"
                               placeholder="Amount and currency or negotiable">
                        @error('expected_salary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <hr class="my-4">
                <h2 class="h5 fw-bold text-navy mb-3">Documents</h2>
                <div class="mb-3">
                    <label for="cv" class="form-label fw-semibold">CV or résumé <span class="text-danger">*</span></label>
                    <input type="file" id="cv" name="cv" class="form-control @error('cv') is-invalid @enderror"
                           accept=".pdf,.doc,.docx" required>
                    <div class="form-text">PDF, DOC or DOCX; maximum 10 MB. Stored privately and accessible only to you and this organisation.</div>
                    @error('cv')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="cover_letter" class="form-label fw-semibold">Cover letter <span class="text-muted fw-normal">(optional)</span></label>
                    <input type="file" id="cover_letter" name="cover_letter" class="form-control @error('cover_letter') is-invalid @enderror"
                           accept=".pdf,.doc,.docx">
                    <div class="form-text">PDF, DOC or DOCX; maximum 10 MB.</div>
                    @error('cover_letter')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                @foreach ([
                    'certificates' => 'Certificates and qualifications',
                    'recommendation_letters' => 'Recommendation letters',
                    'supporting_documents' => 'Other supporting documents',
                ] as $field => $label)
                    <div class="mb-3">
                        <label for="{{ $field }}" class="form-label fw-semibold">{{ $label }} <span class="text-muted fw-normal">(optional, up to 5)</span></label>
                        <input type="file" id="{{ $field }}" name="{{ $field }}[]" multiple
                               class="form-control @error($field) is-invalid @enderror @error($field . '.*') is-invalid @enderror"
                               accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                        <div class="form-text">PDF, DOC, DOCX, JPG or PNG; each file maximum 10 MB.</div>
                        @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @error($field . '.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @endforeach

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button class="btn btn-teal" type="submit"><i class="bi bi-send me-1" aria-hidden="true"></i>Submit application</button>
                    <a href="{{ route('opportunities.show', $jobPosting) }}" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection
