@extends('layouts.services')

@section('title', 'Payment options | SkillConnect')

@section('content')
<div class="container py-4 py-lg-5" style="max-width: 860px;">
    <a href="{{ route('bookings.index') }}" class="text-teal text-decoration-none">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to my bookings
    </a>
    <section class="card border-0 shadow-sm rounded-4 mt-4">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex align-items-start gap-3">
                <span class="sc-empty-icon flex-shrink-0"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
                <div>
                    <span class="badge text-bg-warning">Coming soon</span>
                    <h1 class="h2 fw-bold text-navy mt-2">Payment options</h1>
                    <p class="text-muted">This is a preview only. SkillConnect does not currently process payments or collect payment details.</p>
                </div>
            </div>
            <div class="bg-body-secondary rounded-4 p-4 mt-4">
                <h2 class="h5 fw-bold text-navy">Completed service</h2>
                <dl class="row small mt-3 mb-0">
                    <dt class="col-sm-4">Service</dt><dd class="col-sm-8">{{ $booking->service->title }}</dd>
                    <dt class="col-sm-4">Provider</dt><dd class="col-sm-8">{{ $booking->provider->name }}</dd>
                    <dt class="col-sm-4">Completed</dt><dd class="col-sm-8">{{ $booking->completed_at->format('d M Y') }}</dd>
                    <dt class="col-sm-4">Service price</dt><dd class="col-sm-8">{{ $booking->service->formattedPrice() }}</dd>
                </dl>
            </div>
            <div class="row g-3 mt-2">
                @foreach (['bi-phone' => 'Mobile money', 'bi-credit-card' => 'Card payment', 'bi-bank' => 'Bank transfer'] as $icon => $method)
                    <div class="col-md-4">
                        <div class="border rounded-4 p-3 h-100 text-center">
                            <i class="bi {{ $icon }} fs-3 text-teal" aria-hidden="true"></i>
                            <div class="fw-semibold mt-2">{{ $method }}</div>
                            <div class="small text-muted">Unavailable until a payment provider is integrated</div>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="small text-muted mt-4 mb-0">No payment attempt has been started. Please arrange payment directly with the provider if needed.</p>
        </div>
    </section>
</div>
@endsection
