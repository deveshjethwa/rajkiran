<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Design;
use App\Models\Offer;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('public.home', [
            'banners' => Banner::query()->active()->get(),
            'services' => Service::query()->active()->where('is_featured', true)->ordered()->take(6)->get(),
            'categories' => Category::query()->active()->ordered()->withCount(['designs' => fn ($q) => $q->active()])->get(),
            'latestDesigns' => Design::query()->active()->with(['coverImage', 'category'])->latest()->take(8)->get(),
            'featuredDesigns' => Design::query()->active()->where('is_featured', true)->with(['coverImage', 'category'])->orderBy('sort_order')->take(6)->get(),
            'testimonials' => Testimonial::query()->active()->take(9)->get(),
            'offers' => Offer::query()->current()->latest()->take(3)->get(),
        ]);
    }
}
