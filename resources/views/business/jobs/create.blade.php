@extends('layouts.services')

@section('title', 'Create Opportunity | SkillConnect')

@section('content')
<div class="container py-4 py-lg-5" style="max-width: 900px;">
    <a href="{{ route('business.jobs.index') }}" class="text-teal text-decoration-none">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to job postings
    </a>
    <section class="card border-0 shadow-sm rounded-4 mt-3">
        <div class="card-body p-4 p-md-5">
            <h1 class="h3 fw-bold text-navy mb-1">Create an opportunity</h1>
            <p class="text-muted mb-4">Share a clear description so applicants understand the role and requirements.</p>
            @include('business.jobs.partials.form', [
                'jobPosting' => null,
                'formAction' => route('business.jobs.store'),
                'formMethod' => 'POST',
                'submitLabel' => 'Publish opportunity',
            ])
        </div>
    </section>
</div>
@endsection
