{{-- Apply step 1: the form (GET /jobs/{id}/apply). Shown by ApplicationController@create. Job seekers only.
     Gets: $job, $draft (what they entered before, if they came back from the review page, or null), $maxKb. --}}
@extends('layouts.jobs')

@section('title', 'Apply: ' . $job->title . ' | SkillConnect')

@section('content')
<div class="container py-4 pb-5" style="max-width: 760px;">

    <a href="{{ route('jobs.show', $job) }}" class="small text-teal text-decoration-none d-inline-block mb-3">
        <i class="bi bi-arrow-left me-1"></i> Back to the job
    </a>

    {{-- progress: step 1 of 2 --}}
    <p class="small text-muted mb-1">Step 1 of 2 · Your details</p>
    <h1 class="h3 fw-bold text-navy mb-1 sc-wrap">Apply for {{ $job->title }}</h1>
    <p class="text-muted mb-4 sc-wrap">{{ $job->companyName() }} · {{ $job->location }} · {{ $job->deadlineText() }}</p>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> Please fix the problem(s) highlighted below.
        </div>
    @endif

    {{-- enctype="multipart/form-data" is REQUIRED to send a file: it tells the browser to send the file's
         actual bytes. Without it, only the file NAME would be sent.
         The form goes to the REVIEW step first; nothing is submitted to the employer yet. --}}
    <form method="POST" action="{{ route('applications.review', $job) }}" enctype="multipart/form-data" novalidate id="applyForm">
        @csrf

        <div class="card sc-filter mb-4">
            <div class="card-body p-4">

                {{-- ===== CV ===== --}}
                <label for="cv" class="form-label fw-semibold">
                    Your CV {!! $draft ? '' : '<span class="text-danger">*</span>' !!}
                </label>

                {{-- came back from the review page: their CV is already uploaded, so choosing a new one is optional --}}
                @if ($draft)
                    <div class="alert alert-success small py-2 mb-2">
                        <i class="bi bi-file-earmark-pdf me-1"></i>
                        <strong class="sc-wrap">{{ $draft['cv_name'] }}</strong> is uploaded. Choose a new file only if you want to replace it.
                    </div>
                @endif

                {{-- accept= makes the file picker show PDFs first (a convenience only; the server does the real check) --}}
                <input type="file" id="cv" name="cv" accept=".pdf,application/pdf"
                       class="form-control @error('cv') is-invalid @enderror"
                       aria-describedby="cvHelp" data-max-kb="{{ $maxKb }}">
                <div id="cvHelp" class="form-text">PDF only, up to {{ $maxKb / 1024 }} MB.</div>
                @error('cv') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                {{-- filled in by the small script below if the chosen file is clearly wrong --}}
                <div id="cvClientError" class="invalid-feedback d-block" aria-live="polite"></div>

                {{-- ===== COVER LETTER ===== --}}
                <label for="cover_letter" class="form-label fw-semibold mt-4">Cover letter <span class="text-muted fw-normal">(optional)</span></label>
                {{-- old() = what they typed if the form came back with errors; otherwise the draft's text (or empty) --}}
                <textarea id="cover_letter" name="cover_letter" rows="8" maxlength="3000"
                          class="form-control @error('cover_letter') is-invalid @enderror"
                          placeholder="Tell the employer why you're a good fit for this job."
                          aria-describedby="coverHelp">{{ old('cover_letter', $draft['cover_letter'] ?? '') }}</textarea>
                <div id="coverHelp" class="form-text"><span id="coverCount">0</span> / 3000 characters</div>
                @error('cover_letter') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 justify-content-end">
            <a href="{{ route('jobs.show', $job) }}" class="btn btn-link text-muted text-decoration-none me-auto">Cancel</a>
            <button type="submit" class="btn btn-teal">Review application <i class="bi bi-arrow-right ms-1"></i></button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
// Small helpers for the form. They only HELP honest users notice mistakes early;
// the server checks everything again (JavaScript can be switched off or changed by anyone).
(function () {
    'use strict';

    // ----- live character counter for the cover letter -----
    const cover = document.getElementById('cover_letter');
    const count = document.getElementById('coverCount');
    function updateCount() { count.textContent = cover.value.length; }
    cover.addEventListener('input', updateCount);
    updateCount(); // show the right number straight away (e.g. after coming back from review)

    // ----- quick check of the chosen CV file -----
    const input = document.getElementById('cv');
    const error = document.getElementById('cvClientError');
    const maxBytes = Number(input.dataset.maxKb) * 1024; // KB -> bytes

    input.addEventListener('change', function () {
        const file = input.files[0]; // the chosen file (or undefined if they cancelled)
        let message = '';
        if (file && !file.name.toLowerCase().endsWith('.pdf')) {
            message = 'Please choose a PDF file (.pdf).';
        } else if (file && file.size > maxBytes) {
            message = 'This file is too big. It must be ' + (maxBytes / 1024 / 1024) + ' MB or smaller.';
        }
        error.textContent = message;
        input.classList.toggle('is-invalid', message !== ''); // red border if something is wrong
    });
})();
</script>
@endpush
