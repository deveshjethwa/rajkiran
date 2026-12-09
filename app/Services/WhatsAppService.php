<?php

namespace App\Services;

use App\Enums\NotificationEvent;
use App\Enums\WhatsAppStatus;
use App\Jobs\SendWhatsAppMessage;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Support\Money;
use App\Support\Settings;
use App\Support\WhatsAppLink;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * WhatsApp Business Cloud API integration with a click-to-chat fallback.
 *
 * A message is only marked "delivered" or "read" when the provider reports it
 * through the webhook; a successful API call only means "accepted".
 */
class WhatsAppService
{
    public function __construct(protected Settings $settings) {}

    public function isConfigured(): bool
    {
        return $this->phoneNumberId() !== '' && $this->accessToken() !== '';
    }

    public function phoneNumberId(): string
    {
        return (string) ($this->settings->get('whatsapp_phone_number_id') ?: config('services.whatsapp.phone_number_id'));
    }

    public function accessToken(): string
    {
        return (string) ($this->settings->get('whatsapp_access_token') ?: config('services.whatsapp.access_token'));
    }

    public function verifyToken(): string
    {
        return (string) ($this->settings->get('whatsapp_verify_token') ?: config('services.whatsapp.verify_token'));
    }

    public function appSecret(): string
    {
        return (string) ($this->settings->get('whatsapp_app_secret') ?: config('services.whatsapp.app_secret'));
    }

    public function notifyForOrder(NotificationEvent $event, Order $order, ?User $actor = null): ?WhatsAppMessage
    {
        $order->loadMissing('customer');

        return $this->notify($event, $order->customer, $order, [
            'order_number' => $order->order_number,
            'status' => $order->status->label(),
            'delivery_date' => $order->delivery_date?->format('d M Y') ?? 'to be confirmed',
            'total' => Money::format($order->total),
            'balance' => Money::format($order->balance),
        ], $actor);
    }

    public function notifyForPayment(Payment $payment, ?User $actor = null): ?WhatsAppMessage
    {
        return $this->notify(NotificationEvent::PaymentReceived, $payment->order->customer, $payment, [
            'order_number' => $payment->order->order_number,
            'amount' => Money::format($payment->amount),
            'balance' => Money::format($payment->order->balance),
            'receipt_number' => $payment->receipt_number,
        ], $actor);
    }

    public function notifyForAppointment(NotificationEvent $event, Appointment $appointment, ?User $actor = null): ?WhatsAppMessage
    {
        return $this->notify($event, $appointment->customer, $appointment, [
            'customer_name' => $appointment->name,
            'appointment_date' => $appointment->appointment_date->format('d M Y'),
            'appointment_time' => $appointment->timeLabel(),
            'purpose' => $appointment->purpose,
        ], $actor, $appointment->phone);
    }

    /**
     * Build and queue a notification message. Returns null when the event is disabled.
     *
     * @param  array<string, string>  $variables
     */
    public function notify(NotificationEvent $event, ?Customer $customer, ?Model $related, array $variables, ?User $actor = null, ?string $phone = null, bool $force = false): ?WhatsAppMessage
    {
        if (! $force && ! $this->settings->isNotificationEnabled($event->value)) {
            return null;
        }

        $template = WhatsAppTemplate::query()->where('event', $event->value)->first();

        if ($template && ! $template->is_active && ! $force) {
            return null;
        }

        $phone = $phone ?: $customer?->whatsappNumber();

        if (! $phone) {
            return null;
        }

        $variables = [
            'customer_name' => $customer?->name ?? '',
            'shop_name' => $this->settings->shopName(),
            'shop_phone' => (string) $this->settings->get('shop_phone'),
            ...$variables,
        ];

        $body = $this->render($template?->body ?? $event->defaultBody(), $variables);

        $message = WhatsAppMessage::query()->create([
            'customer_id' => $customer?->id,
            'related_type' => $related?->getMorphClass(),
            'related_id' => $related?->getKey(),
            'event' => $event,
            'phone' => WhatsAppLink::normalise($phone),
            'body' => $body,
            'status' => $this->isConfigured() ? WhatsAppStatus::Queued : WhatsAppStatus::ClickToChat,
            'created_by' => $actor?->id,
        ]);

        if ($this->isConfigured()) {
            SendWhatsAppMessage::dispatch($message, $template?->provider_template, $template?->language ?? 'en', array_values($this->orderedParameters($template?->body ?? $event->defaultBody(), $variables)))->afterCommit();
        }

        return $message;
    }

