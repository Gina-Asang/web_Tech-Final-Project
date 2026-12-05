{{-- Manage Applicants (GET /jobs/{id}/applicants). Shown by ApplicantController@index. Only the job's own employer.
     Gets: $job, $applications, $status (the chosen tab, or null for "all"), $counts (how many in each status). --}}
@extends('layouts.jobs')

@section('title', 'Applicants: ' . $job->title . ' | SkillConnect')

@push('styles')
<style>
    .sc-job-row { border: 0; border-radius: var(--sc-radius); box-shadow: var(--sc-shadow); }
    /* the status tabs scroll sideways on small phones instead of making the page wider */
    .sc-tabs { overflow-x: auto; flex-wrap: nowrap; scrollbar-width: none; }
    .sc-tabs::-webkit-scrollbar { display: none; }
    .sc-tabs .nav-link { color: var(--sc-navy); white-space: nowrap; border-radius: 999px; }
    .sc-tabs .nav-link.active { background: var(--sc-teal); color: #fff; }
    /* messages from the live updates float at the bottom of the screen */
    #ajaxMessage { position: fixed; left: 1rem; right: 1rem; bottom: 1rem; z-index: 1080; max-width: 480px; margin: 0 auto; }
</style>
@endpush

@section('content')
<div class="container py-4 pb-5" style="max-width: 960px;">

    <a href="{{ route('employer.dashboard') }}" class="small text-teal text-decoration-none d-inline-block mb-3">
        <i class="bi bi-arrow-left me-1"></i> Back to my jobs
    </a>
    <h1 class="h3 fw-bold text-navy mb-1 sc-wrap">Applicants for {{ $job->title }}</h1>
    <p class="text-muted mb-4">
        {{ $job->statusLabel() }} · {{ $job->deadlineText() }} ·
        <a href="{{ route('jobs.show', $job) }}" class="text-teal">View job</a>
    </p>

    {{-- ===== STATUS TABS ===== (normal links with ?status=..., so they work without JavaScript)
         data-count-for lets the script update the numbers after a status change --}}
    <ul class="nav nav-pills sc-tabs gap-2 mb-4">
        <li class="nav-item">
            <a class="nav-link {{ $status === null ? 'active' : '' }}" href="{{ route('jobs.applicants', $job) }}">
                All <span class="opacity-75">(<span data-count-for="all">{{ $counts['all'] ?? 0 }}</span>)</span>
            </a>
        </li>
        @foreach (\App\Models\Application::STATUSES as $key => $label)
            <li class="nav-item">
                <a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('jobs.applicants', [$job, 'status' => $key]) }}">
                    {{ $label }} <span class="opacity-75">(<span data-count-for="{{ $key }}">{{ $counts[$key] ?? 0 }}</span>)</span>
                </a>
            </li>
        @endforeach
    </ul>

    {{-- ===== THE APPLICANTS ===== --}}
    @forelse ($applications as $application)
        @include('employer.partials.applicant-card', ['application' => $application])
    @empty
        <div class="card sc-empty text-center py-5">
            <div class="card-body">
                <div class="sc-empty-icon mb-3"><i class="bi bi-people"></i></div>
                @if ($status)
                    <h2 class="h5 fw-bold text-navy">No applicants are "{{ \App\Models\Application::STATUSES[$status] }}"</h2>
                    <a href="{{ route('jobs.applicants', $job) }}" class="btn btn-link text-teal">Show all applicants</a>
                @else
                    <h2 class="h5 fw-bold text-navy">No applications yet</h2>
                    <p class="text-muted mb-0">When people apply for this job, they'll appear here.</p>
                @endif
            </div>
        </div>
    @endforelse
</div>

{{-- where the script shows "Saved" / error messages. aria-live: screen readers read new messages out loud --}}
<div id="ajaxMessage" aria-live="polite"></div>
@endsection

@push('scripts')
    <script src="{{ asset('js/manage-applicants.js') }}"></script>
@endpush
