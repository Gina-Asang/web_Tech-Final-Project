<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SkillConnect</title>

    <script src="{{ asset('js/theme.js') }}"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
</head>
<body class="sc-landing">
@if (session('success'))
    <div class="success-message" role="status">
        {{ session('success') }}
    </div>
@endif

    <nav class="navbar">
        <a class="logo" href="{{ route('landing') }}" aria-label="SkillConnect home">
            <span class="logo-icon" aria-hidden="true"><i class="bi bi-stars"></i></span>
            <span>SkillConnect</span>
        </a>

        <button class="nav-toggle" type="button" aria-controls="landing-navigation"
                aria-expanded="false" aria-label="Open navigation menu">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>

        <div class="nav-links" id="landing-navigation">
            <a href="{{ route('services.index') }}">Find Services</a>
            <a href="{{ route('opportunities.index') }}">Find Jobs</a>
            <a href="#how-it-works">How It Works</a>
        </div>


        <div class="nav-buttons">
            @include('partials.theme-toggle', ['themeToggleClass' => 'theme-toggle--on-dark'])
            @auth
                <span class="welcome-user">
                    Welcome, {{ Auth::user()->name }}
                </span>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="sign-in">Logout</button>
                </form>

            @else
                <a href="{{ route('login') }}" class="sign-in">Sign In</a>
                <a href="{{ route('register') }}" class="cta-primary">
                    Join SkillConnect
                </a>
            @endauth
        </div>







    </nav>


    <section class="hero">

        <div class="hero-content">

            <span class="hero-label"><i class="bi bi-geo-alt" aria-hidden="true"></i> Made for Ghana's talent</span>

            <h1>Where skills meet<br> opportunities.</h1>

            <p>
                Share your skills, find the right local service, or discover a job or internship.
                One welcoming place to make your next connection.
            </p>

            <div class="hero-actions">
                <a href="{{ route('services.index') }}" class="primary-btn">
                    Find a service <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i>
                </a>
                <a href="{{ route('opportunities.index') }}" class="secondary-btn">
                    Explore opportunities
                </a>
            </div>

            <form class="search-bar" action="{{ route('services.index') }}" method="GET">
                <label class="visually-hidden" for="landing-search">Service or skill</label>
                <input id="landing-search" type="search" name="search" value="{{ request('search') }}"
                       placeholder="What are you looking for?">
                <label class="visually-hidden" for="landing-location">Location</label>
                <input id="landing-location" type="search" name="location" value="{{ request('location') }}"
                       placeholder="Location, e.g. Kumasi">
                <button type="submit"><i class="bi bi-search me-1" aria-hidden="true"></i> Search</button>
            </form>

        </div>


        <div class="hero-image" aria-hidden="true">
            <div class="hero-art">
                <div class="hero-art-orbit hero-art-orbit--one"></div>
                <div class="hero-art-orbit hero-art-orbit--two"></div>
                <div class="hero-art-spark hero-art-spark--one"><i class="bi bi-stars"></i></div>
                <div class="hero-art-spark hero-art-spark--two"><i class="bi bi-plus-lg"></i></div>
                <div class="hero-art-card hero-art-card--main">
                    <span class="hero-art-icon"><i class="bi bi-tools"></i></span>
                    <div>
                        <span class="hero-art-eyebrow">Local services</span>
                        <strong>Find the right person</strong>
                    </div>
                    <i class="bi bi-arrow-up-right hero-art-arrow"></i>
                </div>
                <div class="hero-art-card hero-art-card--small">
                    <span class="hero-art-icon hero-art-icon--gold"><i class="bi bi-briefcase"></i></span>
                    <div>
                        <span class="hero-art-eyebrow">Career opportunities</span>
                        <strong>Make your next move</strong>
                    </div>
                </div>
                <div class="hero-art-caption">
                    <span class="hero-art-caption-dot"></span>
                    Your next connection starts here
                </div>
            </div>
        </div>

    </section>
<section class="categories-section" aria-labelledby="categories-heading">

<div class="section-heading">

    <div>
        <span class="section-kicker">Explore the marketplace</span>
        <h2 id="categories-heading">What do you need help with?</h2>
        <p>Browse active categories and find a service that fits.</p>
    </div>

    <a href="{{ route('services.index') }}" class="view-all">Browse all services <i class="bi bi-arrow-right" aria-hidden="true"></i></a>

</div>


<div class="categories-grid">
    @forelse ($categories as $category)
        <a class="category-card" href="{{ route('services.index', ['category_id' => $category->id]) }}">
            <span class="category-card-icon"><x-category-icon :category="$category" :size="24" /></span>
            <span class="category-card-title">{{ $category->name }}</span>
            <span class="category-card-count">{{ $category->active_services_count }} active {{ \Illuminate\Support\Str::plural('service', $category->active_services_count) }}</span>
            <i class="bi bi-arrow-up-right category-card-arrow" aria-hidden="true"></i>
        </a>
    @empty
        <div class="landing-empty">
            <p>Service categories are being prepared. Browse all services to see what's available.</p>
            <a href="{{ route('services.index') }}">Browse services <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    @endforelse
