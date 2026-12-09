<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $term = $request->string('q')->trim()->toString();
        $user = $request->user();

        return view('admin.search', [
            'term' => $term,
            'customers' => $term !== '' && $user->hasPermission(Permission::Customers) ? Customer::query()->search($term)->take(10)->get() : collect(),
            'orders' => $term !== '' && $user->hasPermission(Permission::Orders) ? Order::query()->with('customer')->search($term)->latest()->take(10)->get() : collect(),
        ]);
    }
}
