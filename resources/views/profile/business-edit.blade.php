<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit business profile - SkillConnect</title>
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}">
</head>
<body>
    @php
        $businessName = old('organisation_name', optional($profile)->organisation_name ?: $user->name);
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
        </nav>
        <a class="nav-back" href="{{ route('profile.show') }}">Back to profile</a>
    </header>

    <main class="edit-page">
        <div class="edit-page-heading">
            <div>
                <p class="eyebrow">YOUR BUSINESS</p>
                <h1>Edit business profile</h1>
                <p>Keep your business information and customer contact details up to date.</p>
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
                <p class="sidebar-label">BUSINESS SETTINGS</p>
                <a class="sidebar-link is-active" href="#business-information"><span>01</span> Business information</a>
                <a class="sidebar-link" href="#business-description"><span>02</span> Description</a>
                <a class="sidebar-link" href="#business-contact"><span>03</span> Contact details</a>
                <div class="sidebar-help"><span aria-hidden="true">✦</span><p>Clear business details help customers know what you offer.</p></div>
            </aside>

            <form class="edit-profile-form" action="{{ route('business-profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <section class="edit-form-card" id="business-information">
                    <div class="form-card-heading">
                        <div><p class="eyebrow">START HERE</p><h2>Business information</h2><p>Tell customers the name and type of business they are viewing.</p></div>
                    </div>

                    <div class="avatar-upload-row">
                        <div class="profile-avatar business-logo edit-avatar">
                            @if ($logoUrl)<img src="{{ $logoUrl }}" alt="Current business logo">@else<span>{{ mb_strtoupper(mb_substr($businessName, 0, 1)) }}</span>@endif
                        </div>
                        <div class="upload-copy">
                            <label for="logo">Business logo</label>
                            <p>Choose a JPG, PNG, or WebP image up to 2 MB.</p>
                            <input type="file" name="logo" id="logo" accept=".jpg,.jpeg,.png,.webp,image/*">
                            @error('logo')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="profile-form-group">
                            <label for="organisation_name">Business name <span class="required-mark">*</span></label>
                            <input type="text" name="organisation_name" id="organisation_name" value="{{ old('organisation_name', optional($profile)->organisation_name) }}" required maxlength="255">
                            @error('organisation_name')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="profile-form-group">
                            <label for="industry">Industry</label>
                            <input type="text" name="industry" id="industry" value="{{ old('industry', optional($profile)->industry) }}" placeholder="e.g. Catering, technology, design" maxlength="255">
                            @error('industry')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="profile-form-group form-grid-wide">
                            <label for="location">Business location</label>
                            <input type="text" name="location" id="location" value="{{ old('location', optional($profile)->location) }}" placeholder="e.g. Kumasi, Ghana" maxlength="255">
                            @error('location')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </section>

                <section class="edit-form-card" id="business-description">
                    <div class="form-card-heading">
                        <div><p class="eyebrow">YOUR STORY</p><h2>Business description</h2><p>Explain what you do and the value you provide.</p></div>
                    </div>
                    <div class="profile-form-group">
                        <label for="description">About the business</label>
                        <textarea name="description" id="description" rows="6" maxlength="2000" placeholder="Describe your business, experience, and the services you provide.">{{ old('description', optional($profile)->description) }}</textarea>
                        <span class="field-help">Up to 2,000 characters.</span>
                        @error('description')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                </section>

                <section class="edit-form-card" id="business-contact">
                    <div class="form-card-heading">
                        <div><p class="eyebrow">HELP CUSTOMERS REACH YOU</p><h2>Contact details</h2><p>Use the business contact details you want customers to see.</p></div>
                    </div>
                    <div class="form-grid">
                        <div class="profile-form-group">
                            <label for="contact_email">Business email</label>
                            <input type="email" name="contact_email" id="contact_email" value="{{ old('contact_email', optional($profile)->contact_email ?: $user->email) }}" autocomplete="email" maxlength="255">
                            @error('contact_email')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="profile-form-group">
                            <label for="contact_phone">Business phone</label>
                            <input type="tel" name="contact_phone" id="contact_phone" value="{{ old('contact_phone', optional($profile)->contact_phone ?: $user->phone) }}" autocomplete="tel" maxlength="20">
                            @error('contact_phone')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </section>

                <div class="edit-form-actions">
                    <a href="{{ route('profile.show') }}" class="button button-secondary">Cancel</a>
                    <button type="submit" class="button button-primary">Save business profile</button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>