    /**
     * Send a queued message through the Cloud API.
     *
     * @param  list<string>  $parameters  Body parameters for approved provider templates
     */
    public function send(WhatsAppMessage $message, ?string $providerTemplate = null, string $language = 'en', array $parameters = []): WhatsAppMessage
    {
        if (! $this->isConfigured()) {
            $message->update(['status' => WhatsAppStatus::ClickToChat]);

            return $message;
        }

        $payload = $providerTemplate
            ? [
                'messaging_product' => 'whatsapp',
                'to' => $message->phone,
                'type' => 'template',
                'template' => [
                    'name' => $providerTemplate,
                    'language' => ['code' => $language],
                    'components' => [[
                        'type' => 'body',
                        'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => (string) $p], $parameters),
                    ]],
                ],
            ]
            : [
                'messaging_product' => 'whatsapp',
                'to' => $message->phone,
                'type' => 'text',
                'text' => ['preview_url' => false, 'body' => $message->body],
            ];

        $url = sprintf('%s/%s/%s/messages', config('services.whatsapp.base_url'), $this->settings->get('whatsapp_api_version') ?: config('services.whatsapp.api_version'), $this->phoneNumberId());

        try {
            $response = Http::withToken($this->accessToken())->acceptJson()->timeout(15)->post($url, $payload);
        } catch (Throwable $e) {
            Log::warning('WhatsApp send failed', ['message_id' => $message->id, 'error' => $e->getMessage()]);
            $message->update(['status' => WhatsAppStatus::Failed, 'error' => $e->getMessage()]);

            return $message;
        }

        if ($response->successful() && $response->json('messages.0.id')) {
            $message->update([
                'status' => WhatsAppStatus::Accepted,
                'provider_message_id' => $response->json('messages.0.id'),
                'error' => null,
            ]);
        } else {
            $message->update([
                'status' => WhatsAppStatus::Failed,
                'error' => $response->json('error.message') ?? ('HTTP '.$response->status()),
            ]);
        }

        return $message;
    }

    /**
     * Apply status updates from the Cloud API webhook payload.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload): int
    {
        $updated = 0;

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                foreach ($change['value']['statuses'] ?? [] as $status) {
                    $message = WhatsAppMessage::query()->where('provider_message_id', $status['id'] ?? '')->first();

                    if (! $message) {
                        continue;
                    }

                    $timestamp = isset($status['timestamp']) ? now()->setTimestamp((int) $status['timestamp']) : now();

                    $attributes = match ($status['status'] ?? null) {
                        'sent' => ['status' => WhatsAppStatus::Sent, 'sent_at' => $timestamp],
                        'delivered' => ['status' => WhatsAppStatus::Delivered, 'delivered_at' => $timestamp],
                        'read' => ['status' => WhatsAppStatus::Read, 'read_at' => $timestamp],
                        'failed' => ['status' => WhatsAppStatus::Failed, 'error' => $status['errors'][0]['title'] ?? 'Delivery failed'],
                        default => null,
                    };

                    if ($attributes === null || $this->isDowngrade($message->status, $attributes['status'])) {
                        continue;
                    }

                    $message->update($attributes);
                    $updated++;
                }
            }
        }

        return $updated;
    }

    /**
     * @param  array<string, string>  $variables
     */
    public function render(string $body, array $variables): string
    {
        return preg_replace_callback('/\{(\w+)\}/', fn ($m) => array_key_exists($m[1], $variables) ? (string) $variables[$m[1]] : $m[0], $body);
    }

    /**
     * Placeholder values in the order they appear in the body (for provider templates).
     *
     * @param  array<string, string>  $variables
     * @return array<int, string>
     */
    protected function orderedParameters(string $body, array $variables): array
    {
        preg_match_all('/\{(\w+)\}/', $body, $matches);

        return array_map(fn ($key) => (string) ($variables[$key] ?? ''), $matches[1]);
    }

    /**
     * Webhooks can arrive out of order; never move a message backwards.
     */
    protected function isDowngrade(WhatsAppStatus $current, WhatsAppStatus $incoming): bool
    {
        $rank = [WhatsAppStatus::Queued->value => 0, WhatsAppStatus::Accepted->value => 1, WhatsAppStatus::Sent->value => 2, WhatsAppStatus::Delivered->value => 3, WhatsAppStatus::Read->value => 4];

        if ($incoming === WhatsAppStatus::Failed) {
            return false;
        }

        return ($rank[$incoming->value] ?? 0) < ($rank[$current->value] ?? 0);
    }
}
