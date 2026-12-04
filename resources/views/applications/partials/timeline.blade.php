{{-- The status timeline of one application, oldest at the top:
       ● Submitted       4 Dec 2026, 10:15
       ● Under review    5 Dec 2026, 09:02
       ● Shortlisted     6 Dec 2026, 14:40
     Used on My Applications (job seeker) and on Manage Applicants (employer).
     Needs: $history (the application's statusHistory, already loaded). --}}
<ol class="sc-timeline list-unstyled mb-0">
    @foreach ($history as $entry)
        <li class="d-flex gap-3 pb-3 position-relative">
            {{-- the coloured dot (same colour as the status badge). aria-hidden: screen readers skip decoration --}}
            <span class="sc-dot badge rounded-circle {{ $entry->colour() }}" aria-hidden="true">&nbsp;</span>
            <div>
                <span class="fw-semibold text-navy">{{ $entry->newStatusLabel() }}</span>
                {{-- <time> marks it as a date for screen readers; the title shows "3 days ago" when hovered --}}
                <time class="d-block small text-muted" datetime="{{ $entry->created_at->toIso8601String() }}"
                      title="{{ $entry->created_at->diffForHumans() }}">
                    {{ $entry->created_at->format('j M Y, H:i') }}
                </time>
            </div>
        </li>
    @endforeach
</ol>
