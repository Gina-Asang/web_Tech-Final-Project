{{-- ======================================================================
     CREATE SERVICE FORM  (resources/views/services/create.blade.php)
     ----------------------------------------------------------------------
     How this page is reached:
       Browser -> GET /services/create -> routes/web.php (route "services.create")
       -> ServiceController@create() -> returns view('services.create', [...]) -> THIS file.
     The controller passes in three variables:
       $categories  - the active categories (for the Category dropdown)
       $priceTypes  - ['fixed' => 'Fixed price', ...] (for the Price type dropdown)
       $statuses    - ['draft' => 'Draft ...', 'active' => 'Active ...'] (for the Status radios)
     When the form is submitted it goes to POST /services -> ServiceController@store().

     Two Blade helpers are used on every field:
       old('field')    - the value the user typed BEFORE the last submit. When validation fails,
                         Laravel redirects back here and old() refills the box, so nothing is lost.
                         The first time the page opens there is no old input, so it is empty.
       @error('field') - runs the code inside only if that field has a validation error.
                         Inside it, $message is the error text from the controller's messages list.
     ====================================================================== --}}

{{-- @extends: use layouts/services.blade.php as the frame (navbar, Bootstrap, fonts, brand colours).
     This page only fills in the "holes" (@yield) the layout leaves open. --}}
@extends('layouts.services')

{{-- fills @yield('title') in the layout -> the text on the browser tab --}}
@section('title', 'Post a service | SkillConnect')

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
</style>
@endpush

{{-- everything between @section('content') and @endsection goes into the layout's @yield('content') --}}
@section('content')

{{-- ===== TOP STRIP: back link + page heading ===== --}}
<section class="sc-detail-hero">
    <div class="container">
        {{-- route('services.index') turns the route name into the URL /services --}}
        <a href="{{ route('services.index') }}" class="sc-back">
            <i class="bi bi-arrow-left me-1"></i> Back to Browse Services
        </a>
        <h1 class="h3 fw-bold mt-3 mb-1">Post a service</h1>
        <p class="mb-0" style="color: rgba(255,255,255,.8);">Tell customers what you offer, how you charge and where you work.</p>
    </div>
</section>

<div class="container pb-5">
    <div class="row justify-content-center sc-detail-top">
        <div class="col-lg-8">

            {{-- ===== THE FORM =====
                 method="POST"  -> sends the data in the request body (not in the URL). POST is used because
                                   we are CREATING data. It matches Route::post('/services', ...) in web.php.
                 action="..."   -> where to send it. route('services.store') becomes /services,
                                   which runs ServiceController@store().
                 novalidate     -> turns off the browser's own pop-up checks, so the user always sees OUR
                                   server-side messages under each field (consistent look; the server is
                                   the real check anyway). --}}
            <form method="POST" action="{{ route('services.store') }}" class="card sc-panel sc-form" novalidate>

                {{-- @csrf adds a hidden field: <input type="hidden" name="_token" value="(random secret)">.
                     The secret is tied to this user's session. On POST, Laravel compares it with the session;
                     if they differ, the request is rejected (419). This stops other websites from tricking
                     a user's browser into submitting this form (Cross-Site Request Forgery). --}}
                @csrf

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
                         value="{{ old('title') }}" -> refills what the user typed after a failed submit.
                                         {{ }} escapes the text, so typed HTML cannot break the page.
                         maxlength="255" -> browser stops typing at 255, matching the server rule max:255. --}}
                    <div class="mb-3">
                        <label for="title" class="form-label">Service title</label>
                        <input type="text" id="title" name="title"
                               class="form-control @error('title') is-invalid @enderror"
                               value="{{ old('title') }}" maxlength="255"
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
                                     a failed submit the same category stays chosen. old() returns a string, so we
                                     compare as strings. --}}
                                <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>
                                    {{ $category->name }}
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
                                  required>{{ old('description') }}</textarea>
                        {{-- form-text = small grey hint under the box --}}
                        <div class="form-text">At least 20 characters.</div>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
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
                                    <option value="{{ $value }}" @selected(old('price_type') === $value)>{{ $label }}</option>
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
                                       value="{{ old('price') }}" placeholder="e.g. 150">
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
                                   value="{{ old('location') }}" placeholder="e.g. East Legon, Accra" required>
                            @error('location')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- ----- AVAILABILITY (optional) -----
                             No "required" here - the column is nullable and the rule is 'nullable'.
                             The details page only shows availability if it was filled in. --}}
                        <div class="col-md-6">
                            <label for="availability" class="form-label">
                                Availability <span class="text-muted fw-normal">(optional)</span>
                            </label>
                            <input type="text" id="availability" name="availability" maxlength="255"
                                   class="form-control @error('availability') is-invalid @enderror"
                                   value="{{ old('availability') }}" placeholder="e.g. Mon–Sat, 8am–6pm">
                            @error('availability')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    {{-- ================= SECTION 4: STATUS ================= --}}
                    <h2 class="h5 fw-bold text-navy mb-3">Status</h2>

                    {{-- ----- STATUS (draft or active) -----
                         Radio buttons: all share name="status", so only ONE can be picked and only that
                         one's value ("draft" or "active") is sent.
                         old('status', 'draft') -> use the previous choice, or "draft" the first time
                         (same as the column's default in the migration). --}}
                    <div class="row g-3 mb-1">
                        @foreach ($statuses as $value => $label)
                            <div class="col-md-6">
                                {{-- the whole card is a <label>, so clicking anywhere on it picks the radio --}}
                                <label class="sc-status-option d-flex align-items-center gap-2 w-100 mb-0" for="status_{{ $value }}">
                                    {{-- @checked(...) adds "checked" when true (pre-selects this option) --}}
                                    <input class="form-check-input mt-0 @error('status') is-invalid @enderror"
                                           type="radio" name="status" id="status_{{ $value }}"
                                           value="{{ $value }}" @checked(old('status', 'draft') === $value)>
                                    <span>
                                        {{-- a different icon for each option --}}
                                        <i class="bi {{ $value === 'active' ? 'bi-broadcast' : 'bi-pencil-square' }} text-teal me-1"></i>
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
                    <div class="form-text mb-4">Drafts are hidden from Browse Services. Choose Active to publish it now.</div>

                    {{-- ===== BUTTONS ===== --}}
                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-2 border-top">
                        {{-- Cancel is just a link back (GET), it does not submit anything --}}
                        <a href="{{ route('services.index') }}" class="btn btn-outline-secondary rounded-pill px-4 mt-3">Cancel</a>
                        {{-- type="submit" -> sends the form (POST to action URL above) --}}
                        <button type="submit" class="btn btn-teal rounded-pill px-4 mt-3">
                            <i class="bi bi-check2-circle me-1"></i> Save service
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
</script>
@endpush
