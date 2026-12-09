<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Service;
use App\Support\ImageUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function __construct(protected ImageUploader $uploader) {}

    public function index(Request $request): View
    {
        $services = Service::query()->with('category')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->integer('category')))
            ->ordered()->paginate(20)->withQueryString();

        return view('admin.services.index', ['services' => $services, 'categories' => Category::query()->ordered()->get()]);
    }

    public function create(): View
    {
        return view('admin.services.form', ['service' => new Service(['is_active' => true]), 'categories' => Category::query()->ordered()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['image'] = $request->hasFile('image') ? $this->uploader->store($request->file('image'), 'services') : null;
        Service::query()->create($data);

        return redirect()->route('admin.services.index')->with('success', 'Service created.');
    }

    public function edit(Service $service): View
    {
        return view('admin.services.form', ['service' => $service, 'categories' => Category::query()->ordered()->get()]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $data = $this->validated($request, $service);
        $data['image'] = $this->uploader->replace($request->file('image'), $service->image, 'services');
        $service->update($data);

        return redirect()->route('admin.services.index')->with('success', 'Service updated.');
    }

    public function destroy(Request $request, Service $service): JsonResponse|RedirectResponse
    {
        $this->uploader->delete($service->image);
        $service->delete();

        return $this->done($request, 'Service deleted.', route('admin.services.index'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?Service $service = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', Rule::unique('services', 'slug')->ignore($service)],
            'category_id' => ['nullable', 'exists:categories,id'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'price_label' => ['nullable', 'string', 'max:60'],
            'estimated_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'icon' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9\-]+$/'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]) + ['is_active' => $request->boolean('is_active'), 'is_featured' => $request->boolean('is_featured'), 'sort_order' => $request->integer('sort_order')];
    }
}
