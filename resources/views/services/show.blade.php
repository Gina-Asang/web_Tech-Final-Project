{{-- use the temporary services layout (same look as Browse Services) --}}
@extends('layouts.services')

{{-- browser tab title, e.g. "Home Plumbing Repairs | SkillConnect" --}}
@section('title', $service->title . ' | SkillConnect')

{{-- extra styles only this page needs (colours come from the layout's brand variables) --}}
@push('styles')
<style>
    /* thin navy strip at the top, like a smaller hero */
    .sc-detail-hero {
        background: linear-gradient(135deg, var(--sc-navy) 0%, var(--sc-navy-2) 60%, var(--sc-teal) 140%);
        padding: 1.25rem 0 4.5rem;
    }
    .sc-back { color: rgba(255,255,255,.85); text-decoration: none; font-weight: 500; }
    .sc-back:hover { color: #fff; }

    /* white cards that overlap the hero, same style as the service cards */
    .sc-panel {
        border: 0;
        border-radius: var(--sc-radius);
        box-shadow: var(--sc-shadow);
        animation: sc-slide-up .5s ease both;
    }
    .sc-detail-top { margin-top: -3.5rem; }

    /* big cover: a photo, or the category icon placeholder */
    .sc-cover {
        height: 340px;
        border-radius: var(--sc-radius) var(--sc-radius) 0 0;
        overflow: hidden;
    }
    .sc-cover img { width: 100%; height: 100%; object-fit: cover; }
    .sc-cover.sc-card-banner { font-size: 6rem; } /* bigger icon than on the small cards */
    @media (max-width: 767.98px) { .sc-cover { height: 220px; } }

    /* small gallery thumbnails under the cover */
    .sc-thumb {
        width: 76px;
        height: 76px;
        padding: 0;
        border: 2px solid transparent;
        border-radius: .65rem;
        overflow: hidden;
        background: none;
        transition: border-color .2s ease, transform .2s ease;
    }
    .sc-thumb img { width: 100%; height: 100%; object-fit: cover; }
    .sc-thumb:hover { transform: translateY(-2px); }
    .sc-thumb.active { border-color: var(--sc-teal); }

    .sc-avatar-lg { width: 56px; height: 56px; font-size: 1.1rem; }
    .sc-price-lg { font-size: 1.75rem; }

    /* little icon + label rows (location, availability) */
    .sc-fact-icon {
        width: 40px;
        height: 40px;
        border-radius: .75rem;
        background: var(--sc-teal-light);
        color: var(--sc-teal);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    @media (min-width: 992px) {
        .sc-sticky { position: sticky; top: 1.5rem; } /* booking card stays in view on desktop */
    }
</style>
@endpush

@section('content')

@php
    // provider initials, e.g. "Akosua Mensah" -> "AM" (same as the cards)
    $initials = collect(explode(' ', $service->provider->name))
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->join('');

    // "formal" categories get the navy banner, "informal" the light teal one (same as the cards)
    $bannerClass = $service->category->type === 'formal' ? 'formal' : 'informal';

    // the first image is the cover (images are already sorted by sort_order)
    $cover = $service->images->first();
@endphp

{{-- ===== TOP STRIP WITH BACK LINK ===== --}}
<section class="sc-detail-hero">
    <div class="container">
        @php
            // if the user came from Browse Services, go back to it with their filters; otherwise plain /services
            $previous = url()->previous();
            $backUrl = parse_url($previous, PHP_URL_PATH) === parse_url(route('services.index'), PHP_URL_PATH)
                ? $previous
                : route('services.index');
        @endphp
        <a href="{{ $backUrl }}" class="sc-back">
            <i class="bi bi-arrow-left me-1"></i> Back to Browse Services
        </a>
    </div>
</section>

<div class="container pb-5">
    <div class="row g-4 sc-detail-top">

        {{-- ===== LEFT COLUMN: images, title, description, reviews ===== --}}
        <div class="col-lg-8">

            {{-- --- Cover image + gallery + title --- --}}
            <div class="card sc-panel mb-4">

                @if ($cover)
                    {{-- cover photo --}}
                    <div class="sc-cover">
                        <img src="{{ $cover->url() }}" alt="{{ $service->title }}" id="coverImage">
                    </div>
                @else
                    {{-- no photos: same category icon placeholder as the cards --}}
                    <div class="sc-cover sc-card-banner {{ $bannerClass }}">
                        <i class="bi {{ $service->category->icon() }}"></i>
                    </div>
                @endif

                <div class="card-body p-4">

                    {{-- gallery: only when there is more than one image; clicking a thumbnail changes the cover --}}
                    @if ($service->images->count() > 1)
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            @foreach ($service->images as $image)
                                <button type="button" class="sc-thumb js-thumb {{ $loop->first ? 'active' : '' }}"
                                        data-src="{{ $image->url() }}"
                                        aria-label="Show image {{ $loop->iteration }}">
                                    <img src="{{ $image->url() }}" alt="" loading="lazy">
                                </button>
                            @endforeach
                        </div>
                    @endif

                    {{-- category badge (links to Browse Services filtered by this category) --}}
                    <a href="{{ route('services.index', ['category_id' => $service->category->id]) }}"
                       class="badge sc-badge text-decoration-none mb-2">
                        <i class="bi {{ $service->category->icon() }} me-1"></i>{{ $service->category->name }}
                    </a>

                    {{-- title --}}
                    <h1 class="h3 fw-bold text-navy mb-0">{{ $service->title }}</h1>
                </div>
            </div>

            {{-- --- About this service --- --}}
            <div class="card sc-panel mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-navy mb-3">About this service</h2>

                    {{-- description: e() escapes the text, nl2br keeps the provider's line breaks --}}
                    <p class="mb-4" style="line-height: 1.7;">{!! nl2br(e($service->description)) !!}</p>

                    <div class="row g-3">
                        {{-- service area --}}
                        <div class="col-sm-6 d-flex gap-3">
                            <span class="sc-fact-icon"><i class="bi bi-geo-alt-fill"></i></span>
                            <div>
                                <div class="small text-muted">Service area</div>
                                <div class="fw-semibold text-navy">{{ $service->location }}</div>
                            </div>
                        </div>

                        {{-- availability (only if the provider filled it in) --}}
                        @if ($service->availability)
                            <div class="col-sm-6 d-flex gap-3">
                                <span class="sc-fact-icon"><i class="bi bi-clock-fill"></i></span>
                                <div>
                                    <div class="small text-muted">Availability</div>
                                    <div class="fw-semibold text-navy">{{ $service->availability }}</div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- --- Reviews (empty for now, reviews are not built yet) --- --}}
            <div class="card sc-panel">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-navy mb-3">Reviews</h2>

                    <div class="text-center py-4">
                        <div class="sc-empty-icon mb-3"><i class="bi bi-chat-square-heart"></i></div>
                        <h3 class="h6 fw-bold text-navy">No reviews yet</h3>
                        <p class="text-muted small mb-0">Reviews from customers will show up here.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== RIGHT COLUMN: price, actions, provider ===== --}}
        <div class="col-lg-4">
            <div class="sc-sticky">

                {{-- --- Price + action buttons --- --}}
                <div class="card sc-panel mb-4">
                    <div class="card-body p-4">
                        <div class="small text-muted mb-1">Price</div>

                        {{-- formattedPrice() turns price_type + price into text, e.g. "From GH₵250" or "Negotiable" --}}
                        <p class="sc-price sc-price-lg mb-4">{{ $service->formattedPrice() }}</p>

                        {{-- buttons are disabled until sign-in and requests are built --}}
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-teal btn-lg" disabled>
                                <i class="bi bi-send me-1"></i> Request Service
                            </button>
                            <button type="button" class="btn btn-outline-teal" disabled>
                                <i class="bi bi-chat-dots me-1"></i> Message Provider
                            </button>
                        </div>

                        <p class="small text-muted text-center mt-3 mb-0">
                            <i class="bi bi-lock me-1"></i> Sign in to request this service
                        </p>
                    </div>
                </div>

                {{-- --- Provider card (only public info: no phone number or email) --- --}}
                <div class="card sc-panel">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold text-navy mb-3">About the provider</h2>

                        <div class="d-flex align-items-center gap-3">
                            <span class="sc-avatar sc-avatar-lg">{{ $initials }}</span>
                            <div>
                                <div class="fw-semibold text-navy">{{ $service->provider->name }}</div>
                                {{-- users have no location of their own yet, so we show where this service is offered --}}
                                <div class="small text-muted">
                                    <i class="bi bi-geo-alt-fill text-teal me-1"></i>{{ $service->location }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== RELATED SERVICES (up to 3 in the same category) ===== --}}
    @if ($relatedServices->isNotEmpty())
        <section class="mt-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold text-navy mb-0">Related services</h2>
                <a href="{{ route('services.index', ['category_id' => $service->category->id]) }}"
                   class="small text-teal text-decoration-none fw-semibold">
                    See all in {{ $service->category->name }} <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            {{-- same cards as Browse Services --}}
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
                @foreach ($relatedServices as $related)
                    @include('services.partials.card', ['service' => $related, 'index' => $loop->index])
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection

{{-- gallery script: clicking a thumbnail shows that image as the cover --}}
@push('scripts')
<script>
    document.querySelectorAll('.js-thumb').forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            document.getElementById('coverImage').src = thumb.dataset.src; // swap the big image
            document.querySelectorAll('.js-thumb').forEach(t => t.classList.remove('active'));
            thumb.classList.add('active'); // highlight the chosen thumbnail
        });
    });
</script>
@endpush
