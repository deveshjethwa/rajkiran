<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NotificationEvent;
use App\Enums\WhatsAppStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppMessage;
use App\Models\Customer;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsAppService;
use App\Support\WhatsAppLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WhatsAppController extends Controller
{
    public function __construct(protected WhatsAppService $whatsapp) {}

    public function index(Request $request): View
    {
        $messages = WhatsAppMessage::query()->with('customer')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('event'), fn ($q) => $q->where('event', $request->string('event')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('phone', 'like', '%'.$request->string('q').'%')->orWhereHas('customer', fn ($c) => $c->search($request->string('q')->toString()))))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.whatsapp.index', [
            'messages' => $messages,
            'configured' => $this->whatsapp->isConfigured(),
            'statuses' => collect(WhatsAppStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]),
            'events' => collect(NotificationEvent::cases())->mapWithKeys(fn ($e) => [$e->value => $e->label()]),
        ]);
    }

    public function retry(Request $request, WhatsAppMessage $message): JsonResponse|RedirectResponse
    {
        if (! $this->whatsapp->isConfigured()) {
            return $this->fail($request, 'WhatsApp API is not configured. Use the click-to-chat link instead.');
        }

        if (! in_array($message->status, [WhatsAppStatus::Failed, WhatsAppStatus::ClickToChat], true)) {
            return $this->fail($request, 'Only failed or manual messages can be re-sent.');
        }

        $message->update(['status' => WhatsAppStatus::Queued, 'error' => null]);
        SendWhatsAppMessage::dispatch($message);

        return $this->done($request, 'Message queued for sending.', reload: true);
    }

    /**
     * Send a free-form message to a customer.
     */
    public function send(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $customer = Customer::query()->findOrFail($data['customer_id']);
        $configured = $this->whatsapp->isConfigured();

        $message = WhatsAppMessage::query()->create([
            'customer_id' => $customer->id,
            'phone' => WhatsAppLink::normalise($customer->whatsappNumber()),
            'body' => $data['body'],
            'status' => $configured ? WhatsAppStatus::Queued : WhatsAppStatus::ClickToChat,
            'created_by' => $request->user()->id,
        ]);

        if ($configured) {
            SendWhatsAppMessage::dispatch($message);

            return $this->done($request, 'Message queued. Delivery status will update when WhatsApp confirms it.', reload: true);
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Opening WhatsApp click-to-chat.', 'url' => $message->clickToChatUrl()])
            : redirect()->away($message->clickToChatUrl());
    }

    public function templates(): View
    {
        $existing = WhatsAppTemplate::query()->get()->keyBy(fn ($t) => $t->event->value);

        return view('admin.whatsapp.templates', [
            'events' => NotificationEvent::cases(),
            'templates' => $existing,
        ]);
    }

    public function updateTemplates(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'templates' => ['required', 'array'],
            'templates.*.body' => ['required', 'string', 'max:1000'],
            'templates.*.provider_template' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/'],
            'templates.*.language' => ['nullable', 'string', 'max:10'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            foreach ($data['templates'] as $event => $template) {
                if (! NotificationEvent::tryFrom($event)) {
                    continue;
                }

                WhatsAppTemplate::query()->updateOrCreate(['event' => $event], [
                    'body' => $template['body'],
                    'provider_template' => $template['provider_template'] ?? null,
                    'language' => $template['language'] ?? 'en',
                    'is_active' => $request->boolean("templates.{$event}.is_active"),
                ]);
            }
        });

        return back()->with('success', 'Message templates saved.');
    }
}
