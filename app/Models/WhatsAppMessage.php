<?php

namespace App\Models;

use App\Enums\NotificationEvent;
use App\Enums\WhatsAppStatus;
use App\Support\WhatsAppLink;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Table('whatsapp_messages')]
#[Fillable(['customer_id', 'related_type', 'related_id', 'event', 'phone', 'body', 'status', 'provider_message_id', 'error', 'sent_at', 'delivered_at', 'read_at', 'created_by'])]
class WhatsAppMessage extends Model
{
    protected function casts(): array
    {
        return [
            'event' => NotificationEvent::class,
            'status' => WhatsAppStatus::class,
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    public function clickToChatUrl(): string
    {
        return WhatsAppLink::make($this->phone, $this->body);
    }
}
