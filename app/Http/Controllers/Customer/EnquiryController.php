<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function index(Request $request): View
    {
        return view('customer.enquiries.index', [
            'enquiries' => DashboardController::customer($request)->enquiries()->with('design.coverImage')->latest()->paginate(15),
        ]);
    }
}
