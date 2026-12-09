<?php

namespace App\Http\Controllers\Public;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\EnquiryRequest;
use App\Models\Design;
use App\Models\Enquiry;
use App\Models\User;
use App\Notifications\NewEnquiryReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;

class EnquiryController extends Controller
{
    public function design(EnquiryRequest $request, Design $design): RedirectResponse
    {
        $enquiry = Enquiry::query()->create([
            ...$request->validated(),
            'type' => 'design',
            'design_id' => $design->id,
            'service_id' => $design->service_id,
            'customer_id' => $request->user()?->customer?->id,
            'subject' => 'Enquiry for design: '.$design->title,
        ]);

        self::notifyAdmins($enquiry);

        return back()->with('success', 'Thank you! We have received your enquiry and will contact you shortly.');
    }

    public static function notifyAdmins(Enquiry $enquiry): void
    {
        Notification::send(
            User::query()->whereIn('role', [Role::SuperAdmin->value, Role::Admin->value])->where('is_active', true)->get(),
            new NewEnquiryReceived($enquiry),
        );
    }
}
