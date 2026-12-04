<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - SkillConnect</title>
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}">
</head>
<body>
    @php
        $displayName = $user->name ?: 'SkillConnect member';
        $hasJobsPage = \Illuminate\Support\Facades\Route::has('jobs.index');
        $hasApplicationsPage = \Illuminate\Support\Facades\Route::has('applications.index');
        $photoPath = $profile?->profile_photo;
        $photoUrl = $photoPath
            ? (filter_var($photoPath, FILTER_VALIDATE_URL) ? $photoPath : asset('storage/' . ltrim($photoPath, '/')))
            : null;
        $interestLabel = match ($profile?->interest_mode) {
            'offer_services' => 'Offering services',
            'find_employment' => 'Looking for employment',
            'both' => 'Offering services and looking for employment',
            default => null,
        };
        $completionCount = collect([
            $user->name,
            $profile?->profile_photo,
            $profile?->headline,
            $profile?->location,
            $profile?->about,
        ])->filter(fn ($value) => filled($value))->count();
        $completionPercent = (int) round(($completionCount / 5) * 100);
    @endphp

    <header class="navbar">
        <a class="logo" href="{{ route('services.index') }}" aria-label="SkillConnect home">
            <span class="logo-icon">S</span><span>SkillConnect</span>
        </a>
        <nav aria-label="Main navigation">
            <a href="{{ route('services.index') }}">Browse services</a>
            @if ($hasJobsPage)
                <a href="{{ route('jobs.index') }}">Browse jobs</a>
            @endif
            @if ($hasApplicationsPage)
                <a href="{{ route('applications.index') }}">My applications</a>
            @endif
            <a class="nav-current" href="{{ route('profile.show') }}">My profile</a>
        </nav>
        <div class="nav-user">
            <span>{{ $displayName }}</span>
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

        <section class="profile-hero">
            <div class="profile-avatar">
                @if ($photoUrl)
                    <img src="{{ $photoUrl }}" alt="{{ $displayName }}'s profile photo">
                @else
                    <span>{{ mb_strtoupper(mb_substr($displayName, 0, 1)) }}</span>
                @endif
            </div>
            <div class="profile-identity">
                <div class="profile-name-row">
                    <h1>{{ $displayName }}</h1>
                    @if ($user->email_verified_at)
                        <span class="verification-badge"><span aria-hidden="true">✓</span> Email verified</span>
                    @endif
                </div>
                <p class="profile-headline">{{ $profile?->headline ?: 'Add a short professional headline' }}</p>
                <div class="profile-meta">
                    @if ($profile?->location)
                        <span><span aria-hidden="true">⌖</span> {{ $profile->location }}</span>
                    @else
                        <span class="muted-meta">Add your location to help people find you</span>
                    @endif
                    @if ($interestLabel)
                        <span class="interest-pill">{{ $interestLabel }}</span>
                    @endif
                </div>
            </div>
            <div class="profile-actions">
                <a href="{{ route('profile.edit') }}" class="button button-primary">Edit profile</a>
                <a href="{{ route('services.index') }}" class="button button-secondary">Browse services</a>
            </div>
        </section>

        <div class="profile-content-grid">
            <div class="profile-column">
                <section class="profile-card">
                    <div class="section-heading">
                        <div><p class="eyebrow">YOUR STORY</p><h2>About</h2></div>
                        <a class="text-action" href="{{ route('profile.edit') }}">Edit</a>
                    </div>
                    @if ($profile?->about)
                        <p class="profile-copy">{{ $profile->about }}</p>
                    @else
                        <div class="empty-state">
                            <span class="empty-state-icon" aria-hidden="true">✦</span>
                            <div>
                                <h3>Tell people about yourself</h3>
                                <p>Add a few lines about your experience, strengths, and the work you enjoy.</p>
                                <a href="{{ route('profile.edit') }}">Add your introduction</a>
                            </div>
                        </div>
                    @endif
                </section>

                <section class="profile-card">
                    <div class="section-heading">
                        <div><p class="eyebrow">YOUR DIRECTION</p><h2>Interests</h2></div>
                        <a class="text-action" href="{{ route('profile.edit') }}">Edit</a>
                    </div>
                    @if ($interestLabel)
                        <div class="interest-detail">
                            <span class="interest-dot" aria-hidden="true"></span>
                            <div><h3>{{ $interestLabel }}</h3><p>This helps SkillConnect tailor your experience.</p></div>
                        </div>
                    @else
                        <div class="empty-state">
                            <span class="empty-state-icon" aria-hidden="true">◎</span>
                            <div>
                                <h3>What brings you to SkillConnect?</h3>
                                <p>Choose whether you want to offer services, find work, or both.</p>
                                <a href="{{ route('profile.edit') }}">Set your interests</a>
                            </div>
                        </div>
                    @endif
                </section>

                <section class="profile-card">
                    <div class="section-heading">
                        <div><p class="eyebrow">WHAT YOU OFFER</p><h2>Services</h2></div>
                        <a class="text-action" href="{{ route('services.index') }}">Explore</a>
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
                                <p>When you publish a service, it will appear on your profile.</p>
                                <a href="{{ route('services.index') }}">Browse available services</a>
                            </div>
                        </div>
                    @endif
                </section>
            </div>

            <aside class="profile-column">
                <section class="profile-card completion-card">
                    <div class="section-heading">
                        <div><p class="eyebrow">MAKE A GOOD FIRST IMPRESSION</p><h2>Profile details</h2></div>
                        <span class="completion-number">{{ $completionPercent }}%</span>
                    </div>
                    <p class="muted-copy">A complete profile helps others get to know you.</p>
                    <div class="progress-track" role="progressbar" aria-label="Profile completion" aria-valuenow="{{ $completionPercent }}" aria-valuemin="0" aria-valuemax="100">
                        <span style="width: {{ $completionPercent }}%"></span>
                    </div>
                    <ul class="profile-checklist">
                        <li class="{{ filled($user->name) ? 'is-complete' : '' }}"><span>{{ filled($user->name) ? '✓' : '○' }}</span> Your name</li>
                        <li class="{{ filled($profile?->profile_photo) ? 'is-complete' : '' }}"><span>{{ filled($profile?->profile_photo) ? '✓' : '○' }}</span> Profile photo</li>
                        <li class="{{ filled($profile?->headline) ? 'is-complete' : '' }}"><span>{{ filled($profile?->headline) ? '✓' : '○' }}</span> Professional headline</li>
                        <li class="{{ filled($profile?->location) ? 'is-complete' : '' }}"><span>{{ filled($profile?->location) ? '✓' : '○' }}</span> Location</li>
                        <li class="{{ filled($profile?->about) ? 'is-complete' : '' }}"><span>{{ filled($profile?->about) ? '✓' : '○' }}</span> About you</li>
                    </ul>
                    <a href="{{ route('profile.edit') }}" class="button button-secondary button-full">Complete your profile</a>
                </section>

                <section class="profile-card account-card">
                    <p class="eyebrow">ACCOUNT</p>
                    <h2>Contact details</h2>
                    <div class="contact-row">
                        <span class="contact-icon" aria-hidden="true">@</span>
                        <div><span class="contact-label">Email</span><p>{{ $user->email }}</p></div>
                    </div>
                    @if ($user->phone)
                        <div class="contact-row">
                            <span class="contact-icon" aria-hidden="true">☎</span>
                            <div><span class="contact-label">Phone</span><p>{{ $user->phone }}</p></div>
                        </div>
                    @endif
                    <p class="private-note">These details belong to your account.</p>
                </section>
            </aside>
        </div>

        <p class="privacy-notice">Your profile details are used to help SkillConnect members learn about you.</p>
    </main>
</body>
</html>
