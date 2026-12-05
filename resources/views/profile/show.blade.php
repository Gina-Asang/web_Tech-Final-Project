@extends(auth()->user()->offersServices() ? 'layouts.services' : 'layouts.customer')

@section('title', 'My Profile | SkillConnect')

@section('content')
<div class="container customer-content">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="small text-teal fw-bold text-uppercase mb-1">My account</p>
            <h1 class="h2 fw-bold text-navy mb-1">My profile</h1>
            <p class="text-muted mb-0">Your contact details and personal introduction.</p>
        </div>
        <a href="{{ route('profile.edit') }}" class="btn btn-teal">
            <i class="bi bi-pencil me-1"></i>Edit profile
        </a>
    </div>

    <section class="surface-card p-4 p-md-5 mb-4">
        <div class="d-flex flex-wrap align-items-center gap-4">
            @if ($profile?->photoUrl())
                <img src="{{ $profile->photoUrl() }}" alt="{{ $user->name }}'s profile picture"
                     class="profile-avatar-img">
            @else
                <span class="profile-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            @endif
            <div class="flex-grow-1">
                <h2 class="h3 fw-bold text-navy mb-1">{{ $user->name }}</h2>
                @if ($user->offersServices() && filled($profile?->headline))
                    <p class="text-teal fw-semibold mb-2">{{ $profile->headline }}</p>
                @endif
                <p class="text-muted mb-2">{{ $profile?->location ?: 'Add your location' }}</p>
                <div class="small text-muted">{{ $user->email }}@if ($user->phone) <span class="mx-1">·</span>{{ $user->phone }}@endif</div>
            </div>
            <div class="text-md-end">
                <div class="small text-muted">Profile completion</div>
                <div class="h4 text-teal fw-bold mb-0">{{ $profileCompletion }}%</div>
            </div>
        </div>
    </section>

    <section class="surface-card p-4 p-md-5">
        <h2 class="h5 fw-bold text-navy mb-3">{{ $user->offersServices() ? 'Professional biography' : 'About me' }}</h2>
        @if (filled($profile?->about))
            <p class="mb-0" style="white-space: pre-line;">{{ $profile->about }}</p>
        @else
            <div class="empty-state p-4">
                <p class="text-muted mb-2">You have not added an introduction yet.</p>
                <a href="{{ route('profile.edit') }}" class="small text-teal fw-semibold text-decoration-none">Add a short bio</a>
            </div>
        @endif
    </section>

    @if ($user->offersServices())
        {{-- Skills are private to the signed-in profile page here; public display is separately scoped to provider pages. --}}
        <section class="surface-card p-4 p-md-5 mt-4">
            <h2 class="h5 fw-bold text-navy mb-3">Skills and areas of expertise</h2>
            @if (filled($profile?->skills))
                <div class="d-flex flex-wrap gap-2">
                    @foreach (collect(preg_split('/[\r\n,;]+/', $profile->skills))->map(fn ($skill) => trim($skill))->filter() as $skill)
                        <span class="badge sc-badge">{{ $skill }}</span>
                    @endforeach
                </div>
            @else
                <p class="text-muted mb-0">Add your skills to help customers understand your expertise.</p>
            @endif
        </section>
    @endif

    @if (filled($profile?->education) || filled($profile?->work_experience) || $profile?->linkedin_url || $profile?->github_url || $profile?->portfolio_url)
        <section class="surface-card p-4 p-md-5 mt-4">
            <h2 class="h5 fw-bold text-navy mb-3">Professional background</h2>
            @if (filled($profile?->education))
                <h3 class="h6 fw-semibold text-navy">Education and qualifications</h3>
                <p class="mb-3" style="white-space: pre-line;">{{ $profile->education }}</p>
            @endif
            @if (filled($profile?->work_experience))
                <h3 class="h6 fw-semibold text-navy">Work experience</h3>
                <p class="mb-3" style="white-space: pre-line;">{{ $profile->work_experience }}</p>
            @endif
            <div class="d-flex flex-wrap gap-3">
                @foreach (['linkedin_url' => 'LinkedIn', 'github_url' => 'GitHub', 'portfolio_url' => 'Portfolio'] as $field => $label)
                    @if ($profile?->{$field})
                        <a href="{{ $profile->{$field} }}" target="_blank" rel="noopener noreferrer">{{ $label }} <i class="bi bi-box-arrow-up-right small" aria-hidden="true"></i></a>
                    @endif
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
