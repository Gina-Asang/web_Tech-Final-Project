<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class IndividualProfileController extends Controller
{
    public function show()
    {
        $user = auth()->user();
        $profile = $user->individualProfile;
        $profileCompletion = $user->profileCompletionPercentage();

        return view('profile.show', compact('user', 'profile', 'profileCompletion'));
    }

    public function edit()
    {
        $user = auth()->user();
        $profile = $user->individualProfile;
        $profileCompletion = $user->profileCompletionPercentage();
        $extendedProfileFields = [
            'address', 'country', 'education', 'work_experience',
            'linkedin_url', 'github_url', 'portfolio_url',
        ];
        $profileColumns = Schema::getColumnListing('individual_profiles');
        $extendedProfileAvailable = ! array_diff($extendedProfileFields, $profileColumns);

        return view('profile.edit', compact('user', 'profile', 'profileCompletion', 'extendedProfileAvailable'));
    }

    public function update(Request $request)
    {
        // The signed-in account is the only profile this endpoint can update.
        // No profile/user id is accepted from the request, preventing cross-user edits.
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
            'location' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:100'],
            'about' => ['nullable', 'string', 'max:1500'],
            'headline' => ['nullable', 'string', 'max:255'],
            'skills' => ['nullable', 'string', 'max:3000'],
            'education' => ['nullable', 'string', 'max:5000'],
            'work_experience' => ['nullable', 'string', 'max:8000'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_profile_photo' => ['nullable', 'boolean'],
        ]);
        $extendedProfileFields = [
            'address', 'country', 'education', 'work_experience',
            'linkedin_url', 'github_url', 'portfolio_url',
        ];
        $profileColumns = Schema::getColumnListing('individual_profiles');
        $extendedProfileAvailable = ! array_diff($extendedProfileFields, $profileColumns);
        if (! $extendedProfileAvailable
            && collect($request->only(['address', 'country', 'education', 'work_experience', 'linkedin_url', 'github_url', 'portfolio_url']))
                ->filter(fn ($value) => filled($value))
                ->isNotEmpty()) {
            return back()
                ->withInput()
                ->withErrors(['profile' => 'The extended profile fields cannot be saved until the pending profile schema update is approved.']);
        }
        // Profile data belongs in the existing one-to-one profile row. Creating
        // that row here also supports older users who do not yet have one.
        $profile = $user->individualProfile()->firstOrCreate(['user_id' => $user->id]);
        $oldPhotoPath = $profile->profile_photo;
        $newPhotoPath = null;

        try {
            if ($request->hasFile('profile_photo')) {
                // Use a generated name and the public disk; never trust a client filename.
                $storedPath = $request->file('profile_photo')->storeAs(
                    'profile-photos/' . $user->id,
                    Str::uuid() . '.' . $request->file('profile_photo')->extension(),
                    'public'
                );

                if ($storedPath === false) {
                    throw new RuntimeException('The profile picture could not be stored.');
                }

                $newPhotoPath = $storedPath;
            }

            DB::transaction(function () use ($validated, $user, $profile, $request, $newPhotoPath, $profileColumns) {
                // Keep account identity fields in users and personal details in
                // individual_profiles, preserving the existing database design.
                $accountDetails = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                ];
                if (filled($validated['new_password'] ?? null)) {
                    // The current password rule prevents an unattended session from changing login credentials.
                    $accountDetails['password'] = $validated['new_password'];
                }
                $user->update($accountDetails);

                $profileDetails = [
                    'location' => $validated['location'] ?? null,
                    'about' => $validated['about'] ?? null,
                    'headline' => $validated['headline'] ?? null,
                    'skills' => $validated['skills'] ?? null,
                    // A newly selected image wins if the remove checkbox is also selected.
                    'profile_photo' => $newPhotoPath
                        ?? ($request->boolean('remove_profile_photo') ? null : $profile->profile_photo),
                ];
                foreach ([
                    'address',
                    'country',
                    'education',
                    'work_experience',
                    'linkedin_url',
                    'github_url',
                    'portfolio_url',
                ] as $field) {
                    if (in_array($field, $profileColumns, true)) {
                        $profileDetails[$field] = $validated[$field] ?? null;
                    }
                }

                // The checkbox only appears for accounts that do not offer services yet,
                // and it can only switch the capability on.
                if ($request->boolean('offers_services')) {
                    $profileDetails['offers_services'] = true;
                }

                $profile->fill($profileDetails)->save();
            });
        } catch (Throwable $exception) {
            // Database transactions cannot roll back files, so discard a newly
            // stored image if saving either database row fails.
            if ($newPhotoPath !== null) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            report($exception);

            return back()
                ->withInput()
                ->withErrors(['profile' => 'Your profile could not be saved. Please try again.']);
        }

        // Delete the previous image only after the database points to the new
        // path (or to null), avoiding a broken profile if the save fails.
        $photoWasChanged = $newPhotoPath !== null || $request->boolean('remove_profile_photo');
        if ($oldPhotoPath && $photoWasChanged && $oldPhotoPath !== $newPhotoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return redirect()
            ->route('profile.show')
            ->with('success', 'Profile updated successfully!');
    }
}
