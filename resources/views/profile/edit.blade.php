<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - SkillConnect</title>

    <link rel="stylesheet" href="{{ asset('css/profile.css') }}">
</head>
<body>

    <div class="edit-profile-container">

        <h1>Edit My Profile</h1>

        <form action="{{ route('profile.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="profile-form-group">
                <label for="headline">Headline:</label>

                <input
                    type="text"
                    name="headline"
                    id="headline"
                    value="{{ old('headline', $profile->headline ?? '') }}"
                >
            </div>

            <div class="profile-form-group">
                <label for="location">Location:</label>

                <input
                    type="text"
                    name="location"
                    id="location"
                    value="{{ old('location', $profile->location ?? '') }}"
                >
            </div>

            <div class="profile-form-group">
                <label for="about">About Me:</label>

                <textarea
                    name="about"
                    id="about"
                    rows="5"
                >{{ old('about', $profile->about ?? '') }}</textarea>
            </div>

            <div class="profile-form-group">
                <label for="interest_mode">What are you interested in?</label>

                <select name="interest_mode" id="interest_mode">
                    <option value="">Select an option</option>

                    <option value="offer_services"
                        {{ old('interest_mode', $profile->interest_mode ?? '') == 'offer_services' ? 'selected' : '' }}>
                        Offering Services
                    </option>

                    <option value="find_employment"
                        {{ old('interest_mode', $profile->interest_mode ?? '') == 'find_employment' ? 'selected' : '' }}>
                        Finding Employment
                    </option>

                    <option value="both"
                        {{ old('interest_mode', $profile->interest_mode ?? '') == 'both' ? 'selected' : '' }}>
                        Both
                    </option>
                </select>
            </div>

            <div class="form-buttons">
                <button type="submit" class="save-button">
                    Save Profile
                </button>

                <a href="{{ route('profile.show') }}" class="cancel-button">
                    Cancel
                </a>
            </div>

        </form>

    </div>

</body>
</html>