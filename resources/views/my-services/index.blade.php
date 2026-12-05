{{-- ======================================================================
     MY SERVICES  (resources/views/my-services/index.blade.php)
     ----------------------------------------------------------------------
     How this page is reached:
       Browser -> GET /my-services -> routes/web.php (route "my-services.index")
       -> ServiceController@myServices() -> view('my-services.index', [...]) -> THIS file.
     The controller passes in:
       $services     - ALL of the current user's services (draft, active AND paused), newest change first,
                       each with its category and images already loaded (eager loading).
       $statusCounts - how many services have each status, e.g. ['active' => 3, 'draft' => 1].

     Every button on this page that CHANGES data (Pause, Reactivate, Delete) is a small <form>, because
     changing data must never be done with a plain link (a GET request). Links can be pre-loaded by the
     browser, followed by search-engine robots, or opened from another website - forms with a CSRF token can't.
     ====================================================================== --}}

{{-- use the shared services layout (navbar, Bootstrap, fonts, brand colours, success/error messages) --}}
@extends('layouts.services')

{{-- the text on the browser tab --}}
@section('title', 'My services | SkillConnect')

{{-- styles only this page needs (added into the layout's <head> via @stack('styles')) --}}
@push('styles')
<style>
    /* navy strip at the top - the same style as the details and create pages */
    .sc-detail-hero {
        background: linear-gradient(135deg, var(--sc-navy) 0%, var(--sc-navy-2) 60%, var(--sc-teal) 140%);
        padding: 1.75rem 0 5rem;
        color: #fff;
    }
    .sc-detail-top { margin-top: -3.5rem; } /* the cards overlap the bottom of the strip */

    /* small white "pills" with the totals per status, inside the navy strip */
    .sc-stat {
        background: rgba(255,255,255,.12);
        border-radius: 999px;
        padding: .3rem .85rem;
        font-size: .85rem;
        color: #fff;
    }

    /* one row per service: a white rounded card, same shadow/animation as the service cards */
    .sc-row {
        border: 0;
        border-radius: var(--sc-radius);
        box-shadow: var(--sc-shadow);
        overflow: hidden;
        animation: sc-slide-up .5s ease both;
        animation-delay: calc(var(--i, 0) * 60ms); /* each row appears a little later = staggered */
        transition: box-shadow .25s ease;
    }
    .sc-row:hover { box-shadow: var(--sc-shadow-lg); }

    /* the cover picture on the left (or the category icon placeholder) */
    .sc-row-cover {
        width: 100%;
        height: 100%;
        min-height: 140px;
        font-size: 2.5rem;            /* size of the icon when there is no photo */
    }
    .sc-row-cover img { width: 100%; height: 100%; object-fit: cover; }

    /* status badges: a different colour for each status so they are easy to tell apart */
    .sc-status { font-weight: 600; border-radius: 999px; padding: .35em .75em; }
    .sc-status-active { background: #d1fae5; color: #047857; }   /* green  = live */
    .sc-status-paused { background: #fef3c7; color: #92400e; }   /* amber  = on hold */
    .sc-status-draft  { background: #e5e7eb; color: #374151; }   /* grey   = not published yet */
</style>
@endpush

@section('content')

@php
    // For each status: which CSS class and which icon its badge uses.
    // Kept in one place so every row uses the same colours.
    $statusStyles = [
        'active' => ['class' => 'sc-status-active', 'icon' => 'bi-broadcast'],
        'paused' => ['class' => 'sc-status-paused', 'icon' => 'bi-pause-circle'],
        'draft'  => ['class' => 'sc-status-draft',  'icon' => 'bi-pencil-square'],
    ];
@endphp

{{-- ===== TOP STRIP: heading, totals and "Post a service" ===== --}}
<section class="sc-detail-hero">
    <div class="container">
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
               text-white-50
                   -> Bootstrap class. Soft, half-transparent white. This page's top strip is dark navy, so grey text would be hard to read; this is the muted colour that works on a dark background.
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
           class="d-inline-flex align-items-center small text-white-50 text-decoration-none py-2 mb-2"
           style="min-height: 44px;">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to Browse services
        </a>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
            <div>
                <h1 class="h3 fw-bold mb-1">My services</h1>
                <p class="mb-2" style="color: rgba(255,255,255,.8);">
                    Everything you have posted, including drafts and paused services that customers can't see.
                </p>

                {{-- the totals. "?? 0" -> if no service has that status, it is missing from $statusCounts, so show 0 --}}
                <div class="d-flex flex-wrap gap-2">
                    <span class="sc-stat"><i class="bi bi-broadcast me-1"></i>{{ $statusCounts['active'] ?? 0 }} active</span>
                    <span class="sc-stat"><i class="bi bi-pause-circle me-1"></i>{{ $statusCounts['paused'] ?? 0 }} paused</span>
                    <span class="sc-stat"><i class="bi bi-pencil-square me-1"></i>{{ $statusCounts['draft'] ?? 0 }} draft</span>
                </div>
            </div>

            {{-- same "Post a service" button as the navbar: GET /services/create --}}
            <a href="{{ route('services.create') }}" class="btn btn-teal rounded-pill px-4 align-self-start align-self-md-auto">
                <i class="bi bi-plus-lg me-1"></i> Post a service
            </a>
        </div>
    </div>
</section>

<div class="container pb-5">
    <div class="sc-detail-top">

        {{-- ===== EMPTY STATE: the user has no services at all =====
             $services->isEmpty() is true when the controller found 0 rows for this user. --}}
        @if ($services->isEmpty())
            <div class="card sc-empty text-center p-5">
                <div class="mb-3"><span class="sc-empty-icon"><i class="bi bi-briefcase"></i></span></div>
                <h2 class="h5 fw-bold text-navy">You haven't posted any services yet</h2>
                <p class="text-muted mb-4">Post your first service so customers can find and contact you.</p>
                <div>
                    <a href="{{ route('services.create') }}" class="btn btn-teal rounded-pill px-4">
                        <i class="bi bi-plus-lg me-1"></i> Post a service
                    </a>
                </div>
            </div>

        {{-- ===== THE LIST: one card per service ===== --}}
        @else
            <div class="d-flex flex-column gap-3">
                @foreach ($services as $service)
                    @php
                        // The cover = the first image (the images() relationship sorts by sort_order, 0 first).
                        // 'images' was eager loaded by the controller, so this does not run a new query.
                        // null when the service has no photos -> the category icon is shown instead.
                        $cover = $service->images->first();

                        // the badge colour + icon for this service's status (grey "draft" style if unknown)
                        $style = $statusStyles[$service->status] ?? $statusStyles['draft'];
                    @endphp

                    {{-- --i = this row's position, used by the CSS for the staggered animation --}}
                    <div class="card sc-row" style="--i: {{ $loop->index }}">
                        <div class="row g-0">

                            {{-- ----- LEFT: cover photo or icon placeholder ----- --}}
                            <div class="col-md-3">
                                @if ($cover)
                                    {{-- $cover->url() turns "services/<uuid>.png" into /storage/services/<uuid>.png --}}
                                    <div class="sc-row-cover sc-card-cover">
                                        <img src="{{ $cover->url() }}" alt="{{ $service->title }}" loading="lazy">
                                    </div>
                                @else
                                    {{-- same placeholder as the Browse Services cards: navy for "formal" categories, teal for "informal" --}}
                                    <div class="sc-row-cover sc-card-banner {{ $service->category->type === 'formal' ? 'formal' : 'informal' }}">
                                        <x-category-icon :category="$service->category" :size="18" />
                                    </div>
                                @endif
                            </div>

                            {{-- ----- RIGHT: details + buttons ----- --}}
                            <div class="col-md-9">
                                <div class="card-body p-4 h-100 d-flex flex-column">

                                    {{-- status badge + category badge --}}
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                        {{-- ucfirst("paused") -> "Paused" --}}
                                        <span class="badge sc-status {{ $style['class'] }}">
                                            <i class="bi {{ $style['icon'] }} me-1"></i>{{ ucfirst($service->status) }}
                                        </span>
                                        <span class="badge sc-badge d-inline-flex align-items-center gap-1">
                                            <x-category-icon :category="$service->category" :size="15" />
                                            {{ $service->category->name }}
                                        </span>
                                    </div>

                                    {{-- title + price --}}
                                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-1 mb-1">
                                        <h2 class="h6 fw-bold text-navy mb-0">{{ $service->title }}</h2>
                                        {{-- formattedPrice() (app/Models/Service.php) -> e.g. "From GH₵250" or "Negotiable" --}}
                                        <span class="sc-price text-nowrap">{{ $service->formattedPrice() }}</span>
                                    </div>

                                    {{-- location + when it was last changed. diffForHumans() -> e.g. "3 hours ago" --}}
                                    <p class="small text-muted mb-3">
                                        <i class="bi bi-geo-alt-fill text-teal me-1"></i>{{ $service->location }}
                                        <span class="mx-1">&middot;</span>
                                        Updated {{ $service->updated_at->diffForHumans() }}
                                    </p>

                                    {{-- ===== ACTION BUTTONS ===== mt-auto pushes them to the bottom of the card --}}
                                    <div class="d-flex flex-wrap gap-2 mt-auto">

                                        {{-- VIEW: a normal link (GET) to the details page. It only READS, so a link is fine.
                                             For a draft/paused service only the owner can open it (show() checks that). --}}
                                        <a href="{{ route('services.show', $service->id) }}"
                                           class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                            <i class="bi bi-eye me-1"></i> View
                                        </a>

                                        {{-- EDIT: a link (GET) to the pre-filled edit form, e.g. /services/7/edit --}}
                                        <a href="{{ route('services.edit', $service->id) }}"
                                           class="btn btn-sm btn-outline-teal rounded-pill px-3">
                                            <i class="bi bi-pencil me-1"></i> Edit
                                        </a>

                                        {{-- PAUSE or REACTIVATE: this CHANGES data, so it is a form, not a link.
                                               method="POST" + @method('PATCH') -> HTML forms can only send GET/POST, so @method
                                                   adds <input type="hidden" name="_method" value="PATCH">. Laravel reads it and
                                                   treats the request as PATCH, matching Route::patch('/services/{service}/status').
                                               @csrf -> the hidden secret token; without it Laravel rejects the request (419).
                                               hidden "status" field -> the status we want to switch TO.
                                             Only ONE of the two buttons is shown, depending on the current status.
                                             The server (updateStatus) checks the change again, so a faked status is still blocked. --}}
                                        @if ($service->status === 'active')
                                            <form method="POST" action="{{ route('services.status', $service->id) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="paused">
                                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill px-3">
                                                    <i class="bi bi-pause-fill me-1"></i> Pause
                                                </button>
                                            </form>
                                        @elseif (in_array($service->status, ['paused', 'draft'], true))
                                            <form method="POST" action="{{ route('services.status', $service->id) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="active">
                                                <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                                    <i class="bi bi-play-fill me-1"></i> Reactivate
                                                </button>
                                            </form>
                                        @endif

                                        {{-- DELETE: this button does NOT delete anything by itself. It only OPENS the
                                             confirmation modal at the bottom of the page:
                                               data-bs-toggle="modal" + data-bs-target="#deleteModal" -> Bootstrap opens that modal.
                                               data-action -> the URL the modal's form must send to, e.g. /services/7
                                               data-title  -> the service title, shown in the "Are you sure?" text.
                                             Blade's {{ }} escapes the title, so quotes or < > in it can't break the HTML.
                                             ms-sm-auto pushes this button to the right on wider screens, away from the others. --}}
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger rounded-pill px-3 ms-sm-auto"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteModal"
                                                data-action="{{ route('services.destroy', $service->id) }}"
                                                data-title="{{ $service->title }}">
                                            <i class="bi bi-trash me-1"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- ======================================================================
     DELETE CONFIRMATION MODAL ("Are you sure?")
     ----------------------------------------------------------------------
     ONE modal is shared by every Delete button (instead of one modal per service). When a Delete button
     is clicked, the small script below copies that button's data-action and data-title into this modal.
     Only the red "Yes, delete" button inside it really sends the DELETE request.
     ====================================================================== --}}
@if ($services->isNotEmpty())
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0" style="border-radius: var(--sc-radius);">

                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title h5 fw-bold text-navy" id="deleteModalLabel">
                        <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i> Are you sure?
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    {{-- the <strong> is filled with the service title by the script (using textContent = safe) --}}
                    <p class="mb-2">You are about to delete <strong id="deleteServiceTitle">this service</strong>.</p>
                    <p class="small text-muted mb-0">
                        Its details and all of its photos will be removed permanently. This cannot be undone.
                        (Tip: use <strong>Pause</strong> instead if you only want to hide it for a while.)
                    </p>
                </div>

                <div class="modal-footer border-0 pt-0">
                    {{-- Cancel just closes the modal (data-bs-dismiss), nothing is sent --}}
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>

                    {{-- THE REAL DELETE FORM.
                           action=""  -> empty on purpose; the script fills in e.g. /services/7 for the chosen service.
                           method="POST" + @method('DELETE') -> method spoofing: Laravel treats it as a DELETE request,
                                         matching Route::delete('/services/{service}') -> ServiceController@destroy.
                           @csrf      -> the anti-forgery token, so another website can't make your browser delete
                                         your services without you knowing. --}}
                    <form method="POST" action="" id="deleteForm" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger rounded-pill px-4">
                            <i class="bi bi-trash me-1"></i> Yes, delete
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

{{-- ===== SCRIPT: fill the shared modal with the chosen service =====
     @push('scripts') puts this at the bottom of the layout, AFTER Bootstrap's JavaScript is loaded. --}}
@push('scripts')
<script>
    // the modal, its form and the place for the title (null if the user has no services -> no modal on the page)
    const deleteModal = document.getElementById('deleteModal');

    if (deleteModal) {
        const deleteForm  = document.getElementById('deleteForm');
        const deleteTitle = document.getElementById('deleteServiceTitle');

        // "show.bs.modal" is an event Bootstrap fires just BEFORE the modal appears.
        // event.relatedTarget = the button that was clicked to open it (one of the Delete buttons).
        deleteModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;

            // point the form at THIS service's delete URL, e.g. /services/7 (read from data-action)
            deleteForm.action = button.dataset.action;

            // show the title in the question. textContent (not innerHTML) treats it as plain text,
            // so a title containing HTML can never run as code.
            deleteTitle.textContent = '"' + button.dataset.title + '"';
        });
    }
</script>
@endpush
