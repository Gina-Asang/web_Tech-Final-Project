<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SkillConnect</title>

    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>
<body>
@php
    $jobsUrl = \Illuminate\Support\Facades\Route::has('jobs.index')
        ? route('jobs.index')
        : '#opportunities';
@endphp
@if (session('success'))
    <div class="success-message">
        {{ session('success') }}
    </div>
@endif

    <!-- Navigation Bar -->
    <nav class="navbar">

        <div class="logo">
            <span class="logo-icon">S</span>
            <span>SkillConnect</span>
        </div>

        <div class="nav-links">
            <a href="{{ route('services.index') }}">Find Services</a>
            <a href="{{ $jobsUrl }}">Find Jobs</a>
            <a href="#how-it-works">How It Works</a>
            <a href="#community">Community</a>
        </div>


        <div class="nav-buttons">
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


    <!-- Hero Section -->
    <section class="hero" id="about">

        <div class="hero-content">

            <span class="hero-label">Ghana-first · Free to join</span>

            <h1>Where skills meet<br> opportunities.</h1>

            <p>
                Show what you can do, find trusted local service providers,
                and discover jobs and internships, all in one place.
            </p>

            <div class="hero-actions">
                <a href="{{ route('services.index') }}" class="primary-btn">Find a Service</a>
                <a href="{{ $jobsUrl }}" class="secondary-btn">Find Opportunities</a>
            </div>

        </div>


        <!-- Hero Image -->
        <div class="hero-image">
            <img
                src="{{ asset('images/skillconnect-hero-braiding.png') }}"
                alt="A Ghanaian hairstylist braiding a client's hair"
                class="hero-photo"
            >
        </div>

    </section>
<!-- Popular Service Categories -->
<section class="categories-section" id="categories">

<div class="section-heading">

    <div>
        <h2>Popular service categories</h2>
        <p>Browse providers by what you need done</p>
    </div>

    <a href="{{ route('services.index') }}" class="view-all">View all categories →</a>

</div>


<div class="categories-grid">

    <!-- Category 1 -->
    <div class="category-card">
        <h3>Beauty & Hair</h3>
        <p>124 providers</p>
    </div>

    <!-- Category 2 -->
    <div class="category-card">
        <h3>Home Repairs</h3>
        <p>98 providers</p>
    </div>

    <!-- Category 3 -->
    <div class="category-card">
        <h3>Tutoring</h3>
        <p>76 providers</p>
    </div>

    <!-- Category 4 -->
    <div class="category-card">
        <h3>Graphic Design</h3>
        <p>61 providers</p>
    </div>

    <!-- Category 5 -->
    <div class="category-card">
        <h3>Catering</h3>
        <p>45 providers</p>
    </div>

    <!-- Category 6 -->
    <div class="category-card">
        <h3>Tech Support</h3>
        <p>52 providers</p>
    </div>

</div>

</section>

<!-- How SkillConnect Works -->
<section class="how-it-works-section" id="how-it-works">

    <div class="section-heading">

        <div>
            <h2>How SkillConnect works</h2>
            <p>One account. Offer services, find work, or both.</p>
        </div>

    </div>


    <div class="how-it-works-grid">

        <!-- Skilled Individuals -->
        <div class="how-card">

            <div class="how-icon">
                👤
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
                🔍
            </div>

            <h3>For customers</h3>

            <div class="step">
                <span class="step-number">1</span>
                <p>Search by service and location</p>
            </div>

            <div class="step">
                <span class="step-number">2</span>
                <p>Compare profiles, work and reviews</p>
            </div>

            <div class="step">
                <span class="step-number">3</span>
                <p>Send a booking request</p>
            </div>

        </div>


        <!-- Employers -->
        <div class="how-card">

            <div class="how-icon">
                💼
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
                <p>Review and shortlist applicants</p>
            </div>

        </div>

    </div>

</section>

