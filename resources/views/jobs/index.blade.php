{{-- Browse Jobs page (GET /jobs). Shown by OpportunityController@index. --}}
@extends('layouts.jobs')

{{-- browser tab title --}}
@section('title', 'Browse Jobs | SkillConnect')

@section('content')

{{-- ONE form holds the hero search AND the sidebar filters, so they are all sent together.
     method="GET" puts the filters in the address bar (/jobs?search=...&location=...), so a search can be
     bookmarked or shared. WITHOUT JavaScript this is a normal form: pressing Search reloads the page.
     WITH JavaScript, jobs-search.js takes over and fetches results live, without reloading.
     The data-* attributes tell the JavaScript which addresses to use. --}}
<form method="GET" action="{{ route('jobs.index') }}" id="jobsForm"
      data-api-url="{{ url('/api/jobs') }}"
      data-page-url="{{ route('jobs.index') }}">

    {{-- ===== HERO BANNER with the main search bar ===== --}}
    <section class="sc-hero text-center">
        <div class="container">
            <h1 class="display-6 mb-2">Find your next job</h1>
            <p class="lead mb-4">Full-time roles, internships and freelance work from employers across Ghana.</p>

            <div class="sc-search mx-auto" style="max-width: 820px;">
                <div class="row g-1 align-items-center">
                    {{-- keyword box. On phones (below md) each column takes the full width, so they stack --}}
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            {{-- request('search') = what is in the URL now, so the box keeps the typed text --}}
                            <input type="search" name="search" id="searchInput" class="form-control"
                                   placeholder="Job title, skill or company"
                                   value="{{ request('search') }}" autocomplete="off" aria-label="Keyword">
                            {{-- small spinner, shown by the JavaScript while results load --}}
                            <span class="input-group-text d-none" id="searchSpinner">
                                <span class="spinner-border spinner-border-sm text-teal" role="status">
                                    <span class="visually-hidden">Loading…</span>
                                </span>
                            </span>
                        </div>
                    </div>
                    {{-- location box --}}
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                            <input type="search" name="location" id="locationInput" class="form-control"
                                   placeholder="Location, e.g. Accra"
                                   value="{{ request('location') }}" aria-label="Location">
                        </div>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn btn-teal">Search</button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="container py-4 pb-5">
        <div class="row g-4">

            {{-- ===== FILTER SIDEBAR ===== --}}
            <aside class="col-lg-3">

                {{-- on phones/tablets the filters are folded away behind this button (d-lg-none = hide on desktop) --}}
                <button class="btn btn-outline-teal w-100 mb-3 d-lg-none" type="button"
                        data-bs-toggle="collapse" data-bs-target="#filterPanel"
                        aria-expanded="false" aria-controls="filterPanel">
                    <i class="bi bi-sliders me-1"></i> Filters
                </button>

                {{-- "collapse" = hidden on phones until the button is tapped; d-lg-block = always shown on desktop --}}
                <div class="collapse d-lg-block" id="filterPanel">
                    <div class="card sc-filter">
                        <div class="card-body p-4">
                            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-funnel me-1"></i> Filters</h2>

                            {{-- job type dropdown. Each option comes from Opportunity::TYPES.
                                 @selected(...) adds "selected" to the option that matches the URL, so the choice stays chosen. --}}
                            <div class="mb-3">
                                <label for="opportunity_type" class="form-label small fw-semibold">Job type</label>
                                <select name="opportunity_type" id="opportunity_type" class="form-select js-live">
                                    <option value="">All types</option>
                                    @foreach ($types as $value => $label)
                                        <option value="{{ $value }}" @selected(request('opportunity_type') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- work arrangement dropdown (on-site / remote / hybrid) --}}
                            <div class="mb-3">
                                <label for="work_arrangement" class="form-label small fw-semibold">Work arrangement</label>
                                <select name="work_arrangement" id="work_arrangement" class="form-select js-live">
                                    <option value="">Any</option>
                                    @foreach ($arrangements as $value => $label)
                                        <option value="{{ $value }}" @selected(request('work_arrangement') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- deadline filter: only jobs that close within N days.
                                 (string) because the keys are numbers (7, 14, 30) but the URL value is text ("7") --}}
                            <div class="mb-3">
                                <label for="closing_within" class="form-label small fw-semibold">Deadline</label>
                                <select name="closing_within" id="closing_within" class="form-select js-live">
                                    <option value="">Any time</option>
                                    @foreach ($closingWithin as $days => $label)
                                        <option value="{{ $days }}" @selected(request('closing_within') === (string) $days)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- sort order --}}
                            <div class="mb-4">
                                <label for="sort" class="form-label small fw-semibold">Sort by</label>
                                <select name="sort" id="sort" class="form-select js-live">
                                    @foreach ($sorts as $value => $label)
                                        <option value="{{ $value }}" @selected(request('sort', 'newest') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="d-grid gap-2">
                                {{-- needed when JavaScript is off; with JavaScript the results already update by themselves --}}
                                <button type="submit" class="btn btn-teal">Apply filters</button>
                                {{-- a plain link to /jobs with no filters = start again --}}
                                <a href="{{ route('jobs.index') }}" class="btn btn-link text-muted btn-sm text-decoration-none">Clear filters</a>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>

            {{-- ===== RESULTS (replaced by the live search) =====
                 aria-live="polite" tells screen readers to announce it when the results change --}}
            <section class="col-lg-9" id="results" aria-live="polite">
                @include('jobs.partials.results')
            </section>
        </div>
    </div>
</form>
@endsection

{{-- the live search script, added at the bottom of the layout --}}
@push('scripts')
    <script src="{{ asset('js/jobs-search.js') }}"></script>
@endpush
