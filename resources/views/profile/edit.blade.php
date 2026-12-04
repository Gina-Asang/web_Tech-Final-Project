<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit profile - SkillConnect</title>
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}">
</head>
<body>
    @php
        $displayName = old('name', $user->name ?: 'SkillConnect member');
        $photoPath = $profile?->profile_photo;
        $photoUrl = $photoPath
            ? (filter_var($photoPath, FILTER_VALIDATE_URL) ? $photoPath : asset('storage/' . ltrim($photoPath, '/')))
            : null;
    @endphp

    <header class="navbar">
        <a class="logo" href="{{ route('services.index') }}" aria-label="SkillConnect home">
            <span class="logo-icon">S</span><span>SkillConnect</span>
        </a>
        <nav aria-label="Main navigation">
            <a href="{{ route('services.index') }}">Browse services</a>
            <a class="nav-current" href="{{ route('profile.show') }}">My profile</a>
        </nav>
        <a class="nav-back" href="{{ route('profile.show') }}">Back to profile</a>
    </header>

    <main class="edit-page">
        <div class="edit-page-heading">
            <div>
                <p class="eyebrow">YOUR ACCOUNT</p>
                <h1>Edit your profile</h1>
                <p>Share the details that help people understand who you are and what you do.</p>
            </div>
            <a href="{{ route('profile.show') }}" class="button button-secondary">Cancel</a>
        </div>

        @if ($errors->any())
            <div class="form-alert" role="alert">
                <strong>Please check the details below.</strong>
                <ul>
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <div class="edit-profile-layout">
            <aside class="edit-sidebar">
                <p class="sidebar-label">PROFILE SETTINGS</p>
                <a class="sidebar-link is-active" href="#basic-information"><span>01</span> Basic information</a>
                <a class="sidebar-link" href="#about-you"><span>02</span> About you</a>
                <a class="sidebar-link" href="#your-interests"><span>03</span> Your interests</a>
                <div class="sidebar-help"><span aria-hidden="true">✦</span><p>Your profile is only as complete as the details you choose to share.</p></div>
            </aside>

            <form class="edit-profile-form" action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <section class="edit-form-card" id="basic-information">
                    <div class="form-card-heading">
                        <div><p class="eyebrow">START HERE</p><h2>Basic information</h2><p>Keep your name and professional introduction up to date.</p></div>
                    </div>
                    <div class="avatar-upload-row">
                        <div class="profile-avatar edit-avatar">
                            @if ($photoUrl)<img src="{{ $photoUrl }}" alt="Current profile photo">@else<span>{{ mb_strtoupper(mb_substr($displayName, 0, 1)) }}</span>@endif
                        </div>
                        <div class="upload-copy">
                            <label for="profile_photo">Profile photo</label>
                            <p>Choose a JPG, PNG, or WebP image up to 2 MB.</p>
                            <input type="file" name="profile_photo" id="profile_photo" accept=".jpg,.jpeg,.png,.webp,image/*">
                            @error('profile_photo')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="profile-form-group">
                            <label for="name">Full name <span class="required-mark">*</span></label>
                            <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" autocomplete="name" required maxlength="255">
                            @error('name')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="profile-form-group">
                            <label for="headline">Professional headline</label>
                            <input type="text" name="headline" id="headline" value="{{ old('headline', $profile?->headline) }}" placeholder="e.g. Freelance graphic designer" maxlength="255">
                            <span class="field-help">A short line that describes your work.</span>
                            @error('headline')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="profile-form-group form-grid-wide">
                            <label for="location">Location</label>
                            <input type="text" name="location" id="location" value="{{ old('location', $profile?->location) }}" placeholder="e.g. Kumasi, Ghana" maxlength="255">
                            @error('location')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </section>

                <section class="edit-form-card" id="about-you">
                    <div class="form-card-heading">
                        <div><p class="eyebrow">YOUR STORY</p><h2>About you</h2><p>What would you like other SkillConnect members to know?</p></div>
                    </div>
                    <div class="profile-form-group">
                        <label for="about">Introduction</label>
                        <textarea name="about" id="about" rows="6" maxlength="2000" placeholder="Share your experience, strengths, or the kind of work you enjoy.">{{ old('about', $profile?->about) }}</textarea>
                        <span class="field-help">Up to 2,000 characters.</span>
                        @error('about')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                </section>

                <section class="edit-form-card" id="your-interests">
                    <div class="form-card-heading">
                        <div><p class="eyebrow">YOUR DIRECTION</p><h2>Your interests</h2><p>Choose what you want to use SkillConnect for.</p></div>
                    </div>
                    <div class="profile-form-group">
                        <label for="interest_mode">I am interested in</label>
                        <select name="interest_mode" id="interest_mode">
                            <option value="">Choose an option</option>
                            <option value="offer_services" {{ old('interest_mode', $profile?->interest_mode) === 'offer_services' ? 'selected' : '' }}>Offering my services</option>
                            <option value="find_employment" {{ old('interest_mode', $profile?->interest_mode) === 'find_employment' ? 'selected' : '' }}>Finding employment</option>
                            <option value="both" {{ old('interest_mode', $profile?->interest_mode) === 'both' ? 'selected' : '' }}>Both</option>
                        </select>
                        @error('interest_mode')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                </section>

                <div class="edit-form-actions">
                    <a href="{{ route('profile.show') }}" class="button button-secondary">Cancel</a>
                    <button type="submit" class="button button-primary">Save changes</button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>