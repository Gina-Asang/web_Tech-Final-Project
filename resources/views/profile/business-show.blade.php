<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ optional($profile)->organisation_name ?: 'Business profile' }} - SkillConnect</title>
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}">
</head>
<body>
    @php
        $businessName = optional($profile)->organisation_name ?: $user->name;
        $hasJobsPage = \Illuminate\Support\Facades\Route::has('jobs.index');
        $hasEmployerDashboard = \Illuminate\Support\Facades\Route::has('employer.dashboard');
        $hasJobCreatePage = \Illuminate\Support\Facades\Route::has('jobs.create');
        $logoPath = optional($profile)->logo;
        $logoUrl = $logoPath
            ? (filter_var($logoPath, FILTER_VALIDATE_URL) ? $logoPath : asset('storage/' . ltrim($logoPath, '/')))
            : null;
    @endphp

    <header class="navbar">
        <a class="logo" href="{{ route('services.index') }}" aria-label="SkillConnect home">
            <span class="logo-icon">S</span><span>SkillConnect</span>
        </a>
        <nav aria-label="Main navigation">
            <a href="{{ route('services.index') }}">Browse services</a>
            <a href="{{ route('my-services.index') }}">My services</a>
            @if ($hasJobsPage)
                <a href="{{ route('jobs.index') }}">Browse jobs</a>
            @endif
            @if ($hasEmployerDashboard)
                <a href="{{ route('employer.dashboard') }}">My jobs</a>
            @endif
            @if ($hasJobCreatePage)
                <a href="{{ route('jobs.create') }}">Post a job</a>
            @endif
        </nav>
        <div class="nav-user">
            <span>{{ $user->name }}</span>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="nav-logout" type="submit">Sign out</button>
            </form>
        </div>
    </header>

    <main class="profile-container">
        @if (session('success'))
            <div class="success-message" role="status">{{ session('success') }}</div>
        @endif

        <section class="profile-header business-profile-header">
            <div class="profile-avatar business-logo">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $businessName }} logo">
                @else
                    {{ mb_strtoupper(mb_substr($businessName, 0, 1)) }}
                @endif
            </div>
            <div class="profile-info">
                <p class="eyebrow">BUSINESS PROFILE</p>
                <h1>{{ $businessName }}</h1>
                <p class="headline">{{ optional($profile)->industry ?: 'Add your business industry' }}</p>
                <p class="location">{{ optional($profile)->location ?: 'Add your business location' }}</p>
            </div>
            <div class="profile-actions">
                <a href="{{ route('business-profile.edit') }}" class="button button-primary">Edit business profile</a>
                <a href="{{ route('my-services.index') }}" class="button button-secondary">Manage services</a>
            </div>
        </section>

        <section class="profile-card dashboard-panel" aria-labelledby="business-dashboard-heading">
            <div class="section-heading">
                <div><p class="eyebrow">YOUR WORKSPACE</p><h2 id="business-dashboard-heading">Dashboard</h2></div>
            </div>
            <div class="dashboard-grid">
                <a class="dashboard-tile" href="{{ route('my-services.index') }}">
                    <span class="dashboard-tile-icon" aria-hidden="true">▤</span>
                    <span><strong>Manage services</strong><span class="dashboard-tile-copy">Review and update your services.</span></span>
                </a>
                @if ($hasJobsPage)
                    <a class="dashboard-tile" href="{{ route('jobs.index') }}">
                        <span class="dashboard-tile-icon" aria-hidden="true">⌕</span>
                        <span><strong>Browse jobs</strong><span class="dashboard-tile-copy">Explore opportunities on SkillConnect.</span></span>
                    </a>
                @endif
                @if ($hasEmployerDashboard)
                    <a class="dashboard-tile" href="{{ route('employer.dashboard') }}">
                        <span class="dashboard-tile-icon" aria-hidden="true">▦</span>
                        <span><strong>My jobs</strong><span class="dashboard-tile-copy">Manage your job posts and applicants.</span></span>
                    </a>
                @else
                    <div class="dashboard-tile dashboard-tile-pending">
                        <span class="dashboard-tile-icon" aria-hidden="true">▦</span>
                        <span><strong>My jobs</strong><span class="dashboard-tile-copy">Your jobs dashboard will be available here soon.</span></span>
                    </div>
                @endif
                @if ($hasJobCreatePage)
                    <a class="dashboard-tile" href="{{ route('jobs.create') }}">
                        <span class="dashboard-tile-icon" aria-hidden="true">＋</span>
                        <span><strong>Post a job</strong><span class="dashboard-tile-copy">Share an opportunity with job seekers.</span></span>
                    </a>
                @else
                    <div class="dashboard-tile dashboard-tile-pending">
                        <span class="dashboard-tile-icon" aria-hidden="true">＋</span>
                        <span><strong>Post a job</strong><span class="dashboard-tile-copy">Job posting will be available here soon.</span></span>
                    </div>
                @endif
                <a class="dashboard-tile" href="{{ route('business-profile.edit') }}">
                    <span class="dashboard-tile-icon" aria-hidden="true">✎</span>
                    <span><strong>Edit business profile</strong><span class="dashboard-tile-copy">Update your business details.</span></span>
                </a>
            </div>
        </section>

        <div class="profile-content-grid">
            <div class="profile-column">
                <section class="profile-card">
                    <div class="section-heading">
                        <div><p class="eyebrow">WHO YOU ARE</p><h2>About the business</h2></div>
                        <a class="text-action" href="{{ route('business-profile.edit') }}">Edit</a>
                    </div>
                    @if (optional($profile)->description)
                        <p class="profile-copy">{{ $profile->description }}</p>
                    @else
                        <div class="empty-state">
                            <span class="empty-state-icon" aria-hidden="true">✦</span>
                            <div>
                                <h3>Introduce your business</h3>
                                <p>Share what your business does and what customers can expect.</p>
                                <a href="{{ route('business-profile.edit') }}">Add a description</a>
                            </div>
                        </div>
                    @endif
                </section>

                <section class="profile-card">
                    <div class="section-heading">
                        <div><p class="eyebrow">WHAT YOU OFFER</p><h2>Active services</h2></div>
                        <a class="text-action" href="{{ route('my-services.index') }}">Manage</a>
                    </div>
                    @if ($services->isNotEmpty())
                        <div class="service-list">
                            @foreach ($services as $service)
                                <article class="service-summary">
                                    <div>
                                        <p class="service-category">{{ $service->category?->name ?: 'SkillConnect service' }}</p>
                                        <h3>{{ $service->title }}</h3>
                                        <p class="service-description">{{ \Illuminate\Support\Str::limit($service->description, 125) }}</p>
                                    </div>
                                    <span class="service-price">{{ $service->formattedPrice() }}</span>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <span class="empty-state-icon" aria-hidden="true">＋</span>
                            <div>
                                <h3>No active services yet</h3>
                                <p>Services you publish will be shown here.</p>
                                <a href="{{ route('services.create') }}">Create a service</a>
                            </div>
                        </div>
                    @endif
                </section>
            </div>

            <aside class="profile-column">
                <section class="profile-card account-card">
                    <p class="eyebrow">BUSINESS DETAILS</p>
                    <h2>Contact information</h2>
                    <div class="contact-row">
                        <span class="contact-icon" aria-hidden="true">◎</span>
                        <div><span class="contact-label">Industry</span><p>{{ optional($profile)->industry ?: 'Not added yet' }}</p></div>
                    </div>
                    <div class="contact-row">
                        <span class="contact-icon" aria-hidden="true">⌖</span>
                        <div><span class="contact-label">Location</span><p>{{ optional($profile)->location ?: 'Not added yet' }}</p></div>
                    </div>
                    <div class="contact-row">
                        <span class="contact-icon" aria-hidden="true">@</span>
                        <div><span class="contact-label">Business email</span><p>{{ optional($profile)->contact_email ?: $user->email }}</p></div>
                    </div>
                    <div class="contact-row">
                        <span class="contact-icon" aria-hidden="true">☎</span>
                        <div><span class="contact-label">Business phone</span><p>{{ optional($profile)->contact_phone ?: ($user->phone ?: 'Not added yet') }}</p></div>
                    </div>
                    <a href="{{ route('business-profile.edit') }}" class="button button-secondary button-full business-details-action">Update business details</a>
                </section>
            </aside>
        </div>

        <p class="privacy-notice">Keep your business details up to date so customers know how to reach you.</p>
    </main>
</body>
</html>
