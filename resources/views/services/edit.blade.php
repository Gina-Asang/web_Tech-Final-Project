{{-- ======================================================================
     EDIT SERVICE FORM  (resources/views/services/edit.blade.php)
     ----------------------------------------------------------------------
     This is a copy of the create form (services/create.blade.php) with the SAME fields, names and
     look, so the server can check it with the SAME validation rules (ServiceController::serviceRules()).
     The differences are explained where they happen:
       - every field is PRE-FILLED with the service's current value,
       - the form is sent as PUT (not POST) to /services/{id},
       - the existing photos are shown, each with a "Remove" toggle,
       - "Paused" is offered as a third status.

     How this page is reached:
       Browser -> GET /services/7/edit -> routes/web.php (route "services.edit")
       -> ROUTE MODEL BINDING loads service 7 -> ServiceController@edit() checks the user OWNS it (403 if not)
       -> returns view('services.edit', [...]) -> THIS file.
     The controller passes in:
       $service     - the service being edited, with its images loaded (sorted, cover first)
       $categories  - the active categories (for the Category dropdown)
       $priceTypes  - ['fixed' => 'Fixed price', ...] (for the Price type dropdown)
       $statuses    - ['draft' => ..., 'active' => ..., 'paused' => ...] (for the Status radios)
       $maxImages   - 5    (most photos a service may have IN TOTAL)
       $maxImageKb  - 5120 (biggest photo size in KB = 5 MB)
     When the form is submitted it goes to PUT /services/7 -> ServiceController@update().

     PRE-FILLING: every field uses old('field', $service->field). old() takes two arguments:
       1st - the field name: if the last submit FAILED validation, the value the user typed is returned,
             so their new (not yet saved) changes are not lost;
       2nd - the DEFAULT used when there is no old input (the first time the page opens): the value
             currently saved in the database. So the form opens showing the service as it is now.
     @error('field') works exactly like on the create form.
     ====================================================================== --}}

{{-- @extends: use layouts/services.blade.php as the frame (navbar, Bootstrap, fonts, brand colours).
     This page only fills in the "holes" (@yield) the layout leaves open. --}}
@extends('layouts.services')

{{-- fills @yield('title') in the layout -> the text on the browser tab --}}
@section('title', 'Edit ' . $service->title . ' | SkillConnect')

{{-- @push('styles') adds this CSS into the layout's @stack('styles') inside <head>.
     Only this page needs these styles, so they are not put in the shared layout. --}}
