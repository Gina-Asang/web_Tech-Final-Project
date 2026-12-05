@extends('layouts.services')

@section('title', 'Review application | SkillConnect')

@section('content')
@php($stage = $jobApplication->recruitment_stage ?: 'submitted')
<div class="container py-4 py-lg-5" style="max-width: 1180px;">
    <a href="{{ route('business.applications.index') }}" class="text-teal text-decoration-none">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to applicants
    </a>
    @if ($errors->any())
        <div class="alert alert-danger mt-3" role="alert">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 my-4">
        <div>
            <p class="small text-teal fw-bold text-uppercase mb-1">Applicant review</p>
            <h1 class="h2 fw-bold text-navy mb-1">{{ $jobApplication->applicant_name ?: $jobApplication->applicant?->name }}</h1>
            <p class="text-muted mb-0">{{ $jobApplication->posting->title }} · Submitted {{ $jobApplication->created_at->format('d M Y') }}</p>
        </div>
        <span class="badge rounded-pill text-bg-primary fs-6">{{ \App\Models\JobApplication::STAGES[$stage] ?? 'Application submitted' }}</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-navy">Candidate profile</h2>
                    <div class="row g-3 mt-1 small">
                        <div class="col-md-6"><strong>Email</strong><div>{{ $jobApplication->applicant_email ?: $jobApplication->applicant?->email }}</div></div>
                        <div class="col-md-6"><strong>Phone</strong><div>{{ $jobApplication->applicant_phone ?: ($jobApplication->applicant?->phone ?: 'Not provided') }}</div></div>
                        <div class="col-md-6"><strong>Address</strong><div>{{ collect([$jobApplication->address, $jobApplication->city, $jobApplication->country])->filter()->join(', ') ?: 'Not provided' }}</div></div>
                        <div class="col-md-6"><strong>Current occupation</strong><div>{{ $jobApplication->current_occupation ?: 'Not provided' }}</div></div>
                        <div class="col-md-6"><strong>Availability</strong><div>{{ $jobApplication->availability }}</div></div>
                        <div class="col-md-6"><strong>Expected salary</strong><div>{{ $jobApplication->expected_salary ?: 'Not provided' }}</div></div>
                    </div>
                    @if ($jobApplication->linkedin_url || $jobApplication->github_url || $jobApplication->portfolio_url)
                        <div class="d-flex flex-wrap gap-3 mt-3">
                            @foreach (['linkedin_url' => 'LinkedIn', 'github_url' => 'GitHub', 'portfolio_url' => 'Portfolio'] as $field => $label)
                                @if ($jobApplication->{$field})
                                    <a href="{{ $jobApplication->{$field} }}" target="_blank" rel="noopener noreferrer">{{ $label }} <i class="bi bi-box-arrow-up-right small" aria-hidden="true"></i></a>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            @foreach ([
                'education' => 'Education and qualifications',
                'work_experience' => 'Work experience',
                'skills' => 'Relevant skills',
                'interest_reason' => 'Why this opportunity',
                'suitability_reason' => 'Candidate suitability',
            ] as $field => $label)
                <section class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold text-navy">{{ $label }}</h2>
                        <p class="mb-0 mt-2" style="white-space: pre-line;">{{ $jobApplication->{$field} ?: 'Not provided' }}</p>
                    </div>
                </section>
            @endforeach

            <section class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-navy">Candidate documents</h2>
                    <a class="d-flex align-items-center gap-2 mt-3" href="{{ route('job-applications.cv', $jobApplication) }}"
                       target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-file-earmark-person text-teal" aria-hidden="true"></i>Open CV in new tab
                    </a>
                    @forelse ($jobApplication->documents as $document)
                        <a class="d-flex align-items-center gap-2 mt-2"
                           href="{{ route('job-applications.documents.show', [$jobApplication, $document]) }}">
                            <i class="bi bi-paperclip text-teal" aria-hidden="true"></i>
                            {{ ucfirst(str_replace('_', ' ', $document->document_type)) }} — {{ $document->original_name }}
                        </a>
                    @empty
                        <p class="small text-muted mb-0 mt-2">No additional documents were submitted.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <section class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-navy">Recruitment stage</h2>
                    @if (in_array($stage, ['under_review', 'shortlisted'], true))
                        <div class="alert alert-info mt-3 mb-0">
                            <strong>{{ $stage === 'under_review' ? 'Ready to shortlist?' : 'Shortlisted' }}</strong>
                            <p class="small mb-2">
                                {{ $stage === 'under_review'
                                    ? 'Set the interview details and send them with the shortlist notification.'
                                    : 'Add the interview date, time and location or meeting link for the applicant.' }}
                            </p>
                            <a class="btn btn-sm btn-teal" href="#interview-invitation">
                                {{ $stage === 'under_review' ? 'Shortlist & invite' : 'Add interview details' }}
                            </a>
                        </div>
                    @endif
                    @php($nextStages = \App\Models\JobApplication::allowedNextStages($stage))
                    @if ($stage === 'under_review')
                        @php($nextStages = array_values(array_diff($nextStages, ['shortlisted'])))
                    @endif
                    @if (count($nextStages))
                        <form method="POST" action="{{ route('business.applications.stage', $jobApplication) }}" class="mt-3">
                            @csrf
                            @method('PATCH')
                            <label for="recruitment_stage" class="form-label fw-semibold">
                                {{ $stage === 'under_review' ? 'Other stage action' : 'Move to next stage' }}
                            </label>
                            <select id="recruitment_stage" name="recruitment_stage" class="form-select mb-3" required>
                                @foreach ($nextStages as $nextStage)
                                    @if ($nextStage !== 'interview_scheduled')
                                        <option value="{{ $nextStage }}">{{ \App\Models\JobApplication::STAGES[$nextStage] }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <button class="btn btn-teal w-100" type="submit">
                                {{ $stage === 'under_review' ? 'Update application outcome' : 'Update stage' }}
                            </button>
                        </form>
                    @else
                        <p class="small text-muted mt-2 mb-0">This application is at a final stage.</p>
                    @endif
                    <ol class="list-unstyled small mt-4 mb-0">
                        @foreach ($jobApplication->stageHistory->reverse() as $history)
                            <li class="border-start border-2 ps-3 pb-3">
                                <strong>{{ \App\Models\JobApplication::STAGES[$history->new_stage] ?? $history->new_stage }}</strong>
                                <div class="text-muted">{{ $history->created_at->format('d M Y, g:i A') }}</div>
                            </li>
                        @endforeach
                    </ol>
                    @if ($jobApplication->stageHistory->isEmpty())
                        <p class="small text-muted mt-3 mb-0">Detailed stage history is available for applications submitted after recruitment tracking was introduced.</p>
                    @endif
                </div>
            </section>

            @if (in_array($stage, ['under_review', 'shortlisted'], true))
                <section id="interview-invitation" class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold text-navy">
                            {{ $stage === 'under_review' ? 'Shortlist & invite to interview' : 'Send interview details' }}
                        </h2>
                        <p class="small text-muted">
                            {{ $stage === 'under_review'
                                ? 'Submitting this form will shortlist the applicant and send them the interview date, time and location or meeting link.'
                                : 'Send the interview date, time and location or meeting link as a private notification.' }}
                            The interview takes place outside SkillConnect.
                        </p>
                        <form method="POST" action="{{ route('business.applications.invitation.store', $jobApplication) }}">
                            @csrf
                            <div class="mb-3">
                                <label for="format" class="form-label fw-semibold">Interview type</label>
                                <select id="format" name="format" class="form-select" required>
                                    <option value="in_person" @selected(old('format') === 'in_person')>In person</option>
                                    <option value="online" @selected(old('format') === 'online')>Online</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="scheduled_at" class="form-label fw-semibold">Date and time</label>
                                <input id="scheduled_at" name="scheduled_at" type="datetime-local" value="{{ old('scheduled_at') }}" class="form-control" required>
                                <div class="form-text">Times use the application timezone ({{ config('app.timezone') }}).</div>
                                @error('scheduled_at')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="venue" class="form-label fw-semibold">Location <span class="text-muted fw-normal">(required in person)</span></label>
                                <textarea id="venue" name="venue" rows="2" class="form-control" maxlength="2000">{{ old('venue') }}</textarea>
                                @error('venue')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="meeting_link" class="form-label fw-semibold">Meeting link <span class="text-muted fw-normal">(required online)</span></label>
                                <input id="meeting_link" name="meeting_link" type="url" value="{{ old('meeting_link') }}" class="form-control" maxlength="2048" placeholder="https://">
                                @error('meeting_link')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="instructions" class="form-label fw-semibold">Instructions (optional)</label>
                                <textarea id="instructions" name="instructions" rows="3" class="form-control" maxlength="3000">{{ old('instructions') }}</textarea>
                                @error('instructions')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <button class="btn btn-teal w-100" type="submit">
                                {{ $stage === 'under_review' ? 'Shortlist and send interview details' : 'Send interview details' }}
                            </button>
                        </form>
                    </div>
                </section>
            @endif

            @if ($employerNotesAvailable)
                <section class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold text-navy">Internal notes</h2>
                        <p class="small text-muted">Only members of your organisation can see these notes.</p>
                        <form method="POST" action="{{ route('business.applications.notes.store', $jobApplication) }}">
                            @csrf
                            <label for="body" class="visually-hidden">Internal note</label>
                            <textarea id="body" name="body" rows="3" maxlength="5000" required class="form-control mb-2"
                                      placeholder="Add a private review note"></textarea>
                            <button class="btn btn-outline-teal btn-sm" type="submit">Save note</button>
                        </form>
                        @forelse ($jobApplication->notes as $note)
                            <div class="border-top mt-3 pt-3">
                                <p class="small mb-1" style="white-space: pre-line;">{{ $note->body }}</p>
                                <div class="small text-muted">{{ $note->author->name }} · {{ $note->created_at->format('d M Y, g:i A') }}</div>
                            </div>
                        @empty
                            <p class="small text-muted mt-3 mb-0">No internal notes yet.</p>
                        @endforelse
                    </div>
                </section>
            @endif
        </div>
    </div>
</div>
@endsection