</div>

</section>

<!-- How SkillConnect Works -->
<section class="how-it-works-section" id="how-it-works" aria-labelledby="how-it-works-heading">

    <div class="section-heading">

        <div>
            <span class="section-kicker">Simple by design</span>
            <h2 id="how-it-works-heading">A clear path to your next connection</h2>
            <p>A place for service providers, customers and hiring organisations.</p>
        </div>

    </div>


    <div class="how-it-works-grid">

        <!-- Skilled Individuals -->
        <div class="how-card">

            <div class="how-icon">
                <i class="bi bi-person-workspace" aria-hidden="true"></i>
            </div>

            <h3>For skilled individuals</h3>

            <div class="step">
                <span class="step-number">1</span>
                <p>Create your profile and add skills</p>
            </div>

            <div class="step">
                <span class="step-number">2</span>
                <p>Upload portfolio evidence</p>
            </div>

            <div class="step">
                <span class="step-number">3</span>
                <p>Publish services and get booked</p>
            </div>

        </div>


        <!-- Customers -->
        <div class="how-card">

            <div class="how-icon">
                <i class="bi bi-search" aria-hidden="true"></i>
            </div>

            <h3>For customers</h3>

            <div class="step">
                <span class="step-number">1</span>
                <p>Search by service and location</p>
            </div>

            <div class="step">
                <span class="step-number">2</span>
                <p>Compare service details and provider portfolios</p>
            </div>

            <div class="step">
                <span class="step-number">3</span>
                <p>Send a booking request</p>
            </div>

        </div>


        <!-- Employers -->
        <div class="how-card">

            <div class="how-icon">
                <i class="bi bi-building" aria-hidden="true"></i>
            </div>

            <h3>For employers</h3>

            <div class="step">
                <span class="step-number">1</span>
                <p>Create an organisation profile</p>
            </div>

            <div class="step">
                <span class="step-number">2</span>
                <p>Post jobs and internships</p>
            </div>

            <div class="step">
                <span class="step-number">3</span>
                <p>Review and update applications</p>
            </div>

        </div>

    </div>

</section>

<section class="featured-section" aria-labelledby="featured-heading">
    <div class="section-heading">
        <div>
            <span class="section-kicker">From the marketplace</span>
            <h2 id="featured-heading">Services ready to explore</h2>
            <p>Discover real services shared by SkillConnect providers.</p>
        </div>

        <a href="{{ route('services.index') }}" class="view-all">View all services <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>

    @if ($featuredServices->isNotEmpty())
        <div class="landing-service-grid">
            @foreach ($featuredServices as $service)
                @php
                    $cover = $service->images->first();
                    $providerPhoto = $service->provider->individualProfile?->photoUrl();
                    $providerInitials = collect(explode(' ', $service->provider->name))
                        ->filter()
                        ->take(2)
                        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                        ->join('');
                @endphp
                <article class="landing-service-card">
                    <a class="landing-service-media" href="{{ route('services.show', $service) }}"
                       aria-label="View {{ $service->title }}">
                        @if ($cover)
                            <img src="{{ $cover->url() }}" alt="{{ $service->title }}" loading="lazy">
                        @else
                            <span class="landing-service-placeholder">
                                <x-category-icon :category="$service->category" :size="42" />
                            </span>
                        @endif
                    </a>
                    <div class="landing-service-body">
                        <span class="landing-service-category">
                            <x-category-icon :category="$service->category" :size="15" />
                            {{ $service->category->name }}
                        </span>
                        <h3><a href="{{ route('services.show', $service) }}">{{ $service->title }}</a></h3>
                        <p class="landing-service-description">
                            {{ \Illuminate\Support\Str::limit($service->description, 105) }}
                        </p>
                        <div class="landing-service-provider">
                            @if ($providerPhoto)
                                <img src="{{ $providerPhoto }}" alt="" loading="lazy">
                            @else
                                <span class="landing-service-initials">{{ $providerInitials }}</span>
                            @endif
                            <a href="{{ route('providers.show', $service->provider) }}">{{ $service->provider->name }}</a>
                            <span class="landing-service-location">
                                <i class="bi bi-geo-alt" aria-hidden="true"></i>{{ $service->location }}
                            </span>
                        </div>
                        <div class="landing-service-footer">
                            <span class="landing-service-price">{{ $service->formattedPrice() }}</span>
                            <a class="landing-service-link" href="{{ route('services.show', $service) }}">
                                View details <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="landing-empty">
            <span class="landing-empty-icon"><i class="bi bi-shop-window" aria-hidden="true"></i></span>
            <h3>New services are on the way</h3>
            <p>Check back soon, or browse all services to explore the marketplace.</p>
            <a href="{{ route('services.index') }}">Browse services <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    @endif
</section>

