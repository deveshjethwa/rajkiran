<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Support\ImageUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OfferController extends Controller
{
    public function __construct(protected ImageUploader $uploader) {}

    public function index(): View
    {
        return view('admin.offers.index', ['offers' => Offer::query()->latest()->paginate(20)]);
    }

    public function create(): View
    {
        return view('admin.offers.form', ['offer' => new Offer(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['image'] = $request->hasFile('image') ? $this->uploader->store($request->file('image'), 'offers') : null;
        Offer::query()->create($data);

        return redirect()->route('admin.offers.index')->with('success', 'Offer created.');
    }

    public function edit(Offer $offer): View
    {
        return view('admin.offers.form', ['offer' => $offer]);
    }

    public function update(Request $request, Offer $offer): RedirectResponse
    {
        $data = $this->validated($request);
        $data['image'] = $this->uploader->replace($request->file('image'), $offer->image, 'offers');
        $offer->update($data);

        return redirect()->route('admin.offers.index')->with('success', 'Offer updated.');
    }

    public function destroy(Request $request, Offer $offer): JsonResponse|RedirectResponse
    {
        $this->uploader->delete($offer->image);
        $offer->delete();

        return $this->done($request, 'Offer deleted.', route('admin.offers.index'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'badge' => ['nullable', 'string', 'max:40'],
            'button_text' => ['nullable', 'string', 'max:40'],
            'button_link' => ['nullable', 'string', 'max:255'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
