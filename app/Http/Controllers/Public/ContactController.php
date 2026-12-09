<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\EnquiryRequest;
use App\Models\Enquiry;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function show(): View
    {
        return view('public.contact', ['services' => Service::query()->active()->ordered()->get(['id', 'name'])]);
    }

    public function store(EnquiryRequest $request): RedirectResponse
    {
        $enquiry = Enquiry::query()->create([
            ...$request->validated(),
            'type' => 'contact',
            'customer_id' => $request->user()?->customer?->id,
        ]);

        EnquiryController::notifyAdmins($enquiry);

        return back()->with('success', 'Thank you for contacting us! We will get back to you soon.');
    }
}
