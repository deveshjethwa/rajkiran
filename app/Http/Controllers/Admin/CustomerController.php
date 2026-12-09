<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CustomerRequest;
use App\Models\Customer;
use App\Models\User;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $sorts = ['name' => 'name', 'code' => 'customer_code', 'created' => 'created_at', 'orders' => 'orders_count', 'balance' => 'outstanding'];
        $sort = $sorts[$request->string('sort')->toString()] ?? 'created_at';
        $direction = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';

        $customers = Customer::query()
            ->search($request->string('q')->trim()->toString() ?: null)
            ->when($request->filled('city'), fn ($q) => $q->where('city', $request->string('city')))
            ->withCount('orders')
            ->withSum(['orders as outstanding' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'balance')
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', ['customers' => $customers, 'sort' => $request->string('sort')->toString(), 'dir' => $direction]);
    }

    public function create(): View
    {
        return view('admin.customers.form', ['customer' => new Customer]);
    }

    public function store(CustomerRequest $request, CustomerService $customers): RedirectResponse
    {
        $customer = $customers->create($request->validated());

        return redirect()->route('admin.customers.show', $customer)->with('success', "Customer {$customer->customer_code} created.");
    }

    public function show(Customer $customer): View
    {
        $customer->load([
            'user',
            'orders' => fn ($q) => $q->with('tailor')->latest()->limit(50),
            'measurements' => fn ($q) => $q->with('takenBy')->latest('measured_on')->latest('id'),
            'appointments' => fn ($q) => $q->latest('appointment_date')->limit(30),
            'payments' => fn ($q) => $q->with('order')->latest('paid_on')->limit(50),
            'invoices' => fn ($q) => $q->with('order')->latest('id')->limit(50),
        ]);

        return view('admin.customers.show', [
            'customer' => $customer,
            'summary' => [
                'orders' => $customer->orders()->count(),
                'spent' => (float) $customer->payments()->sum('amount'),
                'outstanding' => (float) $customer->orders()->where('status', '!=', 'cancelled')->sum('balance'),
            ],
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('admin.customers.form', ['customer' => $customer]);
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Customer details updated.');
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        if ($customer->orders()->exists()) {
            $message = 'This customer has orders and cannot be deleted. Mark them inactive instead.';

            return $request->expectsJson() ? response()->json(['message' => $message], 422) : back()->with('error', $message);
        }

        $customer->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'Customer deleted.', 'redirect' => route('admin.customers.index')])
            : redirect()->route('admin.customers.index')->with('success', 'Customer deleted.');
    }

    /**
     * JSON search used by the order form customer picker.
     */
    public function lookup(Request $request): JsonResponse
    {
        $customers = Customer::query()->search($request->string('q')->trim()->toString() ?: null)
            ->where('is_active', true)->orderBy('name')->take(15)
            ->get(['id', 'customer_code', 'name', 'phone']);

        return response()->json($customers);
    }

    /**
     * Create or reset the customer's portal login.
     */
    public function portalAccess(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:191', 'unique:users,email,'.($customer->user_id ?? 'NULL')],
            'password' => ['required', Password::defaults()],
        ]);

        DB::transaction(function () use ($customer, $data): void {
            if ($customer->user) {
                $customer->user->update(['email' => $data['email'], 'password' => $data['password'], 'is_active' => true]);
            } else {
                $user = User::query()->create([
                    'name' => $customer->name,
                    'email' => $data['email'],
                    'phone' => $customer->phone,
                    'password' => $data['password'],
                    'role' => Role::Customer,
                ]);
                $customer->update(['user_id' => $user->id]);
            }

            $customer->update(['email' => $customer->email ?: $data['email']]);
        });

        return back()->with('success', 'Customer portal login saved. Share the email and password with the customer.');
    }
}
