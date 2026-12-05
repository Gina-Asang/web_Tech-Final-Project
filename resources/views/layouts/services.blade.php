{{-- TEMPORARY layout for the Services pages. Switch to layouts.app once the main layout exists. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1"> {{-- works on phones --}}
    <script src="{{ asset('js/theme.js') }}"></script>
    <title>@yield('title', 'SkillConnect')</title> {{-- page title, set by each page --}}

    {{-- Inter font from Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Bootstrap 5 and Bootstrap Icons from a CDN --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    {{-- Provider workspaces reuse the customer sidebar's dimensions and responsive styling. --}}
    <link href="{{ asset('css/customer-dashboard.css') }}" rel="stylesheet">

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
        /* the link for the page we are on: pure white and bold, so the user can see where they are
           (the .active class is added in the navbar below by request()->routeIs(...)) */
        .sc-navbar .nav-link.active { color: #fff; font-weight: 600; }
        /* the user-name <button> that opens the dropdown: a <button> has a grey background and border by default,
           so remove them; width:100% on phones makes the whole row tappable, auto again on large screens */
        .sc-navbar .sc-user-toggle { background: none; border: 0; width: 100%; text-align: left; }
        @media (min-width: 992px) { .sc-navbar .sc-user-toggle { width: auto; } }
        /* keyboard focus: a clearly visible white outline on the dark bar (Tab key) */
        .sc-navbar .nav-link:focus-visible { outline: 2px solid #fff; outline-offset: 2px; border-radius: .35rem; }
        /* the open dropdown: white card, so the dark default item text is easy to read on it.
           the current page's item uses the brand teal instead of Bootstrap's default blue. */
        .sc-navbar .dropdown-menu { border: 0; border-radius: .75rem; padding: .4rem; }
        .sc-navbar .dropdown-item { border-radius: .5rem; color: #1f2937; }
        .sc-navbar .dropdown-item:hover, .sc-navbar .dropdown-item:focus { background: var(--sc-teal-light); color: var(--sc-navy); }
        .sc-navbar .dropdown-item.active { background: var(--sc-teal); color: #fff; }
        /* on phones the menu sits inside the dark collapsed bar: give it a subtle inset look so it is clearly a sub-menu */
        @media (max-width: 991.98px) { .sc-navbar .dropdown-menu { margin: .25rem 0 .5rem; } }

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
            object-fit: cover;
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
    <link href="{{ asset('css/theme.css') }}" rel="stylesheet">
</head>
<body>
    @php($isProviderWorkspace = auth()->check() && auth()->user()->offersServices())
    @php($isWorkspace = $isProviderWorkspace || (auth()->check() && auth()->user()->isBusiness()))
    @if ($isWorkspace)
        @include('partials.workspace-header')
        <div class="customer-workspace">
            <aside class="offcanvas-lg offcanvas-start customer-sidebar" tabindex="-1"
                   id="customerSidebar" aria-labelledby="customerSidebarLabel">
                @include('partials.workspace-sidebar')
            </aside>
            <main class="customer-main">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if (session('info'))
                    <div class="alert alert-info alert-dismissible fade show" role="status">
                        {{ session('info') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if ($errors->has('profile'))
                    <div class="alert alert-danger" role="alert">{{ $errors->first('profile') }}</div>
                @endif
                @yield('content')
            </main>
        </div>
    @else
        {{-- ===== ACTIVE-PAGE CHECKS (PHP block, runs before the navbar is drawn) =====
             IMPORTANT: this block is placed OUTSIDE @auth/@guest, so the variable exists for BOTH logged-in users and
             visitors (a visitor simply never uses it, but it is never "undefined").
             $accountActive is true when the current page is one of the pages inside the user dropdown, so the name
             button can be highlighted even while the menu is closed. routeIs() accepts several patterns at once.
             'business-profile.*' counts as part of My profile.
             (Do not write the at-sign directive word inside a Blade comment: Blade would treat it as a real block.) --}}
        @php($accountActive = request()->routeIs('profile.*', 'business.profile.*', 'applications.*', 'my-services.*'))

        {{-- ===== TOP BAR (navigation) =====
             "navbar" = Bootstrap's navigation bar component.
             "navbar-expand-lg" = on screens 992px wide or more, show the links in one row; on narrower screens
                                  (phones, tablets) hide them behind a hamburger button and drop them down when tapped.
             "sc-navbar" = our own class (defined in the <style> above) that makes the bar navy.
             "navbar-dark" = tells Bootstrap the background is dark, so the hamburger icon is drawn in white. --}}
        <nav class="navbar navbar-expand-lg navbar-dark sc-navbar">
            {{-- "container" centres the content and gives it side margins, like the rest of the site --}}
            <div class="container">
                {{-- the brand (logo + name). url('/') builds the home page address, so clicking it goes home --}}
                <a class="navbar-brand fw-bold" href="{{ url('/') }}">
                    {{-- bi bi-people-fill = a Bootstrap Icons "people" icon; text-gold colours it; me-1 = small gap on its right --}}
                    <i class="bi bi-people-fill text-gold me-1"></i> SkillConnect
                </a>

                {{-- the hamburger button (only visible below 992px).
                     data-bs-toggle="collapse" = Bootstrap's JavaScript opens/closes something when it is clicked.
                     data-bs-target="#servicesNav" = ...and that something is the element with id="servicesNav" below.
                     aria-controls / aria-expanded / aria-label = extra info for screen readers (blind users). --}}
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#servicesNav"
                        aria-controls="servicesNav" aria-expanded="false" aria-label="Open menu">
                    {{-- the three-line icon itself, drawn by Bootstrap --}}
                    <span class="navbar-toggler-icon"></span>
                </button>

                {{-- the part that collapses: "collapse navbar-collapse" = hidden on phones until the button is tapped,
                     always visible on large screens. The id must match data-bs-target above. --}}
                <div class="collapse navbar-collapse" id="servicesNav">
                    {{-- the list of links. ms-auto = push it to the right on big screens.
                         align-items-lg-center = line the links and the button up vertically on big screens.
                         gap-lg-2 = a small space between the items on big screens. --}}
                    <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">

                        {{-- light/dark theme switch added by the team on main --}}
                        <li class="nav-item">@include('partials.theme-toggle', ['themeToggleClass' => 'theme-toggle--on-dark'])</li>

                        {{-- ----- links shown to EVERYONE (logged in or not) ----- --}}

                        {{-- Browse services. route('services.index') turns the route NAME in routes/web.php into the
                             real address (/services). request()->routeIs('services.*') is true while the current page
                             is any services.* route (index, show, create, edit), so the link gets the "active" class
                             (white + bold). The ternary "cond ? 'active' : ''" adds the word "active" or nothing. --}}
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('services.*') ? 'active' : '' }}"
                               href="{{ route('services.index') }}"
                               {{-- aria-current="page" tells screen readers "this is the page you are on" --}}
                               @if (request()->routeIs('services.*')) aria-current="page" @endif>
                                Browse services
                            </a>
                        </li>

                        {{-- Browse jobs (the opportunities pages). Same idea: highlighted while we are on an opportunities.* page. --}}
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('opportunities.*') ? 'active' : '' }}"
                               href="{{ route('opportunities.index') }}"
                               @if (request()->routeIs('opportunities.*')) aria-current="page" @endif>
                                Browse jobs
                            </a>
                        </li>

                        {{-- @auth ... @endauth = everything inside is only output when a user IS logged in --}}
                        @auth
                            {{-- Links added by the team on main for customers (individual accounts): dashboard, bookings and
                                 notifications (with a red badge counting the unread ones). Providers and businesses use the
                                 workspace sidebar instead, so they never reach this navbar. --}}
                            @if (auth()->user()->account_type === 'individual')
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route(auth()->user()->homeRouteName()) }}">Dashboard</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('bookings.*') ? 'active' : '' }}" href="{{ route('bookings.index') }}">Bookings</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link position-relative {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}">
                                        Notifications
                                        @php($unreadNotifications = \App\Models\PlatformNotification::where('user_id', auth()->id())->whereNull('read_at')->count())
                                        @if ($unreadNotifications > 0)
                                            <span class="badge bg-danger">{{ $unreadNotifications }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endif
                            {{-- Post a service: a teal pill-shaped BUTTON (not a plain link) because it is the main action,
                                 so it stays in the main bar and is NOT hidden in the dropdown.
                                 route('services.create') = /services/create, which shows the new-service form.
                                 rounded-pill = fully rounded ends; px-3 = side padding; my-2 on phones adds space above/below
                                 and my-lg-0 removes it on big screens where the items sit in one row. --}}
                            {{-- Only business accounts may create services (routes/web.php: account.type:business, others get 403),
                                 so individual accounts do not see this button. --}}
                            @if (auth()->user()->account_type === 'business')
                            <li class="nav-item">
                                <a class="btn btn-teal btn-sm rounded-pill px-3 my-2 my-lg-0" href="{{ route('services.create') }}">
                                    {{-- bi-plus-lg = a "+" icon --}}
                                    <i class="bi bi-plus-lg me-1"></i> Post a service
                                </a>
                            </li>
                            @endif

                            {{-- ----- USER DROPDOWN (opens when the user clicks their name) -----
                                 The variable $accountActive is calculated in the PHP block at the top of this navbar. --}}
                            {{-- "dropdown" = Bootstrap class that makes this <li> the positioning parent of the menu.
                                 Inside the collapsed phone menu Bootstrap shows the menu in the normal flow (it pushes the
                                 items below it down instead of floating), so it works on phones without extra code. --}}
                            <li class="nav-item dropdown">
                                {{-- The clickable name. It is a <button>, not <a href="#">, because it performs an action
                                     (open a menu) rather than navigating: buttons are reachable with Tab and open with
                                     Enter or Space, which makes the dropdown keyboard accessible.
                                     nav-link = looks like the other links in the bar.
                                     dropdown-toggle = adds the small arrow and tells Bootstrap's JS this opens a menu.
                                     sc-user-toggle = our own class (see the <style> above) that removes the default button border/background.
                                     data-bs-toggle="dropdown" = Bootstrap's JavaScript opens/closes the menu on click.
                                     id="userMenu" is referenced by aria-labelledby on the menu below.
                                     aria-expanded="false" = screen readers hear "collapsed"; Bootstrap flips it to true on open.
                                     The "active" class (white + bold) is added when we are on a page from the menu. --}}
                                <button class="nav-link dropdown-toggle sc-user-toggle {{ $accountActive ? 'active' : '' }}"
                                        type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                                    {{-- bi-person-circle = the user icon; me-1 = small gap on its right.
                                         aria-hidden="true" stops screen readers announcing the decorative icon. --}}
                                    <i class="bi bi-person-circle me-1" aria-hidden="true"></i>
                                    {{-- auth()->user() = the User model of whoever is logged in; ->name = their name column.
                                         {{ }} escapes it, so a name containing HTML is shown as plain text (protects against XSS). --}}
                                    {{ auth()->user()->name }}
                                </button>

                                {{-- The menu itself. dropdown-menu = hidden until the button is clicked.
                                     dropdown-menu-lg-end = on large screens, line the menu's RIGHT edge up with the button so it
                                     does not run off the right side of the screen (on phones it just fills the width).
                                     shadow = soft shadow; aria-labelledby = tells screen readers which button owns this menu.
                                     Bootstrap's JS also gives arrow-key navigation (Up/Down) and closes it with Esc. --}}
                                <ul class="dropdown-menu dropdown-menu-lg-end shadow" aria-labelledby="userMenu">
                                    {{-- 1. My profile: route profile.show = /profile. 'profile.*' also matches profile.edit,
                                         and business-profile.* is the business form, so the item stays highlighted there. --}}
                                    <li>
                                        <a class="dropdown-item {{ request()->routeIs('profile.*', 'business.profile.*') ? 'active' : '' }}"
                                           href="{{ route('profile.show') }}"
                                           @if (request()->routeIs('profile.*', 'business.profile.*')) aria-current="page" @endif>
                                            <i class="bi bi-person me-2" aria-hidden="true"></i> My profile
                                        </a>
                                    </li>

                                    {{-- 2. My applications: the jobs this user applied for (route applications.index = /my-applications).
                                         applications.* also covers the apply pages, so the item stays highlighted there. --}}
                                    <li>
                                        <a class="dropdown-item {{ request()->routeIs('applications.*') ? 'active' : '' }}"
                                           href="{{ route('applications.index') }}"
                                           @if (request()->routeIs('applications.*')) aria-current="page" @endif>
                                            <i class="bi bi-file-earmark-text me-2" aria-hidden="true"></i> My applications
                                        </a>
                                    </li>

                                    {{-- 3. My services: ALL of this user's own services (draft, active, paused).
                                         Route my-services.index = /my-services, handled by ServiceController@myServices. --}}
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

                                    {{-- A thin line separating the page links from the sign-out action.
                                         role="separator" is not needed: <hr> already means a separator to screen readers. --}}
                                    <li><hr class="dropdown-divider"></li>

                                    {{-- 4. Sign out. It MUST be a form that sends a POST request (not a plain link), because a link is
                                         a GET request and any other website could trick the browser into following it and log the user out.
                                         action = route('logout') = POST /logout, handled by LoginController@logout.
                                         The <form> sits inside the <li>; class="m-0" removes the default margin. --}}
                                    <li>
                                        <form method="POST" action="{{ route('logout') }}" class="m-0">
                                            {{-- @csrf outputs a hidden input with a secret token. Laravel checks it to be sure the
                                                 request came from our own page; without it Laravel answers "419 Page Expired". --}}
                                            @csrf
                                            {{-- type="submit" sends the form when clicked. "dropdown-item" styles the button exactly
                                                 like the links above it (same padding, hover colour and keyboard focus). --}}
                                            <button type="submit" class="dropdown-item">
                                                <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i> Sign out
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </li>
                        @endauth

                        {{-- @guest ... @endguest = the opposite of @auth: only output when NOBODY is logged in --}}
                        @guest
                            {{-- Sign in: route('login') = /login (shows the login form). Highlighted while on that page. --}}
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}"
                                   href="{{ route('login') }}"
                                   @if (request()->routeIs('login')) aria-current="page" @endif>
                                    Sign in
                                </a>
                            </li>

                            {{-- Join: route('register') = /register (the sign-up form). Shown as a teal button so new
                                 visitors notice it. --}}
                            <li class="nav-item">
                                <a class="btn btn-teal btn-sm rounded-pill px-3 my-2 my-lg-0" href="{{ route('register') }}">Join</a>
                            </li>
                        @endguest
                    </ul>
                </div>
            </div>
        </nav>

        @if (session('success'))
            <div class="container mt-3">
                <div class="alert alert-success alert-dismissible fade show shadow-sm mb-0" role="alert">
                    <i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif
        @if (session('info'))
            <div class="container mt-3">
                <div class="alert alert-info alert-dismissible fade show shadow-sm mb-0" role="status">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ session('info') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif
        @if (session('error'))
            <div class="container mt-3">
                <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-0" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        <main>
            @yield('content')
        </main>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @if ($isWorkspace)
        <script src="{{ asset('js/workspace-sidebar.js') }}"></script>
    @endif

    @stack('scripts')
</body>
</html>
