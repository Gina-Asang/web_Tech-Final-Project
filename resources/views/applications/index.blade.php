@extends('layouts.services')

@section('title', 'My Applications | SkillConnect')

@section('content')
<div class="container py-4 py-lg-5">
    @unless ($applicationWorkflowAvailable)
        <div class="alert alert-info" role="status">
            Detailed application information will appear after the application tables are set up.
        </div>
    @endunless
    {{-- BACK LINK: takes the user back to the Browse services page.
         How each part of the link below works:
           href="{{ route('services.index') }}"
               -> where the link goes. route() builds the URL from the route's name, so if the URL ever changes
                  this link still works. 'services.index' is the Browse services page.
           d-inline-flex
               -> Bootstrap class. Makes the link only as wide as its content (not the whole row) and lets us
                  line up the arrow and the text side by side with flexbox.
           align-items-center
               -> Bootstrap class. Centres the arrow and the text vertically inside the link.
           small
               -> Bootstrap class. Makes the text a little smaller, so the link is quiet and does not compete
                  with the page heading.
           text-muted
               -> Bootstrap class. Soft grey text colour, so the link is small and muted, not eye-catching.
           text-decoration-none
               -> Bootstrap class. Removes the underline, so it looks like plain text, not a button.
           py-2
               -> Bootstrap class. Adds space above and below the text (padding on the Y axis), which makes
                  the tappable area taller.
           mb-2
               -> Bootstrap class. Adds a small gap under the link, so it does not touch the heading below.
           style="min-height: 44px;"
               -> guarantees the tappable area is at least 44px tall. 44px is the usual minimum size for a
                  finger tap on a phone, so the link is easy to hit and not fiddly.
           <i class="bi bi-arrow-left me-1" aria-hidden="true">
               -> the left arrow icon from Bootstrap Icons. me-1 adds a small gap between the arrow and the
                  text. aria-hidden="true" tells screen readers to skip the icon, because the text already
                  says where the link goes. --}}
    <a href="{{ route('services.index') }}"
       class="d-inline-flex align-items-center small text-muted text-decoration-none py-2 mb-2"
       style="min-height: 44px;">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to Browse services
    </a>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="small text-teal fw-bold text-uppercase mb-1">Career workspace</p>
            <h1 class="h2 fw-bold text-navy mb-1">My applications</h1>
            <p class="text-muted mb-0">Follow each opportunity through its recruitment stages.</p>
        </div>
        <a href="{{ route('opportunities.index') }}" class="btn btn-teal">Explore opportunities</a>
    </div>

    @forelse ($applications as $application)
        <article class="card border-0 shadow-sm rounded-4 mb-3">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <h2 class="h5 fw-bold text-navy mb-1">
                            <a class="text-decoration-none text-navy" href="{{ route('applications.show', $application) }}">
                                {{ $application->posting?->title ?? 'Opportunity no longer available' }}
                            </a>
                        </h2>
                        @if ($application->posting)
                            <div class="small text-muted">
                                {{ $application->posting->organisation->businessProfile?->organisation_name ?: $application->posting->organisation->name }}
                                · {{ $application->posting->location }}
                            </div>
                        @endif
                        <div class="small text-muted mt-2">Submitted {{ $application->created_at->format('d M Y') }}</div>
                    </div>
                    <span class="badge rounded-pill {{ $application->status === 'accepted' ? 'text-bg-success' : ($application->status === 'rejected' ? 'text-bg-danger' : 'text-bg-primary') }}">
                        {{ $application->recruitmentStageLabel() }}
                    </span>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    @if ($applicationWorkflowAvailable)
                        <a href="{{ route('applications.show', $application) }}" class="btn btn-sm btn-outline-teal">Application details</a>
                    @endif
                    <a href="{{ route('job-applications.cv', $application) }}" class="btn btn-sm btn-light">
                        <i class="bi bi-file-earmark-arrow-down me-1" aria-hidden="true"></i>View submitted CV
                    </a>
                </div>
            </div>
        </article>
    @empty
        <div class="card border-0 shadow-sm rounded-4 text-center p-5">
            <i class="bi bi-file-earmark-person display-5 text-teal" aria-hidden="true"></i>
            <h2 class="h5 fw-bold text-navy mt-3">No applications yet</h2>
            <p class="text-muted">When you apply for an opportunity, its progress and interview invitations will appear here.</p>
            <a href="{{ route('opportunities.index') }}" class="btn btn-teal align-self-center">Browse opportunities</a>
        </div>
    @endforelse
    <div class="mt-4">{{ $applications->links() }}</div>
</div>
@endsection