<!-- Featured Service Providers -->
<section class="featured-section">
    <div class="section-heading">
        <div>
            <h2>Featured service providers</h2>
            <p>Discover skilled people ready to help you.</p>
        </div>

        <a href="{{ route('services.index') }}" class="view-all">View all providers →</a>
    </div>

    <div class="providers-grid">

        <!-- Provider 1 -->
        <div class="provider-card">
            <div class="provider-image">👩🏾‍🦱</div>

            <span class="provider-category">Beauty & Hair</span>

            <h3>Knotless braids & cornrows</h3>

            <p class="provider-name">Akosua Mensah</p>
            <p class="provider-location">📍 East Legon, Accra</p>

            <div class="provider-bottom">
                <span class="provider-price">From GH₵150</span>
                <span class="provider-rating">⭐ 4.9 (41)</span>
            </div>
        </div>

        <!-- Provider 2 -->
        <div class="provider-card">
            <div class="provider-image">👨🏾‍🔧</div>

            <span class="provider-category">Home Repairs</span>

            <h3>Fridge & AC repair</h3>

            <p class="provider-name">Kwabena Owusu</p>
            <p class="provider-location">📍 Adum, Kumasi</p>

            <div class="provider-bottom">
                <span class="provider-price">From GH₵80</span>
                <span class="provider-rating">⭐ 4.7 (28)</span>
            </div>
        </div>

        <!-- Provider 3 -->
        <div class="provider-card">
            <div class="provider-image">👩🏾‍🏫</div>

            <span class="provider-category">Tutoring</span>

            <h3>WASSCE Maths tutoring</h3>

            <p class="provider-name">Esi Boateng</p>
            <p class="provider-location">📍 Cape Coast</p>

            <div class="provider-bottom">
                <span class="provider-price">GH₵60/hour</span>
                <span class="provider-rating">⭐ 4.8 (19)</span>
            </div>
        </div>

        <!-- Provider 4 -->
        <div class="provider-card">
            <div class="provider-image">👨🏾‍💻</div>

            <span class="provider-category">Graphic Design</span>

            <h3>Logo & brand design</h3>

            <p class="provider-name">Yaw Asante</p>
            <p class="provider-location">📍 Remote · Tema</p>

            <div class="provider-bottom">
                <span class="provider-price">From GH₵300</span>
                <span class="provider-rating">⭐ 5.0 (12)</span>
            </div>
        </div>

    </div>
</section>

<!-- Recent Opportunities -->
<section class="opportunities-section" id="opportunities">

    <div class="section-heading">
        <div>
            <h2>Recent opportunities</h2>
            <p>Find jobs, internships and freelance opportunities.</p>
        </div>

        <a href="{{ $jobsUrl }}" class="view-all">View all opportunities →</a>
    </div>

    <div class="opportunities-grid">

        <!-- Opportunity 1 -->
        <div class="opportunity-card">

            <div class="opportunity-top">
                <span class="opportunity-type">Full-time</span>
                <span class="opportunity-date">Posted 3 days ago</span>
            </div>

            <h3>Junior Frontend Developer</h3>

            <p class="company-name">Hubtel</p>

            <p class="opportunity-location">📍 Accra · Hybrid</p>

            <div class="opportunity-footer">
                <span class="opportunity-deadline">Deadline: 30 Nov 2026</span>
                <a href="{{ $jobsUrl }}" class="opportunity-link">Browse opportunities →</a>
            </div>

        </div>

        <!-- Opportunity 2 -->
        <div class="opportunity-card">

            <div class="opportunity-top">
                <span class="opportunity-type internship">Internship</span>
                <span class="opportunity-date">Posted 1 week ago</span>
            </div>

            <h3>Marketing Intern</h3>

            <p class="company-name">Kasapreko</p>

            <p class="opportunity-location">📍 Accra · On-site</p>

            <div class="opportunity-footer">
                <span class="opportunity-deadline">Deadline: 5 Dec 2026</span>
                <a href="{{ $jobsUrl }}" class="opportunity-link">Browse opportunities →</a>
            </div>

        </div>

        <!-- Opportunity 3 -->
        <div class="opportunity-card">

            <div class="opportunity-top">
                <span class="opportunity-type freelance">Freelance</span>
                <span class="opportunity-date">Posted 2 days ago</span>
            </div>

            <h3>Freelance Event Photographer</h3>

            <p class="company-name">Bloom Events</p>

            <p class="opportunity-location">📍 Kumasi · On-site</p>

            <div class="opportunity-footer">
                <span class="opportunity-deadline">Deadline: 20 Dec 2026</span>
                <a href="{{ $jobsUrl }}" class="opportunity-link">Browse opportunities →</a>
            </div>

        </div>

    </div>
