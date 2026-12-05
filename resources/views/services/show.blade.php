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

    // The first image is the cover.
    // ServiceController@show() loads 'images' with with(...); the images() relationship in
    // app/Models/Service.php sorts by sort_order, and store() saves the first uploaded file with
    // sort_order 0 - so first() is the cover image. If there are no images, $cover is null.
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
                    {{-- BIG COVER PHOTO.
                         $cover->url() (app/Models/ServiceImage.php) turns the saved path "services/<uuid>.png"
                         into the web address /storage/services/<uuid>.png (needs storage:link).
                         id="coverImage" lets the gallery script below find this <img> and change its src
                         when a thumbnail is clicked. object-fit: cover (in .sc-cover img) crops instead of stretching. --}}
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

                    {{-- THUMBNAIL GALLERY.
                         Only shown when there is MORE than one image (with one image there is nothing to switch to).
                         Each thumbnail is a <button> (not a plain <img>) so it can be reached with the Tab key and
                         pressed with Enter/Space - better for keyboard and screen-reader users.
                           type="button"   -> it is not a form submit button, it only runs our script.
                           js-thumb        -> the class the script uses to find all thumbnails.
                           active          -> teal border on the image currently shown; the first one starts active.
                           data-src="..."  -> stores the full image address on the button; the script reads it with
                                              thumb.dataset.src and puts it into the big cover <img>.
                           aria-label      -> what a screen reader says, e.g. "Show image 2 of 4".
                           $loop->iteration counts 1, 2, 3...; $loop->count is the total. --}}
                    @if ($service->images->count() > 1)
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            @foreach ($service->images as $image)
                                <button type="button" class="sc-thumb js-thumb {{ $loop->first ? 'active' : '' }}"
                                        data-src="{{ $image->url() }}"
                                        aria-label="Show image {{ $loop->iteration }} of {{ $loop->count }}"
                                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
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

            {{-- --- Reviews (display only: the form to write a review comes in a later step) --- --}}
            @php
                // $service->reviews was eager loaded in ServiceController@show with ONLY the visible reviews,
                // newest first, and each review's reviewer too (with 'reviews.reviewer').
                // So everything below works on data already in memory: no extra database queries.
                $reviews = $service->reviews;
                $reviewCount = $reviews->count(); // how many visible reviews
                // average of the rating column, rounded to 1 decimal; 0 when there are no reviews
                $averageRating = $reviewCount > 0 ? round($reviews->avg('rating'), 1) : 0;
            @endphp
            <div class="card sc-panel">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-navy mb-3">Reviews</h2>

                    @if ($reviewCount > 0)
                        {{-- SUMMARY: average number, stars and count. flex-wrap stacks them on small phones. --}}
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
                            <span class="display-6 fw-bold text-navy">{{ number_format($averageRating, 1) }}</span>
                            @include('services.partials.stars', ['rating' => $averageRating, 'size' => '1.25rem'])
                            {{-- Str::plural picks "review" or "reviews" depending on the number --}}
                            <span class="text-muted">{{ $reviewCount }} {{ \Illuminate\Support\Str::plural('review', $reviewCount) }}</span>
                        </div>

                        {{-- LIST: list-unstyled removes bullets; each review is a block with a divider line --}}
                        <ul class="list-unstyled mb-0">
                            @foreach ($reviews as $review)
                                {{-- border-top on every review except the first ($loop->first) --}}
                                <li class="{{ $loop->first ? '' : 'border-top pt-3 mt-3' }}">
                                    {{-- name + date on one row; on a narrow phone the date wraps under the name --}}
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                                        {{-- {{ }} HTML-escapes the name, so <script> typed by a user is shown as text, not run.
                                             ?-> (nullsafe) and ?? stop an error if the reviewer account was deleted. --}}
                                        <span class="fw-semibold text-navy">{{ $review->reviewer?->name ?? 'Former user' }}</span>
                                        {{-- created_at is a Carbon date; format() prints e.g. "05 Dec 2026" --}}
                                        <span class="small text-muted">{{ $review->created_at->format('d M Y') }}</span>
                                    </div>

                                    {{-- this review's own star rating (1 to 5) --}}
                                    <div class="mb-2">
                                        @include('services.partials.stars', ['rating' => $review->rating])
                                    </div>

                                    {{-- the comment may be empty (optional), so only print it when it exists.
                                         {{ }} escapes it; nl2br(e(...)) would keep line breaks, but we use
                                         white-space: pre-line instead so we never output raw HTML.
                                         text-break stops very long words from overflowing on mobile. --}}
                                    @if ($review->comment)
                                        <p class="mb-0 text-break" style="white-space: pre-line">{{ $review->comment }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        {{-- EMPTY STATE: no visible reviews. No average is shown, as asked. --}}
                        <div class="text-center py-4">
                            <div class="sc-empty-icon mb-3"><i class="bi bi-chat-square-heart"></i></div>
                            <h3 class="h6 fw-bold text-navy">No reviews yet</h3>
                            <p class="text-muted small mb-0">Reviews from customers will show up here once they have used this service.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ===== RIGHT COLUMN: price, actions, provider ===== --}}
        <div class="col-lg-4">
            <div class="sc-sticky">

                {{-- --- OWNER-ONLY BOX: "Edit service" button ---
                     $isOwner comes from ServiceController@show(): it is true only when the service's user_id
                     equals the current user's id (from the same temporary helper the create form uses).
                     Everyone else never sees this box.
                     IMPORTANT: hiding the button is only for a tidy page. It is NOT the security. If someone
                     types /services/{id}/edit by hand, ServiceController@edit() checks ownership again on the
                     server and answers 403 Forbidden. --}}
                @if ($isOwner)
                    <div class="card sc-panel mb-4 border-start border-4" style="border-color: var(--sc-teal) !important;">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="bi bi-person-check-fill text-teal"></i>
                                <span class="fw-semibold text-navy">This is your service</span>
                            </div>

                            {{-- Not active = hidden from customers. Only the owner can open this page in that case
                                 (show() gives everyone else a 404), so we explain why it looks "live" to them. --}}
                            @if ($service->status !== 'active')
                                <p class="small text-muted mb-3">
                                    It is <strong>{{ $service->status }}</strong>, so customers cannot see it.
                                    Only you can see this preview.
                                </p>
                            @endif

                            <div class="d-grid gap-2">
                                {{-- route('services.edit', $service->id) -> /services/7/edit (GET), which runs
                                     ServiceController@edit and shows the pre-filled edit form --}}
                                <a href="{{ route('services.edit', $service->id) }}" class="btn btn-teal">
                                    <i class="bi bi-pencil-square me-1"></i> Edit service
                                </a>
                                {{-- quick way back to the list of all your services --}}
                                <a href="{{ route('my-services.index') }}" class="btn btn-outline-teal btn-sm">
                                    <i class="bi bi-grid me-1"></i> My services
                                </a>
                            </div>
                        </div>
                    </div>
                @endif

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

{{-- ===== GALLERY SCRIPT: clicking a thumbnail shows that image as the big cover =====
     This only changes what is DISPLAYED in the browser; it does not talk to the server.
     All the image addresses were already put into the page by Blade (in data-src). --}}
@push('scripts')
<script>
    // the big cover <img>; null when the service has no photos (then the icon placeholder is shown instead)
    const coverImage = document.getElementById('coverImage');

    // every thumbnail button (none exist when there are 0 or 1 images, so the loop below simply does nothing)
    const thumbs = document.querySelectorAll('.js-thumb');

    // only set up the clicks if there IS a cover image to change
    if (coverImage) {
        // go through each thumbnail button one by one
        thumbs.forEach(function (thumb) {
            // run this function every time this thumbnail is clicked (or pressed with Enter/Space)
            thumb.addEventListener('click', function () {
                // swap the big image: read the address stored in data-src and give it to the cover <img>
                coverImage.src = thumb.dataset.src;

                // remove the highlight from ALL thumbnails...
                thumbs.forEach(function (t) {
                    t.classList.remove('active');
                    t.setAttribute('aria-pressed', 'false'); // tell screen readers it is no longer selected
                });

                // ...then highlight only the one that was clicked
                thumb.classList.add('active');
                thumb.setAttribute('aria-pressed', 'true');
            });
        });
    }
</script>
@endpush
