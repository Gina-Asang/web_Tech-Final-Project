@extends('layouts.services')

@section('title', 'Business Dashboard | SkillConnect')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="small text-teal fw-bold text-uppercase mb-1">Business workspace</p>
            <h1 class="h2 fw-bold text-navy mb-1">
                Welcome, {{ $businessProfile?->organisation_name ?: $user->name }}!
            </h1>
            <p class="text-muted mb-0">Publish opportunities, review applicants and build your team.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('business.profile.edit') }}" class="btn btn-outline-teal">
                <i class="bi bi-building me-1" aria-hidden="true"></i>Organisation profile
            </a>
            <a href="{{ route('business.jobs.create') }}" class="btn btn-teal">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Post an opportunity
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-4">
            <section class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-muted">Total opportunities</div>
                    <div class="h2 fw-bold text-navy mt-2 mb-0">{{ $postingCount }}</div>
                    <a href="{{ route('business.jobs.index') }}" class="small text-teal text-decoration-none">Manage postings</a>
                </div>
            </section>
        </div>
        <div class="col-6 col-xl-4">
            <section class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-muted">Open opportunities</div>
                    <div class="h2 fw-bold text-navy mt-2 mb-0">{{ $openPostingCount }}</div>
                    <span class="small text-muted">Currently visible to applicants</span>
                </div>
            </section>
        </div>
        <div class="col-6 col-xl-4">
            <section class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-muted">Applications received</div>
                    <div class="h2 fw-bold text-navy mt-2 mb-0">{{ $applicationCount }}</div>
                    <a href="{{ route('business.applications.index') }}" class="small text-teal text-decoration-none">Review applicants</a>
                </div>
            </section>
        </div>
        <div class="col-6 col-xl-4">
            <section class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-muted">In review</div>
                    <div class="h2 fw-bold text-navy mt-2 mb-0">{{ $inReviewCount }}</div>
                    <a href="{{ route('business.applications.index') }}" class="small text-teal text-decoration-none">Review applicants</a>
                </div>
            </section>
        </div>
        <div class="col-6 col-xl-4">
            <section class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-muted">Interview invitations</div>
                    <div class="h2 fw-bold text-navy mt-2 mb-0">{{ $interviewInvitationCount }}</div>
                    <a href="{{ route('business.applications.index', ['stage' => 'interview_scheduled']) }}" class="small text-teal text-decoration-none">View applicants invited</a>
                    <div class="small text-muted mt-1">Meetings happen outside SkillConnect.</div>
                </div>
            </section>
        </div>
        <div class="col-6 col-xl-4">
            <section class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-muted">Selected</div>
                    <div class="h2 fw-bold text-navy mt-2 mb-0">{{ $selectedCount }}</div>
                    <a href="{{ route('business.applications.index', ['stage' => 'selected']) }}" class="small text-teal text-decoration-none">View selected applicants</a>
                </div>
            </section>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <section class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h2 class="h5 fw-bold text-navy mb-1">Your opportunities</h2>
                            <p class="small text-muted mb-0">Only postings owned by your organisation appear here.</p>
                        </div>
                        <a href="{{ route('business.jobs.index') }}" class="small fw-semibold text-teal text-decoration-none">View all</a>
                    </div>
                    @forelse ($postings as $posting)
                        <article class="border-top py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div>
                                <h3 class="h6 fw-semibold text-navy mb-1">{{ $posting->title }}</h3>
                                <div class="small text-muted">
                                    {{ $posting->typeLabel() }} · {{ $posting->location }}
                                    · {{ $posting->applications_count }} application{{ $posting->applications_count === 1 ? '' : 's' }}
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-pill {{ $posting->status === 'open' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ ucfirst($posting->status) }}
                                </span>
                                <a href="{{ route('business.jobs.applications', $posting) }}" class="btn btn-sm btn-outline-teal">Applicants</a>
                            </div>
                        </article>
                    @empty
                        <div class="empty-state text-center py-5">
                            <i class="bi bi-briefcase fs-2 text-teal" aria-hidden="true"></i>
                            <h3 class="h6 fw-bold text-navy mt-2">No opportunities posted yet</h3>
                            <p class="small text-muted">Create a job or internship listing to start receiving applications.</p>
                            <a href="{{ route('business.jobs.create') }}" class="btn btn-teal btn-sm">Create a posting</a>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            <section class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h5 fw-bold text-navy mb-0">Recent applicants</h2>
                        <a href="{{ route('business.applications.index') }}" class="small text-teal text-decoration-none">View all</a>
                    </div>
                    @forelse ($recentApplications as $application)
                        <div class="border-top py-3">
                            <div class="fw-semibold text-navy">{{ $application->applicant_name ?: $application->applicant?->name }}</div>
                            <div class="small text-muted">{{ $application->posting->title }}</div>
                            <span class="badge rounded-pill bg-light text-secondary mt-2">{{ $application->recruitmentStageLabel() }}</span>
                            @if ($applicationWorkflowAvailable)
                                <a href="{{ route('business.applications.show', $application) }}" class="small text-teal text-decoration-none ms-2">Review</a>
                            @endif
                        </div>
                    @empty
                        <div class="empty-state text-center py-5">
                            <i class="bi bi-person-lines-fill fs-2 text-teal" aria-hidden="true"></i>
                            <p class="small text-muted mt-2 mb-0">New applications will appear here.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    @if ($businessProfile)
        <section class="card border-0 shadow-sm rounded-4 mt-4">
            <div class="card-body p-3 p-md-4">
                <h2 class="h6 fw-bold text-navy mb-2">Organisation details</h2>
                <div class="d-flex flex-wrap gap-3 small text-muted">
                    @if ($businessProfile->industry)
                        <span><i class="bi bi-diagram-3 me-1 text-teal" aria-hidden="true"></i>{{ $businessProfile->industry }}</span>
                    @endif
                    @if ($businessProfile->location)
                        <span><i class="bi bi-geo-alt me-1 text-teal" aria-hidden="true"></i>{{ $businessProfile->location }}</span>
                    @endif
                </div>
            </div>
        </section>
    @endif
</div>
@endsection