</section>
<!-- Built on Trust -->
<section class="trust-section" id="community">

    <div class="trust-heading">
        <h2>Built on trust</h2>
        <p>We want every connection on SkillConnect to feel safe and reliable.</p>
    </div>

    <div class="trust-grid">

        <!-- Trust Feature 1 -->
        <div class="trust-card">
            <div class="trust-icon">⭐</div>
            <h3>Genuine reviews</h3>
            <p>
                Customers can share their experiences to help others
                make informed decisions when choosing service providers.
            </p>
        </div>

        <!-- Trust Feature 2 -->
        <div class="trust-card">
            <div class="trust-icon">🛡️</div>
            <h3>Report & moderation</h3>
            <p>
                Users can report inappropriate behaviour, suspicious
                accounts or content that violates our community guidelines.
            </p>
        </div>

        <!-- Trust Feature 3 -->
        <div class="trust-card">
            <div class="trust-icon">🤝</div>
            <h3>Clear labels</h3>
            <p>
                Profiles and opportunities provide clear information
                to help users understand who they are interacting with.
            </p>
        </div>

    </div>

</section>
<!-- Call to Action -->
<section class="cta-section">

    <div class="cta-content">
        <h2>Ready to show what you can do?</h2>

        <p>
            Join SkillConnect and connect your skills to real opportunities.
            Whether you're offering services or hiring, your next connection starts here.
        </p>

        <div class="cta-buttons">
            <a href="{{ route('register') }}" class="cta-primary">Join SkillConnect</a>
            <a href="{{ route('register', ['account_type' => 'business']) }}" class="cta-secondary">Post a job</a>
        </div>
    </div>

</section>

<!-- Footer -->
<footer class="footer-section">

    <div class="footer-container">

        <!-- Brand -->
        <div class="footer-brand">
            <h2>SkillConnect</h2>

            <p>
                Connecting Ghana's skills to opportunities.
                Discover services, find work and grow your business
                with SkillConnect.
            </p>
        </div>

        <!-- Platform -->
        <div class="footer-column">
            <h3>Platform</h3>
            <a href="{{ route('services.index') }}">Find Services</a>
            <a href="{{ $jobsUrl }}">Find Jobs</a>
            <a href="{{ route('services.index') }}">Browse Categories</a>
            <a href="#how-it-works">How It Works</a>
        </div>

        <!-- Company -->
        <div class="footer-column">
            <h3>Company</h3>
            <a href="#about">About Us</a>
            <a href="#social-links">Contact Us</a>
            <a href="#community">Community</a>
        </div>

        <!-- Legal -->
        <div class="footer-column">
            <h3>Legal</h3>
            <a href="#legal-info">Privacy Policy</a>
            <a href="#legal-info">Terms of Service</a>
            <a href="#legal-info">Community Guidelines</a>
            <p class="footer-note" id="legal-info">Privacy, terms, and community policy pages are being prepared for this project.</p>
        </div>

    </div>

    <!-- Bottom Footer -->
    <div class="footer-bottom">

        <p>© 2026 SkillConnect. All rights reserved.</p>

        <div class="footer-socials" id="social-links">
            <a href="https://www.facebook.com/" target="_blank" rel="noopener noreferrer" aria-label="Open Facebook in a new tab">Facebook</a>
            <a href="https://www.instagram.com/" target="_blank" rel="noopener noreferrer" aria-label="Open Instagram in a new tab">Instagram</a>
            <a href="https://www.linkedin.com/" target="_blank" rel="noopener noreferrer" aria-label="Open LinkedIn in a new tab">LinkedIn</a>
        </div>

    </div>

</footer>


</body>
</html>