{{-- "Edit job" page (GET /jobs/{id}/edit). Shown by OpportunityController@edit, only to the job's owner. --}}
@extends('layouts.jobs')

@section('title', 'Edit job | SkillConnect')

@section('content')
<div class="container py-4 pb-5" style="max-width: 820px;">

    <a href="{{ route('jobs.show', $job) }}" class="small text-teal text-decoration-none d-inline-block mb-3">
        <i class="bi bi-arrow-left me-1"></i> Back to the job
    </a>
    <h1 class="h3 fw-bold text-navy mb-4 sc-wrap">Edit "{{ $job->title }}"</h1>

    {{-- ===== STATUS PANEL =====
         Kept OUTSIDE the edit form below, because a <form> can't be put inside another <form>. --}}
    <div class="card sc-filter mb-4">
        <div class="card-body p-4 d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <div>
                <span class="small text-muted d-block">Status</span>
                {{-- statusLabel() also says "Expired" when an active job's deadline has passed --}}
                <span class="fw-bold text-navy">{{ $job->statusLabel() }}</span>
                @if ($job->status === 'active' && $job->isExpired())
                    <span class="small text-muted d-block">Choose a new deadline below to open it again.</span>
                @endif
            </div>
            <div class="d-flex flex-wrap gap-2">
                @include('jobs.partials.status-actions', ['job' => $job])
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            Please fix the {{ $errors->count() }} {{ Str::plural('problem', $errors->count()) }} highlighted below.
        </div>
    @endif

    {{-- method="POST" + @method('PUT') -> Laravel treats it as PUT /jobs/{id} -> OpportunityController@update --}}
    <form method="POST" action="{{ route('jobs.update', $job) }}" novalidate>
        @csrf
        @method('PUT')

        <div class="card sc-filter mb-4">
            <div class="card-body p-4">
                @include('jobs.partials.form-fields')
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 justify-content-end">
            <a href="{{ route('jobs.show', $job) }}" class="btn btn-link text-muted text-decoration-none me-auto">Cancel</a>
            <button type="submit" class="btn btn-teal"><i class="bi bi-check-lg me-1"></i> Save changes</button>
        </div>
    </form>
</div>
@endsection
