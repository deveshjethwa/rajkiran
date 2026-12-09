<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Design;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        return $this->render($request, null);
    }

    public function category(Request $request, Category $category): View
    {
        abort_unless($category->is_active, 404);

        return $this->render($request, $category);
    }

    public function show(Design $design): View
    {
        abort_unless($design->is_active, 404);

        return view('public.gallery.show', [
            'design' => $design->load(['images', 'category', 'service']),
            'related' => Design::query()->active()->with('coverImage')
                ->where('category_id', $design->category_id)->whereKeyNot($design->id)
                ->inRandomOrder()->take(4)->get(),
        ]);
    }

    protected function render(Request $request, ?Category $category): View
    {
        $sort = $request->string('sort')->toString();

        $designs = Design::query()->active()
            ->with(['coverImage', 'category'])
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->search($request->string('q')->trim()->toString() ?: null)
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true))
            ->when($sort === 'price_low', fn ($q) => $q->orderByRaw('price_from is null, price_from asc'))
            ->when($sort === 'price_high', fn ($q) => $q->orderByDesc('price_from'))
            ->when(! in_array($sort, ['price_low', 'price_high'], true), fn ($q) => $q->orderByDesc('is_featured')->orderBy('sort_order')->latest())
            ->paginate(12)
            ->withQueryString();

        return view('public.gallery.index', [
            'category' => $category,
            'designs' => $designs,
            'categories' => Category::query()->active()->ordered()->get(),
        ]);
    }
}
