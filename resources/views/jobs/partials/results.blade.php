{{-- The results area: how many were found, the job cards, "nothing found", and page links.
     Used by the Browse Jobs page AND by the live-search API (Api\OpportunityController), so both look the same.
     Needs: $jobs (a paginated list of Opportunity models). --}}

@if ($jobs->isEmpty())
    {{-- EMPTY STATE: no job matched the filters --}}
    <div class="card sc-empty text-center py-5">
        <div class="card-body">
            <div class="sc-empty-icon mb-3"><i class="bi bi-briefcase"></i></div>
            <h2 class="h5 fw-bold text-navy">No jobs match your search</h2>
            <p class="text-muted mb-4">Try a different keyword, a nearby town, or remove some filters.</p>
            <a href="{{ route('jobs.index') }}" class="btn btn-teal px-4">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Clear filters
            </a>
        </div>
    </div>
@else
    {{-- how many results in total (not just on this page) --}}
    <p class="text-muted small mb-3">
        <span class="fw-semibold text-navy">{{ $jobs->total() }}</span> open {{ Str::plural('job', $jobs->total()) }} found
    </p>

    {{-- one card per row on phones, two side by side from xl (1200px) up --}}
    <div class="row row-cols-1 row-cols-xl-2 g-4">
        @foreach ($jobs as $job)
            {{-- $loop->index = 0, 1, 2... used to stagger the card animation --}}
            @include('jobs.partials.card', ['job' => $job, 'index' => $loop->index])
        @endforeach
    </div>

    {{-- page links (1, 2, 3, Next) styled with Bootstrap 5. Only shown if there is more than one page. --}}
    <div class="mt-5 d-flex justify-content-center">
        {{ $jobs->links('pagination::bootstrap-5') }}
    </div>
@endif
