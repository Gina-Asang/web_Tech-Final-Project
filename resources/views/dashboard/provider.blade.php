@extends('layouts.services')

@section('title', 'Provider Dashboard | SkillConnect')

@section('content')
<div class="container py-4 py-lg-5">
    {{-- Every number and list below is supplied by ProviderDashboardController's owner-scoped database queries. --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="text-teal fw-semibold small mb-1">SERVICE PROVIDER WORKSPACE</p>
            <h1 class="h2 fw-bold text-navy mb-1">Welcome back, {{ $user->name }}!</h1>
            <p class="text-muted mb-0">Manage your services, showcase your work and connect with customers — all in one place.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('services.create') }}" class="btn btn-teal">
                <i class="bi bi-plus-lg me-1"></i>Post a Service
            </a>
            <a href="{{ route('bookings.index') }}" class="btn btn-outline-teal">
                <i class="bi bi-calendar-check me-1"></i>View Bookings
            </a>
        </div>
    </div>

    {{-- Four equal-width overview cards keep the most useful provider metrics easy to scan. --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="small text-muted">Total bookings</span>
                        <i class="bi bi-calendar2-week text-teal fs-5"></i>
                    </div>
                    <div class="h2 fw-bold text-navy mt-2 mb-0">{{ $totalBookings }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="small text-muted">Pending requests</span>
                        <i class="bi bi-hourglass-split text-warning fs-5"></i>
                    </div>
                    <div class="h2 fw-bold text-navy mt-2 mb-0">{{ $pendingRequests }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="small text-muted">Upcoming bookings</span>
                        <i class="bi bi-calendar2-check text-teal fs-5"></i>
                    </div>
                    <div class="h2 fw-bold text-navy mt-2 mb-0">{{ $upcomingBookingsCount }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="small text-muted">Completed bookings</span>
                        <i class="bi bi-check2-circle text-success fs-5"></i>
                    </div>
                    <div class="h2 fw-bold text-navy mt-2 mb-0">{{ $completedBookingsCount }}</div>
                </div>
            </div>
        </div>
    </div>

    <section class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h5 fw-bold text-navy mb-1">Booking requests</h2>
                    <p class="small text-muted mb-0">Review customer details and respond to pending requests.</p>
                </div>
                <a href="{{ route('bookings.index') }}" class="small fw-semibold text-teal text-decoration-none">All bookings</a>
            </div>

            @if ($recentBookings->isEmpty())
                <div class="text-center py-4">
                    <i class="bi bi-calendar2-plus display-6 text-teal"></i>
                    <h3 class="h6 fw-bold text-navy mt-2">No booking requests yet</h3>
                    <p class="text-muted small mb-0">Requests for your services will appear here.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr class="small text-muted">
                                <th scope="col">Customer</th>
                                <th scope="col">Service</th>
                                <th scope="col">Booking date</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentBookings as $booking)
                                @php
                                    $statusBadge = match ($booking->status) {
                                        'accepted' => 'text-bg-success',
                                        'rejected' => 'text-bg-danger',
                                        'completed' => 'text-bg-primary',
                                        'cancelled' => 'text-bg-secondary',
                                        default => 'text-bg-warning',
                                    };
                                @endphp
                                <tr>
                                    <td class="fw-semibold text-navy">{{ $booking->customer->name }}</td>
                                    <td>{{ $booking->service->title }}</td>
                                    <td>
                                        <span class="d-block">{{ $booking->requested_at->format('d M Y') }}</span>
                                        <span class="small text-muted">{{ $booking->requested_at->format('g:i A') }}</span>
                                    </td>
                                    <td><span class="badge {{ $statusBadge }}">{{ ucfirst($booking->status) }}</span></td>
                                    <td class="text-end">
                                        <details class="d-inline-block text-start">
                                            <summary class="btn btn-sm btn-outline-teal">Details</summary>
                                            <div class="small mt-2 p-3 rounded-3 bg-body-secondary" style="min-width: 240px;">
                                                <div><strong>Location:</strong> {{ $booking->location }}</div>
                                                @if ($booking->description)
                                                    <p class="mb-2 mt-1">{{ $booking->description }}</p>
                                                @endif
                                                @if ($booking->referenceImageUrl())
                                                    <a href="{{ $booking->referenceImageUrl() }}" target="_blank" rel="noopener"
                                                       class="d-inline-block mt-2">View reference image</a>
                                                @endif
                                                @if ($booking->statusHistory->isNotEmpty())
                                                    <div class="fw-semibold mt-2">Status history</div>
                                                    @foreach ($booking->statusHistory as $history)
                                                        <div class="text-muted">
                                                            {{ $history->created_at->format('d M Y, g:i A') }}:
                                                            {{ $history->old_status ? ucfirst($history->old_status) : 'Created' }}
                                                            → {{ ucfirst($history->new_status) }}
                                                        </div>
                                                    @endforeach
                                                @endif
                                            </div>
                                        </details>
                                        @if ($booking->status === 'pending')
                                            <form method="POST" action="{{ route('bookings.status', $booking) }}" class="d-inline">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="accepted">
                                                <button class="btn btn-sm btn-teal" type="submit" aria-label="Accept request from {{ $booking->customer->name }}">Accept</button>
                                            </form>
                                            <form method="POST" action="{{ route('bookings.status', $booking) }}" class="d-inline">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="rejected">
                                                <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Reject request from {{ $booking->customer->name }}">Reject</button>
                                            </form>
                                        @elseif ($booking->status === 'accepted')
                                            <form method="POST" action="{{ route('bookings.status', $booking) }}" class="d-inline">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="completed">
                                                <button class="btn btn-sm btn-outline-teal" type="submit">Mark complete</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-7">
            <section class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h5 fw-bold text-navy mb-0">Upcoming bookings</h2>
                        <a href="{{ route('bookings.index') }}" class="small text-teal text-decoration-none">Booking history</a>
                    </div>
                    @forelse ($upcomingBookings as $booking)
                        <div class="d-flex justify-content-between align-items-center gap-3 border-bottom py-3">
                            <div>
                                <div class="fw-semibold text-navy">{{ $booking->service->title }}</div>
                                <div class="small text-muted">With {{ $booking->customer->name }}</div>
                            </div>
                            <div class="text-end">
                                <div class="small fw-semibold">{{ $booking->requested_at->format('d M Y') }}</div>
                                <div class="small text-muted">{{ $booking->requested_at->format('g:i A') }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Accepted future bookings will appear here.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            <section class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <h2 class="h5 fw-bold text-navy mb-3">Recent booking activity</h2>
                    @forelse ($recentActivity as $activity)
                        <div class="d-flex gap-3 border-bottom py-3">
                            <span class="sc-avatar"><i class="bi bi-arrow-left-right" aria-hidden="true"></i></span>
                            <div class="small">
                                <div class="text-navy">
                                    {{ $activity->booking->service->title }}:
                                    {{ $activity->old_status ? ucfirst($activity->old_status) : 'New request' }}
                                    → {{ ucfirst($activity->new_status) }}
                                </div>
                                <div class="text-muted">
                                    {{ $activity->changedBy->name }} · {{ $activity->created_at->diffForHumans() }}
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Status updates for your bookings will appear here.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    <section class="card border-0 shadow-sm rounded-4 mt-4">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h2 class="h5 fw-bold text-navy mb-0">My services</h2>
                <a href="{{ route('my-services.index') }}" class="small text-teal text-decoration-none">Manage all services</a>
            </div>
            <p class="small text-muted">You have {{ $activeServices }} active service{{ $activeServices === 1 ? '' : 's' }}.</p>
            @forelse ($services as $service)
                <div class="d-flex justify-content-between align-items-center gap-3 border-top py-3">
                    <div>
                        <div class="fw-semibold text-navy">{{ $service->title }}</div>
                        <span class="small text-muted">{{ ucfirst($service->status) }}</span>
                    </div>
                    <a href="{{ route('services.edit', $service) }}" class="btn btn-sm btn-outline-teal">Edit</a>
                </div>
            @empty
                <div class="text-center py-3">
                    <p class="text-muted mb-2">You have not posted a service yet.</p>
                    <a href="{{ route('services.create') }}" class="btn btn-teal btn-sm">Post your first service</a>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
