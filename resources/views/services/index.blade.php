{{-- use the temporary services layout --}}
@extends('layouts.services')

{{-- browser tab title --}}
@section('title', 'Browse Services | SkillConnect')

@section('content')

{{-- one form for the hero search AND the sidebar, so all filters are sent together.
     Without JavaScript it works as a normal form. With JavaScript, live search takes over.
     The data-* values tell the JavaScript which URLs to call. --}}
<form method="GET" action="{{ route('services.index') }}" id="servicesForm"
      data-api-url="{{ url('/api/services') }}"
      data-suggest-url="{{ url('/api/services/suggestions') }}"
      data-page-url="{{ route('services.index') }}">

    {{-- ===== HERO BANNER ===== --}}
    <section class="sc-hero text-center">
        <div class="container">
            <h1 class="display-5 mb-2">Find the right service for you</h1>
            <p class="lead mb-4">Explore services from skilled professionals.</p>

            {{-- search bar: keyword + location --}}
            <div class="sc-search mx-auto" style="max-width: 820px;">
                <div class="row g-1 align-items-center">
                    <div class="col-md-6">
                        {{-- wrapper so the suggestions dropdown sits right under the keyword box --}}
                        <div class="sc-search-field">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" id="searchInput" class="form-control"
                                       placeholder="What do you need? e.g. braids, plumber"
                                       value="{{ request('search') }}" {{-- keeps what the user typed --}}
                                       autocomplete="off" {{-- hide the browser's own suggestions --}}
                                       role="combobox" aria-autocomplete="list"
                                       aria-expanded="false" aria-controls="searchSuggestions">

                                {{-- small loading spinner (shown while results load) --}}
                                <span class="input-group-text d-none" id="searchSpinner">
                                    <span class="spinner-border spinner-border-sm text-teal" role="status">
                                        <span class="visually-hidden">Loading…</span>
                                    </span>
                                </span>

                                {{-- "x" button to clear the box (hidden when empty) --}}
                                <button type="button" id="searchClear"
                                        class="btn sc-clear {{ request('search') ? '' : 'd-none' }}"
                                        aria-label="Clear search">
                                    <i class="bi bi-x-circle-fill"></i>
                                </button>
                            </div>

                            {{-- suggestions dropdown (filled by JavaScript) --}}
                            <ul id="searchSuggestions" class="sc-suggest list-unstyled d-none" role="listbox"></ul>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                            <input type="text" name="location" class="form-control"
                                   placeholder="Location, e.g. Accra"
                                   value="{{ request('location') }}">
                        </div>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn btn-teal">Search</button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="container pb-5">

        {{-- Category cards are ordinary links first, so filtering works even without JavaScript.
             Live search intercepts the same links and keeps the selected state synchronized. --}}
        @php
            // current filters without the page number or category
            $filtersWithoutCategory = request()->except(['page', 'category_id']);
        @endphp
        <section class="sc-category-section mb-4" aria-labelledby="categoryHeading">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                <div>
                    <h2 id="categoryHeading" class="h5 fw-bold text-navy mb-1">Explore by category</h2>
                    <p class="small text-muted mb-0">Choose a category to narrow the services below.</p>
                </div>
                <span class="small text-muted">{{ $availableServiceCount }} available service(s)</span>
            </div>

            @if ($browseCategories->isEmpty())
                <p class="small text-muted border rounded-3 bg-white p-3 mb-0">
                    No active service categories have available listings yet.
                </p>
            @else
                <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-4 row-cols-xl-5 g-3">
                    <div class="col">
                        <a href="{{ route('services.index', $filtersWithoutCategory) }}"
                           data-category-id=""
                           class="sc-category-card js-chip {{ request()->filled('category_id') ? '' : 'active' }}"
                           aria-current="{{ request()->filled('category_id') ? 'false' : 'true' }}">
                            <span class="sc-category-icon"><x-category-icon icon="shapes" /></span>
                            <span class="sc-category-copy">
                                <span class="sc-category-name">All Services</span>
                                <span class="sc-category-count">{{ $availableServiceCount }} available</span>
                            </span>
                        </a>
                    </div>
                    @foreach ($browseCategories as $category)
                        <div class="col">
                            <a href="{{ route('services.index', array_merge($filtersWithoutCategory, ['category_id' => $category->id])) }}"
                               data-category-id="{{ $category->id }}"
                               class="sc-category-card js-chip {{ request('category_id') == $category->id ? 'active' : '' }}"
                               aria-current="{{ request('category_id') == $category->id ? 'true' : 'false' }}"
                               title="{{ $category->name }}">
                                <span class="sc-category-icon">
                                    <x-category-icon :category="$category" />
                                </span>
                                <span class="sc-category-copy">
                                    <span class="sc-category-name">{{ $category->name }}</span>
                                    <span class="sc-category-count">{{ $category->available_services_count }} available</span>
                                </span>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <div class="row g-4">

            {{-- ===== FILTER SIDEBAR ===== --}}
            <aside class="col-lg-3">

                {{-- button to open filters on phones/tablets (hidden on desktop) --}}
                <button class="btn btn-outline-teal w-100 mb-3 d-lg-none" type="button"
                        data-bs-toggle="collapse" data-bs-target="#filterPanel"
                        aria-expanded="false" aria-controls="filterPanel">
                    <i class="bi bi-sliders me-1"></i> Filters
                </button>

                {{-- collapsed on mobile, always open on desktop --}}
                <div class="collapse d-lg-block" id="filterPanel">
                    <div class="card sc-filter">
                        <div class="card-body p-4">
                            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-funnel me-1"></i> Filters</h2>

                            {{-- category dropdown --}}
                            <div class="mb-3">
                                <label for="category_id" class="form-label small fw-semibold">Category</label>
                                <select name="category_id" id="category_id" class="form-select">
                                    <option value="">All categories</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}"
                                            @selected(request('category_id') == $category->id)> {{-- keep the choice selected --}}
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- price range --}}
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Price (GH₵)</label>
                                <div class="d-flex gap-2">
                                    <input type="number" name="min_price" class="form-control" min="0" step="any"
                                           placeholder="Min" value="{{ request('min_price') }}">
                                    <input type="number" name="max_price" class="form-control" min="0" step="any"
                                           placeholder="Max" value="{{ request('max_price') }}">
                                </div>
                            </div>

                            {{-- sort order --}}
                            <div class="mb-4">
                                <label for="sort" class="form-label small fw-semibold">Sort by</label>
                                <select name="sort" id="sort" class="form-select">
                                    <option value="newest" @selected(request('sort', 'newest') === 'newest')>Newest</option>
                                    <option value="price_low" @selected(request('sort') === 'price_low')>Price: low to high</option>
                                    <option value="price_high" @selected(request('sort') === 'price_high')>Price: high to low</option>
                                </select>
                            </div>

                            {{-- buttons --}}
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-teal">Apply filters</button>
                                <a href="{{ route('services.index') }}" class="btn btn-link text-muted btn-sm text-decoration-none js-clear-all">Clear filters</a>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>

            {{-- ===== RESULTS (replaced by live search) ===== --}}
            {{-- aria-live tells screen readers when the results change --}}
            <section class="col-lg-9" id="results" aria-live="polite">
                @include('services.partials.results')
            </section>
        </div>
    </div>
