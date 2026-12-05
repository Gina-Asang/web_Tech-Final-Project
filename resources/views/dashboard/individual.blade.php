@extends('layouts.customer')

@section('title', 'Dashboard | SkillConnect')

@section('content')
<div class="customer-content">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="small text-teal fw-bold text-uppercase mb-1">Individual workspace</p>
            <h1 class="h2 fw-bold text-navy mb-1">
                {{ now()->hour < 12 ? 'Good morning' : (now()->hour < 18 ? 'Good afternoon' : 'Good evening') }}, {{ $user->name }}
            </h1>
            <p class="text-muted mb-0">Discover services, manage your bookings and explore career opportunities — all in one place.</p>
        </div>
        <a href="{{ route('services.index') }}" class="btn btn-teal px-4 py-2">
            <i class="bi bi-search me-2"></i>Browse Services
        </a>
    </div>

    <section class="surface-card p-4 mb-4" aria-labelledby="profile-completion-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <h2 class="h6 fw-bold text-navy mb-1" id="profile-completion-heading">Profile completion</h2>
                <p class="small text-muted mb-0">Complete your contact and personal details to help providers respond to you.</p>
            </div>
            <div class="text-end">
                <span class="h4 text-teal fw-bold mb-0">{{ $profileCompletion }}%</span>
                <a href="{{ route('profile.edit') }}" class="d-block small text-teal fw-semibold text-decoration-none">Edit profile</a>
            </div>
        </div>
        <div class="progress" role="progressbar" aria-label="Profile completion"
             aria-valuenow="{{ $profileCompletion }}" aria-valuemin="0" aria-valuemax="100" style="height: 9px;">
            <div class="progress-bar" style="width: {{ $profileCompletion }}%"></div>
        </div>
    </section>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <section class="surface-card h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted mb-1">Total bookings</div>
                        <div class="stat-value">{{ $bookingCount }}</div>
                    </div>
                    <span class="stat-icon"><i class="bi bi-calendar-check fs-5"></i></span>
                </div>
                <a href="{{ route('bookings.index') }}" class="small text-teal text-decoration-none fw-semibold">View bookings</a>
            </section>
        </div>
        <div class="col-sm-6 col-xl-3">
            <section class="surface-card h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted mb-1">Pending</div>
                        <div class="stat-value">{{ $pendingBookings }}</div>
                    </div>
                    <span class="stat-icon"><i class="bi bi-hourglass-split fs-5"></i></span>
                </div>
                <a href="{{ route('bookings.index') }}" class="small text-teal text-decoration-none fw-semibold">Track requests</a>
            </section>
        </div>
        <div class="col-sm-6 col-xl-3">
            <section class="surface-card h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted mb-1">Accepted / upcoming</div>
                        <div class="stat-value">{{ $upcomingBookings }}</div>
                    </div>
                    <span class="stat-icon"><i class="bi bi-calendar2-check fs-5"></i></span>
                </div>
                <a href="{{ route('bookings.index') }}" class="small text-teal text-decoration-none fw-semibold">View bookings</a>
            </section>
        </div>
        <div class="col-sm-6 col-xl-3">
            <section class="surface-card h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted mb-1">Completed</div>
                        <div class="stat-value">{{ $completedBookings }}</div>
                    </div>
                    <span class="stat-icon"><i class="bi bi-check2-circle fs-5"></i></span>
                </div>
                <a href="{{ route('bookings.index') }}" class="small text-teal text-decoration-none fw-semibold">View history</a>
            </section>
        </div>
        <div class="col-sm-6 col-xl-3">
            <section class="surface-card h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted mb-1">Job applications</div>
                        <div class="stat-value">{{ $myApplications === null ? '—' : $myApplications }}</div>
                    </div>
                    <span class="stat-icon"><i class="bi bi-file-earmark-person fs-5"></i></span>
                </div>
                @if ($applicationsAvailable)
                    <a href="{{ route('applications.index') }}" class="small text-teal text-decoration-none fw-semibold">View applications</a>
                @else
                    <span class="small text-muted">Applications are not available yet</span>
                @endif
            </section>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <section class="surface-card h-100" aria-labelledby="recent-bookings-heading">
                <div class="d-flex justify-content-between align-items-center p-4 pb-2">
                    <h2 class="h5 fw-bold text-navy mb-0" id="recent-bookings-heading">Recent booking activity</h2>
                    <a href="{{ route('bookings.index') }}" class="small text-teal fw-semibold text-decoration-none">View all</a>
                </div>
                <div class="px-4 pb-4">
                    @forelse ($recentBookings as $booking)
                        <div class="activity-item py-3 d-flex justify-content-between align-items-center gap-3">
                            <div>
                                <div class="fw-semibold text-navy">{{ $booking->service->title }}</div>
                                <div class="small text-muted">
                                    With {{ $booking->provider->name }} · {{ $booking->requested_at->format('d M Y, g:i A') }}
                                </div>
                            </div>
                            <span class="badge rounded-pill text-bg-{{ $booking->status === 'accepted' ? 'success' : ($booking->status === 'rejected' ? 'danger' : 'secondary') }}">
                                {{ ucfirst($booking->status) }}
                            </span>
                        </div>
                    @empty
                        <div class="empty-state text-center p-4 mt-2">
                            <i class="bi bi-calendar2-plus fs-3 text-teal"></i>
                            <h3 class="h6 fw-bold text-navy mt-2">No bookings yet</h3>
                            <p class="small text-muted mb-3">When you request a service, its status and provider response will appear here.</p>
                            <a href="{{ route('services.index') }}" class="btn btn-outline-teal btn-sm">Browse Services</a>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            <section class="surface-card h-100" aria-labelledby="opportunities-heading">
                <div class="p-4 pb-2">
                    <h2 class="h5 fw-bold text-navy mb-1" id="opportunities-heading">Jobs &amp; Opportunities</h2>
                    <p class="small text-muted mb-0">Recently posted opportunities from organisations.</p>
                </div>
                <div class="px-4">
                    @forelse ($recentOpportunities as $opportunity)
                        <article class="opportunity-item py-3">
                            <h3 class="h6 fw-semibold text-navy mb-1">
                                <a href="{{ route('opportunities.show', $opportunity) }}" class="text-decoration-none text-navy">{{ $opportunity->title }}</a>
                            </h3>
                            <div class="small text-muted">
                                {{ $opportunity->organisation->businessProfile?->organisation_name ?: $opportunity->organisation->name }}
                                · {{ $opportunity->location }}
                            </div>
                            <span class="badge rounded-pill bg-light text-secondary mt-2">{{ $opportunity->typeLabel() }}</span>
                        </article>
                    @empty
                        <div class="empty-state text-center p-3 my-2">
                            <i class="bi bi-briefcase fs-3 text-teal"></i>
                            <p class="small text-muted mb-0 mt-2">
                                {{ $opportunitiesAvailable ? 'No opportunities have been posted yet.' : 'Opportunity listings will appear here when available.' }}
                            </p>
                        </div>
                    @endforelse
                </div>

                <div class="border-top mx-4 my-2"></div>
                <div class="p-4 pt-2">
                    <h3 class="h6 fw-bold text-navy mb-2">My Applications</h3>
                    @if (! $applicationsAvailable)
                        <p class="small text-muted mb-0">Your applications will appear here when the opportunities feature is available.</p>
                    @elseif ($recentApplications->isEmpty())
                        <p class="small text-muted mb-2">You have not submitted any applications yet.</p>
                        <a href="{{ route('opportunities.index') }}" class="btn btn-outline-teal btn-sm">Explore opportunities</a>
                    @else
                        @foreach ($recentApplications as $application)
                            <div class="d-flex justify-content-between gap-2 small py-2">
                                <a href="{{ route('applications.show', $application) }}" class="text-navy text-decoration-none">{{ $application->posting?->title ?? 'Opportunity no longer available' }}</a>
                                <span class="text-muted text-nowrap">{{ \App\Models\JobApplication::STAGES[$application->recruitment_stage] ?? ucfirst($application->status) }}</span>
                            </div>
                        @endforeach
                        <a href="{{ route('applications.index') }}" class="small text-teal fw-semibold text-decoration-none">View all applications</a>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
