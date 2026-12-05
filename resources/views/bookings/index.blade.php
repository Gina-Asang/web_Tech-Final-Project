@extends('layouts.services')
@section('title', auth()->user()->offersServices() ? 'Booking Requests | SkillConnect' : 'My Bookings | SkillConnect')
@section('content')
<div class="container py-4 py-lg-5">
    @if (auth()->user()->offersServices())
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h2 fw-bold text-navy mb-1">Booking requests</h1>
                <p class="text-muted mb-0">Manage requests received for your own services.</p>
            </div>
            <a href="{{ route('dashboard.provider') }}" class="btn btn-outline-teal">Back to dashboard</a>
        </div>

        {{-- The controller only supplies bookings tied to this provider and to a service they own. --}}
        <section class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-3 p-md-4">
                @if ($requests->isEmpty())
                    <div class="text-center py-5">
                        <i class="bi bi-calendar2-check display-5 text-teal"></i>
                        <h2 class="h5 fw-bold text-navy mt-3">No booking requests yet</h2>
                        <p class="text-muted">When a customer requests one of your services, it will appear here.</p>
                        <a href="{{ route('services.create') }}" class="btn btn-teal">Post a service</a>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr class="small text-muted">
                                    <th scope="col">Customer</th>
                                    <th scope="col">Service</th>
                                    <th scope="col">Booking date and time</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($requests as $booking)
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
                                                <div class="small mt-2 p-3 rounded-3 bg-body-secondary" style="min-width: 250px;">
                                                    <div><strong>Customer:</strong> {{ $booking->customer->name }}</div>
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
                                                    <button class="btn btn-sm btn-teal" type="submit"
                                                            aria-label="Accept request from {{ $booking->customer->name }}">Accept</button>
                                                </form>
                                                <form method="POST" action="{{ route('bookings.status', $booking) }}" class="d-inline">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="rejected">
                                                    <button class="btn btn-sm btn-outline-danger" type="submit"
                                                            aria-label="Reject request from {{ $booking->customer->name }}">Reject</button>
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
                    <div class="mt-4">{{ $requests->links() }}</div>
                @endif
            </div>
        </section>
    @else
        <h1 class="h2 fw-bold text-navy mb-1">My bookings</h1>
        <p class="text-muted mb-4">Track service requests you have sent to providers.</p>
        @forelse ($requests as $booking)
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <div>
                            <h2 class="h5 fw-bold text-navy mb-1">{{ $booking->service->title }}</h2>
                            <div class="small text-muted">Provider: {{ $booking->provider->name }}</div>
                        </div>
                        <span class="badge fs-6 text-bg-{{ $booking->status === 'accepted' ? 'success' : ($booking->status === 'rejected' ? 'danger' : ($booking->status === 'completed' ? 'primary' : 'secondary')) }}">
                            {{ ucfirst($booking->status) }}
                        </span>
                    </div>
                    <div class="row small text-muted mt-3">
                        <div class="col-md-4"><i class="bi bi-calendar me-1"></i>{{ $booking->requested_at->format('d M Y, g:i A') }}</div>
                        <div class="col-md-4"><i class="bi bi-geo-alt me-1"></i>{{ $booking->location }}</div>
                        <div class="col-md-4"><i class="bi bi-clock me-1"></i>Created {{ $booking->created_at->diffForHumans() }}</div>
                    </div>
                    @if ($booking->description)<p class="mt-3 mb-2">{{ $booking->description }}</p>@endif
                    @if ($booking->referenceImageUrl())
                        <a href="{{ $booking->referenceImageUrl() }}" target="_blank" rel="noopener"
                           class="btn btn-sm btn-outline-teal mt-2">View attached reference image</a>
                    @endif
                    @if ($booking->status === 'completed')
                        <div class="mt-3">
                            <a href="{{ route('bookings.payment-demo', $booking) }}" class="btn btn-sm btn-outline-teal">
                                <i class="bi bi-credit-card me-1" aria-hidden="true"></i>View payment options
                                <span class="badge text-bg-warning ms-1">Coming soon</span>
                            </a>
                            <div class="small text-muted mt-1">No payment is processed on this page.</div>
                        </div>
                    @endif
                    @if ($booking->statusHistory->isNotEmpty())
                        <details class="mt-3">
                            <summary class="small text-teal fw-semibold">View status history</summary>
                            <ul class="small text-muted mt-2 mb-0">
                                @foreach ($booking->statusHistory as $history)
                                    <li>{{ $history->created_at->format('d M Y, g:i A') }} — {{ $history->changedBy->name }} changed {{ $history->old_status ? ucfirst($history->old_status) : 'New request' }} to {{ ucfirst($history->new_status) }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                    @if (in_array($booking->status, ['pending', 'accepted']))
                        <form method="POST" action="{{ route('bookings.status', $booking) }}"
                              class="mt-3" onsubmit="return confirm('Cancel this request?');">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="cancelled">
                            <button class="btn btn-outline-danger btn-sm" type="submit">Cancel request</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="card border-0 shadow-sm rounded-4 text-center p-5">
                <i class="bi bi-calendar2-check display-4 text-teal"></i>
                <h2 class="h5 fw-bold text-navy mt-3">No bookings yet</h2>
                <p class="text-muted">When you request a service, your booking will appear here.</p>
                <a href="{{ route('services.index') }}" class="btn btn-teal align-self-center">Browse services</a>
            </div>
        @endforelse
        <div class="mt-4">{{ $requests->links() }}</div>
    @endif
</div>
@endsection
