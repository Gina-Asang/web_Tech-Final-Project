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
            {{-- one service card (same card is used on the details page) --}}
            @include('services.partials.card', ['service' => $service, 'index' => $loop->index])
        @endforeach
    </div>

    {{-- page links, styled with Bootstrap 5 --}}
    <div class="mt-5 d-flex justify-content-center">
        {{ $services->links('pagination::bootstrap-5') }}
    </div>
@endif
