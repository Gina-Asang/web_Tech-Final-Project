{{-- Employer dashboard (GET /employer/dashboard). Shown by EmployerDashboardController@index.
     Gets: $company, $hasProfile, $stats (numbers for the tiles), $tabs, $tab (the chosen tab), $tabCounts, $jobs. --}}
@extends('layouts.jobs')

@section('title', 'My jobs | SkillConnect')

@push('styles')
<style>
    /* the summary tiles at the top */
    .sc-stat { border: 0; border-radius: var(--sc-radius); box-shadow: var(--sc-shadow); }
    .sc-stat .sc-stat-num { font-size: 1.75rem; font-weight: 800; color: var(--sc-navy); line-height: 1; }
    .sc-stat .sc-stat-label { font-size: .8rem; color: #6b7280; }
    .sc-stat.highlight { background: var(--sc-teal); }            /* the "new applications" tile stands out */
    .sc-stat.highlight .sc-stat-num, .sc-stat.highlight .sc-stat-label { color: #fff; }

    /* the tabs: a row that scrolls sideways on small phones instead of breaking the page */
    .sc-tabs { overflow-x: auto; flex-wrap: nowrap; scrollbar-width: none; }
    .sc-tabs::-webkit-scrollbar { display: none; }
    .sc-tabs .nav-link { color: var(--sc-navy); white-space: nowrap; border-radius: 999px; }
    .sc-tabs .nav-link.active { background: var(--sc-teal); color: #fff; }

    /* one row per job */
    .sc-job-row { border: 0; border-radius: var(--sc-radius); box-shadow: var(--sc-shadow); }

    /* status badge colours, one per dashboard group */
    .sc-status-open    { background: var(--sc-teal-light); color: var(--sc-teal); }
    .sc-status-draft   { background: #eef1f5; color: #4b5563; }
    .sc-status-closed  { background: #e5e7eb; color: #1f2937; }
    .sc-status-expired { background: #fef3c7; color: #92400e; }
</style>
@endpush

@section('content')
<div class="container py-4 pb-5">

    {{-- ===== HEADING + "Post a job" ===== --}}
    <div class="d-flex flex-wrap gap-3 align-items-center justify-content-between mb-4">
        <div class="min-w-0">
            <h1 class="h3 fw-bold text-navy mb-0">My jobs</h1>
            <p class="text-muted mb-0 sc-wrap">{{ $company }}</p>
        </div>
        <a href="{{ route('jobs.create') }}" class="btn btn-teal"><i class="bi bi-plus-lg me-1"></i> Post a job</a>
    </div>

    {{-- a gentle hint if the employer has no company profile: job cards then show their personal name --}}
    @unless ($hasProfile)
        <div class="alert alert-info small">
            <i class="bi bi-info-circle me-1"></i>
            You haven't added company details yet, so your jobs show your own name as the employer.
        </div>
    @endunless

    {{-- ===== SUMMARY TILES =====
         row-cols-2 = 2 tiles per row on phones; row-cols-md-5 = all 5 in one row from tablets up --}}
    <div class="row row-cols-2 row-cols-md-5 g-3 mb-4">
        <div class="col"><div class="card sc-stat h-100"><div class="card-body">
            <div class="sc-stat-num">{{ $stats['open'] }}</div><div class="sc-stat-label">Open jobs</div>
        </div></div></div>
        <div class="col"><div class="card sc-stat h-100"><div class="card-body">
            <div class="sc-stat-num">{{ $stats['draft'] }}</div><div class="sc-stat-label">Drafts</div>
        </div></div></div>
        <div class="col"><div class="card sc-stat h-100"><div class="card-body">
            <div class="sc-stat-num">{{ $stats['closed'] }}</div><div class="sc-stat-label">Closed or expired</div>
        </div></div></div>
        <div class="col"><div class="card sc-stat h-100"><div class="card-body">
            <div class="sc-stat-num">{{ $stats['applications'] }}</div><div class="sc-stat-label">Applications</div>
        </div></div></div>
        <div class="col"><div class="card sc-stat highlight h-100"><div class="card-body">
            <div class="sc-stat-num">{{ $stats['new'] }}</div><div class="sc-stat-label">New, not yet reviewed</div>
        </div></div></div>
    </div>

    {{-- ===== TABS =====
         normal links with ?tab=..., so they work without JavaScript and can be bookmarked --}}
    <ul class="nav nav-pills sc-tabs gap-2 mb-3">
        @foreach ($tabs as $key => $label)
            <li class="nav-item">
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
                   href="{{ route('employer.dashboard', $key === 'all' ? [] : ['tab' => $key]) }}"
                   @if ($tab === $key) aria-current="page" @endif>
                    {{ $label }}
                    <span class="opacity-75">({{ $tabCounts[$key] ?? 0 }})</span>
                </a>
            </li>
        @endforeach
    </ul>

    {{-- ===== THE JOB LIST ===== --}}
    @forelse ($jobs as $job)
        @php $group = $job->dashboardGroup(); @endphp {{-- open / draft / closed / expired --}}

        <div class="card sc-job-row mb-3">
            <div class="card-body p-3 p-md-4">
                {{-- on phones everything stacks; from md (768px) up the info and the buttons sit side by side --}}
                <div class="d-flex flex-column flex-md-row gap-3 justify-content-between">

                    {{-- left: title, status, details --}}
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h2 class="h6 fw-bold text-navy mb-0 sc-wrap">
                                <a href="{{ route('jobs.show', $job) }}" class="text-navy text-decoration-none">{{ $job->title }}</a>
                            </h2>
                            <span class="badge rounded-pill sc-status-{{ $group }}">{{ ucfirst($group) }}</span>
                        </div>
                        <p class="small text-muted mb-2">
                            {{ $job->typeLabel() }} · {{ $job->location }} ·
                            {{-- drafts aren't live, so "Closes in 5 days" would be misleading; show the plain date instead --}}
                            @if ($group === 'draft')
                                Deadline {{ $job->deadline->format('j M Y') }}
                            @else
                                {{ $job->deadlineText() }}
                            @endif
                        </p>

                        {{-- application counts (worked out by withCount() in the controller) --}}
                        <p class="small mb-0">
                            <i class="bi bi-people me-1 text-teal"></i>
                            <strong>{{ $job->applications_count }}</strong> {{ Str::plural('application', $job->applications_count) }}
                            @if ($job->new_applications_count > 0)
                                <span class="badge bg-warning text-dark ms-1">{{ $job->new_applications_count }} new</span>
                            @endif
                        </p>
                    </div>

                    {{-- right: the buttons (they wrap onto more lines on narrow screens) --}}
                    <div class="d-flex flex-wrap gap-2 align-items-start flex-shrink-0">
                        {{-- the applicants page is built later; the button appears once its route exists --}}
                        @if (Route::has('jobs.applicants'))
                            <a href="{{ route('jobs.applicants', $job) }}" class="btn btn-sm btn-teal">
                                <i class="bi bi-people me-1"></i> Applicants
                            </a>
                        @endif
                        <a href="{{ route('jobs.show', $job) }}" class="btn btn-sm btn-outline-secondary">View</a>
                        <a href="{{ route('jobs.edit', $job) }}" class="btn btn-sm btn-outline-teal">Edit</a>
                        {{-- Publish / Close / Reopen. After pressing one, back() returns to this dashboard --}}
                        @include('jobs.partials.status-actions', ['job' => $job, 'size' => 'sm'])
                    </div>
                </div>
            </div>
        </div>
    @empty
        {{-- nothing in this tab --}}
        <div class="card sc-empty text-center py-5">
            <div class="card-body">
                <div class="sc-empty-icon mb-3"><i class="bi bi-briefcase"></i></div>
                @if ($tab === 'all')
                    <h2 class="h5 fw-bold text-navy">You haven't posted any jobs yet</h2>
                    <p class="text-muted mb-4">Post your first job and it will appear here.</p>
                    <a href="{{ route('jobs.create') }}" class="btn btn-teal px-4">Post a job</a>
                @else
                    <h2 class="h5 fw-bold text-navy">No {{ strtolower($tabs[$tab]) }} jobs</h2>
                    <a href="{{ route('employer.dashboard') }}" class="btn btn-link text-teal">Show all jobs</a>
                @endif
            </div>
        </div>
    @endforelse
</div>
@endsection
