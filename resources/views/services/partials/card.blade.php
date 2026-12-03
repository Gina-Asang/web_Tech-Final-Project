{{-- One service card (used on Browse Services and in "Related services" on the details page).
     Needs: $service (with provider and category loaded). Optional: $index for the staggered animation. --}}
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
    <div class="card sc-card h-100" style="--i: {{ $index ?? 0 }}">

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

            {{-- details button: opens this service's details page --}}
            <a href="{{ route('services.show', $service->id) }}" class="btn btn-teal w-100">
                View details <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
</div>
