@extends('layouts.services')

@section('title', $provider->name . ' | Service Provider | SkillConnect')

@section('content')
<div class="container py-4 py-lg-5">
    {{-- This page receives only public portfolio items and active services; private contact details are not rendered. --}}
    <section class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="bg-navy text-white p-4 p-md-5">
            <div class="row align-items-center g-4">
                <div class="col-auto">
                    @if ($profile?->photoUrl())
                        <img src="{{ $profile->photoUrl() }}" alt="{{ $provider->name }}'s profile picture"
                             class="rounded-circle border border-3 border-white"
                             width="120" height="120" style="object-fit:cover;">
                    @else
                        <span class="sc-avatar d-inline-flex" style="width:120px;height:120px;font-size:2rem;">
                            {{ mb_strtoupper(mb_substr($provider->name, 0, 1)) }}
                        </span>
                    @endif
                </div>
                <div class="col">
                    <p class="small text-uppercase fw-semibold text-gold mb-2">Service provider</p>
                    <h1 class="h2 fw-bold mb-1">{{ $provider->name }}</h1>
                    <p class="fs-5 mb-2">{{ $profile?->headline ?: 'Skilled professional' }}</p>
                    @if ($profile?->location)
                        <p class="mb-0 text-white-50"><i class="bi bi-geo-alt me-1"></i>{{ $profile->location }}</p>
                    @endif
                </div>
                <div class="col-12 col-md-auto">
                    @if ($services->isNotEmpty())
                        <a href="#provider-services" class="btn btn-teal btn-lg">
                            <i class="bi bi-calendar-check me-1"></i>Book a Service
                        </a>
                    @else
                        <span class="btn btn-outline-light btn-lg disabled">No active services</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="card-body p-4 p-md-5">
            <h2 class="h5 fw-bold text-navy mb-3">About</h2>
            @if (filled($profile?->about))
                <p class="mb-0 text-body" style="white-space:pre-line;">{{ $profile->about }}</p>
            @else
                <p class="text-muted mb-0">This provider has not added a biography yet.</p>
            @endif
        </div>
    </section>

    @if ($skills->isNotEmpty())
        <section class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold text-navy mb-3">Skills and expertise</h2>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($skills as $skill)
                        <span class="badge sc-badge px-3 py-2">{{ $skill }}</span>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="mb-5">
        <div class="mb-3">
            <h2 class="h4 fw-bold text-navy mb-1">Work Gallery</h2>
            <p class="text-muted mb-0">Selected projects and services shared by this provider.</p>
        </div>
        @if ($portfolioItems->isEmpty() && $services->every(fn ($service) => $service->images->isEmpty()))
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <p class="text-muted mb-0">This provider has not shared work gallery items yet.</p>
            </div>
        @else
            <div class="row g-3">
                @foreach ($portfolioItems as $item)
                    <div class="col-sm-6 col-xl-4">
                        <x-portfolio-item-card :item="$item" />
                    </div>
                @endforeach
                {{-- Service photos remain linked to service_images.service_id; showing them here avoids duplicate portfolio records. --}}
                @foreach ($services as $service)
                    @foreach ($service->images as $image)
                        <div class="col-sm-6 col-xl-4">
                            <article class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                                <img src="{{ $image->url() }}" alt="Work example for {{ $service->title }}"
                                     class="w-100" style="height:210px;object-fit:cover;" loading="lazy">
                                <div class="card-body">
                                    <h3 class="h6 fw-semibold text-navy mb-1">{{ $service->title }}</h3>
                                    <span class="small text-teal">Service work</span>
                                </div>
                            </article>
                        </div>
                    @endforeach
                @endforeach
            </div>
        @endif
    </section>

    <section id="provider-services">
        <div class="mb-3">
            <h2 class="h4 fw-bold text-navy mb-1">Services offered</h2>
            <p class="text-muted mb-0">Choose an active service to see its details and request a booking.</p>
        </div>
        @if ($services->isEmpty())
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <p class="text-muted mb-0">This provider has no active services at the moment.</p>
            </div>
        @else
            <div class="row g-3">
                @foreach ($services as $service)
                    <div class="col-md-6 col-xl-4">
                        <article class="card border-0 shadow-sm rounded-4 h-100">
                            @if ($service->images->isNotEmpty())
                                <img src="{{ $service->images->first()->url() }}" alt="{{ $service->title }}"
                                     class="w-100 rounded-top-4" style="height:180px;object-fit:cover;" loading="lazy">
                            @endif
                            <div class="card-body d-flex flex-column">
                                @if ($service->category)
                                    <span class="badge sc-badge align-self-start mb-2 d-inline-flex align-items-center gap-1">
                                        <x-category-icon :category="$service->category" :size="15" />
                                        {{ $service->category->name }}
                                    </span>
                                @endif
                                <h3 class="h5 fw-bold text-navy">{{ $service->title }}</h3>
                                <p class="text-muted small">{{ \Illuminate\Support\Str::limit($service->description, 120) }}</p>
                                <div class="fw-bold text-teal mb-3">{{ $service->formattedPrice() }}</div>
                                <div class="d-flex gap-2 mt-auto">
                                    <a href="{{ route('services.show', $service) }}" class="btn btn-outline-teal flex-fill">Details</a>
                                    @auth
                                        @if (auth()->user()->offersServices())
                                            @if ((int) auth()->id() === (int) $provider->id)
                                                <a href="{{ route('services.edit', $service) }}" class="btn btn-teal flex-fill">Manage</a>
                                            @else
                                                <span class="btn btn-teal flex-fill disabled">Booking unavailable</span>
                                            @endif
                                        @elseif (auth()->user()->account_type === 'individual')
                                            <a href="{{ route('bookings.create', $service) }}" class="btn btn-teal flex-fill">Book</a>
                                        @else
                                            <span class="btn btn-teal flex-fill disabled">Individual accounts book</span>
                                        @endif
                                    @else
                                        <a href="{{ route('login') }}" class="btn btn-teal flex-fill">Sign in to book</a>
                                    @endauth
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
