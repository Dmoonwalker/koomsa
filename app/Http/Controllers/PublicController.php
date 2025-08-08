<?php

namespace App\Http\Controllers;

use App\Models\CatalogProduct;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    /**
     * Display the public home page with all catalog products
     */
    public function index(Request $request)
    {
        $query = CatalogProduct::with(['participant.group'])
            ->where('is_available', true)
            ->where('is_hidden', false);

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        // Category filter
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Price range filter
        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        // Sort options
        $sort = $request->get('sort', 'latest');
        switch ($sort) {
            case 'price_low':
                $query->orderBy('price', 'asc');
                break;
            case 'price_high':
                $query->orderBy('price', 'desc');
                break;
            case 'name':
                $query->orderBy('name', 'asc');
                break;
            default:
                $query->latest();
                break;
        }

        $products = $query->paginate(12);

        // Get unique categories for filter
        $categories = CatalogProduct::where('is_available', true)
            ->where('is_hidden', false)
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->filter()
            ->sort()
            ->values();

        // Get price range for filter
        $priceRange = CatalogProduct::where('is_available', true)
            ->where('is_hidden', false)
            ->whereNotNull('price')
            ->selectRaw('MIN(price) as min_price, MAX(price) as max_price')
            ->first();

        return view('public.home', compact('products', 'categories', 'priceRange'));
    }

    /**
     * Show a single product detail
     */
    public function showProduct(CatalogProduct $product)
    {
        return view('public.product-detail', compact('product'));
    }

    /**
     * Show products by category
     */
    public function category($category)
    {
        $products = CatalogProduct::with(['participant.group'])
            ->where('is_available', true)
            ->where('is_hidden', false)
            ->where('category', $category)
            ->latest()
            ->paginate(12);

        return view('public.category', compact('products', 'category'));
    }
}
