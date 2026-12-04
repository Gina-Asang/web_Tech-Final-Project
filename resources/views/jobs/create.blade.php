{{-- "Post a job" page (GET /jobs/create). Shown by OpportunityController@create. Employers only. --}}
@extends('layouts.jobs')

@section('title', 'Post a job | SkillConnect')

@section('content')
<div class="container py-4 pb-5" style="max-width: 820px;">

    <h1 class="h3 fw-bold text-navy mb-1">Post a job</h1>
    <p class="text-muted mb-4">Fields marked <span class="text-danger">*</span> are required.</p>

    {{-- if the server found ANY problems, a summary at the top, so people on phones notice --}}
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            Please fix the {{ $errors->count() }} {{ Str::plural('problem', $errors->count()) }} highlighted below.
        </div>
    @endif

    {{-- method="POST" + action="/jobs" -> OpportunityController@store.
         novalidate turns OFF the browser's own pop-up checks so our server messages are shown instead
         (they are clearer, and the server is the place where the rules are really enforced anyway). --}}
    <form method="POST" action="{{ route('jobs.store') }}" novalidate>
        @csrf {{-- the secret CSRF token: without it Laravel rejects the form with "419 Page Expired" --}}

        <div class="card sc-filter mb-4">
            <div class="card-body p-4">
                @include('jobs.partials.form-fields')
            </div>
        </div>

        {{-- TWO submit buttons with the same name "action". The browser only sends the one that was clicked,
             so the controller knows whether to save a draft or publish.
             (Pressing Enter in a box uses the FIRST button = draft, the safe choice.) --}}
        <div class="d-flex flex-wrap gap-2 justify-content-end">
            <a href="{{ route('jobs.index') }}" class="btn btn-link text-muted text-decoration-none me-auto">Cancel</a>
            <button type="submit" name="action" value="draft" class="btn btn-outline-teal">
                <i class="bi bi-file-earmark me-1"></i> Save as draft
            </button>
            <button type="submit" name="action" value="publish" class="btn btn-teal">
                <i class="bi bi-send me-1"></i> Publish job
            </button>
        </div>
    </form>
</div>
@endsection
