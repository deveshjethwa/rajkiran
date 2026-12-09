<?php

namespace App\Enums;

enum NotificationEvent: string
{
    case OrderConfirmed = 'order_confirmed';
    case OrderStatusUpdated = 'order_status_updated';
    case PaymentReceived = 'payment_received';
    case PaymentReminder = 'payment_reminder';
    case AppointmentConfirmed = 'appointment_confirmed';
    case AppointmentReminder = 'appointment_reminder';
    case ReadyForDelivery = 'ready_for_delivery';
    case OrderDelivered = 'order_delivered';

    public function label(): string
    {
        return match ($this) {
            self::OrderConfirmed => 'Order Confirmation',
            self::OrderStatusUpdated => 'Order Status Update',
            self::PaymentReceived => 'Payment Received',
            self::PaymentReminder => 'Payment Reminder',
            self::AppointmentConfirmed => 'Appointment Confirmation',
            self::AppointmentReminder => 'Appointment Reminder',
            self::ReadyForDelivery => 'Ready for Delivery',
            self::OrderDelivered => 'Order Delivered',
        };
    }

    /**
     * Placeholders available in the message body for this event.
     *
     * @return list<string>
     */
    public function placeholders(): array
    {
        $base = ['customer_name', 'shop_name', 'shop_phone'];

        return match ($this) {
            self::OrderConfirmed, self::OrderStatusUpdated, self::ReadyForDelivery, self::OrderDelivered => [...$base, 'order_number', 'status', 'delivery_date', 'total', 'balance'],
            self::PaymentReceived => [...$base, 'order_number', 'amount', 'balance', 'receipt_number'],
            self::PaymentReminder => [...$base, 'order_number', 'balance', 'total'],
            self::AppointmentConfirmed, self::AppointmentReminder => [...$base, 'appointment_date', 'appointment_time', 'purpose'],
        };
    }

    public function defaultBody(): string
    {
        return match ($this) {
            self::OrderConfirmed => 'Namaste {customer_name}! Your order {order_number} at {shop_name} is confirmed. Expected delivery: {delivery_date}. Total: {total}, Balance: {balance}. Thank you!',
            self::OrderStatusUpdated => 'Hello {customer_name}, your order {order_number} is now: {status}. - {shop_name}',
            self::PaymentReceived => 'Thank you {customer_name}! We received {amount} for order {order_number} (Receipt {receipt_number}). Balance due: {balance}. - {shop_name}',
            self::PaymentReminder => 'Hello {customer_name}, a gentle reminder that {balance} is pending for order {order_number}. - {shop_name}, {shop_phone}',
            self::AppointmentConfirmed => 'Hello {customer_name}, your appointment at {shop_name} is confirmed for {appointment_date} at {appointment_time} ({purpose}). See you soon!',
            self::AppointmentReminder => 'Reminder: {customer_name}, you have an appointment at {shop_name} on {appointment_date} at {appointment_time}. Call {shop_phone} to reschedule.',
            self::ReadyForDelivery => 'Good news {customer_name}! Your order {order_number} is ready for pickup at {shop_name}. Balance due: {balance}.',
            self::OrderDelivered => 'Thank you {customer_name}! Your order {order_number} has been delivered. We hope you love it. - {shop_name}',
        };
    }
}
