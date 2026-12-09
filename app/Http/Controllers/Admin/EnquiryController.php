<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function index(Request $request): View
    {
        $enquiries = Enquiry::query()->with(['design', 'service'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->string('q').'%')->orWhere('phone', 'like', '%'.$request->string('q').'%')->orWhere('message', 'like', '%'.$request->string('q').'%')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.enquiries.index', ['enquiries' => $enquiries]);
    }

    public function show(Enquiry $enquiry): View
    {
        return view('admin.enquiries.show', ['enquiry' => $enquiry->load(['design.coverImage', 'service', 'customer'])]);
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse|JsonResponse
    {
        $enquiry->update($request->validate([
            'status' => ['required', Rule::in(array_keys(Enquiry::STATUSES))],
            'reply_notes' => ['nullable', 'string', 'max:2000'],
        ]));

        return $this->done($request, 'Enquiry updated.');
    }

    public function destroy(Request $request, Enquiry $enquiry): RedirectResponse|JsonResponse
    {
        $enquiry->delete();

        return $this->done($request, 'Enquiry deleted.', route('admin.enquiries.index'));
    }
}
