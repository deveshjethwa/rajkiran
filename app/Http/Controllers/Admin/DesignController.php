<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Design;
use App\Models\DesignImage;
use App\Models\Service;
use App\Support\ImageUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DesignController extends Controller
{
    public function __construct(protected ImageUploader $uploader) {}

    public function index(Request $request): View
    {
        $designs = Design::query()->with(['category', 'coverImage'])->withCount('images')
            ->search($request->string('q')->trim()->toString() ?: null)
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->integer('category')))
            ->when($request->string('status')->toString() === 'featured', fn ($q) => $q->where('is_featured', true))
            ->when($request->string('status')->toString() === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('sort_order')->latest()
            ->paginate(18)->withQueryString();

        return view('admin.designs.index', ['designs' => $designs, 'categories' => Category::query()->ordered()->get()]);
    }

    public function create(): View
    {
        return view('admin.designs.form', $this->formData(new Design(['is_active' => true])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data): void {
            $design = Design::query()->create($data);
            $this->storeImages($design, $request->file('images', []));
        });

        return redirect()->route('admin.designs.index')->with('success', 'Design added to the gallery.');
    }

    public function edit(Design $design): View
    {
        return view('admin.designs.form', $this->formData($design->load('images')));
    }

    public function update(Request $request, Design $design): RedirectResponse
    {
        $data = $this->validated($request, $design);

        DB::transaction(function () use ($request, $design, $data): void {
            $design->update($data);
            $this->storeImages($design, $request->file('images', []));

            foreach ((array) $request->input('image_order', []) as $id => $order) {
                $design->images()->whereKey($id)->update(['sort_order' => (int) $order]);
            }
        });

        return redirect()->route('admin.designs.edit', $design)->with('success', 'Design updated.');
    }

    public function destroy(Request $request, Design $design): JsonResponse|RedirectResponse
    {
        $design->images->each(fn (DesignImage $image) => $this->uploader->delete($image->path));
        $design->delete();

        return $this->done($request, 'Design deleted.', route('admin.designs.index'));
    }

    public function destroyImage(Request $request, DesignImage $image): JsonResponse|RedirectResponse
    {
        $this->uploader->delete($image->path);
        $image->delete();

        return $this->done($request, 'Image removed.', reload: true);
    }

    /**
     * @param  list<UploadedFile>  $files
     */
    protected function storeImages(Design $design, array $files): void
    {
        $next = (int) $design->images()->max('sort_order') + 1;

        foreach ($files as $file) {
            $design->images()->create(['path' => $this->uploader->store($file, 'designs', 1400), 'sort_order' => $next++]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(Design $design): array
    {
        return ['design' => $design, 'categories' => Category::query()->ordered()->get(), 'services' => Service::query()->ordered()->get(['id', 'name'])];
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?Design $design = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title'))]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:170', Rule::unique('designs', 'slug')->ignore($design)],
            'design_code' => ['nullable', 'string', 'max:30'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'service_id' => ['nullable', 'exists:services,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price_from' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'estimated_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'tags' => ['nullable', 'string', 'max:191'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'images' => [$design ? 'nullable' : 'required', 'array', 'max:12'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
        ], ['images.required' => 'Upload at least one design photo.']);

        return collect($data)->except('images')->all() + ['is_active' => $request->boolean('is_active'), 'is_featured' => $request->boolean('is_featured'), 'sort_order' => $request->integer('sort_order')];
    }
}
