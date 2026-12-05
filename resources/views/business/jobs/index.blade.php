@extends('layouts.services')

@section('title', 'Manage Job Postings | SkillConnect')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="small text-teal fw-bold text-uppercase mb-1">Business workspace</p>
            <h1 class="h2 fw-bold text-navy mb-1">Job postings</h1>
            <p class="text-muted mb-0">Manage opportunities published by your organisation.</p>
        </div>
        <a href="{{ route('business.jobs.create') }}" class="btn btn-teal">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Create opportunity
        </a>
    </div>

    @forelse ($postings as $posting)
        <article class="card border-0 shadow-sm rounded-4 mb-3">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <h2 class="h5 fw-bold text-navy mb-0">{{ $posting->title }}</h2>
                            <span class="badge rounded-pill {{ $posting->status === 'open' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ ucfirst($posting->status) }}
                            </span>
                        </div>
                        <div class="small text-muted">
                            {{ $posting->typeLabel() }} · {{ $posting->location }}
                            @if ($posting->deadline)
                                · Deadline {{ $posting->deadline->format('d M Y') }}
                            @endif
                        </div>
                        <p class="small text-muted mt-2 mb-0">
                            {{ $posting->applications_count }} application{{ $posting->applications_count === 1 ? '' : 's' }}
                        </p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('business.jobs.applications', $posting) }}" class="btn btn-sm btn-outline-teal">Review applicants</a>
                        <a href="{{ route('business.jobs.edit', $posting) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                        <form method="POST" action="{{ route('business.jobs.status', $posting) }}"
                              onsubmit="return confirm('{{ $posting->status === 'open' ? 'Close' : 'Reopen' }} this opportunity?');">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $posting->status === 'open' ? 'closed' : 'open' }}">
                            <button class="btn btn-sm {{ $posting->status === 'open' ? 'btn-outline-danger' : 'btn-outline-success' }}" type="submit">
                                {{ $posting->status === 'open' ? 'Close posting' : 'Reopen posting' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </article>
    @empty
        <div class="card border-0 shadow-sm rounded-4 text-center p-5">
            <i class="bi bi-briefcase display-5 text-teal" aria-hidden="true"></i>
            <h2 class="h5 fw-bold text-navy mt-3">No postings yet</h2>
            <p class="text-muted">Create a job or internship listing to start receiving applications.</p>
            <a href="{{ route('business.jobs.create') }}" class="btn btn-teal align-self-center">Create an opportunity</a>
        </div>
    @endforelse
    <div class="mt-4">{{ $postings->links() }}</div>
</div>
@endsection
