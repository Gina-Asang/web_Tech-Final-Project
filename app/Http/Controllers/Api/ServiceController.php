<?php

namespace App\Http\Controllers\Api; // this file lives in the App\Http\Controllers\Api folder

use App\Http\Controllers\Controller; // Laravel's base controller
use App\Http\Controllers\ServiceController as WebServiceController; // the web controller (for its FILTERS list)
use App\Models\Category; // the Category model
use App\Models\Service; // the Service model
use App\Models\User; // the User model (only read, for provider names)
use Illuminate\Http\JsonResponse; // type for JSON replies
use Illuminate\Http\Request; // holds what the browser sent

// JSON endpoints used by the live search on the Browse Services page
class ServiceController extends Controller
{
    // GET /api/services -> matching active services as JSON
    public function index(Request $request): JsonResponse
    {
        // same query as the web page, so results always match.
        // 'images' is eager loaded so each live-search card can show its cover photo
        // (the cards are built by the same Blade partial as the page, see 'html' below).
        $services = Service::with(['provider.individualProfile', 'category', 'images'])
            ->active()
            ->whereHas('category', fn ($query) => $query->active())
            ->filter($request->only(WebServiceController::FILTERS))
            ->sortBy($request->input('sort'))
            ->paginate(9)
            ->withPath(route('services.index')) // page links go to /services, not /api/services
            ->withQueryString();                // keep the filters in the page links

        return response()->json([
            'total' => $services->total(),              // how many matched
            'current_page' => $services->currentPage(), // which page this is
            'last_page' => $services->lastPage(),       // how many pages

            // the services as plain data (only public info, no emails)
            'data' => $services->getCollection()->map(fn (Service $service) => [
                'id' => $service->id,
                'title' => $service->title,
                'location' => $service->location,
                'availability' => $service->formattedAvailability(),
                'price_type' => $service->price_type,
                'price' => $service->price,
                'url' => route('services.show', $service->id), // link to the details page
                // the cover image's web address, or null when the service has no photos.
                // images are sorted by sort_order, so first() is the cover (sort_order 0).
                // ?-> ("nullsafe") means: if first() returns null, stop and give null instead of crashing.
                'cover_image' => $service->images->first()?->url(),
                'category' => [
                    'id' => $service->category->id,
                    'name' => $service->category->name,
                    'type' => $service->category->type,
                    'icon' => $service->category->iconIdentifier(),
                    'icon_name' => $service->category->iconIdentifier(),
                ],
                'provider' => [
                    'id' => $service->provider->id,
                    'name' => $service->provider->name,
                    'profile_photo' => $service->provider->individualProfile?->photoUrl(),
                ],
            ]),

            // the results area already built with the same Blade template as the page,
            // so the live results look exactly the same
            'html' => view('services.partials.results', ['services' => $services])->render(),
        ]);
    }

    // GET /api/services/suggestions?q=... -> up to 6 suggestions for the dropdown
    public function suggestions(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q')); // what the user typed

        // need at least 2 letters
        if (mb_strlen($q) < 2) {
            return response()->json(['suggestions' => []]);
        }

        // up to 2 matching category names
        $categories = Category::active()
            ->where('name', 'like', "%{$q}%")
            ->orderBy('name')
            ->limit(2)
            ->pluck('name');

        // up to 2 matching provider names (only people with an active service)
        $providers = User::whereIn(
            'id',
            Service::active()
                ->whereHas('category', fn ($query) => $query->active())
                ->select('user_id')
        )
            ->where('name', 'like', "%{$q}%")
            ->orderBy('name')
            ->limit(2)
            ->pluck('name');

        // fill the rest (up to 6 total) with matching service titles
        $titles = Service::active()
            ->whereHas('category', fn ($query) => $query->active())
            ->where('title', 'like', "%{$q}%")
            ->distinct()
            ->orderBy('title')
            ->limit(6 - $categories->count() - $providers->count())
            ->pluck('title');

        // one list with a type for each, so the page can show the right icon
        $suggestions = collect()
            ->merge($titles->map(fn ($text) => ['type' => 'service', 'text' => $text]))
            ->merge($categories->map(fn ($text) => ['type' => 'category', 'text' => $text]))
            ->merge($providers->map(fn ($text) => ['type' => 'provider', 'text' => $text]))
            ->values();

        return response()->json(['suggestions' => $suggestions]);
    }
}
