<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $categorySlug = $request->get('danh-muc');
        $sort = $request->get('sap-xep', 'latest');
        $keyword = trim((string) $request->get('q', ''));

        $categories = Category::active()->orderBy('sort_order')->get();

        $query = Product::active()
            ->with(['category', 'options.values'])
            ->withCount('approvedReviews')
            ->withAvg('approvedReviews', 'rating');

        if ($categorySlug) {
            $selectedCategory = Category::where('slug', $categorySlug)->first();
            if ($selectedCategory) {
                $query->where('category_id', $selectedCategory->id);
            }
        } else {
            $selectedCategory = null;
        }

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        switch ($sort) {
            case 'price_asc':
                $query->orderBy('price', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('price', 'desc');
                break;
            default:
                $query->latest()->orderByDesc('id');
                break;
        }

        $products = $query->paginate(12)->withQueryString();

        return view('frontend.products.index', compact('products', 'categories', 'selectedCategory', 'sort', 'keyword'));
    }

    public function show(string $slug): View
    {
        $product = Product::active()
            ->where('slug', $slug)
            ->with(['category', 'options.values', 'images', 'approvedReviews.user', 'approvedReviews.repliedBy'])
            ->firstOrFail();

        $reviews = $product->approvedReviews;
        $reviewsCount = $reviews->count();
        $averageRating = $reviewsCount > 0 ? round((float) $reviews->avg('rating'), 1) : 0.0;

        $relatedProducts = Product::active()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->take(4)
            ->get();

        return view('frontend.products.show', compact('product', 'relatedProducts', 'reviews', 'reviewsCount', 'averageRating'));
    }

    public function search(Request $request): View
    {
        $keyword = trim((string) $request->get('q', ''));
        $categoryId = $request->get('category_id');

        $query = Product::active()
            ->with(['category', 'options.values'])
            ->withCount('approvedReviews')
            ->withAvg('approvedReviews', 'rating');

        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        if (!empty($categoryId)) {
            $query->where('category_id', $categoryId);
        }

        $products = $query->paginate(12)->withQueryString();
        $categories = Category::active()->orderBy('sort_order')->get();

        return view('frontend.products.search', compact('products', 'categories', 'keyword', 'categoryId'));
    }

    public function liveSearch(Request $request): JsonResponse
    {
        $keyword = trim((string) $request->get('q', ''));
        if (mb_strlen($keyword) < 1) {
            return response()->json(['items' => []]);
        }

        $items = Product::active()
            ->with('category')
            ->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            })
            ->take(6)
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'category' => $p->category?->name ?? '',
                'price_formatted' => number_format($p->current_price) . 'đ',
                'image' => $p->image ?: 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=600&auto=format&fit=crop&q=80',
                'url' => route('products.show', $p->slug),
            ]);

        return response()->json(['items' => $items]);
    }
}
