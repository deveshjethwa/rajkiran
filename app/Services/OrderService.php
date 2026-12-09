<?php

namespace App\Services;

use App\Enums\NotificationEvent;
use App\Enums\OrderStatus;
use App\Enums\TaxType;
use App\Models\Order;
use App\Models\OrderActivity;
use App\Models\User;
use App\Support\ImageUploader;
use App\Support\Money;
use App\Support\SequenceGenerator;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        protected OrderCalculator $calculator,
        protected InvoiceService $invoices,
        protected PaymentService $payments,
        protected SequenceGenerator $sequences,
        protected ImageUploader $images,
        protected WhatsAppService $whatsapp,
        protected Settings $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Validated order data
     * @param  list<UploadedFile>  $images
     */
    public function create(array $data, User $actor, array $images = []): Order
    {
        $order = DB::transaction(function () use ($data, $actor, $images): Order {
            $totals = $this->totals($data);

            $order = Order::query()->create([
                ...$this->orderAttributes($data, $totals),
                'order_number' => $this->sequences->orderNumber(),
                'customer_id' => $data['customer_id'],
                'created_by' => $actor->id,
                'status' => $data['status'] ?? OrderStatus::Pending->value,
                'order_date' => $data['order_date'] ?? today(),
                'progress' => OrderStatus::from($data['status'] ?? 'pending')->progress(),
                'paid_amount' => 0,
                'balance' => $totals['total'],
            ]);

            $this->syncItems($order, $data['items'], $totals);
            $this->storeImages($order, $images, $actor);

            $this->log($order, $actor, OrderActivity::TYPE_STATUS, 'Order created with status '.$order->status->label().'.', null, $order->status);

            if ($order->assigned_to) {
                $this->log($order, $actor, OrderActivity::TYPE_ASSIGNMENT, 'Assigned to '.$order->tailor->name.'.');
            }

            $this->invoices->syncFromOrder($order);

            if (! empty($data['advance_amount']) && (float) $data['advance_amount'] > 0) {
                $this->payments->record($order, [
                    'amount' => $data['advance_amount'],
                    'method' => $data['advance_method'] ?? 'cash',
                    'reference' => $data['advance_reference'] ?? null,
                    'paid_on' => $order->order_date->toDateString(),
                    'is_advance' => true,
                    'notes' => 'Advance payment',
                ], $actor, notify: false);
            }

            return $order->refresh();
        });

        if ($order->status === OrderStatus::Confirmed) {
            $this->whatsapp->notifyForOrder(NotificationEvent::OrderConfirmed, $order, $actor);
        }

        return $order;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $images
     */
    public function update(Order $order, array $data, User $actor, array $images = []): Order
    {
        return DB::transaction(function () use ($order, $data, $actor, $images): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $totals = $this->totals($data);

            if (Money::toPaise($totals['total']) < Money::toPaise($order->paid_amount)) {
                throw ValidationException::withMessages([
                    'items' => 'The new order total ('.Money::format($totals['total']).') is less than the amount already paid ('.Money::format($order->paid_amount).'). Adjust the items or refund first.',
                ]);
            }

            $previousTailor = $order->assigned_to;

            $order->update([
                ...$this->orderAttributes($data, $totals),
                'customer_id' => $data['customer_id'],
                'order_date' => $data['order_date'] ?? $order->order_date,
                'balance' => Money::fromPaise(Money::toPaise($totals['total']) - Money::toPaise($order->paid_amount)),
            ]);

            $order->items()->delete();
            $this->syncItems($order, $data['items'], $totals);
            $this->storeImages($order, $images, $actor);

            $this->log($order, $actor, OrderActivity::TYPE_SYSTEM, 'Order details updated. Total: '.Money::format($order->total).'.');

            if ($previousTailor !== $order->assigned_to) {
                $this->log($order, $actor, OrderActivity::TYPE_ASSIGNMENT, $order->assigned_to ? 'Reassigned to '.$order->tailor?->name.'.' : 'Tailor unassigned.');
            }

            $this->invoices->syncFromOrder($order->refresh());

            return $order;
        });
    }

    public function changeStatus(Order $order, OrderStatus $status, User $actor, ?string $note = null): Order
    {
        $previous = $order->status;

        if ($previous === $status) {
            if ($note) {
                $this->addNote($order, $note, null, $actor);
            }

            return $order;
        }

        DB::transaction(function () use ($order, $status, $actor, $note, $previous): void {
            $order->update([
                'status' => $status,
                'progress' => max($status->progress(), $status === OrderStatus::Cancelled ? 0 : (int) $order->progress),
                'delivered_at' => $status === OrderStatus::Delivered ? now() : ($previous === OrderStatus::Delivered ? null : $order->delivered_at),
            ]);

            $description = 'Status changed from '.$previous->label().' to '.$status->label().'.';
            $this->log($order, $actor, OrderActivity::TYPE_STATUS, $note ? $description.' '.$note : $description, $previous, $status);

            if ($status === OrderStatus::Cancelled || $previous === OrderStatus::Cancelled) {
                $this->invoices->syncFromOrder($order);
            }
        });

        $event = match ($status) {
            OrderStatus::Confirmed => NotificationEvent::OrderConfirmed,
            OrderStatus::ReadyForDelivery => NotificationEvent::ReadyForDelivery,
            OrderStatus::Delivered => NotificationEvent::OrderDelivered,
            default => NotificationEvent::OrderStatusUpdated,
        };

        $this->whatsapp->notifyForOrder($event, $order->refresh(), $actor);

        return $order;
    }

    public function assign(Order $order, ?User $tailor, User $actor): Order
    {
        $order->update(['assigned_to' => $tailor?->id]);
        $this->log($order, $actor, OrderActivity::TYPE_ASSIGNMENT, $tailor ? 'Assigned to '.$tailor->name.'.' : 'Tailor unassigned.');

        return $order;
    }

    public function addNote(Order $order, string $note, ?int $progress, User $actor): OrderActivity
    {
        if ($progress !== null) {
            $order->update(['progress' => max(0, min(100, $progress))]);
        }

        return $this->log($order, $actor, $progress !== null ? OrderActivity::TYPE_PROGRESS : OrderActivity::TYPE_NOTE, $note, progress: $progress);
    }

    /**
     * @param  list<UploadedFile>  $files
     */
    public function storeImages(Order $order, array $files, User $actor): void
    {
        foreach ($files as $file) {
            $order->images()->create([
                'path' => $this->images->store($file, 'orders', 1400),
                'uploaded_by' => $actor->id,
            ]);
        }
    }

    public function log(Order $order, ?User $actor, string $type, string $description, ?OrderStatus $from = null, ?OrderStatus $to = null, ?int $progress = null): OrderActivity
    {
        return $order->activities()->create([
            'user_id' => $actor?->id,
            'type' => $type,
            'from_status' => $from,
            'to_status' => $to,
            'progress' => $progress,
            'description' => $description,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function totals(array $data): array
    {
        $taxType = $this->settings->bool('gst_enabled')
            ? TaxType::tryFrom($data['tax_type'] ?? 'none') ?? TaxType::None
            : TaxType::None;

        return $this->calculator->calculate(
            $data['items'],
            $data['additional_charges'] ?? 0,
            $data['discount_type'] ?? 'flat',
            $data['discount_value'] ?? 0,
            $taxType,
            $taxType === TaxType::None ? 0 : (float) ($data['gst_rate'] ?? $this->settings->get('gst_rate', 0)),
        ) + ['tax_type' => $taxType];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $totals
     * @return array<string, mixed>
     */
    protected function orderAttributes(array $data, array $totals): array
    {
        return [
            'assigned_to' => $data['assigned_to'] ?? null,
            'priority' => $data['priority'] ?? 'normal',
            'trial_date' => $data['trial_date'] ?? null,
            'delivery_date' => $data['delivery_date'] ?? null,
            'additional_charges_note' => $data['additional_charges_note'] ?? null,
            'discount_type' => $data['discount_type'] ?? 'flat',
            'discount_value' => $data['discount_value'] ?? 0,
            'special_instructions' => $data['special_instructions'] ?? null,
            'internal_notes' => $data['internal_notes'] ?? null,
            ...Arr::only($totals, ['items_total', 'additional_charges', 'discount_amount', 'taxable_amount', 'tax_type', 'cgst_rate', 'sgst_rate', 'igst_rate', 'cgst_amount', 'sgst_amount', 'igst_amount', 'total']),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $totals
     */
    protected function syncItems(Order $order, array $items, array $totals): void
    {
        foreach (array_values($items) as $index => $item) {
            $order->items()->create([
                'category_id' => $item['category_id'] ?? null,
                'service_id' => $item['service_id'] ?? null,
                'design_id' => $item['design_id'] ?? null,
                'measurement_id' => $item['measurement_id'] ?? null,
                'garment_name' => $item['garment_name'],
                'quantity' => max(1, (int) $item['quantity']),
                'stitching_charge' => $item['stitching_charge'] ?? 0,
                'material_charge' => $item['material_charge'] ?? 0,
                'extra_charge' => $item['extra_charge'] ?? 0,
                'line_total' => $totals['items'][$index]['line_total'],
                'fabric_details' => $item['fabric_details'] ?? null,
                'fabric_color' => $item['fabric_color'] ?? null,
                'fabric_by_customer' => (bool) ($item['fabric_by_customer'] ?? true),
                'instructions' => $item['instructions'] ?? null,
            ]);
        }
    }
}
