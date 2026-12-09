<?php

use App\Enums\NotificationEvent;
use App\Enums\OrderStatus;
use App\Enums\WhatsAppStatus;
use App\Models\Order;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Services\OrderService;
use App\Support\Settings;
use Illuminate\Support\Facades\Http;

test('without API credentials messages fall back to click-to-chat', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->create();

    app(OrderService::class)->changeStatus($order, OrderStatus::ReadyForDelivery, $admin);

    $message = WhatsAppMessage::query()->firstOrFail();
    expect($message->status)->toBe(WhatsAppStatus::ClickToChat)
        ->and($message->event)->toBe(NotificationEvent::ReadyForDelivery)
        ->and($message->clickToChatUrl())->toStartWith('https://wa.me/');
});

test('API sends are only accepted, never marked delivered without a webhook', function () {
    app(Settings::class)->set(['whatsapp_phone_number_id' => '123456', 'whatsapp_access_token' => 'token']);
    Http::fake(['*' => Http::response(['messages' => [['id' => 'wamid.TEST']]])]);
    $admin = User::factory()->admin()->create();

    app(OrderService::class)->changeStatus(Order::factory()->create(), OrderStatus::ReadyForDelivery, $admin);

    $message = WhatsAppMessage::query()->firstOrFail();
    expect($message->status)->toBe(WhatsAppStatus::Accepted)
        ->and($message->provider_message_id)->toBe('wamid.TEST')
        ->and($message->delivered_at)->toBeNull();
});

test('signed webhooks update delivery status', function () {
    app(Settings::class)->set(['whatsapp_app_secret' => 'shh']);
    $message = WhatsAppMessage::query()->create(['phone' => '919876543210', 'body' => 'Hi', 'status' => WhatsAppStatus::Accepted, 'provider_message_id' => 'wamid.X']);
    $payload = json_encode(['entry' => [['changes' => [['value' => ['statuses' => [['id' => 'wamid.X', 'status' => 'delivered', 'timestamp' => (string) now()->timestamp]]]]]]]]);

    $this->call('POST', route('webhooks.whatsapp'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $payload, 'shh'),
    ], $payload)->assertOk();

    expect($message->refresh()->status)->toBe(WhatsAppStatus::Delivered)->and($message->delivered_at)->not->toBeNull();
});

test('webhooks with a bad signature are rejected', function () {
    app(Settings::class)->set(['whatsapp_app_secret' => 'shh']);

    $this->postJson(route('webhooks.whatsapp'), ['entry' => []], ['X-Hub-Signature-256' => 'sha256=wrong'])->assertForbidden();
});
