{{-- Turns a block of text into a bullet list, one bullet per line.
     e.g. "Build pages\nFix bugs" -> • Build pages  • Fix bugs
     Needs: $text (a string). Used on the job details page for responsibilities and qualifications. --}}
@php
    // preg_split cuts the text at every line break (\r\n = Windows, \n = Mac/Linux, \r = very old Macs).
    // map(trim) removes spaces at the ends; filter() drops empty lines.
    $lines = collect(preg_split('/\r\n|\r|\n/', $text))->map(fn ($line) => trim($line))->filter();
@endphp

@if ($lines->count() > 1)
    {{-- several lines -> a bullet list --}}
    <ul class="mb-0 ps-3">
        @foreach ($lines as $line)
            <li class="mb-1 sc-wrap">{{ $line }}</li> {{-- {{ }} escapes the text, so typed HTML can't run --}}
        @endforeach
    </ul>
@else
    {{-- just one line -> a normal paragraph --}}
    <p class="mb-0 sc-wrap">{{ $lines->first() }}</p>
@endif
