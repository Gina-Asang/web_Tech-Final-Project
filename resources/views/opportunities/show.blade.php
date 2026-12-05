@extends('layouts.services')

@section('title', $jobPosting->title . ' | SkillConnect')

@section('content')
<div class="container py-4 py-lg-5" style="max-width: 900px;">
    <a href="{{ route('opportunities.index') }}" class="text-teal text-decoration-none">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to opportunities
    </a>
    @php($business = $jobPosting->organisation->businessProfile)
    <article class="card border-0 shadow-sm rounded-4 mt-3">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <span class="badge rounded-pill bg-light text-teal mb-2">{{ $jobPosting->typeLabel() }}</span>
                    <h1 class="h2 fw-bold text-navy">{{ $jobPosting->title }}</h1>
                    <p class="text-muted mb-1">{{ $business?->organisation_name ?: $jobPosting->organisation->name }}</p>
                    <p class="small text-muted"><i class="bi bi-geo-alt me-1 text-teal" aria-hidden="true"></i>{{ $jobPosting->location }}</p>
                </div>
                @if ($jobPosting->deadline)
                    <span class="small text-muted">Application deadline: {{ $jobPosting->deadline->format('d M Y') }}</span>
                @endif
            </div>

            @if ($business?->industry || $business?->description)
                <section class="border-top pt-4 mt-3">
                    <h2 class="h5 fw-bold text-navy">About the organisation</h2>
                    @if ($business?->industry)
                        <p class="small text-muted mb-2">{{ $business->industry }}</p>
                    @endif
                    @if ($business?->description)
                        <p class="text-muted">{{ $business->description }}</p>
                    @endif
                </section>
            @endif

            <section class="border-top pt-4 mt-3">
                <h2 class="h5 fw-bold text-navy">Opportunity details</h2>
                <div class="text-body">{!! nl2br(e($jobPosting->description)) !!}</div>
            </section>

            <div class="border-top pt-4 mt-4">
                @if ($hasApplied)
                    <div class="alert alert-success mb-0" role="status">
                        You have already applied. <a href="{{ route('applications.index') }}" class="alert-link">View your applications</a>.
                    </div>
                @else
                    <a href="{{ route('opportunities.apply', $jobPosting) }}" class="btn btn-teal">
                        <i class="bi bi-send me-1" aria-hidden="true"></i>Apply for this opportunity
                    </a>
                @endif
            </div>
        </div>
    </article>
</div>
@endsection
