@extends('layouts.services')

@section('title', 'Applicants | SkillConnect')

@section('content')
<div class="container py-4 py-lg-5">
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
    @unless ($applicationWorkflowAvailable)
        <div class="alert alert-info" role="status">
            Applicant details and stage tracking are not available until the application tables are set up. Existing status information remains visible.
        </div>
    @elseif (! $employerNotesAvailable)
        <div class="alert alert-info" role="status">
            Applicant details, stage updates and interview invitations are available. Internal notes will be enabled after their table is set up.
        </div>
    @endunless
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="{{ route('business.jobs.index') }}" class="small text-teal text-decoration-none">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to job postings
            </a>
            <h1 class="h2 fw-bold text-navy mt-2 mb-1">
                {{ $jobPosting ? 'Applicants for ' . $jobPosting->title : 'All applicants' }}
            </h1>
            <p class="text-muted mb-0">Applicant information is visible only to the organisation that owns each posting.</p>
        </div>
    </div>

    <form method="GET" action="{{ $jobPosting ? route('business.jobs.applications', $jobPosting) : route('business.applications.index') }}"
          class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body d-flex flex-wrap align-items-end gap-3">
            <div>
                <label for="stage" class="form-label fw-semibold">Recruitment stage</label>
                <select id="stage" name="stage" class="form-select">
                    <option value="">All stages</option>
                    @foreach (\App\Models\JobApplication::STAGES as $stageKey => $stageLabel)
                        <option value="{{ $stageKey }}" @selected(($activeStage ?? null) === $stageKey)>{{ $stageLabel }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-teal">Filter applicants</button>
            @if ($activeStage ?? null)
                <a class="btn btn-light" href="{{ $jobPosting ? route('business.jobs.applications', $jobPosting) : route('business.applications.index') }}">Clear filter</a>
            @endif
        </div>
    </form>

    @forelse ($applications as $application)
        @php($applicant = $application->applicant)
        @php($profile = $applicant?->individualProfile)
        <article class="card border-0 shadow-sm rounded-4 mb-3">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div class="d-flex gap-3">
                        @if ($profile?->photoUrl())
                            <img src="{{ $profile->photoUrl() }}" alt="" class="rounded-circle flex-shrink-0"
                                 style="width: 52px; height: 52px; object-fit: cover;">
                        @else
                            <span class="sc-avatar" style="width: 52px; height: 52px; font-size: 1rem;">
                                {{ mb_strtoupper(mb_substr($application->applicant_name ?: ($applicant?->name ?? 'A'), 0, 1)) }}
                            </span>
                        @endif
                        <div>
                            <h2 class="h5 fw-bold text-navy mb-1">{{ $application->applicant_name ?: ($applicant?->name ?? 'Applicant account unavailable') }}</h2>
                            @if (! $jobPosting)
                                <div class="small text-teal fw-semibold">{{ $application->posting->title }}</div>
                            @endif
                            <div class="small text-muted mt-1">
                                {{ $application->applicant_email ?: ($applicant?->email ?? '') }}
                                @if ($application->applicant_phone ?: $applicant?->phone)
                                    · {{ $application->applicant_phone ?: $applicant->phone }}
                                @endif
                            </div>
                            @if ($application->current_occupation || $application->city || $application->country)
                                <div class="small text-muted mt-1">
                                    {{ $application->current_occupation }}
                                    @if ($application->city || $application->country) · {{ collect([$application->city, $application->country])->filter()->join(', ') }} @endif
                                </div>
                            @elseif ($profile?->headline || $profile?->location)
                                <div class="small text-muted mt-1">{{ $profile?->headline }}@if ($profile?->headline && $profile?->location) · @endif{{ $profile?->location }}</div>
                            @endif
                            @if ($application->skills)
                                <p class="small text-muted mt-2 mb-0"><strong>Skills:</strong> {{ $application->skills }}</p>
                            @elseif ($profile?->skills)
                                <p class="small text-muted mt-2 mb-0"><strong>Profile skills:</strong> {{ $profile->skills }}</p>
                            @endif
                        </div>
                    </div>
                    <span class="badge rounded-pill text-bg-primary">{{ $application->recruitmentStageLabel() }}</span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                    <span class="small text-muted me-auto">Submitted {{ $application->created_at->format('d M Y') }}</span>
                    @if ($applicationWorkflowAvailable)
                        <a href="{{ route('business.applications.show', $application) }}" class="btn btn-sm btn-teal">Review application</a>
                    @endif
                    <a href="{{ route('job-applications.cv', $application) }}" class="btn btn-sm btn-outline-teal">
                        <i class="bi bi-file-earmark-arrow-down me-1" aria-hidden="true"></i>View CV
                    </a>
                </div>
            </div>
        </article>
    @empty
        <div class="card border-0 shadow-sm rounded-4 text-center p-5">
            <i class="bi bi-people display-5 text-teal" aria-hidden="true"></i>
            <h2 class="h5 fw-bold text-navy mt-3">No applications found</h2>
            <p class="text-muted mb-0">{{ $activeStage ?? false ? 'No applicants are currently in this stage.' : 'Applications submitted to your opportunities will appear here.' }}</p>
        </div>
    @endforelse
    <div class="mt-4">{{ $applications->links() }}</div>
</div>
@endsection
