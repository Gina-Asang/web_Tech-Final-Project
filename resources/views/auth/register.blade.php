<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Join SkillConnect</title>

    <script src="{{ asset('js/theme.js') }}"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">

    <style>
        .register-page {
            min-height: 100vh;
            background-color: #f8fafc;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .register-card {
            background-color: white;
            width: 100%;
            max-width: 550px;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.08);
        }

        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .register-header h1 {
            color: #172554;
            font-size: 30px;
            margin-bottom: 10px;
        }

        .register-header p {
            color: #6b7280;
        }

        .register-logo {
            color: #0f766e;
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .register-form .form-group {
            margin-bottom: 20px;
        }

        .register-form label {
            display: block;
            margin-bottom: 8px;
            color: #374151;
            font-weight: 600;
            font-size: 14px;
        }

        .register-form input,
        .register-form select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 15px;
            box-sizing: border-box;
            outline: none;
        }

        .register-form input:focus,
        .register-form select:focus {
            border-color: #0f766e;
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.1);
        }

        /* ===== SHOW / HIDE PASSWORD BUTTON (styles) ===== */

        /* The box that holds one password input AND its eye button together. */
        .password-wrap {
            position: relative;      /* makes this box the "anchor": the eye button below is positioned inside it, not inside the whole page */
        }

        /* Same selector start as the general input rule above, but with .password-wrap added, so this rule is more specific and wins. */
        .register-form .password-wrap input {
            padding-right: 52px;     /* the normal padding is 14px; 52px leaves empty room on the right so typed text never runs under the eye button (44px button + 8px gap) */
        }

        /* The eye button itself. */
        .password-toggle {
            position: absolute;      /* takes the button out of the normal flow so it can float on top of the input's right edge */
            top: 0;                  /* start at the top edge of .password-wrap (the input is the same height as the box) */
            right: 0;                /* stick to the right edge of the input, so the button sits inside the field */
            width: 44px;             /* 44px wide: the usual minimum size for a finger tap on a phone */
            height: 100%;            /* as tall as the input, which is about 46px, so the tap area is at least 44px tall too */
            min-height: 44px;        /* safety net: never let the button become shorter than 44px, even if the input gets smaller */
            display: flex;           /* flexbox lets us centre the icon easily */
            align-items: center;     /* centres the icon up and down */
            justify-content: center; /* centres the icon left and right */
            background: transparent; /* no background colour, so the button looks like an icon inside the field, not a separate box */
            border: none;            /* removes the default grey border of a button */
            border-radius: 0 8px 8px 0; /* rounds only the right corners (top-right, bottom-right) to match the input's 8px corners, so the focus outline looks neat */
            color: #6b7280;          /* soft grey icon colour, the same grey as the hint text, so it is quiet but visible */
            font-size: 18px;         /* makes the eye icon a comfortable size to see */
            cursor: pointer;         /* shows the pointing hand on desktop so people know it is clickable */
            padding: 0;              /* removes the default button padding so the 44px width is exactly the tap area */
        }

        .password-toggle:hover {
            color: #0f766e;          /* icon turns the site's teal when the mouse is over it, as feedback */
        }

        .password-toggle:focus-visible {
            outline: 2px solid #0f766e; /* a teal outline when reached with the Tab key, so keyboard users can see where they are */
            outline-offset: -2px;       /* draws the outline inside the button, so it is not cut off by the input's edge */
        }

        .register-form small {
            color: #6b7280;
            display: block;
            margin-top: 6px;
        }

        .business-fields {
            display: none;
        }

        .terms-group {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 25px;
        }

        .terms-group input {
            width: auto;
            margin-top: 4px;
        }

        .terms-group label {
            font-weight: normal;
            line-height: 1.6;
            margin: 0;
        }

        .register-button {
            width: 100%;
            padding: 14px;
            background-color: #0f766e;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .register-button:hover {
            background-color: #115e59;
        }

        .register-footer {
            text-align: center;
            margin-top: 25px;
            color: #6b7280;
        }

        .register-footer a {
            color: #0f766e;
            text-decoration: none;
            font-weight: 600;
        }

        .error-message {
            background-color: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .success-message {
            background-color: #d1fae5;
            color: #065f46;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {
            .register-card {
                padding: 25px;
            }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
</head>

<body>
    @include('partials.theme-toggle', ['themeToggleClass' => 'theme-toggle-floater'])
    <div class="register-page">

        <div class="register-card">

            <div class="register-header">
                <div class="register-logo">SkillConnect</div>

                <h1>Create your account</h1>

                <p>Join SkillConnect and connect your skills to opportunities.</p>
            </div>

            <form class="register-form" method="POST" action="{{ route('register.store') }}">

                @csrf

                {{-- Display validation errors --}}
                @if ($errors->any())
                    <div class="error-message">
                        <strong>Please correct the following errors:</strong>

                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Display success message --}}
                @if (session('success'))
                    <div class="success-message">
                        {{ session('success') }}
                    </div>
                @endif

                <div class="form-group">
                    <label for="name">Full name</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        placeholder="Enter your full name"
                        value="{{ old('name') }}"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="you@example.com"
                        value="{{ old('email') }}"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="phone">Phone number</label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="Enter your phone number"
                        value="{{ old('phone') }}"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="registration_role">Account type</label>

                    <select id="registration_role" name="registration_role" required>
                        <option value="">Select account type</option>

                        <option value="individual"
                            {{ old('registration_role') == 'individual' ? 'selected' : '' }}>
                            Individual / Customer
                        </option>

                        <option value="service_provider"
                            {{ old('registration_role') == 'service_provider' ? 'selected' : '' }}>
                            Service Provider
                        </option>

                        <option value="business"
                            {{ old('registration_role') == 'business' ? 'selected' : '' }}>
                            Business / Organisation
                        </option>
                    </select>
                </div>

                {{-- Only organisations need to provide an organisation name. --}}
                <div id="businessFields" class="business-fields">

                    <div class="form-group">
                        <label for="organization_name">Organization name</label>

                        <input
                            type="text"
                            id="organization_name"
                            name="organization_name"
                            placeholder="Enter your organization name"
                            value="{{ old('organization_name') }}"
                        >
                    </div>

                </div>

                <div class="form-group">
                    <label for="password">Password</label>

                    <!-- PASSWORD BOX (holds the input and its eye button together):
                         class="password-wrap" -> uses the CSS above: position:relative, so the eye button can sit inside the input's right edge. -->
                    <div class="password-wrap">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Create a password"
                        required
                    >

                    <!-- THE EYE BUTTON for the field above. Each line below explains one attribute:
                         <button>                    -> a real button, so it works with a finger tap, a mouse click and the keyboard (Tab, then Enter or Space).
                         type="button"               -> IMPORTANT: a button inside a form is a "submit" button by default. type="button" stops it from sending the form when clicked.
                         class="password-toggle"     -> uses the CSS above: 44px wide, sits at the right edge inside the field, no border or background.
                         data-target="password"       -> a custom data attribute that stores WHICH input this button controls (its id). The JavaScript at the bottom reads it, so one script serves both buttons.
                         aria-label="Show password"  -> the name a screen reader reads out, because the button has only an icon and no visible text. The JavaScript changes it to "Hide password" when the password is visible.
                         aria-pressed="false"        -> tells screen readers if the button is "on" (password visible) or "off". It starts as false because the password starts hidden. The JavaScript keeps it up to date. -->
                    <button
                        type="button"
                        class="password-toggle"
                        data-target="password"
                        aria-label="Show password"
                        aria-pressed="false"
                    >
                        <!-- THE ICON inside the button:
                             bi              -> the base class of Bootstrap Icons (loaded in the <head>); needed for every icon.
                             bi-eye          -> the OPEN eye. It means "click to show the password". The JavaScript swaps it for bi-eye-slash (crossed eye) when the password is visible.
                             aria-hidden="true" -> tells screen readers to ignore the icon, because the button's aria-label already describes it. -->
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>

                    </div>

                    <small>Choose a secure password.</small>
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Confirm password</label>

                    <!-- PASSWORD BOX (holds the input and its eye button together):
                         class="password-wrap" -> uses the CSS above: position:relative, so the eye button can sit inside the input's right edge. -->
                    <div class="password-wrap">

                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        placeholder="Enter your password again"
                        required
                    >

                    <!-- THE EYE BUTTON for the field above. Each line below explains one attribute:
                         <button>                    -> a real button, so it works with a finger tap, a mouse click and the keyboard (Tab, then Enter or Space).
                         type="button"               -> IMPORTANT: a button inside a form is a "submit" button by default. type="button" stops it from sending the form when clicked.
                         class="password-toggle"     -> uses the CSS above: 44px wide, sits at the right edge inside the field, no border or background.
                         data-target="password_confirmation" -> a custom data attribute that stores WHICH input this button controls (its id). The JavaScript at the bottom reads it, so one script serves both buttons.
                         aria-label="Show password"  -> the name a screen reader reads out, because the button has only an icon and no visible text. The JavaScript changes it to "Hide password" when the password is visible.
                         aria-pressed="false"        -> tells screen readers if the button is "on" (password visible) or "off". It starts as false because the password starts hidden. The JavaScript keeps it up to date. -->
                    <button
                        type="button"
                        class="password-toggle"
                        data-target="password_confirmation"
                        aria-label="Show password"
                        aria-pressed="false"
                    >
                        <!-- THE ICON inside the button:
                             bi              -> the base class of Bootstrap Icons (loaded in the <head>); needed for every icon.
                             bi-eye          -> the OPEN eye. It means "click to show the password". The JavaScript swaps it for bi-eye-slash (crossed eye) when the password is visible.
                             aria-hidden="true" -> tells screen readers to ignore the icon, because the button's aria-label already describes it. -->
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>

                    </div>
                </div>

                <div class="terms-group">
                    <input
                        type="checkbox"
                        id="terms"
                        name="terms"
                        value="1"
                        {{ old('terms') ? 'checked' : '' }}
                        required
                    >

                    <label for="terms">
                        I agree to the Terms of Service and Privacy Policy.
                    </label>
                </div>

                <button type="submit" class="register-button">
                    Create Account
                </button>

            </form>

            <div class="register-footer">
                Already have an account?
                <a href="{{ route('login') }}">Sign In</a>
            </div>

        </div>

    </div>

    <script>
        const registrationRole = document.getElementById('registration_role');
        const businessFields = document.getElementById('businessFields');
        const organizationName = document.getElementById('organization_name');

        // Keep the organisation field in step with the selected registration role.
        function toggleBusinessFields() {
            if (registrationRole.value === 'business') {
                businessFields.style.display = 'block';
                organizationName.required = true;
            } else {
                businessFields.style.display = 'none';
                organizationName.required = false;
                organizationName.value = '';
            }
        }

        // ===== SHOW / HIDE PASSWORD (JavaScript) =====

        // Find EVERY eye button on the page. querySelectorAll returns a list of all elements with the class "password-toggle" (here: 2 buttons).
        const passwordToggles = document.querySelectorAll('.password-toggle');

        // Go through the list one button at a time. "toggleButton" is the button we are working on in each round.
        passwordToggles.forEach(function (toggleButton) {

            // Listen for a click on this button. A finger tap on a phone also counts as a click.
            toggleButton.addEventListener('click', function () {

                // Read the data-target attribute (the id of the input this button controls) and find that input on the page.
                const passwordInput = document.getElementById(toggleButton.dataset.target);

                // Find the icon (<i>) inside this button, so we can change its picture.
                const icon = toggleButton.querySelector('i');

                // Is the password hidden right now? An input of type "password" shows dots, so this is true while it is hidden.
                const isHidden = passwordInput.type === 'password';

                // Switch the input type: if it was hidden, make it "text" (letters visible); if it was visible, make it "password" (dots) again.
                passwordInput.type = isHidden ? 'text' : 'password';

                // Swap the icon: add bi-eye-slash (crossed eye) when the password is now visible, remove it when hidden again.
                // The second value of toggle() is true/false: true = add the class, false = remove it.
                icon.classList.toggle('bi-eye-slash', isHidden);

                // The opposite for the open eye: remove bi-eye while the password is visible, put it back when hidden.
                icon.classList.toggle('bi-eye', !isHidden);

                // Update the screen-reader name so it describes what the NEXT click will do ("Hide" while visible, "Show" while hidden).
                toggleButton.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');

                // Tell screen readers whether the button is "on": true = password is visible now, false = it is hidden.
                toggleButton.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            });
        });

        registrationRole.addEventListener('change', toggleBusinessFields);

        // Check the selected account type when the page loads
        toggleBusinessFields();
    </script>

</body>
</html>