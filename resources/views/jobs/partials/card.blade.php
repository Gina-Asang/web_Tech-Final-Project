{{-- One job card on Browse Jobs.
     Needs: $job (an Opportunity, with employer.businessProfile loaded). Optional: $index for the staggered animation. --}}
@php
    // the company name (business profile name, or the employer's own name as a fallback)
    $company = $job->companyName();

    // the company's initials for the little square logo, e.g. "TechHub Ghana" -> "TG"
    $initials = collect(explode(' ', $company)) // split the name into words
        ->filter()                              // drop empty bits (double spaces)
        ->take(2)                               // only the first two words
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1))) // first letter of each, in capitals
        ->join('');                             // stick them together
@endphp

<div class="col">
    {{-- --i sets the animation delay so the cards appear one after another --}}
    <article class="card sc-card h-100" style="--i: {{ $index ?? 0 }}">
        <div class="card-body d-flex flex-column p-4">

            {{-- top row: logo + title + company --}}
            <div class="d-flex gap-3 mb-3">
                <span class="sc-logo" aria-hidden="true">{{ $initials }}</span> {{-- aria-hidden: screen readers skip decoration --}}
                <div class="min-w-0"> {{-- min-w-0 lets long titles wrap instead of overflowing --}}
                    <h3 class="h6 fw-bold text-navy mb-1 sc-wrap">{{ $job->title }}</h3>
                    <p class="small text-muted mb-0 sc-wrap">{{ $company }}</p>
                </div>
            </div>

            {{-- little badges: job type and work arrangement --}}
            <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="badge sc-badge">{{ $job->typeLabel() }}</span>
                <span class="badge sc-badge-muted">{{ $job->arrangementLabel() }}</span>
            </div>

            {{-- location and pay --}}
            <p class="small mb-1 sc-wrap"><i class="bi bi-geo-alt-fill text-teal me-1"></i>{{ $job->location }}</p>
            <p class="small mb-3 sc-pay"><i class="bi bi-cash-stack me-1"></i>{{ $job->formattedCompensation() }}</p>

            {{-- deadline. mt-auto pushes this and the button to the bottom, so all cards line up.
                 Closing within 3 days -> shown in orange (sc-soon) as a warning. --}}
            <p class="small mt-auto mb-3 {{ $job->closingSoon() ? 'sc-soon' : 'text-muted' }}">
                <i class="bi bi-calendar-event me-1"></i>{{ $job->deadlineText() }}
                {{-- <time> marks it as a date for screen readers and search engines --}}
                <time datetime="{{ $job->deadline->toDateString() }}" class="text-muted fw-normal">({{ $job->deadline->format('j M Y') }})</time>
            </p>

            {{-- link to the job details page. route('jobs.show', $job) builds /jobs/{id} from the route's name --}}
            <a href="{{ route('jobs.show', $job) }}" class="btn btn-teal w-100">
                View job <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </article>
</div>
