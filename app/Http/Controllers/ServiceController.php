<?php

namespace App\Http\Controllers; // this file lives in the App\Http\Controllers folder

use App\Models\Category; // the Category model
use App\Models\Service; // the Service model
use Illuminate\Http\Request; // holds what the user sent (e.g. filters in the URL)

// handles the service pages
class ServiceController extends Controller
{
    // the filters we read from the URL
    public const FILTERS = ['search', 'category_id', 'location', 'min_price', 'max_price'];

    // shows the Browse Services page (/services)
    public function index(Request $request)
    {
        // active services + their provider and category, filtered and sorted
        $services = Service::with(['provider', 'category'])
            ->active()
            ->filter($request->only(self::FILTERS))
            ->sortBy($request->input('sort'))
            ->paginate(9)          // 9 per page
            ->withQueryString();   // keep the filters in the page links

        // active categories for the dropdown and chips
        $categories = Category::where('is_active', true)
            ->orderBy('name')
            ->get();

        // send everything to the page
        return view('services.index', [
            'services' => $services,
            'categories' => $categories,
        ]);
    }

    // shows one service's details page (/services/{id})
    public function show(int $id)
    {
        // only ACTIVE services can be viewed; drafts, paused or missing ones give a 404 page
        $service = Service::with(['provider', 'category', 'images'])
            ->active()
            ->findOrFail($id);

        // up to 3 other active services in the same category, newest first
        $relatedServices = Service::with(['provider', 'category'])
            ->active()
            ->where('category_id', $service->category_id)
            ->whereKeyNot($service->id) // leave out the service we are looking at
            ->latest()
            ->take(3)
            ->get();

        // send everything to the page
        return view('services.show', [
            'service' => $service,
            'relatedServices' => $relatedServices,
        ]);
    }
}
