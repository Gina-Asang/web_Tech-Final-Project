{{-- Apply step 2: the REVIEW page (shown after POST /jobs/{id}/apply/review). Shown by ApplicationController@review.
     Nothing has been sent to the employer yet: this page lets the applicant check everything first.
     Gets: $job, $draft (cv_name, cv_size, cover_letter), $user (the logged-in job seeker). --}}
@extends('layouts.jobs')

@section('title', 'Review your application | SkillConnect')

@push('styles')
<style>
    .sc-facts dt { font-weight: 500; color: #6b7280; font-size: .85rem; }
    .sc-facts dd { font-weight: 600; color: var(--sc-navy); margin-bottom: .75rem; }
</style>
@endpush

@section('content')
<div class="container py-4 pb-5" style="max-width: 760px;">

    <p class="small text-muted mb-1">Step 2 of 2 · Review</p>
    <h1 class="h3 fw-bold text-navy mb-1">Check your application</h1>
    <p class="text-muted mb-4">Nothing has been sent yet. Make sure everything is right, then press <strong>Submit application</strong>.</p>

    <div class="card sc-filter mb-4">
        <div class="card-body p-4">
            <dl class="sc-facts mb-0">
                <dt>Job</dt>
                <dd class="sc-wrap">{{ $job->title }} at {{ $job->companyName() }}</dd>

                {{-- the employer will see these account details, so the applicant should check them --}}
                <dt>Your name</dt>
                <dd class="sc-wrap">{{ $user->name }}</dd>

                <dt>Contact details the employer will see</dt>
                <dd class="sc-wrap">{{ $user->email }} · {{ $user->phone }}</dd>

                <dt>CV</dt>
                <dd class="sc-wrap">
                    <i class="bi bi-file-earmark-pdf text-danger me-1"></i>{{ $draft['cv_name'] }}
                    {{-- the size is saved in bytes; ÷ 1024 = kilobytes, e.g. 251904 bytes -> "246 KB".
                         max(1, ...) so a tiny file shows "1 KB", not "0 KB" --}}
                    <span class="text-muted fw-normal">({{ max(1, round($draft['cv_size'] / 1024)) }} KB)</span>
                </dd>

                <dt>Cover letter</dt>
                <dd class="mb-0 fw-normal">
                    @if (filled($draft['cover_letter'])) {{-- filled() = not empty and not just spaces --}}
                        {{-- e() escapes the text first (typed HTML can't run), then nl2br keeps their line breaks --}}
                        <div class="p-3 bg-light rounded sc-wrap">{!! nl2br(e($draft['cover_letter'])) !!}</div>
                    @else
                        <span class="text-muted">No cover letter.</span>
                    @endif
                </dd>
            </dl>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 justify-content-end">
        {{-- go back to the form: the uploaded CV and the cover letter are kept (they are in the session) --}}
        <a href="{{ route('applications.create', $job) }}" class="btn btn-outline-teal me-auto">
            <i class="bi bi-pencil me-1"></i> Change something
        </a>

        {{-- the real submit. It only sends the CSRF token: the CV and cover letter are already saved
             in the session on the server, so they can't be swapped at this last moment. --}}
        <form method="POST" action="{{ route('applications.store', $job) }}" id="submitForm">
            @csrf
            <button type="submit" class="btn btn-teal" id="submitBtn">
                <i class="bi bi-send me-1"></i> Submit application
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
// after the first click, disable the button so an impatient double-click can't send it twice
// (the database would refuse the second one anyway, but this is friendlier)
document.getElementById('submitForm').addEventListener('submit', function () {
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Sending…';
});
</script>
@endpush
