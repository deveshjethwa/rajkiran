<?php

namespace App\Jobs;

use App\Enums\WhatsAppStatus;
use App\Models\WhatsAppMessage;
use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendWhatsAppMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    /**
     * @param  list<string>  $parameters
     */
    public function __construct(
        public WhatsAppMessage $message,
        public ?string $providerTemplate = null,
        public string $language = 'en',
        public array $parameters = [],
    ) {}

    public function handle(WhatsAppService $whatsapp): void
    {
        if ($this->message->status !== WhatsAppStatus::Queued && $this->message->status !== WhatsAppStatus::Failed) {
            return;
        }

        $whatsapp->send($this->message, $this->providerTemplate, $this->language, $this->parameters);
    }

    public function failed(?Throwable $exception): void
    {
        $this->message->update(['status' => WhatsAppStatus::Failed, 'error' => $exception?->getMessage()]);
    }
}
