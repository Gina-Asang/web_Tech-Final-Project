<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PortfolioSchema;

/**
 * Presents the provider details that customers may see before choosing a service.
 *
 * This public page deliberately selects only profile information intended for
 * display. Login email, phone number, password and other account fields are
 * never passed to the view.
 */
class ProviderProfileController extends Controller
{
    public function show(int $provider)
    {
        $portfolioSchemaAvailable = PortfolioSchema::isAvailable();
        $profileOwner = User::query()
            ->select(['id', 'name', 'account_type'])
            ->whereKey($provider)
            ->where('account_type', 'individual')
            ->whereHas('individualProfile', fn ($query) => $query->where('offers_services', true))
            ->with([
                // Select only fields deliberately intended for a public provider page.
                'individualProfile' => fn ($query) => $query->select([
                    'id',
                    'user_id',
                    'profile_photo',
                    'location',
                    'headline',
                    'about',
                    'skills',
                    'offers_services',
                ]),
                'portfolioItems' => fn ($query) => $query
                    ->where('is_public', true)
                    ->latest(),
                'services' => fn ($query) => $query
                    ->where('status', 'active')
                    ->whereHas('category', fn ($categoryQuery) => $categoryQuery->active())
                    ->with([
                        'category',
                        'images' => fn ($imageQuery) => $portfolioSchemaAvailable
                            ? $imageQuery->where('portfolio_is_public', true)
                            : $imageQuery,
                    ])
                    ->latest(),
            ])
            ->firstOrFail();

        // Providers may open their own public page, but cannot use this endpoint
        // to browse another provider's active listings.
        abort_if(
            auth()->user()?->offersServices()
                && (int) auth()->id() !== (int) $profileOwner->id,
            404
        );

        $profile = $profileOwner->individualProfile;
        $portfolioItems = $profileOwner->portfolioItems;
        $skills = collect(preg_split('/[\r\n,;]+/', $profile?->skills ?? ''))
            ->map(fn ($skill) => trim($skill))
            ->filter()
            ->values();

        return view('providers.show', [
            'provider' => $profileOwner,
            'profile' => $profile,
            'skills' => $skills,
            'portfolioItems' => $portfolioItems,
            'services' => $profileOwner->services,
        ]);
    }
}
