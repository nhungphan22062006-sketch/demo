<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $banners = Banner::active()->orderBy('sort_order')->get();
        $categories = Category::active()->orderBy('sort_order')->get();

        $featuredProducts = Product::active()
            ->featured()
            ->with(['category', 'options.values'])
            ->withCount('approvedReviews')
            ->withAvg('approvedReviews', 'rating')
            ->take(8)
            ->get();

        $comboCategory = Category::active()->where('slug', 'combo')->first();
        $combos = $comboCategory
            ? $comboCategory->products()->active()->take(4)->get()
            : collect();

        $coupons = Coupon::active()->take(3)->get();

        return view('frontend.home', compact('banners', 'categories', 'featuredProducts', 'combos', 'coupons'));
    }
}
