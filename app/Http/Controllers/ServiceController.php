<?php

namespace App\Http\Controllers; // this file lives in the App\Http\Controllers folder

use App\Models\Category; // the Category model
use App\Models\Service; // the Service model
use Illuminate\Http\Request; // holds what the user sent (e.g. filters in the URL)

// handles the service pages
class ServiceController extends Controller
{
    // shows the Browse Services page (/services)
    public function index(Request $request)
    {
        // start a search on services that are active, and load their provider and category too
        $query = Service::with(['provider', 'category'])
            ->where('status', 'active');

        // keyword search: look in the title or the description
        if ($request->filled('search')) {
            $search = $request->input('search'); // the word the user typed
            $query->where(function ($q) use ($search) { // brackets so the "or" only applies here
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // category filter
        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id')); // only this category
        }

        // location filter: e.g. "Accra" matches "East Legon, Accra"
        if ($request->filled('location')) {
            $query->where('location', 'like', '%' . $request->input('location') . '%');
        }

        // lowest price (ignored if it is not a number)
        if (is_numeric($request->input('min_price'))) {
            $query->where('price', '>=', $request->input('min_price'));
        }

        // highest price (ignored if it is not a number)
        if (is_numeric($request->input('max_price'))) {
            $query->where('price', '<=', $request->input('max_price'));
        }

        // sorting
        $sort = $request->input('sort', 'newest'); // newest is the default
        if ($sort === 'price_low') {
            $query->orderByRaw('price IS NULL')->orderBy('price', 'asc'); // cheapest first, negotiable last
        } elseif ($sort === 'price_high') {
            $query->orderByRaw('price IS NULL')->orderBy('price', 'desc'); // most expensive first, negotiable last
        } else {
            $query->latest(); // newest first
        }

        // 9 services per page, and keep the filters in the page links
        $services = $query->paginate(9)->withQueryString();

        // active categories for the dropdown
        $categories = Category::where('is_active', true)
            ->orderBy('name')
            ->get();

        // send everything to the page
        return view('services.index', [
            'services' => $services,
            'categories' => $categories,
        ]);
    }
}
