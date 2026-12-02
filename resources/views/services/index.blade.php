{{-- use the temporary services layout --}}
@extends('layouts.services')

{{-- browser tab title --}}
@section('title', 'Browse Services | SkillConnect')

@section('content')
<div class="container">

    {{-- page heading --}}
    <h1 class="h3 fw-bold text-navy mb-3">Browse Services</h1>

    {{-- one form for the search bar AND the sidebar, so all filters are sent together --}}
    <form method="GET" action="{{ route('services.index') }}">

        {{-- SEARCH BAR: keyword + location --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-md-6">
                        <input type="text" name="search" class="form-control"
                               placeholder="What do you need? e.g. braids, plumber"
                               value="{{ request('search') }}"> {{-- keeps what the user typed --}}
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="location" class="form-control"
                               placeholder="Location, e.g. Accra"
                               value="{{ request('location') }}">
                    </div>
                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn btn-teal">Search</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">

            {{-- FILTER SIDEBAR --}}
            <aside class="col-lg-3 mb-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="h6 fw-bold text-navy">Filters</h2>

                        {{-- category dropdown --}}
                        <div class="mb-3">
                            <label for="category_id" class="form-label small">Category</label>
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
                            <label class="form-label small">Price (GH₵)</label>
                            <div class="d-flex gap-2">
                                <input type="number" name="min_price" class="form-control" min="0" step="any"
                                       placeholder="Min" value="{{ request('min_price') }}">
                                <input type="number" name="max_price" class="form-control" min="0" step="any"
                                       placeholder="Max" value="{{ request('max_price') }}">
                            </div>
                        </div>

                        {{-- sort order --}}
                        <div class="mb-3">
                            <label for="sort" class="form-label small">Sort by</label>
                            <select name="sort" id="sort" class="form-select">
                                <option value="newest" @selected(request('sort', 'newest') === 'newest')>Newest</option>
                                <option value="price_low" @selected(request('sort') === 'price_low')>Price: low to high</option>
                                <option value="price_high" @selected(request('sort') === 'price_high')>Price: high to low</option>
                            </select>
                        </div>

                        {{-- buttons --}}
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-teal">Apply filters</button>
                            <a href="{{ route('services.index') }}" class="btn btn-outline-secondary btn-sm">Clear filters</a>
                        </div>
                    </div>
                </div>
            </aside>

            {{-- RESULTS --}}
            <section class="col-lg-9">

                @if ($services->isEmpty())
                    {{-- EMPTY STATE: nothing matched --}}
                    <div class="card shadow-sm text-center py-5">
                        <div class="card-body">
                            <h2 class="h5 text-navy">No services found</h2>
                            <p class="text-muted">Try a different keyword, location or price range.</p>
                            <a href="{{ route('services.index') }}" class="btn btn-teal">Clear filters</a>
                        </div>
                    </div>
                @else
                    {{-- how many results --}}
                    <p class="text-muted small">{{ $services->total() }} service(s) found</p>

                    {{-- 3-column grid of service cards --}}
                    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
                        @foreach ($services as $service)
                            <div class="col">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body d-flex flex-column">

                                        {{-- category --}}
                                        <span class="badge bg-navy align-self-start mb-2">{{ $service->category->name }}</span>

                                        {{-- title --}}
                                        <h3 class="h6 fw-bold text-navy">{{ $service->title }}</h3>

                                        {{-- provider and location --}}
                                        <p class="small text-muted mb-1">By {{ $service->provider->name }}</p>
                                        <p class="small text-muted mb-3">📍 {{ $service->location }}</p>

                                        {{-- price, shown differently for each price type --}}
                                        <p class="fw-bold text-teal mt-auto mb-3">
                                            @switch($service->price_type)
                                                @case('negotiable')
                                                    Negotiable
                                                    @break
                                                @case('starting_from')
                                                    From GH₵{{ number_format($service->price, 2) }}
                                                    @break
                                                @case('hourly')
                                                    GH₵{{ number_format($service->price, 2) }} / hour
                                                    @break
                                                @default
                                                    GH₵{{ number_format($service->price, 2) }} {{-- fixed price --}}
                                            @endswitch
                                        </p>

                                        {{-- details button (the details page is not built yet) --}}
                                        <a href="{{ url('/services/' . $service->id) }}" class="btn btn-outline-teal btn-sm">View details</a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- page links, styled with Bootstrap 5 --}}
                    <div class="mt-4">
                        {{ $services->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </section>
        </div>
    </form>
</div>
@endsection
