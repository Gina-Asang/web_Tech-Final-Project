<?php

namespace App\Http\Controllers;

use App\Models\BusinessProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Allows a business account to maintain only its own organisation profile.
 */
class BusinessProfileController extends Controller
{
    public function edit()
    {
        $businessProfile = auth()->user()->businessProfile;
        $extendedProfileFields = [
            'address', 'website', 'linkedin_url', 'facebook_url',
            'instagram_url', 'operating_hours', 'years_experience',
        ];
        $profileColumns = Schema::getColumnListing('business_profiles');
        $extendedProfileAvailable = ! array_diff($extendedProfileFields, $profileColumns);

        return view('business.profile.edit', compact('businessProfile', 'extendedProfileAvailable'));
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'organisation_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'industry' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'operating_hours' => ['nullable', 'string', 'max:3000'],
            'years_experience' => ['nullable', 'integer', 'between:0,100'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);
        $extendedProfileFields = [
            'address', 'website', 'linkedin_url', 'facebook_url',
            'instagram_url', 'operating_hours', 'years_experience',
        ];
        $profileColumns = Schema::getColumnListing('business_profiles');
        $extendedProfileAvailable = ! array_diff($extendedProfileFields, $profileColumns);
        if (! $extendedProfileAvailable
            && collect($request->only(['address', 'website', 'linkedin_url', 'facebook_url', 'instagram_url', 'operating_hours', 'years_experience']))
                ->filter(fn ($value) => filled($value))
                ->isNotEmpty()) {
            return back()
                ->withInput()
                ->withErrors(['profile' => 'The extended organisation fields cannot be saved until the pending profile schema update is approved.']);
        }

        // The authenticated user supplies ownership; no owner ID is accepted from the form.
        $profile = BusinessProfile::firstOrNew(['owner_user_id' => $user->id]);
        $oldLogoPath = $profile->logo;
        $newLogoPath = null;

        try {
            if ($request->hasFile('logo')) {
                $newLogoPath = $request->file('logo')->storeAs(
                    'business-logos/' . $user->id,
                    Str::uuid() . '.' . $request->file('logo')->extension(),
                    'public'
                );
                if (! $newLogoPath) {
                    throw new RuntimeException('The organisation logo could not be stored.');
                }
            }

            DB::transaction(function () use ($profile, $validated, $request, $newLogoPath, $profileColumns) {
                $profileDetails = [
                    'organisation_name' => $validated['organisation_name'],
                    'description' => $validated['description'] ?? null,
                    'industry' => $validated['industry'] ?? null,
                    'location' => $validated['location'] ?? null,
                    'contact_email' => $validated['contact_email'] ?? null,
                    'contact_phone' => $validated['contact_phone'] ?? null,
                    'logo' => $newLogoPath
                        ?? ($request->boolean('remove_logo') ? null : $profile->logo),
                ];
                foreach (['address', 'website', 'linkedin_url', 'facebook_url', 'instagram_url', 'operating_hours', 'years_experience'] as $field) {
                    if (in_array($field, $profileColumns, true)) {
                        $profileDetails[$field] = $validated[$field] ?? null;
                    }
                }

                $profile->fill($profileDetails)->save();
            });
        } catch (Throwable $exception) {
            if ($newLogoPath) {
                Storage::disk('public')->delete($newLogoPath);
            }

            report($exception);

            return back()
                ->withInput()
                ->withErrors(['profile' => 'The organisation profile could not be saved. Please try again.']);
        }

        if ($oldLogoPath && ($newLogoPath || $request->boolean('remove_logo')) && $oldLogoPath !== $newLogoPath) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        return redirect()->route('business.profile.edit')->with('success', 'Organisation profile updated.');
    }
}
