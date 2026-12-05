@extends(auth()->user()->offersServices() ? 'layouts.services' : 'layouts.customer')

@section('title', 'Edit My Profile | SkillConnect')

@section('content')
<div class="container customer-content">
    <div class="mb-4">
        <p class="small text-teal fw-bold text-uppercase mb-1">My account</p>
        <h1 class="h2 fw-bold text-navy mb-1">Edit your profile</h1>
        <p class="text-muted mb-0">
            {{ auth()->user()->offersServices()
                ? 'Keep your contact details and professional profile up to date.'
                : 'Keep your contact details and personal introduction up to date.' }}
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="fw-semibold mb-1">Please review the highlighted information.</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card surface-card border-0">
                <div class="card-body p-4 p-md-5">
                    <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="mb-4">
                            <h2 class="h5 fw-bold text-navy mb-1">Personal information</h2>
                            <p class="small text-muted mb-0">Your profile photo is optional and can be changed at any time.</p>
                        </div>

                        {{-- The picture uses the existing profile_photo column and public storage disk. --}}
                        @php($savedPhotoUrl = $profile?->photoUrl())
                        <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                            <div class="profile-photo-preview">
                                <img id="profilePhotoPreview"
                                     src="{{ $savedPhotoUrl ?? '' }}"
                                     data-saved-photo="{{ $savedPhotoUrl ?? '' }}"
                                     alt="Profile picture preview"
                                     class="{{ $savedPhotoUrl ? '' : 'd-none' }}">
                                <span id="profilePhotoFallback"
                                      class="profile-avatar {{ $savedPhotoUrl ? 'd-none' : '' }}"
                                      style="width: 112px; height: 112px;">
                                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                </span>
                            </div>
                            <div>
                                <label for="profilePhotoInput" class="form-label fw-semibold text-navy mb-1">Profile picture <span class="text-muted fw-normal">(optional)</span></label>
                                <input type="file" class="form-control" id="profilePhotoInput" name="profile_photo"
                                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                <div class="form-text">JPG, PNG or WEBP, up to 5 MB.</div>
                                @error('profile_photo')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                @if ($savedPhotoUrl)
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" value="1"
                                               id="removeProfilePhoto" name="remove_profile_photo">
                                        <label class="form-check-label small" for="removeProfilePhoto">Remove current picture</label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="row g-3">
                            @unless ($extendedProfileAvailable)
                                <div class="col-12">
                                    <div class="alert alert-info mb-0" role="status">
                                        Address, education, work history and social profile fields will be available after the pending profile schema update.
                                    </div>
                                </div>
                            @endunless
                            <div class="col-md-6">
                                <label for="name" class="form-label fw-semibold">Full name</label>
                                <input type="text" class="form-control" id="name" name="name"
                                       value="{{ old('name', $user->name) }}" maxlength="255" required>
                                @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label fw-semibold">Email address</label>
                                <input type="email" class="form-control" id="email" name="email"
                                       value="{{ old('email', $user->email) }}" maxlength="255" required>
                                @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label fw-semibold">Phone number</label>
                                <input type="tel" class="form-control" id="phone" name="phone"
                                       value="{{ old('phone', $user->phone) }}" maxlength="20" required>
                                @error('phone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="location" class="form-label fw-semibold">Location</label>
                                <input type="text" class="form-control" id="location" name="location"
                                       value="{{ old('location', $profile?->location) }}" maxlength="255"
                                       placeholder="City or town">
                                @error('location')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            @if ($extendedProfileAvailable)
                                <div class="col-md-6">
                                    <label for="country" class="form-label fw-semibold">Country</label>
                                    <input type="text" class="form-control" id="country" name="country"
                                           value="{{ old('country', $profile?->country) }}" maxlength="100">
                                    @error('country')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label for="address" class="form-label fw-semibold">Street address <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="text" class="form-control" id="address" name="address"
                                           value="{{ old('address', $profile?->address) }}" maxlength="255">
                                    @error('address')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                </div>
                            @endif
                            @unless (auth()->user()->offersServices())
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" value="1"
                                               id="offers_services" name="offers_services"
                                               @checked(old('offers_services'))>
                                        <label class="form-check-label fw-semibold" for="offers_services">
                                            I want to offer services
                                        </label>
                                        <div class="form-text">Turns on your provider workspace so you can list services.</div>
                                    </div>
                                </div>
                            @endunless
                            <div class="col-12">
                                <label for="headline" class="form-label fw-semibold">
                                    {{ auth()->user()->offersServices() ? 'Professional title' : 'Current occupation' }}
                                </label>
                                <input type="text" class="form-control" id="headline" name="headline"
                                       value="{{ old('headline', $profile?->headline) }}" maxlength="255"
                                       placeholder="{{ auth()->user()->offersServices() ? 'For example, Freelance Graphic Designer' : 'For example, Student or Marketing Assistant' }}">
                                @error('headline')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label for="skills" class="form-label fw-semibold">Skills and areas of expertise</label>
                                <textarea class="form-control" id="skills" name="skills" rows="3" maxlength="3000"
                                          placeholder="Separate skills with commas or put each on a new line.">{{ old('skills', $profile?->skills) }}</textarea>
                                @error('skills')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            @if ($extendedProfileAvailable)
                                <div class="col-md-6">
                                    <label for="education" class="form-label fw-semibold">Education and qualifications</label>
                                    <textarea class="form-control" id="education" name="education" rows="4" maxlength="5000">{{ old('education', $profile?->education) }}</textarea>
                                    @error('education')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="work_experience" class="form-label fw-semibold">Work experience</label>
                                    <textarea class="form-control" id="work_experience" name="work_experience" rows="4" maxlength="8000">{{ old('work_experience', $profile?->work_experience) }}</textarea>
                                    @error('work_experience')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                </div>
                                @foreach (['linkedin_url' => 'LinkedIn', 'github_url' => 'GitHub', 'portfolio_url' => 'Portfolio website'] as $field => $label)
                                    <div class="col-md-4">
                                        <label for="{{ $field }}" class="form-label fw-semibold">{{ $label }} <span class="text-muted fw-normal">(optional)</span></label>
                                        <input type="url" class="form-control" id="{{ $field }}" name="{{ $field }}"
                                               value="{{ old($field, $profile?->{$field}) }}" placeholder="https://">
                                        @error($field)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                    </div>
                                @endforeach
                            @endif
                            <div class="col-12">
                                <label for="about" class="form-label fw-semibold">
                                    {{ auth()->user()->offersServices() ? 'Professional biography' : 'About me' }}
                                </label>
                                <textarea class="form-control" id="about" name="about" rows="5" maxlength="1500"
                                          placeholder="Write a short introduction.">{{ old('about', $profile?->about) }}</textarea>
                                <div class="form-text">
                                    {{ auth()->user()->offersServices()
                                        ? 'Describe your professional experience and the work you offer.'
                                        : 'A short introduction helps other members understand who you are.' }}
                                </div>
                                @error('about')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <hr class="my-4">
                        <h2 class="h5 fw-bold text-navy">Change password <span class="text-muted fw-normal">(optional)</span></h2>
                        <p class="small text-muted">To change your password, enter your current password and confirm a new one.</p>
                        <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="current_password" class="form-label fw-semibold">Current password</label>
                                    <input type="password" id="current_password" name="current_password" class="form-control" autocomplete="current-password">
                                    @error('current_password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="new_password" class="form-label fw-semibold">New password</label>
                                    <input type="password" id="new_password" name="new_password" class="form-control" autocomplete="new-password">
                                    @error('new_password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="new_password_confirmation" class="form-label fw-semibold">Confirm new password</label>
                                    <input type="password" id="new_password_confirmation" name="new_password_confirmation" class="form-control" autocomplete="new-password">
                                </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <button type="submit" class="btn btn-teal px-4">
                                <i class="bi bi-check2 me-1"></i>Save changes
                            </button>
                            <a href="{{ route('profile.show') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <section class="surface-card p-4">
                <h2 class="h6 fw-bold text-navy">Profile completion</h2>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted">Your profile</span>
                    <strong class="text-teal">{{ $profileCompletion }}%</strong>
                </div>
                <div class="progress" role="progressbar" aria-label="Profile completion"
                     aria-valuenow="{{ $profileCompletion }}" aria-valuemin="0" aria-valuemax="100" style="height: 8px;">
                    <div class="progress-bar" style="width: {{ $profileCompletion }}%"></div>
                </div>
                <p class="small text-muted mt-3 mb-0">Your picture is optional and does not affect this score.</p>
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/customer-profile.js') }}"></script>
@endpush