<section class="opportunities-section" aria-labelledby="opportunities-heading">

    <div class="section-heading">
        <div>
            <span class="section-kicker">Take your next step</span>
            <h2 id="opportunities-heading">Recent opportunities</h2>
            <p>Explore open roles and internships shared by organisations.</p>
        </div>

        <a href="{{ route('opportunities.index') }}" class="view-all">View all opportunities <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>

    @if ($opportunities->isNotEmpty())
        <div class="opportunities-grid">
            @foreach ($opportunities as $posting)
                <article class="opportunity-card">
                    <div class="opportunity-top">
                        <span class="opportunity-type">{{ $posting->typeLabel() }}</span>
                        <span class="opportunity-date">{{ $posting->created_at->diffForHumans() }}</span>
                    </div>
                    <h3>{{ $posting->title }}</h3>
                    <p class="company-name">
                        {{ $posting->organisation->businessProfile?->organisation_name ?: $posting->organisation->name }}
                    </p>
                    <p class="opportunity-location">
                        <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $posting->location }}
                    </p>
                    @if ($posting->deadline)
                        <p class="opportunity-deadline mb-3">Apply by {{ $posting->deadline->format('d M Y') }}</p>
                    @endif
                    <a href="{{ route('opportunities.show', $posting) }}" class="opportunity-link">
                        View opportunity <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                </article>
            @endforeach
        </div>
    @else
        <div class="landing-empty landing-empty--compact">
            <span class="landing-empty-icon"><i class="bi bi-briefcase" aria-hidden="true"></i></span>
            <h3>No open opportunities right now</h3>
            <p>New jobs and internships will appear here when organisations publish them.</p>
            <a href="{{ route('opportunities.index') }}">Explore opportunities <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    @endif
</section>
<section class="trust-section" id="about" aria-labelledby="trust-heading">

    <div class="trust-heading">
        <span class="section-kicker">Designed for better connections</span>
        <h2 id="trust-heading">Clear information. Confident next steps.</h2>
        <p>SkillConnect brings the details that matter into one place.</p>
    </div>

    <div class="trust-grid">

        <!-- Trust Feature 1 -->
        <div class="trust-card">
            <div class="trust-icon"><i class="bi bi-person-vcard" aria-hidden="true"></i></div>
            <h3>Professional profiles</h3>
            <p>
                Review provider profiles, service details and public portfolio work before sending a request.
            </p>
        </div>

        <!-- Trust Feature 2 -->
        <div class="trust-card">
            <div class="trust-icon"><i class="bi bi-calendar2-check" aria-hidden="true"></i></div>
            <h3>Booking clarity</h3>
            <p>
                Keep booking details and status updates together, from the first request to completion.
            </p>
        </div>

        <!-- Trust Feature 3 -->
        <div class="trust-card">
            <div class="trust-icon"><i class="bi bi-eye" aria-hidden="true"></i></div>
            <h3>Visibility you control</h3>
            <p>
                Providers choose which portfolio items are public, helping keep private documents private.
            </p>
        </div>

    </div>

</section>
<!-- Call to Action -->
<section class="cta-section">

    <div class="cta-content">
        <span class="section-kicker">Your next connection is waiting</span>
        <h2>Ready to take the next step?</h2>

        <p>
            Create a profile, find a service, or explore opportunities from organisations.
            Start with the path that fits you.
        </p>

        <div class="cta-buttons">
            @auth
                <a href="{{ route(Auth::user()->homeRouteName()) }}" class="cta-primary">Go to your workspace</a>
                @if (Auth::user()->isBusiness())
                    <a href="{{ route('business.jobs.create') }}" class="cta-secondary">Post an opportunity</a>
                @else
                    <a href="{{ route('opportunities.index') }}" class="cta-secondary">Explore opportunities</a>
                @endif
            @else
                <a href="{{ route('register') }}" class="cta-primary">Create your account</a>
                <a href="{{ route('opportunities.index') }}" class="cta-secondary">Explore opportunities</a>
            @endauth
        </div>
    </div>

</section>

<!-- Footer -->
<footer class="footer-section">
    <div class="footer-container">
        <div class="footer-brand">
            <a class="footer-logo" href="{{ route('landing') }}">SkillConnect</a>
            <p>
                Connecting Ghana's skills to opportunities.
                Discover services, find work and grow your business with SkillConnect.
            </p>
        </div>

        <div class="footer-column">
            <h3>Platform</h3>
            <a href="{{ route('services.index') }}">Find Services</a>
            <a href="{{ route('opportunities.index') }}">Find Jobs</a>
            <a href="{{ route('services.index') }}">Browse Categories</a>
            <a href="#how-it-works">How It Works</a>
        </div>

        <div class="footer-column">
            <h3>About SkillConnect</h3>
            <a href="#about">Our approach</a>
            <a href="{{ route('register') }}">Join the platform</a>
            <span class="footer-note">Community features coming soon</span>
        </div>
    </div>

    <div class="footer-bottom">
        <p>© {{ date('Y') }} SkillConnect. All rights reserved.</p>
        <p class="footer-note">Privacy and legal information will be published before launch.</p>
    </div>
</footer>

<script src="{{ asset('js/landing.js') }}" defer></script>
</body>
</html>