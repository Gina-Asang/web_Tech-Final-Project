@props(['category' => null, 'icon' => null, 'size' => 22, 'class' => ''])

@php($iconName = $icon ?? $category?->iconIdentifier() ?? 'shapes')

{{-- Category illustrations use consistent Lucide-style SVG strokes and fall back to "shapes". --}}
<svg xmlns="http://www.w3.org/2000/svg"
     width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24"
     fill="none" stroke="currentColor" stroke-width="1.8"
     stroke-linecap="round" stroke-linejoin="round"
     class="category-icon {{ $class }}" aria-hidden="true" focusable="false">
    @switch($iconName)
        @case('house')
            <path d="m3 10 9-7 9 7"></path>
            <path d="M5 9v12h14V9"></path>
            <path d="M9 21v-8h6v8"></path>
            @break
        @case('sparkles')
            <path d="m12 3 1.9 5.8a2 2 0 0 0 1.3 1.3L21 12l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 21l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 12l5.8-1.9a2 2 0 0 0 1.3-1.3L12 3Z"></path>
            <path d="M5 3v4M3 5h4M19 17v4M17 19h4"></path>
            @break
        @case('scissors')
            <circle cx="6" cy="6" r="3"></circle>
            <circle cx="6" cy="18" r="3"></circle>
            <path d="m8.1 8.1 12.8 12.8M14.8 9.2 20.9 3M8.1 15.9l4.4-4.4"></path>
            @break
        @case('shirt')
            <path d="M20.4 4.1 16 2a4 4 0 0 1-8 0L3.6 4.1A2 2 0 0 0 2.3 6v1a1 1 0 0 0 1 1H5v13h14V8h1.7a1 1 0 0 0 1-1V6a2 2 0 0 0-1.3-1.9Z"></path>
            @break
        @case('camera')
            <path d="M14 4h-4L8 7H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-4l-2-3Z"></path>
            <circle cx="12" cy="13" r="3"></circle>
            @break
        @case('laptop')
            <rect x="3" y="4" width="18" height="13" rx="2"></rect>
            <path d="M2 21h20M8 21l1-4m7 4-1-4"></path>
            @break
        @case('graduation-cap')
            <path d="m2 10 10-5 10 5-10 5-10-5Z"></path>
            <path d="M6 12v5c3.5 2.7 8.5 2.7 12 0v-5M22 10v6"></path>
            @break
        @case('chef-hat')
            <path d="M6 13a4 4 0 0 1-1.8-7.6A5 5 0 0 1 14 4.2a4 4 0 0 1 5 5.8 3.5 3.5 0 0 1-1 6.7V21H6v-8Z"></path>
            <path d="M6 17h12"></path>
            @break
        @case('calendar-days')
            <rect x="3" y="4" width="18" height="17" rx="2"></rect>
            <path d="M16 2v4M8 2v4M3 9h18M8 13h.01M12 13h.01M16 13h.01M8 17h.01M12 17h.01"></path>
            @break
        @case('truck')
            <path d="M2 5h12v12H2zM14 9h4l4 4v4h-8"></path>
            <circle cx="6.5" cy="18.5" r="2.5"></circle>
            <circle cx="17.5" cy="18.5" r="2.5"></circle>
            @break
        @case('car')
            <path d="m5 17-1 3M19 17l1 3M3 13l2-7h14l2 7v4H3v-4Z"></path>
            <path d="M5 13h14M7 17h.01M17 17h.01"></path>
            @break
        @case('briefcase-business')
            <rect x="3" y="7" width="18" height="14" rx="2"></rect>
            <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2"></path>
            @break
        @case('heart-pulse')
            <path d="M20.8 8.6c0 5.1-8.8 11.4-8.8 11.4S3.2 13.7 3.2 8.6A4.6 4.6 0 0 1 12 6.4a4.6 4.6 0 0 1 8.8 2.2Z"></path>
            <path d="M3 12h4l2-3 3 6 2-3h7"></path>
            @break
        @default
            <circle cx="7" cy="7" r="4"></circle>
            <rect x="13" y="3" width="8" height="8" rx="1"></rect>
            <path d="m4 17 4-4 4 4-4 4-4-4ZM16 15l4 6h-8l4-6Z"></path>
    @endswitch
</svg>
