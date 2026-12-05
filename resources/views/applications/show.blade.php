@extends('layouts.services')

@section('title', 'Application details | SkillConnect')

@section('content')
<div class="container py-4 py-lg-5" style="max-width: 1080px;">
    <a href="{{ route('applications.index') }}" class="text-teal text-decoration-none">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to my applications
    </a>
    @if ($errors->any())
        <div class="alert alert-danger mt-3" role="alert">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 my-4">
        <div>
            <p class="small text-teal fw-bold text-uppercase mb-1">Application progress</p>
            <h1 class="h2 fw-bold text-navy mb-1">{{ $jobApplication->posting?->title ?? 'Opportunity no longer available' }}</h1>
            @if ($jobApplication->posting)
                <p class="text-muted mb-0">{{ $jobApplication->posting->organisation->businessProfile?->organisation_name ?: $jobApplication->posting->organisation->name }}</p>
            @endif
        </div>
        <span class="badge rounded-pill text-bg-primary fs-6">{{ $jobApplication->recruitmentStageLabel() }}</span>
    </div>
    @if ($jobApplication->recruitment_stage === 'interview_scheduled')
        <div class="alert alert-info" role="status">
            You have been shortlisted for an interview. The date, time and location or meeting link were sent to
            <a href="{{ route('notifications.index') }}" class="alert-link">your notifications</a>.
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <section class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-navy">Recruitment timeline</h2>
                    <ol class="list-unstyled mb-0 mt-3">
                        @foreach ($jobApplication->stageHistory->reverse() as $history)
                            <li class="d-flex gap-3 pb-3">
                                <span class="badge rounded-pill sc-badge align-self-start">{{ $loop->iteration }}</span>
                                <div>
                                    <div class="fw-semibold">{{ \App\Models\JobApplication::STAGES[$history->new_stage] ?? $history->new_stage }}</div>
                                    <div class="small text-muted">{{ $history->created_at->format('d M Y, g:i A') }}</div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                    @if ($jobApplication->stageHistory->isEmpty())
                        <p class="small text-muted mb-0 mt-3">Detailed stage history is available for applications submitted after recruitment tracking was introduced.</p>
                    @endif
                </div>
            </section>

            <section class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-navy">Submitted documents</h2>
                    <a href="{{ route('job-applications.cv', $jobApplication) }}" class="d-flex align-items-center gap-2 mt-3">
                        <i class="bi bi-file-earmark-person text-teal" aria-hidden="true"></i>CV or résumé
                    </a>
                    @forelse ($jobApplication->documents as $document)
                        <a class="d-flex align-items-center gap-2 mt-2"
                           href="{{ route('job-applications.documents.show', [$jobApplication, $document]) }}">
                            <i class="bi bi-paperclip text-teal" aria-hidden="true"></i>{{ $document->original_name }}
                        </a>
                    @empty
                        <p class="small text-muted mb-0 mt-2">No additional documents were submitted.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            <section class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-navy">Application snapshot</h2>
                    <dl class="small mt-3 mb-0">
                        <dt>Submitted</dt><dd>{{ $jobApplication->created_at->format('d M Y') }}</dd>
                        <dt>Current occupation</dt><dd>{{ $jobApplication->current_occupation ?: 'Not provided' }}</dd>
                        <dt>Availability</dt><dd>{{ $jobApplication->availability }}</dd>
                        <dt>Expected salary</dt><dd>{{ $jobApplication->expected_salary ?: 'Not provided' }}</dd>
                    </dl>
                </div>
            </section>
            <section class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-navy">Contact the organisation</h2>
                    <p class="small text-muted mb-0">The organisation will contact you about the next steps using the contact information in your application.</p>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
