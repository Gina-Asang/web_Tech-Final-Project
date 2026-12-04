<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Profile - SkillConnect</title>
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}">
</head>
<body>
    <header class="navbar">
        <div class="logo">
            <span class="logo-icon">S</span>
            <span>SkillConnect</span>
        </div>

        <nav>
            <a href="{{ route('services.index') }}">Browse Services</a>
            <a href="{{ route('my-services.index') }}">My Services</a>
        </nav>

        <div class="nav-user">
            {{ $user->name }}
        </div>
    </header>

    <main class="profile-container">
        @if (session('success'))
            <div class="success-message">{{ session('success') }}</div>
        @endif

        <section class="profile-header">
            <div class="profile-avatar">
                {{ strtoupper(substr(optional($profile)->organisation_name ?: $user->name, 0, 1)) }}
            </div>

            <div class="profile-info">
                <h1>{{ optional($profile)->organisation_name ?: $user->name }}</h1>
                <p class="headline">{{ optional($profile)->industry ?: 'Business account' }}</p>
                <p class="location">📍 {{ optional($profile)->location ?: 'Add your business location' }}</p>
            </div>
        </section>

        <section class="profile-card">
            <h2>About the business</h2>
            <p>{{ optional($profile)->description ?: 'No business description has been added yet.' }}</p>
        </section>

        <section class="profile-card">
            <h2>Contact details</h2>
            <p>Email: {{ optional($profile)->contact_email ?: $user->email }}</p>
            <p>Phone: {{ optional($profile)->contact_phone ?: ($user->phone ?: 'Not provided') }}</p>
        </section>
    </main>
</body>
</html>