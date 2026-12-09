<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Service;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        return view('public.services.index', [
            'categories' => Category::query()->active()->ordered()
                ->with(['services' => fn ($q) => $q->active()->ordered()])
                ->get()
                ->filter(fn ($c) => $c->services->isNotEmpty()),
            'uncategorised' => Service::query()->active()->whereNull('category_id')->ordered()->get(),
        ]);
    }

    public function show(Service $service): View
    {
        abort_unless($service->is_active, 404);

        return view('public.services.show', [
            'service' => $service->load('category'),
            'designs' => $service->designs()->active()->with('coverImage')->take(8)->get()
                ->whenEmpty(fn () => $service->category ? $service->category->designs()->active()->with('coverImage')->take(8)->get() : collect()),
            'related' => Service::query()->active()->whereKeyNot($service->id)->ordered()->take(3)->get(),
        ]);
    }
}
