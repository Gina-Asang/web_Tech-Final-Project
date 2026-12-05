<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\IndividualProfile;
use App\Models\BusinessProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Creates an account and the matching profile.
 *
 * The form offers three choices. The database still stores only two account
 * types. "Service provider" is an individual with offers_services turned on,
 * so they can later be a customer and a provider on the same login.
 */
class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        // registration_role is the card the person picked, not the database column.
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:20|unique:users,phone',
            'registration_role' => 'required|in:individual,service_provider,business',
            'organization_name' => 'nullable|required_if:registration_role,business|string|max:255',
            'password' => 'required|string|min:8|confirmed',
            'terms' => 'accepted',
        ]);

        $isBusiness = $validated['registration_role'] === 'business';
        $offersServices = $validated['registration_role'] === 'service_provider';

        $user = DB::transaction(function () use ($validated, $isBusiness, $offersServices) {
            // Businesses and individuals share the users table. The type decides which profile we create.
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'account_type' => $isBusiness ? 'business' : 'individual',
                'password' => $validated['password'],
            ]);

            if ($isBusiness) {
                BusinessProfile::create([
                    'owner_user_id' => $user->id,
                    'organisation_name' => $validated['organization_name'],
                    'contact_email' => $user->email,
                    'contact_phone' => $user->phone,
                ]);
            } else {
                IndividualProfile::create([
                    'user_id' => $user->id,
                    'offers_services' => $offersServices,
                    'interest_mode' => $offersServices ? 'offer_services' : 'find_employment',
                ]);
            }

            return $user;
        });

        // The new row is active by default, which is the same rule the login form checks.
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->homeRouteName())
            ->with('success', 'Your account has been created. Welcome to SkillConnect.');
    }
}
