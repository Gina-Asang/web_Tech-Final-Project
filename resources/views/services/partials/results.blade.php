{{-- The results area: count, cards, empty state and page links.
     Used by the page AND by the live search API, so both look the same. --}}

@if ($services->isEmpty())
    {{-- EMPTY STATE: nothing matched --}}
    <div class="card sc-empty text-center py-5">
        <div class="card-body">
            <div class="sc-empty-icon mb-3"><i class="bi bi-search-heart"></i></div>
            <h2 class="h5 fw-bold text-navy">No services match your search</h2>
            <p class="text-muted mb-4">Try another keyword, a nearby location or a wider price range.</p>
            <a href="{{ route('services.index') }}" class="btn btn-teal px-4 js-clear-all">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Clear filters
            </a>
        </div>
    </div>
@else
    {{-- how many results --}}
    <p class="text-muted small mb-3">
        <span class="fw-semibold text-navy">{{ $services->total() }}</span> service(s) found
    </p>

    {{-- grid: 1 column phone, 2 tablet, 3 desktop --}}
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
        @foreach ($services as $service)
            @php
                // provider initials, e.g. "Akosua Mensah" -> "AM"
                $initials = collect(explode(' ', $service->provider->name))
                    ->filter()
                    ->take(2)
                    ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                    ->join('');
            @endphp

            <div class="col">
                {{-- --i sets the animation delay so cards appear one after another --}}
                <div class="card sc-card h-100" style="--i: {{ $loop->index }}">

                    {{-- coloured top banner with the category icon --}}
                    <div class="sc-card-banner {{ $service->category->type === 'formal' ? 'formal' : 'informal' }}">
                        <i class="bi {{ $service->category->icon() }}"></i>
                    </div>

                    <div class="card-body d-flex flex-column p-4">

                        {{-- category badge --}}
                        <span class="badge sc-badge align-self-start mb-2">{{ $service->category->name }}</span>

                        {{-- title --}}
                        <h3 class="h6 fw-bold text-navy mb-3">{{ $service->title }}</h3>

                        {{-- provider with initials avatar --}}
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="sc-avatar">{{ $initials }}</span>
                            <span class="small fw-medium">{{ $service->provider->name }}</span>
                        </div>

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

                        {{-- details button (the details page is not built yet) --}}
                        <a href="{{ url('/services/' . $service->id) }}" class="btn btn-teal w-100">
                            View details <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- page links, styled with Bootstrap 5 --}}
    <div class="mt-5 d-flex justify-content-center">
        {{ $services->links('pagination::bootstrap-5') }}
    </div>
@endif
