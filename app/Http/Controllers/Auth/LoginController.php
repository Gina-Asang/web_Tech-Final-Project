<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Signs an existing user in and sends them to the dashboard for their role.
 * Login only succeeds when the password matches and status is active.
 */
class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        // Validate the login form
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        // Attempt to authenticate the user
        if (Auth::attempt([
            'email' => $validated['email'],
            'password' => $validated['password'],
            'status' => 'active',
        ])) {

            // A new session id stops a stolen pre-login cookie from staying valid.
            $request->session()->regenerate();

            // If they were stopped at a protected page, return there.
            // Otherwise individuals land on Browse services; business accounts open their dashboard.
            $landingRoute = $request->user()->isBusiness() ? $request->user()->homeRouteName() : 'services.index';

            return redirect()->intended(route($landingRoute))
                ->with('success', 'You have logged in successfully!');
        }

        // If login fails
        return back()->withErrors([
            'email' => 'The email or password is incorrect.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        // Log the user out
        Auth::logout();

        // Invalidate the session
        $request->session()->invalidate();

        // Regenerate CSRF token
        $request->session()->regenerateToken();

        // Redirect to landing page
        return redirect('/')
            ->with('success', 'You have logged out successfully!');
    }
}