{{-- My Applications (GET /my-applications). Shown by ApplicationController@index. Job seekers only.
     Gets: $applications (ONLY this user's, with job + company + timeline loaded), $activeCount.
     Note: employer_notes is never printed on this page. Those notes are private to the employer. --}}
@extends('layouts.jobs')

@section('title', 'My applications | SkillConnect')

@section('content')
<div class="container py-4 pb-5" style="max-width: 900px;">

    <div class="d-flex flex-wrap gap-3 align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 fw-bold text-navy mb-0">My applications</h1>
            <p class="text-muted mb-0">
                {{ $applications->count() }} in total · {{ $activeCount }} still in progress
            </p>
        </div>
        <a href="{{ route('jobs.index') }}" class="btn btn-outline-teal"><i class="bi bi-search me-1"></i> Find more jobs</a>
    </div>

    @forelse ($applications as $application)
        @php $job = $application->opportunity; @endphp

        <article class="card sc-card mb-3" style="--i: {{ $loop->index }}">
            <div class="card-body p-3 p-md-4">

                {{-- top: job + status badge. On phones the badge drops under the title --}}
                <div class="d-flex flex-column flex-sm-row gap-2 justify-content-between mb-2">
                    <div class="min-w-0">
                        <h2 class="h6 fw-bold mb-1 sc-wrap">
                            <a href="{{ route('jobs.show', $job) }}" class="text-navy text-decoration-none">{{ $job->title }}</a>
                        </h2>
                        <p class="small text-muted mb-0 sc-wrap">{{ $job->companyName() }} · {{ $job->location }}</p>
                    </div>
                    <div>
                        <span class="badge {{ $application->statusColour() }} fs-6 fw-semibold">{{ $application->statusLabel() }}</span>
                    </div>
                </div>

                <p class="small text-muted mb-3">
                    Applied {{ $application->created_at->format('j M Y') }}
                    {{-- tell them if the job has closed since they applied --}}
                    @unless ($job->isOpen())
                        · <span class="text-warning-emphasis">this job is no longer taking applications</span>
                    @endunless
                </p>

                {{-- the buttons that open and close the hidden sections below (Bootstrap "collapse").
                     data-bs-target points at the section's id; each id includes the application id so they are unique --}}
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-sm btn-outline-teal" type="button" data-bs-toggle="collapse"
                            data-bs-target="#timeline-{{ $application->id }}" aria-expanded="false"
                            aria-controls="timeline-{{ $application->id }}">
                        <i class="bi bi-clock-history me-1"></i> Timeline
                    </button>
                    @if (filled($application->cover_letter))
                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse"
                                data-bs-target="#letter-{{ $application->id }}" aria-expanded="false"
                                aria-controls="letter-{{ $application->id }}">
                            <i class="bi bi-envelope-paper me-1"></i> Cover letter
                        </button>
                    @endif
                    {{-- their own CV, through the protected download route --}}
                    <a href="{{ route('applications.cv', $application) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-file-earmark-pdf me-1"></i> My CV
                    </a>

                    {{-- WITHDRAW: only while no final decision has been made.
                         A POST form (with @csrf + PATCH) because it changes data. data-confirm makes the small
                         script at the bottom ask "Are you sure?" first. --}}
                    @if ($application->canBeWithdrawn())
                        <form method="POST" action="{{ route('applications.withdraw', $application) }}" class="ms-sm-auto"
                              data-confirm="Withdraw your application for {{ $job->title }}? You can't apply for this job again.">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-x-circle me-1"></i> Withdraw
                            </button>
                        </form>
                    @endif
                </div>

                {{-- hidden until the Timeline button is pressed --}}
                <div class="collapse" id="timeline-{{ $application->id }}">
                    <div class="pt-3 mt-3 border-top">
                        @include('applications.partials.timeline', ['history' => $application->statusHistory])
                    </div>
                </div>

                {{-- hidden until the Cover letter button is pressed. e() escapes it first, nl2br keeps line breaks --}}
                @if (filled($application->cover_letter))
                    <div class="collapse" id="letter-{{ $application->id }}">
                        <div class="pt-3 mt-3 border-top small sc-wrap">{!! nl2br(e($application->cover_letter)) !!}</div>
                    </div>
                @endif
            </div>
        </article>
    @empty
        {{-- they haven't applied for anything yet --}}
        <div class="card sc-empty text-center py-5">
            <div class="card-body">
                <div class="sc-empty-icon mb-3"><i class="bi bi-send"></i></div>
                <h2 class="h5 fw-bold text-navy">You haven't applied for any jobs yet</h2>
                <p class="text-muted mb-4">When you apply for a job, you can follow its progress here.</p>
                <a href="{{ route('jobs.index') }}" class="btn btn-teal px-4">Browse jobs</a>
            </div>
        </div>
    @endforelse
</div>
@endsection

@push('scripts')
<script>
// "Are you sure?" before withdrawing. If they press Cancel, preventDefault() stops the form from being sent.
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});
</script>
@endpush
