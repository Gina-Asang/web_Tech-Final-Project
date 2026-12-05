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

    /* ---- Review form star picker ----
       The radios are visually hidden but stay focusable (keyboard + screen reader friendly).
       Stars are written 5..1 in the HTML and shown with row-reverse, so the CSS "~" sibling selector
       can light up the chosen star AND all lower ones. Big tap targets (2.75rem) for phones. */
    /* the box that holds the 5 stars */
    .sc-star-input {
        display: inline-flex;          /* only as wide as its content, with the stars side by side */
        flex-direction: row-reverse;   /* show the stars in reverse order: the HTML has 5..1, the screen shows 1..5 */
        gap: .15rem;                   /* a tiny space between the stars */
    }
    /* the radio buttons: hidden from view but still reachable with the keyboard and screen readers */
    .sc-star-input input {
        position: absolute;            /* take it out of the normal layout so it takes no space */
        opacity: 0;                    /* fully see-through, so nobody sees the round button */
        width: 1px;                    /* shrink it to almost nothing */
        height: 1px;                   /* shrink it to almost nothing */
    }
    /* each star (the label of a radio button) */
    .sc-star-input label {
        font-size: 2rem;               /* big star icon */
        line-height: 1;                /* no extra space above and below the icon */
        color: #cbd5e1;                /* light grey = an unselected star */
        cursor: pointer;               /* show the pointing hand on desktop */
        min-width: 2.75rem;            /* at least about 44px wide: easy to tap with a finger */
        min-height: 2.75rem;           /* at least about 44px tall: easy to tap with a finger */
        display: flex;                 /* lets us centre the icon inside the label */
        align-items: center;           /* centre the icon up and down */
        justify-content: center;       /* centre the icon left and right */
    }
    /* colour a star gold when the mouse is over it, or over a star after it in the HTML (= the lower stars on screen),
       or when the radio before it is chosen. "~" means "any later sibling", and the row is reversed, so this lights the star AND all lower ones. */
    .sc-star-input label:hover, .sc-star-input label:hover ~ label,
    .sc-star-input input:checked ~ label { color: #f5a524; }   /* gold */
    /* when the radio is reached with the Tab key, draw an outline around its star so keyboard users can see where they are */
    .sc-star-input input:focus-visible + label { outline: 2px solid var(--sc-teal); border-radius: .5rem; }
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
            // CHANGED: the old first branch sent Service Providers to My services. It was removed, because every
            // individual (providers included) can browse now, so everyone gets the same "go back to Browse" rule below.
            // parse_url(..., PHP_URL_PATH) takes only the path part (e.g. /services) of a web address.
            // If the page they came from was Browse services, go back to that exact address (keeps their filters);
            // otherwise go to the plain Browse services page.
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
                        <x-category-icon :category="$service->category" :size="52" />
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

                    {{-- category badge: a clickable link to Browse services filtered by this category.
                         CHANGED: this used to sit inside an "if the viewer is NOT a Service Provider" check, and
                         providers got a plain, non-clickable badge instead. That check and the plain badge were
                         removed, so every viewer (Service Providers included) gets the same clickable badge.
                         route('services.index', [...]) builds /services?category_id=N; $service->category->id is the category's number.
                         class "badge sc-badge" = the small coloured label style; text-decoration-none removes the underline; mb-2 adds a small gap below.
                         <x-category-icon> draws the category's icon (size 16, me-1 = small gap to its right) and then the category name follows. --}}
                    <a href="{{ route('services.index', ['category_id' => $service->category->id]) }}"
                       class="badge sc-badge text-decoration-none mb-2">
                        <x-category-icon :category="$service->category" :size="16" class="me-1" />{{ $service->category->name }}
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
                        @if ($service->formattedAvailability())
                            <div class="col-sm-6 d-flex gap-3">
                                <span class="sc-fact-icon"><i class="bi bi-clock-fill"></i></span>
                                <div>
                                    <div class="small text-muted">Availability</div>
                                    <div class="fw-semibold text-navy">{{ $service->formattedAvailability() }}</div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- --- Reviews: list + the review form (or a note explaining why there is no form) --- --}}
            @php
                // $service->reviews was eager loaded in ServiceController@show with ONLY the visible reviews,
                // newest first, and each review's reviewer too (with 'reviews.reviewer').
                // So everything below works on data already in memory: no extra database queries.
                // take the list of reviews that the controller already loaded onto the service (only the visible ones, newest first)
                $reviews = $service->reviews;
                // count how many reviews are in that list (->count() works on a Laravel collection)
                $reviewCount = $reviews->count(); // how many visible reviews
                // average of the rating column, rounded to 1 decimal; 0 when there are no reviews
                // ternary (condition ? A : B): with at least one review, take the average of the 'rating' column and round it to 1 decimal; with none, use 0 so we never divide by nothing
                $averageRating = $reviewCount > 0 ? round($reviews->avg('rating'), 1) : 0;
            @endphp {{-- end of the PHP block --}}
            {{-- id="reviews" is the anchor: the controller redirects to /services/7#reviews so the page scrolls here.
                 scroll-margin-top keeps it from hiding under a sticky header. --}}
            {{-- THE REVIEWS CARD. What each attribute does:
                   class="card sc-panel" -> card = Bootstrap's white box with rounded corners; sc-panel = this site's own panel style (soft shadow).
                   id="reviews"          -> a name for this spot on the page. A web address ending in #reviews scrolls straight here.
                   style="scroll-margin-top: 1rem;" -> when the browser scrolls here it leaves 1rem of space above, so the card is not stuck against the top edge. --}}
            <div class="card sc-panel" id="reviews" style="scroll-margin-top: 1rem;">
                {{-- the inside of the card: card-body = Bootstrap's padded content area; p-4 = extra padding (1.5rem) on every side. --}}
                <div class="card-body p-4">
                    {{-- the section title: h5 = heading size 5 look; fw-bold = bold; text-navy = the site's dark blue; mb-3 = a gap below. It is an h2 tag so the page outline is correct for screen readers. --}}
                    <h2 class="h5 fw-bold text-navy mb-3">Reviews</h2>

                    {{-- If there is at least one visible review, show the summary and the list. The else part further down shows the 'No reviews yet' message instead. --}}
                    @if ($reviewCount > 0)
                        {{-- SUMMARY: average number, stars and count. flex-wrap stacks them on small phones. --}}
                        {{-- d-flex = lay the items out in one row; flex-wrap = let them drop to the next line on a narrow phone; align-items-center = line them up vertically in the middle; gap-2 = small space between them; mb-4 = bigger gap below. --}}
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
                            {{-- the average rating as a big number: display-6 = large display text; fw-bold = bold; text-navy = dark blue. number_format(x, 1) always prints one decimal, so 4 shows as 4.0. --}}
                            <span class="display-6 fw-bold text-navy">{{ number_format($averageRating, 1) }}</span>
                            {{-- draw the stars: include loads the stars partial (services/partials/stars.blade.php) and gives it $rating (the average) and $size (1.25rem, a bit bigger than normal). --}}
                            @include('services.partials.stars', ['rating' => $averageRating, 'size' => '1.25rem'])
                            {{-- Str::plural picks "review" or "reviews" depending on the number --}}
                            {{-- the count text, e.g. '3 reviews': text-muted = grey text. Str::plural turns 'review' into 'reviews' when the number is not 1. --}}
                            <span class="text-muted">{{ $reviewCount }} {{ \Illuminate\Support\Str::plural('review', $reviewCount) }}</span>
                        </div> {{-- end of the <div> (d-flex flex-wrap align-items-center gap-2 mb…) --}}

                        {{-- LIST: list-unstyled removes bullets; each review is a block with a divider line --}}
                        {{-- ul = a list; list-unstyled = removes the bullet points; mb-0 = no space below. --}}
                        <ul class="list-unstyled mb-0">
                            {{-- repeat the block below once for every review; $review is the review being drawn now. Blade also gives us $loop, which knows the position in the list. --}}
                            @foreach ($reviews as $review)
                                {{-- border-top on every review except the first ($loop->first) --}}
                                {{-- li = one list item per review. $loop->first is true only for the first review: it gets no extra classes, every other one gets border-top (a divider line above), pt-3 (space inside, above) and mt-3 (space outside, above). --}}
                                <li class="{{ $loop->first ? '' : 'border-top pt-3 mt-3' }}">
                                    {{-- name + date on one row; on a narrow phone the date wraps under the name --}}
                                    {{-- one row with the name on the left and the date on the right: d-flex = row layout; flex-wrap = wrap under each other on a narrow phone; justify-content-between = push the two items to opposite ends; align-items-center = middle line-up; gap-1 = tiny space; mb-1 = tiny gap below. --}}
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                                        {{-- {{ }} HTML-escapes the name, so <script> typed by a user is shown as text, not run.
                                             ?-> (nullsafe) and ?? stop an error if the reviewer account was deleted. --}}
                                        {{-- the reviewer's name: fw-semibold = semi-bold; text-navy = dark blue. If the account was deleted, the ?-> and ?? make it print 'Former user' instead of crashing. --}}
                                        <span class="fw-semibold text-navy">{{ $review->reviewer?->name ?? 'Former user' }}</span>
                                        {{-- created_at is a Carbon date; format() prints e.g. "05 Dec 2026" --}}
                                        {{-- the date: small = smaller text; text-muted = grey. created_at is a date object and format('d M Y') prints it like 05 Dec 2026. --}}
                                        <span class="small text-muted">{{ $review->created_at->format('d M Y') }}</span>
                                    </div> {{-- end of the <div> (d-flex flex-wrap justify-content-between ali…) --}}

                                    {{-- this review's own star rating (1 to 5) --}}
                                    {{-- a box around this review's stars; mb-2 = a small gap below it. --}}
                                    <div class="mb-2">
                                        {{-- draw this review's stars, using its own rating and the default size. --}}
                                        @include('services.partials.stars', ['rating' => $review->rating])
                                    </div> {{-- end of the <div> (mb-2) --}}

                                    {{-- the comment may be empty (optional), so only print it when it exists.
                                         {{ }} escapes it; nl2br(e(...)) would keep line breaks, but we use
                                         white-space: pre-line instead so we never output raw HTML.
                                         text-break stops very long words from overflowing on mobile. --}}
                                    {{-- only draw the comment when it is not empty. --}}
                                    @if ($review->comment)
                                        {{-- p = a paragraph; mb-0 = no space below; text-break = a very long word is broken so it cannot push the page wider on a phone; white-space: pre-line = keep the line breaks the writer typed. The comment is printed with double braces, which HTML-escape it. --}}
                                        <p class="mb-0 text-break" style="white-space: pre-line">{{ $review->comment }}</p>
                                    @endif {{-- end of the if block: ($review->comment) --}}
                                </li> {{-- end of the <li> ({{ $loop->first ? '' : 'border-top pt-3 mt-3…) --}}
                            @endforeach {{-- end of the foreach block: ($reviews as $review) --}}
                        </ul> {{-- end of the <ul> (list-unstyled mb-0) --}}
                    {{-- otherwise: there are no visible reviews, so show the empty message. --}}
                    {{-- otherwise: signed in but not allowed for another reason, e.g. the service is not active --}}
                    @else
                        {{-- EMPTY STATE: no visible reviews. No average is shown, as asked. --}}
                        {{-- text-center = centre the text; py-4 = space above and below inside the box. --}}
                        <div class="text-center py-4">
                            {{-- a round icon holder: sc-empty-icon = this page's own style (see the CSS at the top); mb-3 = gap below. bi-chat-square-heart = a speech bubble with a heart from Bootstrap Icons. --}}
                            <div class="sc-empty-icon mb-3"><i class="bi bi-chat-square-heart"></i></div>
                            {{-- the empty-state title: h6 = small heading look; fw-bold = bold; text-navy = dark blue. --}}
                            <h3 class="h6 fw-bold text-navy">No reviews yet</h3>
                            {{-- the empty-state hint: text-muted = grey; small = smaller text; mb-0 = no space below. --}}
                            <p class="text-muted small mb-0">Reviews from customers will show up here once they have used this service.</p>
                        </div> {{-- end of the <div> (text-center py-4) --}}
                    @endif {{-- end of the if block: ($reviewCount > 0) --}}

                    {{-- ===== WRITE A REVIEW: exactly one of four things is shown ===== --}}
                    {{-- Auth::user() = the signed-in User or null for a guest.
                         Review::userHasReviewed() / userCanReview() are the SAME methods the controller uses,
                         so the page and the server always agree. The server re-checks on submit anyway. --}}
                    @php
                        // the signed-in User, or null when nobody is signed in (a guest)
                        $currentUser = \Illuminate\Support\Facades\Auth::user();
                        // true when this user already wrote a review for this service (the same method the controller uses)
                        $alreadyReviewed = \App\Models\Review::userHasReviewed($currentUser, $service);
                    @endphp {{-- end of the PHP block --}}
                    {{-- a box that starts the 'write a review' area: border-top = a divider line above; pt-4 = space inside, above; mt-4 = space outside, above. --}}
                    <div class="border-top pt-4 mt-4">
                        {{-- the small title: h6 = small heading look; fw-bold = bold; text-navy = dark blue; mb-3 = gap below. --}}
                        <h3 class="h6 fw-bold text-navy mb-3">Leave a review</h3>

                        {{-- FOUR-WAY CHOICE, only one part is shown: (1) not signed in -> a login link, (2) the owner -> a note, (3) already reviewed -> a note, (4) allowed -> the form. Anything else -> a general note. --}}
                        @if (! $currentUser)
                            {{-- GUEST: link to login. route('login') = /login (Person 1's route) --}}
                            {{-- mb-0 = no space below the paragraph. --}}
                            <p class="mb-0">
                                {{-- a link to the login page: route('login') builds the address from the route name; fw-semibold = semi-bold; text-teal = the site's teal colour. --}}
                                <a href="{{ route('login') }}" class="fw-semibold text-teal">Sign in to leave a review</a>
                            </p> {{-- end of the <p> (mb-0) --}}
                        {{-- otherwise, if the viewer owns this service --}}
                        @elseif ($isOwner)
                            {{-- OWNER: $isOwner comes from ServiceController@show() --}}
                            {{-- small grey note: text-muted = grey; small = smaller text; mb-0 = no space below. --}}
                            <p class="text-muted small mb-0">You can't review your own service.</p>
                        {{-- otherwise, if this user has already reviewed this service --}}
                        @elseif ($alreadyReviewed)
                            {{-- ALREADY REVIEWED --}}
                            {{-- small grey note (same classes as above). --}}
                            <p class="text-muted small mb-0">You've already reviewed this service.</p>
                        {{-- otherwise, if the model's rule says this user may review: show the form --}}
                        @elseif (\App\Models\Review::userCanReview($currentUser, $service))
                            {{-- THE FORM. method POST + action = the reviews.store route (/services/7/reviews).
                                 novalidate is NOT used, so the browser also does basic checks; the server is the real check. --}}
                            {{-- THE FORM. What each attribute does:
                                   method="POST" -> the form SENDS data (saves a review), so it must use POST, never GET.
                                   action="..."  -> where the data goes: route('reviews.store', id) builds the address /services/{id}/reviews from the route name. --}}
                            <form method="POST" action="{{ route('reviews.store', $service->id) }}">
                                @csrf {{-- hidden CSRF token: Laravel rejects the POST (419) without it --}}

                                {{-- STAR RATING: a fieldset + legend groups the radios for screen readers.
                                     5 radios named "rating"; only one can be chosen. Each radio has a <label for="...">
                                     with a star and visually-hidden text ("3 stars"), so it is accessible.
                                     Written 5 -> 1 because the CSS shows them reversed (see .sc-star-input). --}}
                                {{-- fieldset = groups related form controls (the five stars) so screen readers announce them as one group; mb-3 = gap below. --}}
                                <fieldset class="mb-3">
                                    {{-- legend = the group's title: form-label = Bootstrap label look; fw-semibold = semi-bold; fs-6 = normal font size; mb-1 = tiny gap below. --}}
                                    <legend class="form-label fw-semibold fs-6 mb-1">Your rating</legend>
                                    {{-- the star picker box: sc-star-input = this page's own style (see the CSS at the top: a row shown in reverse order). The error directive adds is-invalid when the rating failed validation. --}}
                                    {{-- if the rating failed validation, show its message below --}}
                                    <div class="sc-star-input @error('rating') is-invalid @enderror">
                                        {{-- count down 5, 4, 3, 2, 1 (the HTML order). The CSS shows the row reversed, so the stars look like 1 to 5 from left to right. --}}
                                        @for ($i = 5; $i >= 1; $i--)
                                            {{-- old('rating') == $i re-selects the star after a validation error --}}
                                            {{-- one radio button for the star number $i. What each attribute does:
                                                   type="radio"     -> a round choice button: only one in the same group can be chosen.
                                                   name="rating"    -> the group name; all five share it, and the server reads the chosen one as 'rating'.
                                                   id="rating-N"    -> a unique name for this radio so its label can point to it.
                                                   value="N"        -> the number sent to the server when this star is chosen (1 to 5).
                                                   the checked line -> if the page comes back after an error, old('rating') is the previous choice, so that star is selected again.
                                                   required         -> the browser will not send the form until a star is chosen. --}}
                                            <input type="radio" name="rating" id="rating-{{ $i }}" value="{{ $i }}"
                                                   {{ (int) old('rating') === $i ? 'checked' : '' }} required>
                                            {{-- the clickable star for the radio above. What each attribute does:
                                                   for="rating-N" -> links the label to the radio with that id, so clicking the star chooses it.
                                                   title="N star(s)" -> the tooltip on hover. Str::plural gives 'star' for 1 and 'stars' for the rest. --}}
                                            <label for="rating-{{ $i }}" title="{{ $i }} {{ \Illuminate\Support\Str::plural('star', $i) }}">
                                                {{-- the star picture: bi bi-star-fill = a solid star from Bootstrap Icons; aria-hidden = screen readers skip it (the hidden text below describes it). --}}
                                                <i class="bi bi-star-fill" aria-hidden="true"></i>
                                                {{-- text for screen readers only (e.g. '3 stars'): visually-hidden hides it on screen but keeps it readable by assistive tools. --}}
                                                <span class="visually-hidden">{{ $i }} {{ \Illuminate\Support\Str::plural('star', $i) }}</span>
                                            </label> {{-- end of the <label> (label) --}}
                                        @endfor {{-- end of the for block: ($i = 5; $i >= 1; $i--) --}}
                                    </div> {{-- end of the <div> (sc-star-input @error('rating') is-invalid @e…) --}}
                                    {{-- @error prints the validation message; {{ }} escapes it. d-block because the
                                         .invalid-feedback class is hidden by Bootstrap unless a sibling is .is-invalid --}}
                                    @error('rating')
                                        {{-- red message text: text-danger = red; small = smaller; mt-1 = tiny gap above; role="alert" = screen readers read it out at once. The message is printed with double braces, which escape it. --}}
                                        <div class="text-danger small mt-1" role="alert">{{ $message }}</div>
                                    @enderror {{-- end of the error block: ('rating') --}}
                                </fieldset> {{-- end of the <fieldset> (mb-3) --}}

                                {{-- COMMENT: old('comment') keeps the typed text; {{ }} escapes it (safe from <script>).
                                     maxlength matches the server rule (1000); the server still enforces it. --}}
                                {{-- a box around the comment field; mb-3 = gap below. --}}
                                <div class="mb-3">
                                    {{-- the label for the textarea: for="comment" links it to the field with id="comment"; form-label = Bootstrap label look; fw-semibold = semi-bold. --}}
                                    <label for="comment" class="form-label fw-semibold">Your comment</label>
                                    {{-- the comment box. What each attribute does:
                                           id="comment" name="comment" -> id lets the label find it; name is what the server reads as 'comment'.
                                           rows="4"        -> the box is 4 text lines tall at first.
                                           maxlength="1000" -> the browser stops typing at 1000 characters (the server enforces it too).
                                           required        -> the browser will not send the form while it is empty.
                                           class="form-control ..." -> Bootstrap input look; the error directive adds is-invalid (red border) when validation failed.
                                           placeholder     -> the grey hint text shown while the box is empty.
                                           old('comment') between the tags -> puts back what the user typed after an error; the double braces escape it. --}}
                                    <textarea id="comment" name="comment" rows="4" maxlength="1000" required
                                              {{-- if the comment failed validation, show its message below --}}
                                              class="form-control @error('comment') is-invalid @enderror"
                                              placeholder="Tell others about your experience">{{ old('comment') }}</textarea>
                                    @error('comment')
                                        {{-- Bootstrap's red error text; it is shown because the field above has is-invalid. The message is printed with double braces (escaped). --}}
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror {{-- end of the error block: ('comment') --}}
                                    {{-- form-text = small grey help text under a field. --}}
                                    <div class="form-text">Up to 1000 characters.</div>
                                </div> {{-- end of the <div> (mb-3) --}}

                                {{-- d-grid + d-sm-inline-block: full-width button on phones, normal width on larger screens --}}
                                <div class="d-grid d-sm-block">
                                    {{-- type="submit" = clicking sends the form; btn btn-teal = Bootstrap button in this site's teal colour. --}}
                                    <button type="submit" class="btn btn-teal">
                                        {{-- bi bi-send = a paper-plane icon from Bootstrap Icons; me-1 = a small gap to its right, before the text. --}}
                                        <i class="bi bi-send me-1"></i> Submit review
                                    </button> {{-- end of the <button> (btn btn-teal) --}}
                                </div> {{-- end of the <div> (d-grid d-sm-block) --}}
                            </form> {{-- end of the <form> (form) --}}
                        @else
                            {{-- signed in but not allowed for another reason (e.g. the service is not active) --}}
                            {{-- small grey note (same classes as above). --}}
                            <p class="text-muted small mb-0">You can't review this service right now.</p>
                        @endif {{-- end of the if block: (! $currentUser) --}}
                    </div> {{-- end of the <div> (border-top pt-4 mt-4) --}}
                </div> {{-- end of the <div> (card-body p-4) --}}
            </div> {{-- end of the <div> (card sc-panel) --}}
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
                            @elseif ($service->category->status === 'pending')
                                <p class="small text-muted mb-3">
                                    This category is pending review. Customers will see the service after the category is approved.
                                </p>
                            @elseif ($service->category->status !== 'active' || ! $service->category->is_active)
                                <p class="small text-muted mb-3">
                                    This category is inactive, so customers cannot see this service right now.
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

                        <div class="d-grid gap-2">
                            @auth
                                {{-- CHANGED: "! auth()->user()->offersServices()" was added to the first condition.
                                     Why: Service Providers can now open other people's listings, but booking still refuses them
                                     (BookingController returns 403). Without this check they would see a Request button that
                                     only leads to an error page. With it, the button shows only to individuals who are NOT providers
                                     and are not the owner. Providers viewing someone else's listing fall into the @else note below. --}}
                                @if (auth()->user()->account_type === 'individual' && ! auth()->user()->offersServices() && auth()->id() !== $service->user_id)
                                    <a href="{{ route('bookings.create', $service) }}" class="btn btn-teal btn-lg">
                                        <i class="bi bi-send me-1"></i> Request Service
                                    </a>
                                @elseif (auth()->id() === $service->user_id)
                                    <a href="{{ route('my-services.index') }}" class="btn btn-outline-teal">Manage your service</a>
                                @else
                                    {{-- CHANGED: the note now depends on who is looking. A Service Provider is also an individual
                                         account, so the old text ("Only individual accounts...") would have been wrong for them.
                                         offersServices() is true for providers; the ternary (? :) picks the matching sentence. --}}
                                    <span class="small text-muted">
                                        {{ auth()->user()->offersServices() ? 'Service providers cannot request services.' : 'Only individual accounts can request a service.' }}
                                    </span>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="btn btn-teal btn-lg">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign in to request
                                </a>
                            @endauth
                            {{-- Call button: only when the provider filled in a phone number.
                                 preg_replace keeps just digits and + so the tel: link works even if the number has spaces or dashes.
                                 btn-lg + d-grid makes it a full-width, easy-to-tap button on phones. --}}
                            {{-- show the button only when the phone field is not empty. filled() is false for null and for empty text. --}}
                            @if (filled($service->contact_phone))
                                {{-- the Call link. What each attribute does:
                                       href="tel:..." -> a tel: link makes a phone start a call when tapped. preg_replace('/[^0-9+]/', '', ...) removes everything except digits and +, so spaces and dashes the provider typed do not break the link.
                                       class="btn btn-outline-teal btn-lg" -> btn = Bootstrap button; btn-outline-teal = teal outline style; btn-lg = large, so it is easy to tap on a phone. --}}
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $service->contact_phone) }}" class="btn btn-outline-teal btn-lg">
                                    {{-- bi bi-telephone-fill = a phone icon from Bootstrap Icons; me-1 = a small gap to its right, before the word Call. --}}
                                    <i class="bi bi-telephone-fill me-1"></i> Call
                                    {{-- shows the number under the word Call: d-block = put it on its own line; small = smaller text; fw-normal = not bold. The number is printed with double braces, which escape it. --}}
                                    <span class="d-block small fw-normal">{{ $service->contact_phone }}</span>
                                </a> {{-- end of the <a> (btn btn-outline-teal btn-lg) --}}
                            @endif {{-- end of the if block: (filled($service->contact_phone)) --}}
                            <button type="button" class="btn btn-outline-teal" disabled>
                                <i class="bi bi-chat-dots me-1"></i> Messaging coming soon
                            </button>
                        </div>

                        <p class="small text-muted text-center mt-3 mb-0">
                            <i class="bi bi-info-circle me-1"></i> A request is not confirmed until the provider accepts it.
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
                                <a href="{{ route('providers.show', $service->provider) }}"
                                   class="fw-semibold text-navy text-decoration-none">
                                    {{ $service->provider->name }}
                                </a>
                                {{-- users have no location of their own yet, so we show where this service is offered --}}
                                <div class="small text-muted">
                                    <i class="bi bi-geo-alt-fill text-teal me-1"></i>{{ $service->location }}
                                </div>
                            </div>
                        </div>
                        <a href="{{ route('providers.show', $service->provider) }}"
                           class="btn btn-outline-teal btn-sm w-100 mt-3">
                            View provider profile and portfolio
                        </a>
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
                {{-- "See all in ..." link to Browse services filtered by this category.
                     CHANGED: it used to be hidden from Service Providers by an "if the viewer is not a provider" check.
                     That check was removed, so every viewer now sees the link.
                     small = smaller text; text-teal = the site's teal colour; text-decoration-none = no underline; fw-semibold = slightly bold.
                     bi-arrow-right = a right arrow icon after the text. --}}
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
