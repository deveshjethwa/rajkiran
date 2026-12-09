<?php

namespace App\Http\Controllers\Staff;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Measurement;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Statuses a tailor may set from the shop floor. Cancelling, confirming
     * and delivering remain admin actions.
     *
     * @return list<OrderStatus>
     */
    public static function allowedStatuses(): array
    {
        return [OrderStatus::Cutting, OrderStatus::Stitching, OrderStatus::Embroidery, OrderStatus::Trial, OrderStatus::Alteration, OrderStatus::ReadyForDelivery];
    }

    public function index(Request $request): View
    {
        $filter = $request->string('filter')->toString() ?: 'active';

        $orders = $request->user()->assignedOrders()
            ->with(['customer', 'items'])
            ->when($filter === 'active', fn ($q) => $q->open())
            ->when($filter === 'completed', fn ($q) => $q->whereIn('status', [OrderStatus::ReadyForDelivery->value, OrderStatus::Delivered->value]))
            ->when($filter === 'overdue', fn ($q) => $q->overdue())
            ->when($request->filled('q'), fn ($q) => $q->search($request->string('q')->toString()))
            ->orderByRaw('delivery_date is null, delivery_date asc')
            ->paginate(15)->withQueryString();

        return view('staff.orders.index', ['orders' => $orders, 'filter' => $filter]);
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load([
            'customer', 'images',
            'items' => fn ($q) => $q->with(['category', 'design.images', 'measurement']),
            'activities.user',
        ]);

        return view('staff.orders.show', ['order' => $order, 'statuses' => self::allowedStatuses()]);
    }

    public function status(Request $request, Order $order, OrderService $orders): RedirectResponse|JsonResponse
    {
        Gate::authorize('work', $order);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_map(fn ($s) => $s->value, self::allowedStatuses()))],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! $order->status->isOpen()) {
            return $this->fail($request, 'This order is closed and can no longer be updated.');
        }

        $orders->changeStatus($order, OrderStatus::from($data['status']), $request->user(), $data['note'] ?? null);

        return $this->done($request, 'Status updated to '.$order->status->label().'.', reload: true);
    }

    public function note(Request $request, Order $order, OrderService $orders): RedirectResponse|JsonResponse
    {
        Gate::authorize('work', $order);

        $data = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $orders->addNote($order, $data['note'], isset($data['progress']) ? (int) $data['progress'] : null, $request->user());

        return $this->done($request, 'Work note saved.', reload: true);
    }

    public function measurementPdf(Request $request, Measurement $measurement): Response
    {
        Gate::authorize('view', $measurement);

        return Pdf::measurement($measurement, $request->query('unit'));
    }
}