</form>
@endsection

{{-- the live search script, added to the bottom of the layout --}}
@push('scripts')
    <script src="{{ asset('js/services-search.js') }}"></script>
@endpush

@push('styles')
    <style>
        .sc-category-card {
            display: flex;
            min-height: 82px;
            height: 100%;
            align-items: center;
            gap: .75rem;
            padding: .8rem;
            border: 1px solid var(--theme-border);
            border-radius: .9rem;
            background: var(--theme-surface);
            color: var(--theme-text);
            text-decoration: none;
            box-shadow: var(--sc-shadow);
            transition: border-color .18s ease, background-color .18s ease, transform .18s ease;
        }
        .sc-category-card:hover {
            border-color: var(--sc-teal);
            color: var(--sc-teal);
            transform: translateY(-2px);
        }
        .sc-category-card.active {
            border-color: var(--sc-teal);
            background: var(--sc-teal-light);
            color: var(--sc-navy);
        }
        .sc-category-icon {
            display: inline-flex;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            align-items: center;
            justify-content: center;
            border-radius: .75rem;
            background: rgba(14, 124, 116, .1);
            color: var(--sc-teal);
        }
        .sc-category-copy { display: grid; min-width: 0; gap: .15rem; }
        .sc-category-name { overflow: hidden; font-size: .86rem; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
        .sc-category-count { color: var(--theme-muted); font-size: .74rem; }
        html[data-theme="dark"] .sc-category-card.active { background: #214b49; color: #e2e8ef; }
        html[data-theme="dark"] .sc-category-icon { background: #294944; color: #9ce5dc; }
        @media (prefers-reduced-motion: reduce) {
            .sc-category-card { transition: none; }
            .sc-category-card:hover { transform: none; }
        }
    </style>
@endpush
