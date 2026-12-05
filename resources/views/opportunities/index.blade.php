@extends('layouts.services')

@section('title', 'Jobs & Opportunities | SkillConnect')

@section('content')
<div class="container py-4 py-lg-5">
    <header class="mb-4">
        <p class="small text-teal fw-bold text-uppercase mb-1">Career opportunities</p>
        <h1 class="h2 fw-bold text-navy mb-1">Jobs &amp; internships</h1>
        <p class="text-muted mb-0">Explore open opportunities shared by organisations.</p>
    </header>

    <form method="GET" action="{{ route('opportunities.index') }}" class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="job-search" class="form-label">Search opportunities</label>
                    <input id="job-search" name="search" class="form-control" value="{{ request('search') }}"
                           placeholder="Role, skills or description">
                </div>
                <div class="col-md-3">
                    <label for="job-location" class="form-label">Location</label>
                    <input id="job-location" name="location" class="form-control" value="{{ request('location') }}"
                           placeholder="City or remote">
                </div>
                <div class="col-md-3">
                    <label for="employment-type" class="form-label">Opportunity type</label>
                    <select id="employment-type" name="employment_type" class="form-select">
                        <option value="">All types</option>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected(request('employment_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1 d-grid">
                    <button class="btn btn-teal" type="submit" aria-label="Apply search filters">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            @if (request()->hasAny(['search', 'location', 'employment_type']))
                <a href="{{ route('opportunities.index') }}" class="small text-teal d-inline-block mt-3">Clear filters</a>
            @endif
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 fw-bold text-navy mb-0">Available opportunities</h2>
        <span class="small text-muted">{{ $postings->total() }} result{{ $postings->total() === 1 ? '' : 's' }}</span>
    </div>

    @if ($postings->isEmpty())
        <div class="card border-0 shadow-sm rounded-4 text-center p-5">
            <i class="bi bi-briefcase display-5 text-teal" aria-hidden="true"></i>
            <h2 class="h5 fw-bold text-navy mt-3">No matching opportunities</h2>
            <p class="text-muted mb-3">Try changing your search or check back later for new listings.</p>
            @if (request()->hasAny(['search', 'location', 'employment_type']))
                <a href="{{ route('opportunities.index') }}" class="btn btn-outline-teal align-self-center">Clear filters</a>
            @endif
        </div>
    @else
        <div class="row g-3">
            @foreach ($postings as $posting)
                @php($business = $posting->organisation->businessProfile)
                <div class="col-md-6 col-xl-4">
                    <article class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <span class="badge rounded-pill bg-light text-teal">{{ $posting->typeLabel() }}</span>
                                @if ($posting->deadline)
                                    <span class="small text-muted">Closes {{ $posting->deadline->format('d M Y') }}</span>
                                @endif
                            </div>
                            <h3 class="h5 fw-bold text-navy">{{ $posting->title }}</h3>
                            <p class="small text-muted mb-2">
                                {{ $business?->organisation_name ?: $posting->organisation->name }}
                            </p>
                            <p class="small text-muted"><i class="bi bi-geo-alt me-1 text-teal" aria-hidden="true"></i>{{ $posting->location }}</p>
                            <p class="text-muted flex-grow-1">{{ \Illuminate\Support\Str::limit(strip_tags($posting->description), 150) }}</p>
                            <a href="{{ route('opportunities.show', $posting) }}" class="btn btn-outline-teal w-100">View opportunity</a>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $postings->links() }}</div>
    @endif
</div>
@endsection
