<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return view('public.about', [
            'page' => $this->page('about'),
            'services' => Service::query()->active()->ordered()->take(6)->get(),
            'testimonials' => Testimonial::query()->active()->take(3)->get(),
        ]);
    }

    public function privacy(): View
    {
        return view('public.page', ['page' => $this->page('privacy-policy')]);
    }

    public function terms(): View
    {
        return view('public.page', ['page' => $this->page('terms-and-conditions')]);
    }

    protected function page(string $slug): Page
    {
        return Page::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();
    }
}
