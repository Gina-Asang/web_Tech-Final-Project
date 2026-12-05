{{-- Shows a row of 5 stars for a rating. Used by the service card AND the Reviews section.
     Needs: $rating = a number from 0 to 5 (e.g. 4 or 4.3). Optional: $size = a CSS font size (default 1rem). --}}
{{-- The next block is plain PHP code inside the Blade page (it starts with the php directive and ends with the endphp directive). --}}
@php
    // round to the nearest HALF star: 4.3 -> 4.5, 4.2 -> 4.0. (x2, round to a whole number, then /2)
    // $rating * 2 doubles the rating; round() makes it a whole number; / 2 halves it again, so the result is a multiple of 0.5.
    $rounded = round($rating * 2) / 2;
@endphp {{-- end of the PHP block --}}

{{-- THE WRAPPER <span> around the 5 stars. What each attribute does:
       class="text-warning text-nowrap" -> text-warning = Bootstrap's yellow/gold text colour, so the star icons are gold.
                                           text-nowrap = never wrap the stars onto a second line, so they always stay in one row.
       style="font-size: {{ $size ?? '1rem' }}" -> the size of the stars. $size ?? '1rem' means: use $size if the page that
                                           included this file gave one, otherwise use 1rem (the normal text size).
       role="img"                       -> tells screen readers to treat the whole row of icons as ONE picture, not 5 separate items.
       aria-label="{{ $rating }} out of 5 stars" -> the text a screen reader reads out for that picture, e.g. "4.5 out of 5 stars".
                                           The icons inside are hidden from screen readers (aria-hidden), so this label is the only thing they hear. --}}
<span class="text-warning text-nowrap" style="font-size: {{ $size ?? '1rem' }}" role="img" aria-label="{{ $rating }} out of 5 stars">
    {{-- loop for star positions 1 to 5 --}}
    {{-- @for = a counting loop: $i starts at 1, the loop repeats while $i is 5 or less, and $i goes up by 1 each time ($i++). --}}
    @for ($i = 1; $i <= 5; $i++)
        {{-- Is the rounded rating at least $i? Example: rating 4.5 and $i = 3 -> 4.5 >= 3 is true. --}}
        @if ($rounded >= $i)
            {{-- the rating covers this whole star -> filled star --}}
            {{-- bi bi-star-fill = Bootstrap Icons: a solid star. aria-hidden="true" = screen readers skip it (the wrapper's aria-label already describes the rating). --}}
            <i class="bi bi-star-fill" aria-hidden="true"></i>
        {{-- Otherwise, does the rating reach at least half of this star? Example: rating 4.5 and $i = 5 -> 4.5 >= 4.5 is true. --}}
        @elseif ($rounded >= $i - 0.5)
            {{-- the rating covers only half of this star -> half star --}}
            {{-- bi-star-half = Bootstrap Icons: a half-filled star. --}}
            <i class="bi bi-star-half" aria-hidden="true"></i>
        {{-- Otherwise the rating does not reach this star at all. --}}
        @else
            {{-- the rating does not reach this star -> empty outline star --}}
            {{-- bi-star = Bootstrap Icons: an empty outline star. --}}
            <i class="bi bi-star" aria-hidden="true"></i>
        {{-- @endif = the end of the if / elseif / else choice. --}}
        @endif
    {{-- @endfor = the end of the loop; Blade goes back up and repeats for the next star. --}}
    @endfor
{{-- the closing tag of the wrapper <span> --}}
</span>
