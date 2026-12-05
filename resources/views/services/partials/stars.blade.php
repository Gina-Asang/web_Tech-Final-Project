{{-- Shows a row of 5 stars for a rating. Used by the service card AND the Reviews section.
     Needs: $rating = a number from 0 to 5 (e.g. 4 or 4.3). Optional: $size = a CSS font size (default 1rem). --}}
@php
    // round to the nearest HALF star: 4.3 -> 4.5, 4.2 -> 4.0. (x2, round to a whole number, then /2)
    $rounded = round($rating * 2) / 2;
@endphp

{{-- aria-label gives screen readers the meaning ("4.5 out of 5 stars") while the icons below are hidden from them --}}
<span class="text-warning text-nowrap" style="font-size: {{ $size ?? '1rem' }}" role="img" aria-label="{{ $rating }} out of 5 stars">
    {{-- loop for star positions 1 to 5 --}}
    @for ($i = 1; $i <= 5; $i++)
        @if ($rounded >= $i)
            {{-- the rating covers this whole star -> filled star --}}
            <i class="bi bi-star-fill" aria-hidden="true"></i>
        @elseif ($rounded >= $i - 0.5)
            {{-- the rating covers only half of this star -> half star --}}
            <i class="bi bi-star-half" aria-hidden="true"></i>
        @else
            {{-- the rating does not reach this star -> empty outline star --}}
            <i class="bi bi-star" aria-hidden="true"></i>
        @endif
    @endfor
</span>
