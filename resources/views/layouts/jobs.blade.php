{{-- Layout for all the Jobs pages (Person 3). Copied from layouts/services.blade.php so the whole site
     keeps the same navy/teal look, with the menu changed for jobs and made to fold up on phones.
     Every job page starts with @extends('layouts.jobs') and puts its content in @section('content'). --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    {{-- "viewport" tells phones to use their real screen width instead of pretending to be a desktop --}}
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- the CSRF token: a secret code Laravel gives this page. Our JavaScript copies it into Fetch requests
         that change data, so Laravel knows the request really came from our own page (not another website). --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Jobs | SkillConnect')</title> {{-- page title, set by each page --}}

    {{-- Inter font from Google Fonts (same as the services pages) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Bootstrap 5 (ready-made styles) and Bootstrap Icons, from a CDN (a fast public file server) --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        /* ===== Brand colours (the same values as the services layout) ===== */
        :root {
            --sc-navy: #0B2545;
            --sc-navy-2: #13315C;      /* lighter navy for gradients */
            --sc-teal: #0E7C74;
            --sc-teal-dark: #0a5f59;   /* teal on hover */
            --sc-teal-light: #D7F0EC;
            --sc-gold: #F2B705;
            --sc-bg: #FAF8F5;          /* warm off-white page background */
            --sc-radius: 1rem;         /* rounded corners */
            --sc-shadow: 0 4px 14px rgba(11, 37, 69, .08);     /* soft shadow */
            --sc-shadow-lg: 0 14px 32px rgba(11, 37, 69, .16); /* bigger shadow on hover */
        }

        /* ===== Page basics ===== */
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background-color: var(--sc-bg);
            color: #1f2937;
            overflow-x: hidden; /* safety net: nothing can make the page scroll sideways on phones */
        }

        /* ===== Colour helpers ===== */
        .text-navy { color: var(--sc-navy) !important; }
        .text-teal { color: var(--sc-teal) !important; }
        .text-gold { color: var(--sc-gold) !important; }

        /* ===== Buttons ===== */
        .btn { transition: all .2s ease; }  /* smooth hover changes */
        .btn-teal { background-color: var(--sc-teal); border-color: var(--sc-teal); color: #fff; }
        .btn-teal:hover, .btn-teal:focus { background-color: var(--sc-teal-dark); border-color: var(--sc-teal-dark); color: #fff; }
        .btn-outline-teal { border-color: var(--sc-teal); color: var(--sc-teal); }
        .btn-outline-teal:hover { background-color: var(--sc-teal); color: #fff; }

        /* ===== Top bar ===== */
        .sc-navbar { background-color: var(--sc-navy); }
        .sc-navbar .nav-link { color: rgba(255,255,255,.85); transition: color .2s ease; }
        .sc-navbar .nav-link:hover, .sc-navbar .nav-link.active { color: #fff; }
        .sc-navbar .nav-link.active { font-weight: 600; }
        /* the user-name <button> that opens the dropdown: a <button> has a grey background and border by default,
           so remove them; width:100% on phones makes the whole row tappable, auto again on large screens */
        .sc-navbar .sc-user-toggle { background: none; border: 0; width: 100%; text-align: left; }
        @media (min-width: 992px) { .sc-navbar .sc-user-toggle { width: auto; } }
        /* keyboard focus: a clearly visible white outline on the dark bar (Tab key) */
        .sc-navbar .nav-link:focus-visible { outline: 2px solid #fff; outline-offset: 2px; border-radius: .35rem; }
        /* the open dropdown: white card, so the dark item text is easy to read on it;
           the current page's item uses the brand teal instead of Bootstrap's default blue */
        .sc-navbar .dropdown-menu { border: 0; border-radius: .75rem; padding: .4rem; }
        .sc-navbar .dropdown-item { border-radius: .5rem; color: #1f2937; }
        .sc-navbar .dropdown-item:hover, .sc-navbar .dropdown-item:focus { background: var(--sc-teal-light); color: var(--sc-navy); }
        .sc-navbar .dropdown-item.active { background: var(--sc-teal); color: #fff; }
        /* on phones the menu sits inside the dark collapsed bar: a little spacing shows it is a sub-menu */
        @media (max-width: 991.98px) { .sc-navbar .dropdown-menu { margin: .25rem 0 .5rem; } }

        /* ===== Hero banner (the dark band at the top of Browse Jobs) ===== */
        .sc-hero {
            background: linear-gradient(135deg, var(--sc-navy) 0%, var(--sc-navy-2) 60%, var(--sc-teal) 140%);
            color: #fff;
            padding: 3.5rem 0 4.5rem;
        }
        .sc-hero h1 { font-weight: 800; letter-spacing: -.02em; }
        .sc-hero p { color: rgba(255,255,255,.8); }

        /* white rounded search box inside the hero */
        .sc-search {
            background: #fff;
            border-radius: 999px;
            padding: .5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,.18);
        }
        .sc-search .form-control { border: 0; box-shadow: none; }
        .sc-search .input-group-text { background: transparent; border: 0; color: var(--sc-teal); }
        .sc-search .btn { border-radius: 999px; padding-left: 1.75rem; padding-right: 1.75rem; }
        @media (max-width: 767.98px) {
            .sc-search { border-radius: var(--sc-radius); } /* less round on phones, where the fields stack */
        }

        /* fade the results a little while new ones load */
        #results { transition: opacity .2s ease; }
        #results.is-loading { opacity: .5; pointer-events: none; }

        /* ===== Filter sidebar ===== */
        .sc-filter { border: 0; border-radius: var(--sc-radius); box-shadow: var(--sc-shadow); }
        @media (min-width: 992px) {
            .sc-filter { position: sticky; top: 1.5rem; } /* stays in view while scrolling on desktop */
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--sc-teal);
            box-shadow: 0 0 0 .2rem rgba(14,124,116,.2);
        }

        /* ===== Job cards ===== */
        .sc-card {
            border: 0;
            border-radius: var(--sc-radius);
            box-shadow: var(--sc-shadow);
            transition: transform .25s ease, box-shadow .25s ease;
            animation: sc-slide-up .5s ease both;
            animation-delay: calc(var(--i, 0) * 60ms); /* each card waits a bit longer = staggered */
        }
        .sc-card:hover { transform: translateY(-4px); box-shadow: var(--sc-shadow-lg); }

        /* small square "logo" with the company's first letters */
        .sc-logo {
            width: 48px;
            height: 48px;
            border-radius: .75rem;
            background: linear-gradient(135deg, var(--sc-navy), var(--sc-navy-2));
            color: #fff;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0; /* never squash it when the title is long */
        }

        .sc-badge { background: var(--sc-teal-light); color: var(--sc-teal); font-weight: 600; border-radius: 999px; }
        .sc-badge-muted { background: #eef1f5; color: var(--sc-navy); font-weight: 500; border-radius: 999px; }
        .sc-pay { color: var(--sc-teal); font-weight: 700; }
        .sc-soon { color: #b45309; font-weight: 600; } /* orange-brown: "closing soon" warning */

        /* long words (e.g. a pasted link) wrap instead of pushing the page wider than the phone */
        .sc-wrap { overflow-wrap: anywhere; }
        /* lets a box inside a flex row shrink below its content's width, so long text wraps instead of overflowing */
        .min-w-0 { min-width: 0; }

        /* ===== Status timeline (applications/partials/timeline.blade.php) ===== */
        .sc-timeline .sc-dot { width: 14px; height: 14px; padding: 0; margin-top: .3rem; flex-shrink: 0; z-index: 1; }
        /* the thin grey line joining the dots: drawn under every entry except the last one */
        .sc-timeline li:not(:last-child)::before {
            content: '';
            position: absolute;
            left: 6px;            /* the middle of the 14px dot */
            top: 1.2rem;
            bottom: 0;
            width: 2px;
            background: #e5e7eb;
        }

        /* ===== Empty state ("nothing found") ===== */
        .sc-empty { border: 0; border-radius: var(--sc-radius); box-shadow: var(--sc-shadow); }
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

        /* ===== Pagination (page numbers) in brand colours ===== */
        .pagination {
            --bs-pagination-color: var(--sc-navy);
            --bs-pagination-hover-color: var(--sc-teal);
            --bs-pagination-focus-color: var(--sc-teal);
            --bs-pagination-active-bg: var(--sc-teal);
            --bs-pagination-active-border-color: var(--sc-teal);
            --bs-pagination-focus-box-shadow: 0 0 0 .2rem rgba(14,124,116,.2);
            flex-wrap: wrap; /* many page numbers wrap onto a second line on phones */
        }

        /* ===== Animations ===== */
        @keyframes sc-slide-up {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* turn animations off for people who have asked their device for less motion */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
            .sc-card:hover { transform: none !important; }
        }
    </style>

    {{-- page-specific styles (a page adds them with @push('styles')) --}}
    @stack('styles')
</head>
<body>

    {{-- ===== ACTIVE-PAGE CHECKS (PHP block, runs before the navbar is drawn) =====
         This block sits OUTSIDE the auth/guest sections, so the variable exists for BOTH logged-in users and
         visitors (a visitor never uses it, but it is never "undefined").
         $accountActive is true when the current page is one of the pages inside the user dropdown, so the name
         button is highlighted even while the menu is closed. routeIs() accepts several patterns at once.
         'business-profile.*' counts as part of My profile.
         (Do not write the at-sign directive word inside a Blade comment: Blade would treat it as a real block.) --}}
    @php
        $accountActive = request()->routeIs('profile.*', 'business-profile.*', 'applications.*', 'my-services.*');
    @endphp

    {{-- ===== TOP BAR (navigation), same design as layouts/services.blade.php =====
         navbar-expand-lg = on screens 992px wide or more the links sit in one row; on narrower screens
                            (phones, tablets) they hide behind a hamburger button and drop down when tapped.
         sc-navbar = our own class (see the <style> above) that makes the bar navy.
         navbar-dark = the background is dark, so the hamburger icon is drawn in white.
         The dropdown and the hamburger need bootstrap.bundle.js, loaded at the bottom of this file. --}}
    <nav class="navbar navbar-expand-lg navbar-dark sc-navbar">
        <div class="container">
            {{-- the brand (logo + name); url('/') is the home page --}}
            <a class="navbar-brand fw-bold" href="{{ url('/') }}">
                <i class="bi bi-people-fill text-gold me-1"></i> SkillConnect
            </a>

            {{-- the hamburger button (only visible below 992px).
                 data-bs-toggle="collapse" + data-bs-target="#jobsNav" = Bootstrap opens/closes the element with id="jobsNav".
                 aria-* attributes give screen readers the same information. --}}
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#jobsNav"
                    aria-controls="jobsNav" aria-expanded="false" aria-label="Open menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            {{-- the part that collapses on phones; its id must match data-bs-target above --}}
            <div class="collapse navbar-collapse" id="jobsNav">
                {{-- ms-auto = push the list to the right on big screens; align-items-lg-center + gap-lg-2 = tidy row --}}
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">

                    {{-- ----- links shown to EVERYONE ----- --}}

                    {{-- Browse services. routeIs('services.*') is true on any services page, so the link gets the
                         "active" class (white + bold). aria-current="page" tells screen readers "you are here". --}}
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('services.*') ? 'active' : '' }}"
                           href="{{ route('services.index') }}"
                           @if (request()->routeIs('services.*')) aria-current="page" @endif>
                            Browse services
                        </a>
                    </li>

                    {{-- Browse jobs. Highlighted on any jobs.* page. --}}
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('jobs.*') ? 'active' : '' }}"
                           href="{{ route('jobs.index') }}"
                           @if (request()->routeIs('jobs.*')) aria-current="page" @endif>
                            Browse jobs
                        </a>
                    </li>

                    {{-- auth ... endauth = only output when a user IS logged in --}}
                    @auth
                        {{-- Post a service: the main action, so it stays in the bar as a teal pill button.
                             my-2 adds space above/below on phones; my-lg-0 removes it when the items sit in one row. --}}
                        {{-- Only business accounts may create services (routes/web.php: account.type:business, others get 403),
                             so individual accounts do not see this button. --}}
                        @if (auth()->user()->account_type === 'business')
                        <li class="nav-item">
                            <a class="btn btn-teal btn-sm rounded-pill px-3 my-2 my-lg-0" href="{{ route('services.create') }}">
                                <i class="bi bi-plus-lg me-1"></i> Post a service
                            </a>
                        </li>
                        @endif

                        {{-- ----- USER DROPDOWN (opens when the user clicks their name) -----
                             "dropdown" makes this item the positioning parent of the menu. Inside the collapsed phone
                             menu Bootstrap shows the menu in the normal flow, so it works on phones without extra code. --}}
                        <li class="nav-item dropdown">
                            {{-- A <button> (not a link) because it opens a menu instead of navigating: it can be reached
                                 with Tab and opened with Enter/Space. data-bs-toggle="dropdown" = Bootstrap opens the menu.
                                 sc-user-toggle removes the default button look (see the <style> above).
                                 "active" is added when we are on one of the pages listed in the menu. --}}
                            <button class="nav-link dropdown-toggle sc-user-toggle {{ $accountActive ? 'active' : '' }}"
                                    type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle me-1" aria-hidden="true"></i>
                                {{-- the logged-in user's name; {{ }} escapes it so HTML in a name is shown as plain text --}}
                                {{ auth()->user()->name }}
                            </button>

                            {{-- dropdown-menu-lg-end = on large screens the menu's right edge lines up with the button, so it
                                 does not run off the screen. aria-labelledby links it to the button for screen readers. --}}
                            <ul class="dropdown-menu dropdown-menu-lg-end shadow" aria-labelledby="userMenu">
                                {{-- 1. My profile (profile.* and business-profile.* both count as "my profile") --}}
                                <li>
                                    <a class="dropdown-item {{ request()->routeIs('profile.*', 'business-profile.*') ? 'active' : '' }}"
                                       href="{{ route('profile.show') }}"
                                       @if (request()->routeIs('profile.*', 'business-profile.*')) aria-current="page" @endif>
                                        <i class="bi bi-person me-2" aria-hidden="true"></i> My profile
                                    </a>
                                </li>

                                {{-- 2. My applications (applications.* also covers the apply pages) --}}
                                <li>
                                    <a class="dropdown-item {{ request()->routeIs('applications.*') ? 'active' : '' }}"
                                       href="{{ route('applications.index') }}"
                                       @if (request()->routeIs('applications.*')) aria-current="page" @endif>
                                        <i class="bi bi-file-earmark-text me-2" aria-hidden="true"></i> My applications
                                    </a>
                                </li>

                                {{-- 3. My services (all of this user's own services) --}}
                                {{-- Only business accounts have a My services page (individual accounts would get 403), so hide it from them. --}}
                                @if (auth()->user()->account_type === 'business')
                                <li>
                                    <a class="dropdown-item {{ request()->routeIs('my-services.*') ? 'active' : '' }}"
                                       href="{{ route('my-services.index') }}"
                                       @if (request()->routeIs('my-services.*')) aria-current="page" @endif>
                                        <i class="bi bi-briefcase me-2" aria-hidden="true"></i> My services
                                    </a>
                                </li>
                                @endif

                                {{-- Individual accounts can also post and manage their own services. --}}
                                @if (auth()->user()->account_type === 'individual')
                                <li>
                                    <a class="dropdown-item {{ request()->routeIs('services.create') ? 'active' : '' }}"
                                       href="{{ route('services.create') }}"
                                       @if (request()->routeIs('services.create')) aria-current="page" @endif>
                                        <i class="bi bi-plus-lg me-2" aria-hidden="true"></i> Post a service
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item {{ request()->routeIs('my-services.*') ? 'active' : '' }}"
                                       href="{{ route('my-services.index') }}"
                                       @if (request()->routeIs('my-services.*')) aria-current="page" @endif>
                                        <i class="bi bi-briefcase me-2" aria-hidden="true"></i> My services
                                    </a>
                                </li>
                                @endif

                                {{-- thin line separating the page links from the sign-out action --}}
                                <li><hr class="dropdown-divider"></li>

                                {{-- 4. Sign out. Must be a POST form (not a link): a link is a GET request, so another website
                                     could trick the browser into following it and log the user out.
                                     route('logout') = POST /logout. m-0 removes the form's default margin. --}}
                                <li>
                                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                                        {{-- hidden secret token; without it Laravel answers "419 Page Expired" --}}
                                        @csrf
                                        {{-- dropdown-item makes the button look and behave like the links above it --}}
                                        <button type="submit" class="dropdown-item">
                                            <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i> Sign out
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @endauth

                    {{-- guest ... endguest = only output when NOBODY is logged in --}}
                    @guest
                        {{-- Sign in (highlighted while on the login page) --}}
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}"
                               href="{{ route('login') }}"
                               @if (request()->routeIs('login')) aria-current="page" @endif>
                                Sign in
                            </a>
                        </li>

                        {{-- Join: a teal button so new visitors notice it --}}
                        <li class="nav-item">
                            <a class="btn btn-teal btn-sm rounded-pill px-3 my-2 my-lg-0" href="{{ route('register') }}">Join</a>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    {{-- ===== ONE-TIME MESSAGES =====
         After an action, a controller can do ->with('success', '...') or ->with('error', '...').
         That text is kept in the session for exactly ONE page load (a "flash" message) and shown here.
         {{ }} escapes the text, so any HTML inside it is shown as plain text (safe). --}}
    @if (session('success'))
        <div class="container mt-3">
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-0" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    @endif
    @if (session('error'))
        <div class="container mt-3">
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-0" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    @endif

    {{-- each page's own content goes here --}}
    <main>
        @yield('content')
    </main>

    {{-- Bootstrap's JavaScript (needed for the ☰ menu, the mobile filter button and closing alerts) --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    {{-- page-specific scripts (a page adds them with @push('scripts')) --}}
    @stack('scripts')
</body>
</html>
