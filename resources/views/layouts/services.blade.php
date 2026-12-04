{{-- TEMPORARY layout for the Services pages. Switch to layouts.app once the main layout exists. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1"> {{-- works on phones --}}
    <title>@yield('title', 'SkillConnect')</title> {{-- page title, set by each page --}}

    {{-- Inter font from Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Bootstrap 5 and Bootstrap Icons from a CDN --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        /* ===== Brand colours ===== */
        :root {
            --sc-navy: #0B2545;
            --sc-navy-2: #13315C;      /* lighter navy for gradients */
            --sc-teal: #0E7C74;
            --sc-teal-dark: #0a5f59;   /* teal on hover */
            --sc-teal-light: #D7F0EC;
            --sc-gold: #F2B705;
            --sc-bg: #FAF8F5;          /* warm off-white page background */
            --sc-radius: 1rem;         /* rounded corners */
            --sc-shadow: 0 4px 14px rgba(11, 37, 69, .08);        /* soft shadow */
            --sc-shadow-lg: 0 14px 32px rgba(11, 37, 69, .16);    /* bigger shadow on hover */
        }

        /* ===== Page basics ===== */
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background-color: var(--sc-bg);
            color: #1f2937;
        }

        /* ===== Colour helpers ===== */
        .bg-navy { background-color: var(--sc-navy) !important; }
        .text-navy { color: var(--sc-navy) !important; }
        .text-teal { color: var(--sc-teal) !important; }
        .text-gold { color: var(--sc-gold) !important; }

        /* ===== Buttons ===== */
        .btn { transition: all .2s ease; }  /* smooth hover changes */
        .btn-teal { background-color: var(--sc-teal); border-color: var(--sc-teal); color: #fff; }
        .btn-teal:hover, .btn-teal:focus { background-color: var(--sc-teal-dark); border-color: var(--sc-teal-dark); color: #fff; transform: translateY(-1px); }
        .btn-teal:active { transform: translateY(0); }
        .btn-outline-teal { border-color: var(--sc-teal); color: var(--sc-teal); }
        .btn-outline-teal:hover { background-color: var(--sc-teal); color: #fff; }

        /* ===== Top bar ===== */
        .sc-navbar { background-color: var(--sc-navy); }
        .sc-navbar .nav-link { color: rgba(255,255,255,.85); transition: color .2s ease; }
        .sc-navbar .nav-link:hover { color: #fff; }

        /* ===== Hero banner ===== */
        .sc-hero {
            background: linear-gradient(135deg, var(--sc-navy) 0%, var(--sc-navy-2) 60%, var(--sc-teal) 140%);
            color: #fff;
            padding: 4rem 0 5rem;
        }
        .sc-hero h1 { font-weight: 800; letter-spacing: -.02em; animation: sc-fade-in .8s ease both; }
        .sc-hero p { color: rgba(255,255,255,.8); animation: sc-fade-in .8s ease .15s both; }

        /* white rounded search box inside the hero */
        .sc-search {
            background: #fff;
            border-radius: 999px;
            padding: .5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,.18);
            animation: sc-fade-in .8s ease .3s both;
        }
        .sc-search .form-control { border: 0; box-shadow: none; }
        .sc-search .input-group-text { background: transparent; border: 0; color: var(--sc-teal); }
        .sc-search .btn { border-radius: 999px; padding-left: 1.75rem; padding-right: 1.75rem; }
        @media (max-width: 767.98px) {
            .sc-search { border-radius: var(--sc-radius); } /* less round on phones, where fields stack */
        }
        .sc-search { position: relative; z-index: 10; } /* keeps the dropdown above the chips */

        /* "x" clear button inside the keyword box */
        .sc-clear { border: 0; color: #9ca3af; padding: 0 .75rem !important; }
        .sc-clear:hover { color: var(--sc-navy); transform: none; }

        /* ===== Suggestions dropdown ===== */
        .sc-search-field { position: relative; } /* dropdown is placed under this */
        .sc-suggest {
            position: absolute;
            top: calc(100% + .5rem);
            left: 0;
            right: 0;
            margin: 0;
            padding: .4rem;
            background: #fff;
            border-radius: .85rem;
            box-shadow: var(--sc-shadow-lg);
            text-align: left;
            max-height: 320px;
            overflow-y: auto;
            animation: sc-fade-in .15s ease both;
        }
        .sc-suggest-item {
            display: flex;
            align-items: center;
            gap: .65rem;
            padding: .55rem .75rem;
            border-radius: .6rem;
            color: #374151;
            cursor: pointer;
            transition: background-color .15s ease;
        }
        .sc-suggest-item strong { color: var(--sc-navy); } /* the matching part */
        .sc-suggest-item.active { background: var(--sc-teal-light); } /* highlighted by arrows or mouse */
        .sc-suggest-icon { color: var(--sc-teal); }
        .sc-suggest-type { font-size: .7rem; color: #9ca3af; text-transform: uppercase; letter-spacing: .04em; }

        /* fade the results a little while new ones load */
        #results { transition: opacity .2s ease; }
        #results.is-loading { opacity: .5; pointer-events: none; }

        /* ===== Category chips ===== */
        .sc-chips {
            margin-top: -1.75rem;          /* overlap the bottom of the hero */
            overflow-x: auto;              /* scroll sideways */
            scrollbar-width: none;         /* hide scrollbar (Firefox) */
        }
        .sc-chips::-webkit-scrollbar { display: none; } /* hide scrollbar (Chrome/Safari) */
        .sc-chip {
            white-space: nowrap;
            border-radius: 999px;
            padding: .5rem 1rem;
            background: #fff;
            color: var(--sc-navy);
            border: 1px solid rgba(11,37,69,.1);
            box-shadow: var(--sc-shadow);
            text-decoration: none;
            font-weight: 500;
            font-size: .9rem;
            transition: all .2s ease;
        }
        .sc-chip:hover { border-color: var(--sc-teal); color: var(--sc-teal); transform: translateY(-2px); }
        .sc-chip.active { background: var(--sc-teal); border-color: var(--sc-teal); color: #fff; }

        /* ===== Filter sidebar ===== */
        .sc-filter {
            border: 0;
            border-radius: var(--sc-radius);
            box-shadow: var(--sc-shadow);
        }
        @media (min-width: 992px) {
            .sc-filter { position: sticky; top: 1.5rem; } /* stays in view while scrolling on desktop */
        }
        .sc-filter .form-control, .sc-filter .form-select { border-radius: .65rem; }
        .form-control:focus, .form-select:focus {
            border-color: var(--sc-teal);
            box-shadow: 0 0 0 .2rem rgba(14,124,116,.2);
        }

        /* ===== Service cards ===== */
        .sc-card {
            border: 0;
            border-radius: var(--sc-radius);
            overflow: hidden;
            box-shadow: var(--sc-shadow);
            transition: transform .25s ease, box-shadow .25s ease;
            animation: sc-slide-up .5s ease both;
            animation-delay: calc(var(--i, 0) * 70ms); /* each card waits a bit longer = staggered */
        }
        .sc-card:hover { transform: translateY(-6px); box-shadow: var(--sc-shadow-lg); }

        /* coloured top area with the big icon */
        .sc-card-banner {
            height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
        }
        .sc-card-banner.informal { background: var(--sc-teal-light); color: var(--sc-teal); }
        .sc-card-banner.formal { background: linear-gradient(135deg, var(--sc-navy), var(--sc-navy-2)); color: #fff; }
        .sc-card-banner i { transition: transform .3s ease; }
        .sc-card:hover .sc-card-banner i { transform: scale(1.15); } /* icon grows on hover */

        /* banner that holds a cover PHOTO instead of an icon (see partials/card.blade.php) */
        .sc-card-cover { overflow: hidden; background: #e5e7eb; } /* grey shows while the photo loads */
        .sc-card-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;            /* fill the box without stretching; extra edges are cropped */
            transition: transform .3s ease;
        }
        .sc-card:hover .sc-card-cover img { transform: scale(1.06); } /* gentle zoom on hover, like the icon */

        .sc-badge {
            background: var(--sc-teal-light);
            color: var(--sc-teal);
            font-weight: 600;
            border-radius: 999px;
        }

        /* round avatar with the provider's initials */
        .sc-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--sc-navy);
            color: #fff;
            font-size: .75rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .sc-price { color: var(--sc-teal); font-weight: 800; font-size: 1.1rem; }

        /* ===== Empty state ===== */
        .sc-empty {
            border: 0;
            border-radius: var(--sc-radius);
            box-shadow: var(--sc-shadow);
            animation: sc-slide-up .5s ease both;
        }
        .sc-empty-icon {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            background: var(--sc-teal-light);
            color: var(--sc-teal);
            font-size: 2.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* ===== Pagination in brand colours ===== */
        .pagination {
            --bs-pagination-color: var(--sc-navy);
            --bs-pagination-hover-color: var(--sc-teal);
            --bs-pagination-focus-color: var(--sc-teal);
            --bs-pagination-active-bg: var(--sc-teal);
            --bs-pagination-active-border-color: var(--sc-teal);
            --bs-pagination-focus-box-shadow: 0 0 0 .2rem rgba(14,124,116,.2);
        }

        /* ===== Animations ===== */
        @keyframes sc-fade-in {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes sc-slide-up {
            from { opacity: 0; transform: translateY(24px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* turn animations off for people who prefer less motion */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
            }
            .sc-card:hover, .sc-chip:hover, .btn:hover { transform: none !important; }
        }
    </style>

    {{-- page-specific styles (added with @push('styles')) --}}
    @stack('styles')
</head>
<body>

    {{-- top bar --}}
    <nav class="navbar sc-navbar navbar-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ url('/') }}">
                <i class="bi bi-people-fill text-gold me-1"></i> SkillConnect
            </a>
            {{-- right side of the bar: a flex row so the link and the button sit side by side --}}
            <div class="d-flex align-items-center gap-3">
                <a class="nav-link" href="{{ route('services.index') }}">Browse Services</a>

                @if (auth()->check() && auth()->user()->account_type === 'business')
                {{-- "My services" link: route('my-services.index') becomes /my-services, which runs
                     ServiceController@myServices and lists ALL of the current user's services (draft, active, paused).
                     request()->routeIs('my-services.*') is true while we are ON that page, so the link is
                     shown in bold white (and aria-current tells screen readers "you are here"). --}}
                <a class="nav-link {{ request()->routeIs('my-services.*') ? 'text-white fw-semibold' : '' }}"
                   href="{{ route('my-services.index') }}"
                   @if (request()->routeIs('my-services.*')) aria-current="page" @endif>
                    My services
                </a>

                {{-- "Post a service" button: route('services.create') turns the route NAME from
                     routes/web.php into the real URL (/services/create). Clicking it sends a GET request
                     to that URL, which runs ServiceController@create and shows the form. --}}
                <a class="btn btn-teal btn-sm rounded-pill px-3" href="{{ route('services.create') }}">
                    <i class="bi bi-plus-lg me-1"></i> Post a service
                </a>
                @endif
            </div>
        </div>
    </nav>

    {{-- ===== SUCCESS MESSAGE (shown once, on whichever page we land on) =====
         After saving, the controller does ->with('success', '...'). That stores the text in the
         session for exactly ONE next page load (a "flash" message). session('success') reads it here.
         It is placed in the layout so it works on both the details page and the form page.
         If there is no message, the @if is false and nothing is shown. --}}
    @if (session('success'))
        <div class="container mt-3">
            {{-- alert-dismissible + the close button lets the user hide it (uses Bootstrap's JS) --}}
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-0" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i>
                {{-- {{ }} escapes the text, so any HTML inside it is shown as plain text (safe) --}}
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    @endif

    {{-- ===== ERROR MESSAGE (shown once) =====
         Works exactly like the success message above, but for actions that were BLOCKED, e.g.
         ->with('error', 'A draft service cannot be changed to paused...') from ServiceController@updateStatus.
         Red (alert-danger) so the user notices that nothing was changed. --}}
    @if (session('error'))
        <div class="container mt-3">
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-0" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    @endif

    {{-- each page's content goes here --}}
    <main>
        @yield('content')
    </main>

    {{-- Bootstrap's JavaScript (needed for the mobile filter toggle) --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    {{-- page-specific scripts (added with @push('scripts')) --}}
    @stack('scripts')
</body>
</html>
