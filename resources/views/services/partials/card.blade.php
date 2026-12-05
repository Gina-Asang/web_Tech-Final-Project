{{-- One service card (used on Browse Services and in "Related services" on the details page).
     Needs: $service (with provider and category loaded). Optional: $index for the staggered animation. --}}
@php
    // provider initials, e.g. "Akosua Mensah" -> "AM"
    $initials = collect(explode(' ', $service->provider->name))
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->join('');

    // The cover image = the FIRST image of this service.
    // $service->images is the hasMany relationship from app/Models/Service.php, which is sorted by
    // sort_order, and store() gives the first uploaded file sort_order 0 - so first() is always the cover.
    // The controllers load 'images' with with(...), so this does NOT run a new database query per card.
    // If the service has no images, first() returns null and we fall back to the category icon below.
    $cover = $service->images->first();

    // REVIEWS: the controllers eager load ONLY the visible reviews into $service->reviews
    // (with(['reviews' => fn ... visible()]) in ServiceController), so this is a Collection already in
    // memory and does NOT run a database query per card.
    // count() = how many reviews; avg('rating') = the mean of the rating column (null when there are none).
    // round(..., 1) keeps one decimal, e.g. 4.3. number_format(..., 1) below makes 4 show as "4.0".
    $reviewCount = $service->reviews->count();
    $averageRating = $reviewCount > 0 ? round($service->reviews->avg('rating'), 1) : 0;
    $providerPhoto = $service->provider->individualProfile?->photoUrl();
@endphp

<div class="col">
    {{-- --i sets the animation delay so cards appear one after another --}}
    <div class="card sc-card h-100" style="--i: {{ $index ?? 0 }}">

        @if ($cover)
            {{-- COVER PHOTO: the service has at least one image.
                 sc-card-banner keeps the same 120px height as the icon banner, so cards with and without
                 photos line up. sc-card-cover (in layouts/services.blade.php) makes the photo fill the box.
                 $cover->url() (app/Models/ServiceImage.php) turns the saved path "services/<uuid>.png" into
                 the web address /storage/services/<uuid>.png - that address only works after storage:link.
                 alt = the title, so screen readers can describe the picture.
                 loading="lazy" = the browser only downloads the photo when the card scrolls into view. --}}
            <div class="sc-card-banner sc-card-cover">
                <img src="{{ $cover->url() }}" alt="{{ $service->title }}" loading="lazy">
            </div>
        @else
            {{-- NO PHOTOS: coloured top banner with the category icon (the original placeholder) --}}
            <div class="sc-card-banner {{ $service->category->type === 'formal' ? 'formal' : 'informal' }}">
                <x-category-icon :category="$service->category" :size="42" />
            </div>
        @endif

        <div class="card-body d-flex flex-column p-4">

            {{-- category badge --}}
            <span class="badge sc-badge align-self-start mb-2 d-inline-flex align-items-center gap-1">
                <x-category-icon :category="$service->category" :size="16" />
                {{ $service->category->name }}
            </span>

            {{-- title --}}
            <h3 class="h6 fw-bold text-navy mb-3">{{ $service->title }}</h3>

            {{-- provider with initials avatar --}}
            <div class="d-flex align-items-center gap-2 mb-2">
                @if ($providerPhoto)
                    <img class="sc-avatar" src="{{ $providerPhoto }}" alt="" loading="lazy">
                @else
                    <span class="sc-avatar">{{ $initials }}</span>
                @endif
                <a class="small fw-medium text-navy text-decoration-none"
                   href="{{ route('providers.show', $service->provider) }}">
                    {{ $service->provider->name }}
                </a>
            </div>

            <p class="small text-muted mb-2">{{ \Illuminate\Support\Str::limit($service->description, 105) }}</p>

            {{-- location --}}
            <p class="small text-muted mb-3">
                <i class="bi bi-geo-alt-fill text-teal me-1"></i>{{ $service->location }}
            </p>

            {{-- price, shown differently for each price type --}}
            <p class="sc-price mt-auto mb-3">
                @switch($service->price_type)
                    @case('negotiable')
                        Negotiable
                        @break
                    @case('starting_from')
                        <span class="small fw-normal text-muted">From</span> GH₵{{ number_format($service->price, 2) }}
                        @break
                    @case('hourly')
                        GH₵{{ number_format($service->price, 2) }} <span class="small fw-normal text-muted">/ hour</span>
                        @break
                    @default
                        GH₵{{ number_format($service->price, 2) }} {{-- fixed price --}}
                @endswitch
            </p>

            {{-- RATING: only shown when the service has at least one visible review.
                 With no reviews nothing is printed, so there is no "0.0" and no empty stars.
                 flex-wrap lets it drop under the price on narrow phone screens. --}}
            @if ($reviewCount > 0)
                <div class="d-flex flex-wrap align-items-center gap-1 small mb-3">
                    {{-- the 5 stars (shared partial); font-size .85rem keeps them small on a card --}}
                    @include('services.partials.stars', ['rating' => $averageRating, 'size' => '.85rem'])
                    {{-- the number, e.g. "4.3" --}}
                    <span class="fw-semibold text-navy">{{ number_format($averageRating, 1) }}</span>
                    {{-- the count, e.g. "(12)"; plain text, no user input, escaped by {{ }} anyway --}}
                    <span class="text-muted">({{ $reviewCount }})</span>
                </div>
            @endif

            {{-- details button: opens this service's details page --}}
            <a href="{{ route('services.show', $service->id) }}" class="btn btn-teal w-100">
                View details <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
</div>
