{{-- Job details page (GET /jobs/{id}). Shown by OpportunityController@show.
     Gets: $job, $isOwner (true if the viewer posted this job), $existingApplication (their application, or null),
     $moreJobs (other open jobs from the same employer). --}}
@extends('layouts.jobs')

{{-- browser tab title, e.g. "Junior Web Developer | SkillConnect" --}}
@section('title', $job->title . ' | SkillConnect')

@push('styles')
<style>
    /* the navy band at the top with the job title (a smaller version of the browse page's hero) */
    .sc-job-head {
        background: linear-gradient(135deg, var(--sc-navy) 0%, var(--sc-navy-2) 70%, var(--sc-teal) 160%);
        color: #fff;
        padding: 2rem 0 2.5rem;
    }
    .sc-job-head .sc-logo { width: 64px; height: 64px; font-size: 1.4rem; background: rgba(255,255,255,.12); }
    .sc-job-head a.sc-back { color: rgba(255,255,255,.75); text-decoration: none; }
    .sc-job-head a.sc-back:hover { color: #fff; }
    .sc-job-head .sc-badge-muted { background: rgba(255,255,255,.14); color: #fff; }

    /* white rounded boxes for each section */
    .sc-box { border: 0; border-radius: var(--sc-radius); box-shadow: var(--sc-shadow); }
    .sc-box h2 { font-size: 1.05rem; font-weight: 700; color: var(--sc-navy); margin-bottom: .9rem; }

    /* the apply box stays in view while scrolling on desktop */
    @media (min-width: 992px) { .sc-sticky { position: sticky; top: 1.5rem; } }

    /* label/value rows in the "Job summary" box */
    .sc-facts dt { font-weight: 500; color: #6b7280; font-size: .85rem; }
    .sc-facts dd { font-weight: 600; color: var(--sc-navy); margin-bottom: .75rem; }
</style>
@endpush

@section('content')
@php
    $company = $job->companyName();   // e.g. "TechHub Ghana"
    $profile = $job->employer?->businessProfile; // the company profile, or null if not filled in
    $initials = collect(explode(' ', $company))->filter()->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->join(''); // "TechHub Ghana" -> "TG"
    $user = auth()->user(); // the logged-in user, or null

    // required skills are usually typed as "HTML, CSS, PHP" -> split at commas or new lines into little badges
    $skills = $job->required_skills
        ? collect(preg_split('/[,\r\n]+/', $job->required_skills))->map(fn ($s) => trim($s))->filter()
        : collect(); // empty list if there are no skills
@endphp

{{-- ===== HEADER BAND ===== --}}
<section class="sc-job-head">
    <div class="container">
        {{-- url()->previous() would sometimes be another site, so we always link to the job list --}}
        <a href="{{ route('jobs.index') }}" class="sc-back small d-inline-block mb-3">
            <i class="bi bi-arrow-left me-1"></i> Back to all jobs
        </a>

        <div class="d-flex gap-3 align-items-start">
            <span class="sc-logo" aria-hidden="true">{{ $initials }}</span>
            <div class="min-w-0">
                <h1 class="h3 fw-bold mb-1 sc-wrap">{{ $job->title }}</h1>
                <p class="mb-3 opacity-75 sc-wrap">{{ $company }}</p>

                {{-- badges: type, arrangement, experience (only if given) --}}
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge sc-badge">{{ $job->typeLabel() }}</span>
                    <span class="badge sc-badge-muted">{{ $job->arrangementLabel() }}</span>
                    @if ($job->experience_level)
                        {{-- ?? = if the saved value isn't in our list, show the raw value instead --}}
                        <span class="badge sc-badge-muted">{{ \App\Models\Opportunity::EXPERIENCE_LEVELS[$job->experience_level] ?? $job->experience_level }}</span>
                    @endif
                </div>

                {{-- location, pay and deadline in one wrapping row --}}
                <div class="d-flex flex-wrap gap-3 small">
                    <span><i class="bi bi-geo-alt-fill me-1"></i>{{ $job->location }}</span>
                    <span><i class="bi bi-cash-stack me-1"></i>{{ $job->formattedCompensation() }}</span>
                    <span><i class="bi bi-calendar-event me-1"></i>{{ $job->deadlineText() }}</span>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container py-4 pb-5">

    {{-- ===== NOTICES FOR THE OWNER =====
         Only the employer who posted the job sees these, so they know what the public sees. --}}
    @if ($isOwner && $job->status === 'draft')
        <div class="alert alert-warning"><i class="bi bi-eye-slash me-1"></i>
            <strong>Preview:</strong> this job is a <strong>draft</strong>. Only you can see it. Publish it to show it on Browse Jobs.
        </div>
    @endif

    <div class="row g-4">

        {{-- ===== RIGHT COLUMN: apply box + summary =====
             order-first = on phones this column comes FIRST (so the Apply button is near the top);
             order-lg-last = on desktop it moves to the right side. --}}
        <aside class="col-lg-4 order-first order-lg-last">
            <div class="sc-sticky">

                {{-- ----- APPLY BOX: what it shows depends on WHO is looking ----- --}}
                <div class="card sc-box mb-4">
                    <div class="card-body p-4">

                        @if ($isOwner)
                            {{-- 1) the employer who posted this job --}}
                            <h2><i class="bi bi-person-badge me-1"></i> This is your job</h2>
                            <p class="small text-muted mb-3">
                                Status: <strong class="text-navy">{{ $job->statusLabel() }}</strong>.
                                Job seekers see an Apply button here while the job is active and before the deadline.
                            </p>
                            {{-- owner tools: edit, and the Publish / Close / Reopen buttons that fit the current status --}}
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('jobs.edit', $job) }}" class="btn btn-outline-teal">
                                    <i class="bi bi-pencil me-1"></i> Edit
                                </a>
                                @include('jobs.partials.status-actions', ['job' => $job])
                            </div>

                        @elseif ($existingApplication)
                            {{-- 2) a job seeker who ALREADY applied: warn them and DON'T offer the Apply button.
                                 (The database also refuses a second application, so this is a friendly early warning.) --}}
                            <div class="alert alert-warning mb-3" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                You already applied for this job on
                                <strong>{{ $existingApplication->created_at->format('j M Y') }}</strong>.
                            </div>
                            <p class="small mb-3">
                                Current status: <span class="badge sc-badge">{{ $existingApplication->statusLabel() }}</span>
                            </p>
                            {{-- link to My Applications, once that page exists --}}
                            @if (Route::has('applications.index'))
                                <a href="{{ route('applications.index') }}" class="btn btn-outline-teal w-100">
                                    <i class="bi bi-list-check me-1"></i> View my applications
                                </a>
                            @endif

                        @elseif (! $job->isOpen())
                            {{-- 3) the job is closed or the deadline has passed: nobody can apply --}}
                            <h2><i class="bi bi-lock me-1"></i> Applications closed</h2>
                            <p class="small text-muted mb-3">This job is no longer accepting applications.</p>
                            <a href="{{ route('jobs.index') }}" class="btn btn-teal w-100">Find other jobs</a>

                        @elseif ($user && $user->account_type === 'business')
                            {{-- 4) a different employer: business accounts post jobs, they don't apply --}}
                            <h2><i class="bi bi-info-circle me-1"></i> Want to apply?</h2>
                            <p class="small text-muted mb-0">You're logged in with a business account. Only individual (job seeker) accounts can apply for jobs.</p>

                        @else
                            {{-- 5) a job seeker who hasn't applied yet, OR a visitor who isn't logged in --}}
                            <h2><i class="bi bi-send me-1"></i> Interested?</h2>
                            <p class="small text-muted mb-3">{{ $job->deadlineText() }}. You'll need your CV ready as a PDF or Word file.</p>

                            @if (Route::has('applications.create'))
                                {{-- the Apply page is protected by "auth": if a visitor isn't logged in, Laravel sends them
                                     to the login page first and brings them back here afterwards ("intended" redirect) --}}
                                <a href="{{ route('applications.create', $job) }}" class="btn btn-teal w-100 btn-lg">
                                    Apply now <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            @elseif (! $user)
                                {{-- until the Apply page is built: visitors are just asked to log in --}}
                                <a href="{{ route('login') }}" class="btn btn-teal w-100 btn-lg">Log in to apply</a>
                            @else
                                {{-- until the Apply page is built: logged-in job seekers see a disabled button --}}
                                <button type="button" class="btn btn-teal w-100 btn-lg" disabled>Apply (coming soon)</button>
                            @endif

                            @guest
                                <p class="small text-muted text-center mt-3 mb-0">
                                    New here? <a href="{{ route('register') }}" class="text-teal">Create a free account</a>
                                </p>
                            @endguest
                        @endif
                    </div>
                </div>

                {{-- ----- JOB SUMMARY: the key facts in one place ----- --}}
                <div class="card sc-box">
                    <div class="card-body p-4">
                        <h2>Job summary</h2>
                        {{-- <dl> = a "description list": dt = the label, dd = its value --}}
                        <dl class="sc-facts mb-0">
                            <dt>Job type</dt>
                            <dd>{{ $job->typeLabel() }}</dd>

                            <dt>Work arrangement</dt>
                            <dd>{{ $job->arrangementLabel() }}</dd>

                            <dt>Location</dt>
                            <dd class="sc-wrap">{{ $job->location }}</dd>

                            <dt>Pay</dt>
                            <dd>{{ $job->formattedCompensation() }}</dd>

                            <dt>Deadline</dt>
                            <dd>{{ $job->deadline->format('l, j F Y') }}</dd> {{-- e.g. "Friday, 4 December 2026" --}}

                            <dt>Posted</dt>
                            {{-- diffForHumans() = "3 days ago" --}}
                            <dd class="mb-0">{{ $job->created_at->diffForHumans() }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </aside>

        {{-- ===== LEFT COLUMN: the full job advert ===== --}}
        <div class="col-lg-8">

            {{-- description (always there: it's required).
                 e() escapes the text FIRST (so typed HTML/scripts can't run), THEN nl2br() turns line breaks into <br>.
                 Because it's already escaped, it's safe to print with {!! !!} (which does NOT escape again). --}}
            <div class="card sc-box mb-4">
                <div class="card-body p-4">
                    <h2>About the job</h2>
                    <p class="mb-0 sc-wrap">{!! nl2br(e($job->description)) !!}</p>
                </div>
            </div>

            {{-- the optional sections only appear if the employer filled them in --}}
            @if ($job->responsibilities)
                <div class="card sc-box mb-4">
                    <div class="card-body p-4">
                        <h2>Responsibilities</h2>
                        @include('jobs.partials.lines', ['text' => $job->responsibilities])
                    </div>
                </div>
            @endif

            @if ($skills->isNotEmpty())
                <div class="card sc-box mb-4">
                    <div class="card-body p-4">
                        <h2>Required skills</h2>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($skills as $skill)
                                <span class="badge sc-badge px-3 py-2 sc-wrap">{{ $skill }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            @if ($job->qualifications)
                <div class="card sc-box mb-4">
                    <div class="card-body p-4">
                        <h2>Qualifications</h2>
                        @include('jobs.partials.lines', ['text' => $job->qualifications])
                    </div>
                </div>
            @endif

            {{-- about the company (only the public profile fields; never the owner's personal email/phone) --}}
            <div class="card sc-box mb-4">
                <div class="card-body p-4">
                    <h2>About {{ $company }}</h2>
                    @if ($profile?->description)
                        <p class="sc-wrap">{{ $profile->description }}</p>
                    @endif
                    <div class="d-flex flex-wrap gap-3 small text-muted">
                        @if ($profile?->industry)
                            <span><i class="bi bi-building me-1"></i>{{ $profile->industry }}</span>
                        @endif
                        @if ($profile?->location)
                            <span><i class="bi bi-geo-alt me-1"></i>{{ $profile->location }}</span>
                        @endif
                    </div>
                    @if (! $profile?->description && ! $profile?->industry && ! $profile?->location)
                        <p class="small text-muted mb-0">This employer hasn't added company details yet.</p>
                    @endif
                </div>
            </div>

            {{-- more open jobs from the same employer (only if there are any) --}}
            @if ($moreJobs->isNotEmpty())
                <h2 class="h6 fw-bold text-navy mb-3">More jobs from {{ $company }}</h2>
                <div class="list-group sc-box overflow-hidden">
                    @foreach ($moreJobs as $other)
                        <a href="{{ route('jobs.show', $other) }}" class="list-group-item list-group-item-action p-3">
                            <div class="d-flex justify-content-between gap-3">
                                <span class="fw-semibold text-navy sc-wrap">{{ $other->title }}</span>
                                <span class="small text-muted text-nowrap">{{ $other->typeLabel() }}</span>
                            </div>
                            <span class="small text-muted">{{ $other->location }} · {{ $other->deadlineText() }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