@push('styles')
<style>
    /* thin navy strip at the top - the same style as the details page, so the pages match */
    .sc-detail-hero {
        background: linear-gradient(135deg, var(--sc-navy) 0%, var(--sc-navy-2) 60%, var(--sc-teal) 140%);
        padding: 1.75rem 0 5rem;
        color: #fff;
    }
    .sc-back { color: rgba(255,255,255,.85); text-decoration: none; font-weight: 500; }
    .sc-back:hover { color: #fff; }

    /* white rounded cards that overlap the hero (same as the details page) */
    .sc-panel {
        border: 0;
        border-radius: var(--sc-radius);
        box-shadow: var(--sc-shadow);
        animation: sc-slide-up .5s ease both;
    }
    .sc-detail-top { margin-top: -3.5rem; }

    /* rounded inputs, like the filter sidebar on Browse Services */
    .sc-form .form-control, .sc-form .form-select { border-radius: .65rem; }
    .sc-form .input-group .input-group-text { border-radius: .65rem 0 0 .65rem; }
    .sc-form .input-group .form-control { border-radius: 0 .65rem .65rem 0; }
    .sc-form .form-label { font-weight: 600; color: var(--sc-navy); }

    /* the two status options shown as clickable cards */
    .sc-status-option {
        border: 2px solid #e5e7eb;
        border-radius: .85rem;
        padding: .85rem 1rem;
        cursor: pointer;
        transition: border-color .2s ease, background-color .2s ease;
    }
    .sc-status-option:hover { border-color: var(--sc-teal); }
    /* :has() = "the card that contains a checked radio" -> highlight the chosen option */
    .sc-status-option:has(input:checked) { border-color: var(--sc-teal); background: var(--sc-teal-light); }
    .sc-status-option .form-check-input:checked { background-color: var(--sc-teal); border-color: var(--sc-teal); }

    /* ===== PHOTO UPLOAD ===== */
    /* the dashed box the user clicks (or drops files on) to choose photos */
    .sc-upload {
        display: flex;
        flex-direction: column;     /* icon, then text, then small text - stacked */
        align-items: center;
        gap: .25rem;
        padding: 1.5rem 1rem;
        border: 2px dashed #cbd5e1;
        border-radius: .85rem;
        background: #fff;
        text-align: center;
        cursor: pointer;
        transition: border-color .2s ease, background-color .2s ease;
    }
    /* teal when hovered, when a file is dragged over it (.is-dragover, added by the script),
       or when it has keyboard focus (the hidden input is focused, and "+" = the label right after it) */
    .sc-upload:hover, .sc-upload.is-dragover, #images:focus + .sc-upload {
        border-color: var(--sc-teal);
        background: var(--sc-teal-light);
    }
    .sc-upload-invalid { border-color: #dc3545; }          /* red border when the server found image errors */
    .sc-upload-icon { font-size: 2rem; color: var(--sc-teal); }

    /* the preview tiles: as many 110px columns as fit on one line */
    .sc-preview-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
        gap: .75rem;
    }
    .sc-preview-grid:empty { display: none; }               /* no gap/space when nothing is chosen */
    .sc-preview {
        position: relative;          /* lets the badge and the remove button sit on top of the picture */
        aspect-ratio: 1 / 1;         /* always a square */
        border-radius: .75rem;
        overflow: hidden;
        box-shadow: var(--sc-shadow);
        animation: sc-fade-in .25s ease both;
    }
    .sc-preview img { width: 100%; height: 100%; object-fit: cover; }
    .sc-preview.is-cover { outline: 3px solid var(--sc-teal); outline-offset: -3px; } /* highlight the cover */
    .sc-preview-badge {             /* "Cover" / "2", "3"... label in the bottom-left corner */
        position: absolute;
        left: .4rem;
        bottom: .4rem;
        background: rgba(11,37,69,.85);
        color: #fff;
        font-size: .7rem;
        font-weight: 600;
        padding: .15rem .5rem;
        border-radius: 999px;
    }
    .sc-preview.is-cover .sc-preview-badge { background: var(--sc-teal); }
    .sc-preview-remove {            /* round "x" button in the top-right corner */
        position: absolute;
        top: .35rem;
        right: .35rem;
        width: 28px;
        height: 28px;
        border: 0;
        border-radius: 50%;
        background: rgba(255,255,255,.92);
        color: #dc3545;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 1px 4px rgba(0,0,0,.2);
    }
    .sc-preview-remove:hover { background: #dc3545; color: #fff; }

    /* ===== EXISTING PHOTOS (edit form only) =====
       Each saved photo is a tile like the previews above. Its "Remove" control is a hidden CHECKBOX
       (name="remove_images[]") with a <label> styled as the round button. Ticking it does NOT delete
       anything yet - it only marks the photo; the server removes it when "Save changes" is pressed. */
    .sc-existing .sc-remove-toggle { cursor: pointer; margin: 0; }
    /* :has(...:checked) = "a tile whose checkbox is ticked" -> fade the photo and show a red outline,
       so the user can clearly see which photos will be removed. This needs no JavaScript. */
    .sc-existing:has(.sc-remove-check:checked) img { opacity: .3; filter: grayscale(1); }
    .sc-existing:has(.sc-remove-check:checked) { outline: 3px solid #dc3545; outline-offset: -3px; }
    .sc-existing:has(.sc-remove-check:checked) .sc-preview-badge { background: #dc3545; }
    /* swap the icon: an "x" normally, an "undo" arrow when the photo is marked for removal */
    .sc-existing .sc-icon-undo { display: none; }
    .sc-existing:has(.sc-remove-check:checked) .sc-icon-remove { display: none; }
    .sc-existing:has(.sc-remove-check:checked) .sc-icon-undo { display: inline; }
    .sc-existing:has(.sc-remove-check:checked) .sc-remove-toggle { background: #dc3545; color: #fff; }
    /* keyboard users: show a ring on the round button when its (hidden) checkbox has focus */
    .sc-remove-check:focus-visible + .sc-remove-toggle { box-shadow: 0 0 0 .2rem rgba(14,124,116,.5); }
</style>
@endpush

{{-- everything between @section('content') and @endsection goes into the layout's @yield('content') --}}
@section('content')

{{-- ===== TOP STRIP: back link + page heading ===== --}}
<section class="sc-detail-hero">
    <div class="container">
        {{-- route('my-services.index') turns the route name into the URL /my-services --}}
        <a href="{{ route('my-services.index') }}" class="sc-back">
            <i class="bi bi-arrow-left me-1"></i> Back to My services
        </a>
        <h1 class="h3 fw-bold mt-3 mb-1">Edit service</h1>
        {{-- the CURRENT saved title (not old()), so the heading always says which service this is --}}
        <p class="mb-0" style="color: rgba(255,255,255,.8);">{{ $service->title }}</p>
    </div>
</section>

<div class="container pb-5">
    <div class="row justify-content-center sc-detail-top">
        <div class="col-lg-8">

            {{-- ===== THE FORM =====
                 method="POST"  -> HTML forms can only send GET or POST, so the browser sends POST...
                                   (the @method('PUT') line below turns it into a PUT for Laravel).
                 action="..."   -> where to send it. route('services.update', $service->id) becomes e.g.
                                   /services/7, which runs ServiceController@update() for service 7.
                 novalidate     -> turns off the browser's own pop-up checks, so the user always sees OUR
                                   server-side messages under each field (consistent look; the server is
                                   the real check anyway).
                 enctype="multipart/form-data"
                                -> NEEDED FOR FILE UPLOADS. Normally a form is sent as one line of text
                                   (title=...&price=...), which cannot carry a picture. "multipart" tells the
                                   browser to send the form in separate PARTS: one part per text field and one
                                   part per file, each file part containing the image's raw bytes plus its type.
                                   Without this attribute the browser sends only the file's NAME, and
                                   $request->file('images') on the server would be empty. --}}
            <form method="POST" action="{{ route('services.update', $service->id) }}" class="card sc-panel sc-form"
                  enctype="multipart/form-data" novalidate>

                {{-- @csrf adds a hidden field: <input type="hidden" name="_token" value="(random secret)">.
                     The secret is tied to this user's session. On POST, Laravel compares it with the session;
                     if they differ, the request is rejected (419). This stops other websites from tricking
                     a user's browser into submitting this form (Cross-Site Request Forgery). --}}
                @csrf

                {{-- @method('PUT') = METHOD SPOOFING. It adds <input type="hidden" name="_method" value="PUT">.
                     Browsers can't send PUT from a form, so Laravel reads this hidden field and treats the POST
                     as a PUT request. That is how it matches Route::put('/services/{service}', ...) -> update().
                     PUT is the REST verb for "update something that already exists" (POST = create a new one).
                     Without this line the form would hit Route::post('/services') and create a DUPLICATE service. --}}
                @method('PUT')

                <div class="card-body p-4 p-md-5">

                    {{-- General error not tied to one field (e.g. "no user account exists yet").
                         $errors is always available in Blade; has('general') checks for that key. --}}
                    @if ($errors->has('general'))
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first('general') }}
                        </div>
                    @endif

                    {{-- Summary box at the top when validation failed, so the user knows to scroll and check.
                         $errors->any() is true if there is at least one error. --}}
                    @if ($errors->any() && ! $errors->has('general'))
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-circle-fill me-1"></i>
                            Please fix the highlighted fields below.
                        </div>
                    @endif

                    {{-- ================= SECTION 1: ABOUT THE SERVICE ================= --}}
                    <h2 class="h5 fw-bold text-navy mb-3">About the service</h2>

                    {{-- ----- TITLE -----
                         name="title" -> the key the server receives ($request->title); it must match the
                                         validation rule name 'title' and the column name 'title'.
                         id="title" + <label for="title"> -> clicking the label focuses the box, and screen
                                         readers read the label for this box.
                         @error('title') is-invalid @enderror -> adds Bootstrap's red border ONLY when the title
                                         failed validation.
                         value="{{ old('title', $service->title) }}" -> after a failed submit: what the user typed;
                                         otherwise: the title currently saved in the database.
                                         {{ }} escapes the text, so typed HTML cannot break the page.
                         maxlength="255" -> browser stops typing at 255, matching the server rule max:255. --}}
                    <div class="mb-3">
                        <label for="title" class="form-label">Service title</label>
                        <input type="text" id="title" name="title"
                               class="form-control @error('title') is-invalid @enderror"
                               value="{{ old('title', $service->title) }}" maxlength="255"
                               placeholder="e.g. Home Plumbing Repairs" required>
                        {{-- the error message, shown directly under the box.
                             Bootstrap only shows .invalid-feedback when the input before it has .is-invalid. --}}
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- ----- CATEGORY (dropdown of ACTIVE categories) -----
                         name="category_id" -> sends the chosen category's id number, which is saved in
                                               services.category_id (the link to the categories table). --}}
                    <div class="mb-3">
                        <label for="category_id" class="form-label">Category</label>
                        <select id="category_id" name="category_id"
                                class="form-select @error('category_id') is-invalid @enderror" required>
                            {{-- empty first option forces the user to make a real choice; value="" fails "required" --}}
                            <option value="">Choose a category…</option>

                            {{-- @foreach loops over the categories the controller sent (only active ones) --}}
                            @foreach ($categories as $category)
                                {{-- value = the id (what is sent to the server); the text = the name (what the user sees).
                                     @selected(...) adds the "selected" attribute when the condition is true, so after
                                     a failed submit the same category stays chosen - and the first time, the service's
                                     CURRENT category (the 2nd argument of old()) is chosen. old() returns a string,
                                     so we compare as strings. --}}
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $service->category_id) === (string) $category->id)>
                                    {{ $category->name }}{{ $category->status === 'pending' ? ' (Pending review)' : ($category->status === 'inactive' ? ' (Inactive)' : '') }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- ----- DESCRIPTION -----
                         A <textarea> is a multi-line box. Its value goes BETWEEN the tags (not in value="").
                         rows="6" -> about 6 lines tall. The details page keeps line breaks with nl2br(). --}}
                    <div class="mb-4">
                        <label for="description" class="form-label">Description</label>
                        <textarea id="description" name="description" rows="6" maxlength="5000"
                                  class="form-control @error('description') is-invalid @enderror"
                                  placeholder="What do you do, what's included, and why should customers choose you?"
                                  required>{{ old('description', $service->description) }}</textarea>
                        {{-- form-text = small grey hint under the box --}}
                        <div class="form-text">At least 20 characters.</div>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- ================= SECTION 1B: PHOTOS =================
                         Two parts:  A) the photos ALREADY saved (each can be marked for removal)
                                     B) a picker to ADD new photos (same rules as the create form).
                         Everything is sent together when "Save changes" is pressed, and the server
                         (ServiceController@update) applies it all inside ONE database transaction. --}}
                    <h2 class="h5 fw-bold text-navy mb-3">Photos <span class="text-muted fw-normal fs-6">(optional)</span></h2>

                    @php
                        // Same as the create form: every error about individual NEW files (images.0, images.1, ...)
                        // flattened into one simple list of messages.
                        $imageErrors = collect($errors->get('images.*'))->flatten();

                        // true if there is ANY problem with the new photos (too many in total, or a bad file)
                        $hasImageErrors = $errors->has('images') || $imageErrors->isNotEmpty();

                        // errors about the remove checkboxes (only possible if someone tampered with the ids)
                        $removeErrors = collect($errors->get('remove_images.*'))->flatten();
                        if ($errors->has('remove_images')) {
                            $removeErrors->push($errors->first('remove_images'));
                        }

                        // After a FAILED submit, which photos had the user ticked for removal?
                        // old('remove_images', []) gives the ticked ids back (as text, e.g. ["12"]), so
                        // array_map('intval', ...) turns them into numbers to compare with $image->id.
                        // The first time the page opens there is no old input, so nothing is ticked.
                        $markedForRemoval = array_map('intval', (array) old('remove_images', []));
                    @endphp

                    <div class="mb-4">

                        {{-- ---------- A) CURRENT PHOTOS ----------
                             Only shown if the service has at least one saved photo.
                             $service->images was loaded by ServiceController@edit, sorted by sort_order,
                             so the first one ($loop->first) is the cover. --}}
                        @if ($service->images->isNotEmpty())
                            <p class="small fw-semibold text-navy mb-2">Current photos</p>

                            <div class="sc-preview-grid mb-2" id="existingImages">
                                @foreach ($service->images as $image)
                                    {{-- one tile per saved photo. sc-existing turns on the "marked for removal" styles. --}}
                                    <div class="sc-preview sc-existing {{ $loop->first ? 'is-cover' : '' }}">

                                        {{-- the saved photo itself; url() -> /storage/services/<uuid>.png --}}
                                        <img src="{{ $image->url() }}" alt="Photo {{ $loop->iteration }} of {{ $service->title }}" loading="lazy">

                                        {{-- "Cover" on the first photo, otherwise its position (2, 3, ...) --}}
                                        <span class="sc-preview-badge">{{ $loop->first ? 'Cover' : $loop->iteration }}</span>

                                        {{-- THE REMOVE CHECKBOX (hidden; the round button below is its <label>).
                                               name="remove_images[]" -> the [] collects every ticked box into a LIST,
                                                                         so the server receives e.g. remove_images = [12, 14].
                                               value="{{ $image->id }}" -> the id of THIS photo's row in service_images.
                                             Unticked checkboxes are not sent at all, so only the photos to remove arrive.
                                             The server does NOT trust these ids: update() keeps only ids that belong to
                                             THIS service, and the 'remove_images.*' rule rejects any others.
                                             @checked(...) re-ticks it after a failed submit, so the choice is not lost.
                                             js-remove-check lets the script below count how many photos are being kept. --}}
                                        <input type="checkbox" name="remove_images[]" value="{{ $image->id }}"
                                               id="remove_image_{{ $image->id }}"
                                               class="visually-hidden sc-remove-check js-remove-check"
                                               @checked(in_array($image->id, $markedForRemoval))>

                                        {{-- The round button. Because it is a <label for="..."> of the checkbox, clicking it
                                             ticks / unticks the checkbox (no JavaScript needed). The CSS shows an "x"
                                             normally and an "undo" arrow while the photo is marked for removal. --}}
                                        <label for="remove_image_{{ $image->id }}" class="sc-preview-remove sc-remove-toggle"
                                               title="Remove / keep this photo">
                                            <i class="bi bi-x-lg sc-icon-remove"></i>
                                            <i class="bi bi-arrow-counterclockwise sc-icon-undo"></i>
                                            <span class="visually-hidden">Remove photo {{ $loop->iteration }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>

                            <div class="form-text mb-3">
                                Click <i class="bi bi-x-lg"></i> on a photo to remove it when you save (click again to keep it).
                                Removed photos are deleted for good. If you remove the cover, the next photo becomes the cover.
                            </div>

                            {{-- errors about the checkboxes, e.g. "You can only remove photos that belong to this service." --}}
                            @if ($removeErrors->isNotEmpty())
                                <div class="invalid-feedback d-block mb-3">
                                    <ul class="mb-0 ps-3">
                                        @foreach ($removeErrors as $removeError)
                                            <li>{{ $removeError }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <p class="small fw-semibold text-navy mb-2">Add new photos</p>
                        @endif

                        {{-- ---------- B) ADD NEW PHOTOS ----------
                             Exactly the same file input as the create form:
                               name="images[]" -> a LIST of files; checked by the same 'images' / 'images.*' rules.
                               multiple, accept, visually-hidden + clickable <label> drop zone - see create.blade.php.
                             The only difference: the server allows (5 - photos you are keeping) new files,
                             so the TOTAL never goes over 5. --}}
                        <input type="file" id="images" name="images[]" multiple
                               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                               class="visually-hidden" aria-describedby="imagesHelp">

                        {{-- the dashed "drop zone" (a <label>, so clicking it opens the file picker); red border on errors --}}
                        <label for="images" class="sc-upload {{ $hasImageErrors ? 'sc-upload-invalid' : '' }}" id="imagesDropzone">
                            <i class="bi bi-cloud-arrow-up sc-upload-icon"></i>
                            <span class="fw-semibold text-navy">Click to choose photos</span>
                            <span class="small text-muted">or drag and drop them here</span>
                        </label>

                        {{-- Hint text, numbers from the controller constants so they match the server rules.
                             <span id="imagesSlots"> is filled by the script with e.g. "You are keeping 3, so you can add 2 more."
                             (it updates live when photos are marked for removal). --}}
                        <div class="form-text" id="imagesHelp">
                            Up to {{ $maxImages }} photos in total &middot; JPG, JPEG, PNG or WEBP &middot;
                            max {{ intdiv($maxImageKb, 1024) }} MB each. New photos are added after the current ones.
                            <span id="imagesSlots" class="fw-semibold"></span>
                        </div>

                        {{-- browser-side warnings from the script (e.g. "x.gif was skipped"); read aloud by screen readers --}}
                        <div id="imagesClientErrors" class="small text-danger mt-2" aria-live="polite"></div>

                        {{-- SERVER-SIDE errors about the new photos after a failed submit, e.g.
                             "A service can have at most 5 photos in total. You are keeping 4, so you can add up to 1 more." --}}
                        @if ($hasImageErrors)
                            <div class="invalid-feedback d-block">
                                <ul class="mb-0 ps-3">
                                    @error('images')
                                        <li>{{ $message }}</li>
                                    @enderror
                                    @foreach ($imageErrors as $imageError)
                                        <li>{{ $imageError }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        {{-- Browsers never let a page refill a file input (security), so NEW photos must be chosen again
                             after a failed submit. The photo-removal ticks above ARE kept (they are normal checkboxes). --}}
                        @if ($errors->any())
                            <div class="alert alert-warning small py-2 mt-2 mb-0">
                                <i class="bi bi-info-circle me-1"></i>
                                Nothing was saved yet. Your other answers were kept, but for security browsers clear chosen
                                photos after an error, so please choose any NEW photos again.
                            </div>
                        @endif

                        {{-- live preview tiles for the NEW photos (filled by the script; nothing is uploaded until you save) --}}
                        <div id="imagesPreview" class="sc-preview-grid mt-3"></div>
                    </div>

                    {{-- ================= SECTION 2: PRICING ================= --}}
                    <h2 class="h5 fw-bold text-navy mb-3">Pricing</h2>

                    {{-- row + col-md-6 -> the two fields sit side by side on medium+ screens, stacked on phones --}}
                    <div class="row g-3 mb-4">

                        {{-- ----- PRICE TYPE -----
                             The options come from ServiceController::PRICE_TYPES, so the values sent
                             (fixed, starting_from, hourly, negotiable) are exactly what the migration expects
                             and exactly what the Rule::in(...) validation allows. --}}
                        <div class="col-md-6">
                            <label for="price_type" class="form-label">Price type</label>
                            <select id="price_type" name="price_type"
                                    class="form-select @error('price_type') is-invalid @enderror" required>
                                <option value="">Choose…</option>
                                {{-- $value = the key saved in the database, $label = the friendly text --}}
                                @foreach ($priceTypes as $value => $label)
                                    <option value="{{ $value }}" @selected(old('price_type', $service->price_type) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('price_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- ----- PRICE AMOUNT -----
                             type="number" -> phones show a number keypad; step="0.01" allows pesewas (e.g. 99.50);
                             min="0" -> no negatives. These are only helpers; the server checks again
                             (numeric, min:0, required_unless:price_type,negotiable).
                             The small script at the bottom disables this box when "Negotiable" is chosen. --}}
                        <div class="col-md-6">
                            <label for="price" class="form-label">Price amount</label>
                            {{-- input-group puts the "GH₵" label stuck to the left of the box.
                                 has-validation lets the error message sit correctly under the group. --}}
                            <div class="input-group has-validation">
                                <span class="input-group-text">GH₵</span>
                                <input type="number" id="price" name="price" step="0.01" min="0"
                                       class="form-control @error('price') is-invalid @enderror"
                                       value="{{ old('price', $service->price) }}" placeholder="e.g. 150">
                                @error('price')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            {{-- id="priceHelp" so the script can change this hint text --}}
                            <div class="form-text" id="priceHelp">Required unless the price type is Negotiable.</div>
                        </div>
                    </div>

                    {{-- ================= SECTION 3: WHERE AND WHEN ================= --}}
                    <h2 class="h5 fw-bold text-navy mb-3">Where and when</h2>

                    <div class="row g-3 mb-4">

                        {{-- ----- LOCATION / SERVICE AREA -----
                             Saved in services.location. Browse Services' location filter searches this text,
                             so including the town/city (e.g. "Accra") helps customers find the service. --}}
                        <div class="col-md-6">
                            <label for="location" class="form-label">Location / service area</label>
                            <input type="text" id="location" name="location" maxlength="255"
                                   class="form-control @error('location') is-invalid @enderror"
                                   value="{{ old('location', $service->location) }}" placeholder="e.g. East Legon, Accra" required>
                            @error('location')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- ----- CONTACT PHONE (optional) -----
                             Saved in services.contact_phone. When filled in, the details page shows a "Call" button. --}}
                        {{-- one column: col-md-6 = half the row on medium and larger screens, the full row on phones. --}}
                        <div class="col-md-6">
                            {{-- the label: for="contact_phone" links it to the field with that id, so tapping the label focuses the field; form-label = Bootstrap label look. --}}
                            <label for="contact_phone" class="form-label">Contact phone (optional)</label>
                            {{-- the phone field. What each attribute does:
                                   type="tel"        -> a telephone field: phones show the number keypad.
                                   id / name         -> id lets the label find it; name is what the server reads as 'contact_phone'.
                                   maxlength="20"    -> the browser stops typing at 20 characters (the same limit as the server rule and the database column).
                                   inputmode="tel"   -> asks the phone's keyboard to show digits and phone symbols.
                                   class="form-control ..." -> Bootstrap input look; the error directive adds is-invalid (red border) when validation failed.
                                   value="old(...)"  -> puts back the previous value after an error, or the saved value on the edit page; the double braces escape it.
                                   placeholder       -> the grey example shown while the field is empty. This field is optional, so there is no required attribute. --}}
                            <input type="tel" id="contact_phone" name="contact_phone" maxlength="20" inputmode="tel"
                                   {{-- if the phone failed validation (letters, or too long), show its message below --}}
                                   class="form-control @error('contact_phone') is-invalid @enderror"
                                   value="{{ old('contact_phone', $service->contact_phone) }}" placeholder="e.g. +233 24 123 4567">
                            @error('contact_phone')
                                {{-- Bootstrap's red error text; it shows because the field above has is-invalid. The message is printed with double braces (escaped). --}}
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror {{-- end of the error block: ('contact_phone') --}}
                            {{-- form-text = small grey help text under the field. --}}
                            <div class="form-text">Customers can call you on this number</div>
                        </div> {{-- end of the <div> (col-md-6) --}}

                    </div>
                    @include('services.partials.availability-fields')

                    {{-- ================= SECTION 4: STATUS ================= --}}
                    <h2 class="h5 fw-bold text-navy mb-3">Status</h2>

                    {{-- ----- STATUS (draft, active or paused) -----
                         Radio buttons: all share name="status", so only ONE can be picked and only that
                         one's value is sent. Unlike the create form, $statuses has THREE options here
                         (ServiceController::STATUSES), because an existing service may be paused.
                         old('status', $service->status) -> the previous choice after a failed submit,
                         otherwise the service's CURRENT status. col-md-4 = three cards side by side. --}}
                    <div class="row g-3 mb-1">
                        @foreach ($statuses as $value => $label)
                            <div class="col-md-4">
                                {{-- the whole card is a <label>, so clicking anywhere on it picks the radio --}}
                                <label class="sc-status-option d-flex align-items-center gap-2 w-100 mb-0" for="status_{{ $value }}">
                                    {{-- @checked(...) adds "checked" when true (pre-selects this option) --}}
                                    <input class="form-check-input mt-0 @error('status') is-invalid @enderror"
                                           type="radio" name="status" id="status_{{ $value }}"
                                           value="{{ $value }}" @checked(old('status', $service->status) === $value)>
                                    <span>
                                        {{-- a different icon for each option (match() picks one by value) --}}
                                        <i class="bi {{ match ($value) { 'active' => 'bi-broadcast', 'paused' => 'bi-pause-circle', default => 'bi-pencil-square' } }} text-teal me-1"></i>
                                        {{ $label }}
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    {{-- The radios are inside separate cards, so Bootstrap's automatic .invalid-feedback
                         won't show; we use d-block to force the message to appear. --}}
                    @error('status')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                    <div class="form-text mb-4">Drafts and paused services are hidden from Browse Services. Only Active services are visible to customers.</div>

                    {{-- ===== BUTTONS ===== --}}
                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-2 border-top">
                        {{-- Cancel is just a link back to My services (GET); nothing is sent, nothing changes --}}
                        <a href="{{ route('my-services.index') }}" class="btn btn-outline-secondary rounded-pill px-4 mt-3">Cancel</a>
                        {{-- type="submit" -> sends the form (POST + _method=PUT) to the action URL above --}}
                        <button type="submit" class="btn btn-teal rounded-pill px-4 mt-3">
                            <i class="bi bi-check2-circle me-1"></i> Save changes
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

{{-- ===== SMALL SCRIPT: switch the price box on/off =====
     This is only a convenience for the user. The real rule is on the server
     (required_unless:price_type,negotiable, and store() sets price to null for negotiable).
     @push('scripts') puts it at the bottom of the layout's <body>. --}}
@push('scripts')
<script>
    // find the three elements we need by their id
    const priceType = document.getElementById('price_type'); // the Price type dropdown
    const price     = document.getElementById('price');      // the Price amount box
    const priceHelp = document.getElementById('priceHelp');  // the hint under the price box

    // decide whether the price box should be usable
    function updatePriceField() {
        const isNegotiable = priceType.value === 'negotiable';

        // a disabled input is greyed out AND is not sent with the form, so the server gets no price
        price.disabled = isNegotiable;

        // clear any typed amount when it no longer applies
        if (isNegotiable) price.value = '';

        // explain to the user what is happening
        priceHelp.textContent = isNegotiable
            ? 'No amount needed - customers will agree a price with you.'
            : 'Required unless the price type is Negotiable.';
    }

    // run it every time the user picks a different price type...
    priceType.addEventListener('change', updatePriceField);

    // ...and once when the page loads (e.g. after a failed submit where "Negotiable" was chosen)
    updatePriceField();


    // =====================================================================
    // PHOTO PICKER: live preview + remove before saving
    // =====================================================================
    // (EDIT FORM VERSION) Same script as the create form, with one change: the limit for NEW photos is
    // not a fixed 5 but "5 minus the current photos that are being KEPT" (see slotsLeft() below), which is
    // the same sum ServiceController@update() does on the server.
    // WHAT THIS DOES: shows small previews of the chosen photos, marks the first one as the cover,
    // and lets the user remove a photo BEFORE the form is sent.
    //
    // WHAT IT DOES NOT DO: it does not upload anything. The photos stay on the user's computer until
    // "Save service" is pressed; then the browser sends them inside the form (multipart/form-data).
    //
    // THE BROWSER CHECKS HERE ARE ONLY FOR CONVENIENCE (quick feedback without waiting for the server).
    // The REAL checks are the 'images' and 'images.*' rules in ServiceController@store(), because
    // JavaScript can be switched off or bypassed.
    //
    // THE TRICKY PART: a file input's list of files (input.files) is READ-ONLY - you cannot delete one
    // item from it. So we keep our OWN list (selectedFiles) and, every time it changes, we build a brand new
    // file list with a DataTransfer object and put it into the input. Whatever is in input.files when the
    // form is submitted is exactly what gets sent to the server.

    // The limits, printed in by Blade from the controller constants, so they match the server rules.
    // The Blade directive "json" (written with an @ in front, see the next line) writes the PHP value
    // as a valid JavaScript value (e.g. 5 and 5120).
    const MAX_IMAGES   = @json($maxImages);
    const MAX_BYTES    = @json($maxImageKb) * 1024;                            // 5120 KB -> bytes (5 MB)
    const ALLOWED_EXT  = ['jpg', 'jpeg', 'png', 'webp'];                       // same as the "extensions" rule
    const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];             // same as the "mimetypes" rule

    // The "remove" checkboxes of the photos that are ALREADY saved (empty list if the service has none).
    const removeChecks = document.querySelectorAll('.js-remove-check');
    const slotsText    = document.getElementById('imagesSlots'); // the "you can add N more" hint

    // how many saved photos will be KEPT = those whose remove box is NOT ticked
    function keptCount() {
        return Array.from(removeChecks).filter(function (box) { return !box.checked; }).length;
    }

    // how many NEW photos may still be added, never below 0 (same sum as the server: 5 - kept)
    function slotsLeft() {
        return Math.max(0, MAX_IMAGES - keptCount());
    }

    // the page elements we need (all created in the PHOTOS section of the form above)
    const imageInput   = document.getElementById('images');              // the hidden <input type="file">
    const dropzone     = document.getElementById('imagesDropzone');      // the dashed clickable box
    const previewBox   = document.getElementById('imagesPreview');       // where the preview tiles go
    const clientErrors = document.getElementById('imagesClientErrors');  // where browser-side warnings go

    // OUR list of chosen files, in order. Index 0 = the cover image.
    let selectedFiles = [];

    // temporary preview addresses we created (see URL.createObjectURL below), so we can free them later
    let previewUrls = [];

    // Does this browser let us replace input.files? (All modern browsers do.)
    // If not, we still show previews but cannot offer "remove", so we must not touch the input.
    const canEditFileList = typeof DataTransfer !== 'undefined';

    // ---------------------------------------------------------------------
    // addFiles(files): called with the files the user just picked or dropped.
    // Checks each one, adds the good ones to selectedFiles, and explains why any were skipped.
    // ---------------------------------------------------------------------
    function addFiles(files) {
        const problems = []; // messages about files we skip

        // if we cannot edit the input, the input itself is the only list -> start fresh with this pick
        if (!canEditFileList) selectedFiles = [];

        // Array.from turns the FileList into a normal array so we can loop over it
        Array.from(files).forEach(function (file) {
            // the extension = the text after the LAST dot, in lower case ("Photo.JPG" -> "jpg")
            const ext = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';

            // 1) right type? file.type is the MIME type the browser guessed (e.g. "image/png")
            if (!ALLOWED_EXT.includes(ext) || !ALLOWED_MIME.includes(file.type)) {
                problems.push(file.name + ' was skipped: only JPG, JPEG, PNG or WEBP images are allowed.');
                return; // "return" inside forEach = skip to the next file
            }

            // 2) small enough? file.size is in bytes
            if (file.size > MAX_BYTES) {
                problems.push(file.name + ' was skipped: it is bigger than 5 MB.');
                return;
            }

            // 3) still room? kept photos + new photos must stay at most MAX_IMAGES (5) in total
            if (selectedFiles.length >= slotsLeft()) {
                problems.push(file.name + ' was skipped: a service can have at most ' + MAX_IMAGES +
                    ' photos in total. Remove a current photo first to make room.');
                return;
            }

            // all good -> add it to the END of our list (so the first photo chosen stays the cover)
            selectedFiles.push(file);
        });

        // show the problems (one per line), or clear old ones if there are none
        clientErrors.innerHTML = '';
        problems.forEach(function (text) {
            const line = document.createElement('div');
            line.textContent = text; // textContent (not innerHTML) so a strange file name can't inject HTML
            clientErrors.appendChild(line);
        });

        syncInput();      // put our list into the real <input> so it is what gets submitted
        renderPreviews(); // redraw the preview tiles
        updateSlots();    // (edit form) refresh the "you can add N more" hint
    }

    // ---------------------------------------------------------------------
    // syncInput(): copies selectedFiles into the real file input.
    // DataTransfer is the browser's "list of files" object (it is normally used for drag and drop).
    // We add our files to a new one and then give its .files list to the input.
    // ---------------------------------------------------------------------
    function syncInput() {
        if (!canEditFileList) return; // old browser: leave the input exactly as the user picked it
        const dt = new DataTransfer();
        selectedFiles.forEach(function (file) { dt.items.add(file); });
        imageInput.files = dt.files; // NOW the input contains exactly our list, in our order
    }

    // ---------------------------------------------------------------------
    // removeFile(index): deletes one file from our list, then updates the input and previews.
    // If the cover (index 0) is removed, the next photo automatically becomes index 0 = the new cover.
    // ---------------------------------------------------------------------
    function removeFile(index) {
        selectedFiles.splice(index, 1); // splice(index, 1) = remove 1 item at that position
        clientErrors.innerHTML = '';     // old "skipped" messages no longer apply
        syncInput();
        renderPreviews();
        updateSlots();                   // (edit form) one more slot is free again
    }

    // ---------------------------------------------------------------------
    // renderPreviews(): rebuilds all the preview tiles from selectedFiles.
    // ---------------------------------------------------------------------
    function renderPreviews() {
        // free the old temporary addresses first, otherwise the browser keeps those images in memory
        previewUrls.forEach(function (url) { URL.revokeObjectURL(url); });
        previewUrls = [];

        previewBox.innerHTML = ''; // remove all old tiles

        selectedFiles.forEach(function (file, index) {
            // URL.createObjectURL(file) makes a temporary address like "blob:http://..." that points at the
            // file ON THE USER'S COMPUTER. An <img> can show it straight away - nothing is sent to the server.
            const url = URL.createObjectURL(file);
            previewUrls.push(url);

            // New photos come AFTER the kept ones, so a new photo is only the cover when NO saved photo is kept.
            // position = its place in the final order, e.g. 3 kept + this is the 1st new one -> position 4.
            const kept = keptCount();
            const isCover = kept === 0 && index === 0;
            const position = kept + index + 1;

            // the tile: <div class="sc-preview"> (plus "is-cover" if it will be the cover)
            const tile = document.createElement('div');
            tile.className = 'sc-preview' + (isCover ? ' is-cover' : '');

            // the picture itself
            const img = document.createElement('img');
            img.src = url;
            img.alt = 'Preview of ' + file.name;
            tile.appendChild(img);

            // the badge: "Cover", otherwise its final position (e.g. 4, 5)
            const badge = document.createElement('span');
            badge.className = 'sc-preview-badge';
            badge.textContent = isCover ? 'Cover' : String(position);
            tile.appendChild(badge);

            // the remove "x" button (only if this browser lets us edit the input's file list)
            if (canEditFileList) {
                const btn = document.createElement('button');
                btn.type = 'button'; // IMPORTANT: a button inside a form defaults to "submit"; this stops that
                btn.className = 'sc-preview-remove';
                btn.setAttribute('aria-label', 'Remove ' + file.name);
                btn.innerHTML = '<i class="bi bi-x-lg"></i>'; // fixed icon HTML, no user text, so this is safe
                // when clicked, remove THIS file (index is remembered by the function for each tile)
                btn.addEventListener('click', function () { removeFile(index); });
                tile.appendChild(btn);
            }

            previewBox.appendChild(tile); // put the finished tile on the page
        });
    }

    // ---------------------------------------------------------------------
    // EVENTS: when should the functions above run?
    // ---------------------------------------------------------------------

    // 1) The user picked files with the file picker.
    //    The browser REPLACES input.files with the new pick, so we copy the new files out first,
    //    then addFiles() adds them to the ones already chosen (so the user can pick in several goes).
    imageInput.addEventListener('change', function () {
        const picked = Array.from(imageInput.files);
        addFiles(picked);
    });

    // 2) Drag and drop onto the dashed box.
    //    "dragover" fires continuously while a file is held over the box. preventDefault() tells the
    //    browser "a drop is allowed here" (otherwise it would open the image in the tab instead).
    dropzone.addEventListener('dragover', function (event) {
        event.preventDefault();
        dropzone.classList.add('is-dragover'); // teal highlight while hovering
    });
    // the file was dragged away again -> remove the highlight
    dropzone.addEventListener('dragleave', function () {
        dropzone.classList.remove('is-dragover');
    });
    // the file was dropped: stop the browser opening it, and add the dropped files like a normal pick
    dropzone.addEventListener('drop', function (event) {
        event.preventDefault();
        dropzone.classList.remove('is-dragover');
        if (canEditFileList) addFiles(event.dataTransfer.files);
    });

    // ---------------------------------------------------------------------
    // updateSlots(): refreshes the "you can add N more" hint, and warns if there are now too many photos
    // (e.g. the user ticked "remove", added new photos, then un-ticked "remove" again).
    // The server checks the same limit, so this is only a friendly early warning.
    // ---------------------------------------------------------------------
    function updateSlots() {
        const kept = keptCount();
        const left = slotsLeft();

        slotsText.textContent = 'You are keeping ' + kept + ' current photo' + (kept === 1 ? '' : 's') +
            ', so you can add ' + (left === 0 ? 'no more' : 'up to ' + left + ' more') + '.';

        if (selectedFiles.length > left) {
            clientErrors.textContent = 'Too many photos: you have chosen ' + selectedFiles.length +
                ' new photo(s) but there is only room for ' + left + '. Remove some new photos, or remove a current one.';
        }
    }

    // 3) A "remove" box of a saved photo was ticked or unticked -> recount, and redraw the new-photo
    //    previews (their "Cover"/position badges depend on how many saved photos are kept).
    removeChecks.forEach(function (box) {
        box.addEventListener('change', function () {
            clientErrors.textContent = '';
            renderPreviews();
            updateSlots();
        });
    });

    // run once when the page opens, so the hint is correct straight away
    updateSlots();
</script>
@endpush
