<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\TaxType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderRequest;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Design;
use App\Models\MeasurementTemplate;
use App\Models\Order;
use App\Models\OrderImage;
use App\Models\Service;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Services\OrderService;
use App\Support\ImageUploader;
use App\Support\Pdf;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orders) {}

    public function index(Request $request): View
    {
        $filter = $request->string('filter')->toString();

        $orders = Order::query()
            ->with(['customer', 'tailor'])
            ->withCount('items')
            ->search($request->string('q')->trim()->toString() ?: null)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('tailor'), fn ($q) => $q->where('assigned_to', $request->integer('tailor')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('order_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('order_date', '<=', $request->date('to')))
            ->when($filter === 'overdue', fn ($q) => $q->overdue())
            ->when($filter === 'today', fn ($q) => $q->open()->whereDate('delivery_date', today()))
            ->when($filter === 'unpaid', fn ($q) => $q->where('balance', '>', 0)->where('status', '!=', OrderStatus::Cancelled->value))
            ->when($filter === 'open', fn ($q) => $q->open())
            ->orderByDesc($request->string('sort')->toString() === 'delivery' ? 'delivery_date' : 'id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'tailors' => User::query()->tailors()->orderBy('name')->get(['id', 'name']),
            'counts' => [
                'overdue' => Order::query()->overdue()->count(),
                'today' => Order::query()->open()->whereDate('delivery_date', today())->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.orders.form', $this->formData(new Order([
            'order_date' => today(),
            'delivery_date' => today()->addDays((int) app(Settings::class)->get('default_delivery_days', 7)),
            'status' => OrderStatus::Pending,
            'tax_type' => TaxType::tryFrom((string) app(Settings::class)->get('gst_default_type')) ?? TaxType::None,
            'customer_id' => $request->integer('customer') ?: null,
        ])));
    }

    public function store(OrderRequest $request): RedirectResponse
    {
        $order = $this->orders->create($request->validated(), $request->user(), $request->file('images', []));

        return redirect()->route('admin.orders.show', $order)->with('success', "Order {$order->order_number} created with invoice.");
    }

    public function show(Order $order): View
    {
        $order->load([
            'customer', 'tailor', 'creator', 'images', 'invoice',
            'items' => fn ($q) => $q->with(['category', 'service', 'design.coverImage', 'measurement']),
            'payments.receiver',
            'activities.user',
        ]);

        return view('admin.orders.show', [
            'order' => $order,
            'tailors' => User::query()->tailors()->orderBy('name')->get(['id', 'name']),
            'whatsappMessages' => WhatsAppMessage::query()->where('related_type', $order->getMorphClass())->where('related_id', $order->id)->latest('id')->take(10)->get(),
        ]);
    }

    public function edit(Order $order): View
    {
        Gate::authorize('update', $order);

        return view('admin.orders.form', $this->formData($order->load(['items', 'images', 'customer'])));
    }

    public function update(OrderRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('update', $order);

        $this->orders->update($order, $request->validated(), $request->user(), $request->file('images', []));

        return redirect()->route('admin.orders.show', $order)->with('success', 'Order updated. Invoice totals refreshed.');
    }

    public function destroy(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        if (! Gate::allows('delete', $order)) {
            $message = 'Only admins can delete orders, and only when no payments have been recorded. Cancel the order instead.';

            return $request->expectsJson() ? response()->json(['message' => $message], 403) : back()->with('error', $message);
        }

        $order->invoice()->delete();
        $order->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'Order deleted.', 'redirect' => route('admin.orders.index')])
            : redirect()->route('admin.orders.index')->with('success', 'Order deleted.');
    }

    public function status(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        Gate::authorize('work', $order);

        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->orders->changeStatus($order, OrderStatus::from($data['status']), $request->user(), $data['note'] ?? null);

        return $request->expectsJson()
            ? response()->json(['message' => 'Status updated to '.$order->status->label().'.', 'reload' => true])
            : back()->with('success', 'Status updated to '.$order->status->label().'.');
    }

    public function assign(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        Gate::authorize('assign', $order);

        $data = $request->validate(['assigned_to' => ['nullable', Rule::exists('users', 'id')->where('role', 'staff')]]);
        $tailor = isset($data['assigned_to']) ? User::query()->find($data['assigned_to']) : null;

        $this->orders->assign($order, $tailor, $request->user());

        return $request->expectsJson()
            ? response()->json(['message' => $tailor ? "Assigned to {$tailor->name}." : 'Tailor unassigned.', 'reload' => true])
            : back()->with('success', 'Assignment updated.');
    }

    public function note(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        Gate::authorize('work', $order);

        $data = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $this->orders->addNote($order, $data['note'], isset($data['progress']) ? (int) $data['progress'] : null, $request->user());

        return $request->expectsJson()
            ? response()->json(['message' => 'Note added.', 'reload' => true])
            : back()->with('success', 'Note added.');
    }

    public function destroyImage(Request $request, Order $order, OrderImage $image, ImageUploader $uploader): JsonResponse|RedirectResponse
    {
        abort_unless($image->order_id === $order->id, 404);

        $uploader->delete($image->path);
        $image->delete();

        return $this->done($request, 'Image removed.', reload: true);
    }

    public function receipt(Request $request, Order $order): Response
    {
        return Pdf::orderReceipt($order, $request->boolean('download'));
    }

    /**
     * Measurement profiles for the selected customer (order form).
     */
    public function customerData(Customer $customer): JsonResponse
    {
        return response()->json([
            'customer' => $customer->only(['id', 'customer_code', 'name', 'phone']),
            'measurements' => $customer->measurements()->latest('measured_on')->latest('id')->get(['id', 'title', 'garment_type', 'measured_on', 'unit'])
                ->map(fn ($m) => ['id' => $m->id, 'label' => $m->title.' ('.$m->measured_on->format('d M Y').')', 'garment_type' => $m->garment_type]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(Order $order): array
    {
        $settings = app(Settings::class);

        return [
            'order' => $order,
            'customers' => $order->customer_id ? Customer::query()->whereKey($order->customer_id)->get(['id', 'customer_code', 'name', 'phone']) : collect(),
            'categories' => Category::query()->active()->ordered()->get(['id', 'name']),
            'services' => Service::query()->active()->ordered()->get(['id', 'name', 'category_id', 'base_price']),
            'designs' => Design::query()->active()->orderBy('title')->get(['id', 'title', 'design_code', 'category_id', 'price_from']),
            'tailors' => User::query()->tailors()->orderBy('name')->get(['id', 'name']),
            'templates' => MeasurementTemplate::query()->active()->get(['id', 'name']),
            'statuses' => OrderStatus::options(),
            'paymentMethods' => PaymentMethod::options(),
            'gstEnabled' => $settings->bool('gst_enabled'),
            'gstRate' => (float) ($order->exists && $order->tax_type !== TaxType::None ? ((float) $order->cgst_rate + (float) $order->sgst_rate + (float) $order->igst_rate) : $settings->get('gst_rate', 0)),
        ];
    }
}
